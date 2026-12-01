<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePreReservationRequest;
use App\Models\Branch;
use App\Models\ExtraService;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function create(Request $request, BookingService $bookings): View
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('create', Reservation::class);

        $branches = $user->isAdmin()
            ? Branch::query()->where('is_active', true)->orderBy('name')->get()
            : collect([$user->branch]);
        $selectedBranchId = $user->isAdmin()
            ? (int) request('branch_id', $branches->first()?->id)
            : (int) $user->branch_id;
        $dates = $request->validate([
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'check_in' => ['nullable', 'date', 'after_or_equal:today'],
            'check_out' => ['nullable', 'date', 'after:check_in'],
        ]);
        if ($user->isAdmin() && $selectedBranchId > 0) {
            $selectedBranchId = (int) Branch::query()->where('is_active', true)->findOrFail($selectedBranchId)->id;
        }
        $checkIn = $dates['check_in'] ?? today()->toDateString();
        $checkOut = $dates['check_out'] ?? today()->addDay()->toDateString();
        $inventory = $selectedBranchId
            ? $bookings->availableInventory($selectedBranchId, $checkIn, $checkOut)
            : collect();

        // Selector de habitaciones disponibles para check-in o nuevas reservas:
        // Se filtra estrictamente: estado_operativo = 'disponible' AND estado_limpieza = 'limpia'
        $availableRooms = Room::query()
            ->with(['branch', 'category'])
            ->where('estado_operativo', 'disponible')
            ->where('estado_limpieza', 'limpia')
            ->when($selectedBranchId, fn ($query) => $query->where('branch_id', $selectedBranchId))
            ->orderBy('number')
            ->get();

        return view('reservations.create', [
            'branches' => $branches,
            'selectedBranchId' => $selectedBranchId,
            'inventory' => $inventory,
            'availableRooms' => $availableRooms,
            'extraServices' => ExtraService::query()->where('is_active', true)->orderBy('name')->get(),
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'formAction' => route('reservations.store'),
            'isPublic' => false,
        ]);
    }

    public function store(StorePreReservationRequest $request, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('create', Reservation::class);

        $reservation = $bookings->createReservation($request->validated(), $request->user(), 'confirmada');

        return redirect()->route('dashboard', ['branch_id' => $reservation->branch_id])
            ->with('success', 'Reserva '.$reservation->public_reference.' confirmada. Registre el pago y realice el check-in al llegar el huésped.');
    }

    public function checkOut(Reservation $reservation, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $updated = $bookings->checkOut($reservation, request()->user());

        // Regla de Housekeeping: cuando se ejecuta el check-out de una reserva/estancia,
        // la habitación física asociada debe actualizarse a estado_limpieza = 'sucia' (y prioridad_limpieza = 'alta' o 'normal'),
        // evitando que quede lista para usarse inmediatamente.
        $checkoutStays = $updated->roomStays()
            ->where(function ($query) use ($updated): void {
                $query->where('ended_at', $updated->checked_out_at)
                    ->orWhereNull('ended_at');
            })
            ->where(function ($query): void {
                $query->whereNull('reason')
                    ->orWhere('reason', 'not like', 'Reubicación%');
            })
            ->get();

        foreach ($checkoutStays as $stay) {
            $stay->room?->update([
                'estado_limpieza' => 'sucia',
                'prioridad_limpieza' => 'alta',
                'physical_status' => 'sucia',
                'priority' => 'alta',
                'estado_operativo' => 'disponible',
                'cleaning_notes' => 'Check-out completado. Requiere limpieza.',
            ]);
        }

        return redirect()->route('dashboard', ['branch_id' => $reservation->branch_id])
            ->with('success', 'Check-out completado; habitaciones enviadas a limpieza.');
    }

    public function availableRooms(Request $request)
    {
        return Room::query()
            ->where('estado_operativo', 'disponible')
            ->where('estado_limpieza', 'limpia')
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->branch_id))
            ->get();
    }
}
