<?php

namespace App\Http\Controllers;

use App\Models\HousekeepingReport;
use App\Models\Room;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HkPanelController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load('branch');
        $branchId = (int) $user->branch_id;

        $validated = $request->validate([
            'tab' => ['nullable', 'in:cola,habitaciones,averia'],
            'filter_status' => ['nullable', 'in:sucia,en_limpieza,limpia,mantenimiento'],
            'room_id' => ['nullable', 'integer'],
        ]);

        $activeTab = $validated['tab'] ?? 'cola';
        $filterStatus = $validated['filter_status'] ?? null;
        $preselectedRoomId = isset($validated['room_id']) ? (int) $validated['room_id'] : null;

        $queueRooms = Room::query()
            ->with([
                'category',
                'cleaner',
                'housekeepingReports' => fn ($query) => $query->where('status', 'abierto')->with('reporter')->latest(),
            ])
            ->where('branch_id', $branchId)
            ->whereIn('physical_status', ['sucia', 'en_limpieza'])
            ->orderByRaw("CASE COALESCE(prioridad_limpieza, priority, 'normal') WHEN 'urgente' THEN 0 WHEN 'alta' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->orderByRaw("CASE physical_status WHEN 'en_limpieza' THEN 0 WHEN 'sucia' THEN 1 ELSE 2 END")
            ->orderBy('floor')
            ->orderBy('number')
            ->get();

        $allRooms = Room::query()
            ->with([
                'category',
                'cleaner',
                'housekeepingReports' => fn ($query) => $query->where('status', 'abierto')->latest(),
            ])
            ->where('branch_id', $branchId)
            ->when($filterStatus !== null, fn ($query) => $query->where('physical_status', $filterStatus))
            ->orderBy('floor')
            ->orderBy('number')
            ->get();

        $branchRoomsForReport = Room::query()
            ->with('category')
            ->where('branch_id', $branchId)
            ->orderBy('floor')
            ->orderBy('number')
            ->get();

        $openReports = HousekeepingReport::query()
            ->with(['room', 'reporter'])
            ->where('status', 'abierto')
            ->whereHas('room', fn ($query) => $query->where('branch_id', $branchId))
            ->latest()
            ->limit(25)
            ->get();

        $counts = Room::query()
            ->where('branch_id', $branchId)
            ->selectRaw('physical_status, COUNT(*) AS rooms_count')
            ->groupBy('physical_status')
            ->pluck('rooms_count', 'physical_status');

        $dirtyCount = (int) ($counts['sucia'] ?? 0);
        $inProgressCount = (int) ($counts['en_limpieza'] ?? 0);

        return view('hk.panel', [
            'user' => $user,
            'branch' => $user->branch,
            'activeTab' => $activeTab,
            'filterStatus' => $filterStatus,
            'preselectedRoomId' => $preselectedRoomId,
            'queueRooms' => $queueRooms,
            'roomsByFloor' => $allRooms->groupBy('floor'),
            'branchRoomsForReport' => $branchRoomsForReport,
            'openReports' => $openReports,
            'metrics' => [
                'dirty' => $dirtyCount,
                'in_progress' => $inProgressCount,
                'queue' => $dirtyCount + $inProgressCount,
                'clean' => (int) ($counts['limpia'] ?? 0),
                'maintenance' => (int) ($counts['mantenimiento'] ?? 0),
                'open_alerts' => $openReports->where('report_type', 'averia')->count(),
            ],
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $branchId = (int) $user->branch_id;

        $counts = Room::query()
            ->where('branch_id', $branchId)
            ->selectRaw('physical_status, COUNT(*) AS rooms_count')
            ->groupBy('physical_status')
            ->pluck('rooms_count', 'physical_status');

        $latestRoomUpdate = Room::query()
            ->where('branch_id', $branchId)
            ->max('updated_at');

        return response()->json([
            'branch_id' => $branchId,
            'dirty' => (int) ($counts['sucia'] ?? 0),
            'in_progress' => (int) ($counts['en_limpieza'] ?? 0),
            'clean' => (int) ($counts['limpia'] ?? 0),
            'maintenance' => (int) ($counts['mantenimiento'] ?? 0),
            'updated_at' => $latestRoomUpdate,
        ]);
    }

    public function startCleaning(Request $request, Room $room, AuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'cleaning_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $errorMessage = null;

        DB::transaction(function () use ($user, $room, $validated, $auditLogger, &$errorMessage): void {
            $room = Room::query()->lockForUpdate()->findOrFail($room->id);
            Gate::authorize('update', $room);

            if ($room->has_maintenance_alert) {
                $errorMessage = 'La habitación tiene una alerta de avería pendiente de resolución por administración.';

                return;
            }

            if ($room->physical_status !== 'sucia') {
                $errorMessage = 'La habitación ya cambió de estado. La cola se ha actualizado.';

                return;
            }

            $room->update([
                'physical_status' => 'en_limpieza',
                'estado_limpieza' => 'en_limpieza',
                'cleaning_notes' => $validated['cleaning_notes'] ?? $room->cleaning_notes,
            ]);

            $auditLogger->record(
                $user,
                (int) $room->branch_id,
                'housekeeping.cleaning_started',
                'room',
                (int) $room->id,
                'Limpieza iniciada en habitación #'.$room->number.' desde App Housekeeping.',
            );
        });

        if ($errorMessage !== null) {
            return redirect()->route('hk.panel', ['tab' => 'cola'])->withErrors(['room' => $errorMessage]);
        }

        return redirect()->route('hk.panel', ['tab' => 'cola'])
            ->with('success', 'Limpieza iniciada en habitación #'.$room->number.'.');
    }

    public function markClean(Request $request, Room $room, AuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'cleaning_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $errorMessage = null;

        DB::transaction(function () use ($user, $room, $validated, $auditLogger, &$errorMessage): void {
            $room = Room::query()->lockForUpdate()->findOrFail($room->id);
            Gate::authorize('update', $room);

            $hasOpenBreakage = HousekeepingReport::query()
                ->where('room_id', $room->id)
                ->where('report_type', 'averia')
                ->where('status', 'abierto')
                ->exists();

            if ($room->has_maintenance_alert || $hasOpenBreakage) {
                $errorMessage = 'No se puede marcar como limpia: existe una avería técnica pendiente de resolución por administración.';

                return;
            }

            if ($room->physical_status !== 'en_limpieza') {
                $errorMessage = 'Debes iniciar la limpieza antes de marcar la habitación como limpia.';

                return;
            }

            $room->update([
                'physical_status' => 'limpia',
                'estado_limpieza' => 'limpia',
                'estado_operativo' => 'disponible',
                'prioridad_limpieza' => 'normal',
                'priority' => 'normal',
                'cleaning_notes' => $validated['cleaning_notes'] ?? $room->cleaning_notes,
                'last_cleaned_at' => now(),
                'last_cleaned_by' => $user->id,
            ]);

            $auditLogger->record(
                $user,
                (int) $room->branch_id,
                'housekeeping.room_cleaned',
                'room',
                (int) $room->id,
                'Habitación #'.$room->number.' marcada como limpia y disponible desde App Housekeeping.',
            );
        });

        if ($errorMessage !== null) {
            return redirect()->route('hk.panel', ['tab' => 'cola'])->withErrors(['room' => $errorMessage]);
        }

        return redirect()->route('hk.panel', ['tab' => 'cola'])
            ->with('success', 'Habitación #'.$room->number.' marcada como limpia y disponible para recepción.');
    }

    public function reportBreakage(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'report_type' => ['nullable', 'in:averia,insumo'],
            'description' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $reportType = $validated['report_type'] ?? 'averia';
        $roomNumber = '';

        DB::transaction(function () use ($user, $validated, $reportType, $auditLogger, &$roomNumber): void {
            $room = Room::query()->lockForUpdate()->findOrFail((int) $validated['room_id']);
            Gate::authorize('report', $room);
            $roomNumber = $room->number;

            $report = HousekeepingReport::create([
                'room_id' => $room->id,
                'reported_by_user_id' => $user->id,
                'report_type' => $reportType,
                'description' => $validated['description'],
                'status' => 'abierto',
            ]);

            if ($reportType === 'averia') {
                $room->update([
                    'physical_status' => 'mantenimiento',
                    'estado_limpieza' => 'mantenimiento',
                    'estado_operativo' => 'mantenimiento',
                    'has_maintenance_alert' => true,
                    'maintenance_incident' => $report->description,
                ]);
            }

            $auditLogger->record(
                $user,
                (int) $room->branch_id,
                'housekeeping.reported',
                'housekeeping_report',
                (int) $report->id,
                'Reporte de '.$reportType.' para habitación #'.$room->number.' desde App Housekeeping.',
            );
        });

        $message = $reportType === 'averia'
            ? "Alerta máxima registrada en habitación #{$roomNumber}. Bloqueada en mantenimiento hasta resolución de administración."
            : "Reporte de insumos registrado para habitación #{$roomNumber}.";

        return redirect()->route('hk.panel', ['tab' => 'averia'])->with('success', $message);
    }
}
