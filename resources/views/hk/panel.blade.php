@extends('layouts.hk-mobile')

@section('title', 'LuxStay Housekeeping · ' . ($branch?->name ?? 'Sucursal'))

@section('content')
    @if($activeTab === 'cola')
        <!-- Resumen compacto de la cola -->
        <section class="mb-4 grid grid-cols-2 gap-2.5">
            <div class="rounded-2xl border border-red-200 bg-red-50 p-3.5 shadow-xs">
                <p class="text-[11px] font-extrabold uppercase text-red-700">Sucias</p>
                <p class="mt-0.5 text-2xl font-black text-red-800">{{ $metrics['dirty'] }}</p>
            </div>
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-3.5 shadow-xs">
                <p class="text-[11px] font-extrabold uppercase text-amber-700">En limpieza</p>
                <p class="mt-0.5 text-2xl font-black text-amber-800">{{ $metrics['in_progress'] }}</p>
            </div>
        </section>

        <section class="space-y-3.5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-700">Cola de Limpieza</h2>
                <span class="text-[11px] font-semibold text-slate-500">Prioridad alta primero</span>
            </div>

            @forelse($queueRooms as $room)
                @php
                    $isDirty = $room->physical_status === 'sucia';
                    $isCleaning = $room->physical_status === 'en_limpieza';
                    $priority = $room->prioridad_limpieza ?? $room->priority ?? 'normal';
                    $isUrgent = in_array($priority, ['urgente', 'alta'], true);
                @endphp
                <article class="rounded-2xl border-2 bg-white p-4 shadow-sm {{ $isCleaning ? 'border-amber-400' : ($isUrgent ? 'border-red-400' : 'border-orange-200') }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-2xl font-black text-slate-900">#{{ $room->number }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-black uppercase {{ $isCleaning ? 'bg-amber-100 text-amber-900' : 'bg-red-100 text-red-900' }}">
                                    {{ str_replace('_', ' ', $room->physical_status) }}
                                </span>
                                @if($isUrgent)
                                    <span class="rounded-full bg-red-600 px-2.5 py-0.5 text-[10px] font-black uppercase text-white">
                                        🔥 {{ $priority }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 truncate text-xs font-semibold text-slate-600">
                                {{ $room->category?->name }} · Piso {{ $room->floor }}
                            </p>
                        </div>

                        <a
                            href="{{ route('hk.panel', ['tab' => 'averia', 'room_id' => $room->id]) }}"
                            class="inline-flex min-h-10 shrink-0 items-center rounded-xl border border-red-200 bg-red-50 px-2.5 py-1.5 text-[11px] font-extrabold text-red-700 hover:bg-red-100 active:scale-95 transition"
                        >
                            ⚠️ Avería
                        </a>
                    </div>

                    @if($room->cleaning_notes)
                        <p class="mt-3 break-words rounded-xl bg-slate-50 p-3 text-xs leading-relaxed text-slate-700 border border-slate-200/80">
                            {{ $room->cleaning_notes }}
                        </p>
                    @endif

                    @if($isDirty)
                        <form method="POST" action="{{ route('hk.rooms.start', $room) }}" class="mt-3.5 space-y-2.5">
                            @csrf
                            @method('PATCH')
                            <input
                                type="text"
                                name="cleaning_notes"
                                maxlength="500"
                                value="{{ old('cleaning_notes', $room->cleaning_notes) }}"
                                placeholder="Nota rápida (opcional)"
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base"
                            >
                            <button
                                type="submit"
                                class="min-h-13 w-full rounded-xl bg-blue-700 px-4 py-3.5 text-base font-extrabold text-white shadow transition hover:bg-blue-800 active:scale-[0.98]"
                            >
                                ▶ Iniciar Limpieza
                            </button>
                        </form>
                    @elseif($isCleaning)
                        <form method="POST" action="{{ route('hk.rooms.clean', $room) }}" class="mt-3.5 space-y-2.5">
                            @csrf
                            @method('PATCH')
                            <input
                                type="text"
                                name="cleaning_notes"
                                maxlength="500"
                                value="{{ old('cleaning_notes', $room->cleaning_notes) }}"
                                placeholder="Observación al finalizar (opcional)"
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base"
                            >
                            <button
                                type="submit"
                                class="min-h-13 w-full rounded-xl bg-emerald-700 px-4 py-3.5 text-base font-extrabold text-white shadow transition hover:bg-emerald-800 active:scale-[0.98]"
                            >
                                ✅ Marcar como Limpia
                            </button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-3xl border border-emerald-200 bg-white p-8 text-center shadow-xs">
                    <p class="text-3xl">✨</p>
                    <h3 class="mt-2 text-base font-extrabold text-slate-900">Cola de limpieza al día</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        No hay habitaciones pendientes en {{ $branch?->name }}. Cuando Recepción haga un check-out aparecerá aquí automáticamente.
                    </p>
                </div>
            @endforelse
        </section>

    @elseif($activeTab === 'habitaciones')
        <!-- Filtros rápidos por estado -->
        <section class="mb-4">
            <h2 class="mb-2.5 text-sm font-extrabold uppercase tracking-wide text-slate-700">Todas las Habitaciones</h2>
            <div class="flex flex-wrap gap-1.5">
                @php
                    $filters = [
                        null => ['Todas', $metrics['dirty'] + $metrics['in_progress'] + $metrics['clean'] + $metrics['maintenance']],
                        'sucia' => ['Sucias', $metrics['dirty']],
                        'en_limpieza' => ['En limpieza', $metrics['in_progress']],
                        'limpia' => ['Limpias', $metrics['clean']],
                        'mantenimiento' => ['Mantenimiento', $metrics['maintenance']],
                    ];
                @endphp
                @foreach($filters as $statusKey => [$label, $count])
                    @php $isActive = $filterStatus === $statusKey; @endphp
                    <a
                        href="{{ route('hk.panel', array_filter(['tab' => 'habitaciones', 'filter_status' => $statusKey])) }}"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition {{ $isActive ? 'bg-[#0b192c] text-white shadow' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}"
                    >
                        <span>{{ $label }}</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="space-y-5">
            @forelse($roomsByFloor as $floor => $floorRooms)
                <div>
                    <h3 class="mb-2 text-xs font-black uppercase tracking-wider text-slate-500">Piso {{ $floor }}</h3>
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach($floorRooms as $room)
                            @php
                                $badgeClass = match ($room->physical_status) {
                                    'limpia' => 'border-emerald-200 bg-emerald-50/70',
                                    'en_limpieza' => 'border-amber-300 bg-amber-50/80',
                                    'mantenimiento' => 'border-red-300 bg-red-50/80',
                                    default => 'border-orange-300 bg-orange-50/80',
                                };
                            @endphp
                            <article class="flex min-w-0 flex-col justify-between rounded-2xl border p-3 shadow-xs {{ $badgeClass }}">
                                <div>
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-lg font-black text-slate-900">#{{ $room->number }}</span>
                                        <span class="rounded-full bg-white px-2 py-0.5 text-[9px] font-black uppercase text-slate-700">
                                            {{ str_replace('_', ' ', $room->physical_status) }}
                                        </span>
                                    </div>
                                    <p class="mt-1 truncate text-[11px] font-semibold text-slate-600">{{ $room->category?->name }}</p>
                                    @if($room->has_maintenance_alert)
                                        <p class="mt-1.5 line-clamp-2 text-[10px] font-bold text-red-800">
                                            🚨 {{ $room->maintenance_incident ?: 'Avería pendiente' }}
                                        </p>
                                    @endif
                                </div>

                                <div class="mt-3 space-y-1.5">
                                    @if($room->physical_status === 'sucia')
                                        <form method="POST" action="{{ route('hk.rooms.start', $room) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="min-h-10 w-full rounded-xl bg-blue-700 px-2 py-2 text-[11px] font-extrabold text-white active:scale-95 transition">
                                                Iniciar
                                            </button>
                                        </form>
                                    @elseif($room->physical_status === 'en_limpieza')
                                        <form method="POST" action="{{ route('hk.rooms.clean', $room) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="min-h-10 w-full rounded-xl bg-emerald-700 px-2 py-2 text-[11px] font-extrabold text-white active:scale-95 transition">
                                                Marcar Limpia
                                            </button>
                                        </form>
                                    @endif
                                    <a
                                        href="{{ route('hk.panel', ['tab' => 'averia', 'room_id' => $room->id]) }}"
                                        class="flex min-h-9 w-full items-center justify-center rounded-xl border border-slate-300/80 bg-white/90 px-2 py-1.5 text-[10px] font-bold text-slate-700"
                                    >
                                        Reportar avería
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center text-xs font-semibold text-slate-500">
                    No hay habitaciones en este filtro.
                </div>
            @endforelse
        </section>

    @else
        <!-- Tab 3: Reportar Avería / Alerta Máxima -->
        <section class="rounded-2xl border border-red-200 bg-white p-4 shadow-sm">
            <div class="mb-4">
                <span class="inline-block rounded-full bg-red-100 px-2.5 py-1 text-[10px] font-black uppercase text-red-800">
                    Alerta Máxima · Bloqueo Técnico
                </span>
                <h2 class="mt-1.5 text-lg font-black text-slate-900">Reportar Avería o Incidencia</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Al reportar una avería técnica, la habitación pasa inmediatamente a <strong>mantenimiento</strong> y queda bloqueada para recepción hasta que Administración la resuelva.
                </p>
            </div>

            <form method="POST" action="{{ route('hk.reports.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Habitación ({{ $branch?->name }})</label>
                    <select
                        name="room_id"
                        required
                        class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-base"
                    >
                        <option value="">Selecciona una habitación</option>
                        @foreach($branchRoomsForReport as $r)
                            <option value="{{ $r->id }}" @selected((int) old('room_id', $preselectedRoomId) === (int) $r->id)>
                                #{{ $r->number }} · Piso {{ $r->floor }} ({{ str_replace('_', ' ', $r->physical_status) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Tipo de incidencia</label>
                    <select
                        name="report_type"
                        class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-base"
                    >
                        <option value="averia" @selected(old('report_type', 'averia') === 'averia')>🚨 Avería técnica (Alerta Máxima · Bloquea habitación)</option>
                        <option value="insumo" @selected(old('report_type') === 'insumo')>🧴 Falta de insumos / reposición</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Descripción detallada</label>
                    <textarea
                        name="description"
                        rows="3"
                        required
                        minlength="3"
                        maxlength="500"
                        placeholder="Ej: Fuga de agua en ducha, aire acondicionado sin encender, cerradura dañada..."
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-base"
                    >{{ old('description') }}</textarea>
                </div>

                <button
                    type="submit"
                    class="min-h-13 w-full rounded-xl bg-red-600 px-4 py-3.5 text-base font-extrabold text-white shadow-md transition hover:bg-red-700 active:scale-[0.98]"
                >
                    🚨 Reportar Avería / Alerta Máxima
                </button>
            </form>
        </section>

        <!-- Reportes abiertos de la sucursal (solo lectura para averías técnicas) -->
        <section class="mt-5 space-y-2.5">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-600">
                Incidencias abiertas en {{ $branch?->name }} ({{ $openReports->count() }})
            </h3>

            @forelse($openReports as $report)
                <article class="rounded-2xl border {{ $report->report_type === 'averia' ? 'border-red-200 bg-red-50/50' : 'border-slate-200 bg-white' }} p-3.5 shadow-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-black text-slate-900">Hab. #{{ $report->room?->number }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-black uppercase {{ $report->report_type === 'averia' ? 'bg-red-600 text-white' : 'bg-amber-100 text-amber-900' }}">
                            {{ $report->report_type }} · {{ $report->status }}
                        </span>
                    </div>
                    <p class="mt-1.5 break-words text-xs text-slate-700">{{ $report->description }}</p>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-500">
                        <span>Reportado por: {{ $report->reporter?->name ?? 'Personal' }}</span>
                        <span>{{ $report->created_at?->format('d/m H:i') }}</span>
                    </div>
                    @if($report->report_type === 'averia')
                        <p class="mt-2 rounded-lg bg-white/90 px-2.5 py-1.5 text-[10px] font-bold text-red-800 border border-red-200">
                            🔒 Solo Administración puede cerrar averías técnicas críticas.
                        </p>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-5 text-center text-xs text-slate-500">
                    No hay incidencias abiertas en tu sucursal.
                </div>
            @endforelse
        </section>
    @endif
@endsection

@push('scripts')
<script>
    (() => {
        let hasUnsavedChanges = false;
        let lastSnapshot = null;
        const feedUrl = @json(route('hk.panel.feed'));
        const updateBanner = document.getElementById('hk-update-banner');

        document.querySelectorAll('form').forEach((form) => {
            form.addEventListener('input', () => {
                hasUnsavedChanges = true;
            });
            form.addEventListener('change', () => {
                hasUnsavedChanges = true;
            });
            form.addEventListener('submit', () => {
                hasUnsavedChanges = false;
            });
        });

        const checkFeed = async () => {
            if (document.visibilityState !== 'visible') {
                return;
            }

            try {
                const response = await fetch(feedUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    return;
                }

                const data = await response.json();
                const snapshot = JSON.stringify([data.dirty, data.in_progress, data.clean, data.maintenance, data.updated_at]);

                if (lastSnapshot === null) {
                    lastSnapshot = snapshot;
                    return;
                }

                if (snapshot !== lastSnapshot) {
                    if (!hasUnsavedChanges) {
                        window.location.reload();
                    } else if (updateBanner) {
                        updateBanner.classList.remove('hidden');
                    }
                }
            } catch (error) {
                console.debug('HK polling skipped:', error);
            }
        };

        checkFeed();
        setInterval(checkFeed, 15000);
    })();
</script>
@endpush
