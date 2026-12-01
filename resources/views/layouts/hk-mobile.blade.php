<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0b192c">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="LuxStay HK">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="{{ route('hk.manifest') }}">
    <link rel="icon" href="{{ asset('icons/luxstay.svg') }}" type="image/svg+xml">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>@yield('title', 'LuxStay Housekeeping')</title>
</head>
<body
    data-sw-url="{{ route('hk.sw') }}"
    data-sw-scope="/hk/"
    class="min-h-[100dvh] bg-slate-100 text-slate-900 overflow-x-clip"
>
    @php
        $hkUser = $user ?? auth()->user();
        $hkBranch = $branch ?? $hkUser?->branch;
        $currentTab = $activeTab ?? request('tab', 'cola');
        $queueBadge = $metrics['queue'] ?? 0;
        $alertsBadge = $metrics['open_alerts'] ?? 0;
    @endphp

    <div class="mx-auto flex min-h-[100dvh] w-full max-w-md flex-col bg-slate-100 shadow-xl">
        <!-- Cabecera fija compacta para celular -->
        <header class="sticky top-0 z-30 bg-[#0b192c] px-4 py-3 text-white shadow-md">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="inline-block h-2 w-2 shrink-0 rounded-full bg-emerald-400 animate-pulse" title="Sincronización automática cada 15s"></span>
                        <span class="truncate text-[11px] font-bold uppercase tracking-wider text-blue-300">
                            📍 {{ $hkBranch?->name ?? 'Sucursal' }}
                        </span>
                    </div>
                    <h1 class="mt-0.5 truncate text-base font-extrabold tracking-tight">
                        {{ $hkUser?->name ?? 'Personal Housekeeping' }}
                    </h1>
                </div>

                <div class="flex shrink-0 items-center gap-1.5">
                    <button
                        type="button"
                        data-pwa-install-trigger
                        class="inline-flex min-h-10 items-center gap-1 rounded-xl bg-blue-600 px-2.5 py-2 text-[11px] font-bold text-white shadow hover:bg-blue-500 active:scale-95 transition"
                    >
                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
                        </svg>
                        <span>Instalar</span>
                    </button>

                    <form method="POST" action="{{ route('hk.logout') }}">
                        @csrf
                        <button
                            type="submit"
                            aria-label="Cerrar sesión"
                            title="Cerrar sesión"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-800 text-slate-200 hover:bg-red-600 hover:text-white active:scale-95 transition"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <!-- Aviso de actualización cuando el trabajador tiene cambios sin guardar -->
        <div
            id="hk-update-banner"
            class="hidden border-b border-blue-200 bg-blue-50 px-4 py-2.5 text-xs font-bold text-blue-900"
        >
            <button type="button" onclick="window.location.reload()" class="flex w-full items-center justify-between gap-2 text-left">
                <span>🔔 Llegaron nuevas actualizaciones de habitaciones</span>
                <span class="shrink-0 rounded-lg bg-blue-700 px-2.5 py-1 text-[11px] text-white">Actualizar</span>
            </button>
        </div>

        <!-- Contenido móvil con margen inferior para el Bottom Bar -->
        <main class="min-w-0 flex-1 px-3.5 pt-4 pb-28">
            @if(session('success'))
                <div class="mb-4 rounded-2xl border border-emerald-300 bg-emerald-50 p-3.5 text-xs font-bold text-emerald-900 shadow-xs break-words">
                    ✅ {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-2xl border border-red-300 bg-red-50 p-3.5 text-xs text-red-900 shadow-xs">
                    <p class="font-extrabold">⚠️ Atención:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5 break-words">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Bottom Navigation Bar fija de 3 pestañas -->
    <nav
        aria-label="Navegación Housekeeping"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 shadow-[0_-4px_16px_rgba(15,23,42,0.08)] backdrop-blur pb-[env(safe-area-inset-bottom)]"
    >
        <div class="mx-auto grid max-w-md grid-cols-3">
            <a
                href="{{ route('hk.panel', ['tab' => 'cola']) }}"
                class="relative flex min-h-16 flex-col items-center justify-center gap-1 px-1 py-2 text-center transition {{ $currentTab === 'cola' ? 'text-blue-700 font-extrabold' : 'text-slate-500 font-semibold hover:text-slate-800' }}"
            >
                @if($currentTab === 'cola')
                    <span class="absolute inset-x-4 top-0 h-0.5 rounded-b-full bg-blue-700"></span>
                @endif
                <div class="relative">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    @if($queueBadge > 0)
                        <span class="absolute -top-1.5 -right-2.5 inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-black text-white">
                            {{ $queueBadge }}
                        </span>
                    @endif
                </div>
                <span class="text-[11px] leading-tight">Cola Limpieza</span>
            </a>

            <a
                href="{{ route('hk.panel', ['tab' => 'habitaciones']) }}"
                class="relative flex min-h-16 flex-col items-center justify-center gap-1 px-1 py-2 text-center transition {{ $currentTab === 'habitaciones' ? 'text-blue-700 font-extrabold' : 'text-slate-500 font-semibold hover:text-slate-800' }}"
            >
                @if($currentTab === 'habitaciones')
                    <span class="absolute inset-x-4 top-0 h-0.5 rounded-b-full bg-blue-700"></span>
                @endif
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                </svg>
                <span class="text-[11px] leading-tight">Habitaciones</span>
            </a>

            <a
                href="{{ route('hk.panel', ['tab' => 'averia']) }}"
                class="relative flex min-h-16 flex-col items-center justify-center gap-1 px-1 py-2 text-center transition {{ $currentTab === 'averia' ? 'text-red-700 font-extrabold' : 'text-slate-500 font-semibold hover:text-slate-800' }}"
            >
                @if($currentTab === 'averia')
                    <span class="absolute inset-x-4 top-0 h-0.5 rounded-b-full bg-red-600"></span>
                @endif
                <div class="relative">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                    @if($alertsBadge > 0)
                        <span class="absolute -top-1.5 -right-2.5 inline-flex min-w-5 items-center justify-center rounded-full bg-amber-600 px-1 text-[10px] font-black text-white">
                            {{ $alertsBadge }}
                        </span>
                    @endif
                </div>
                <span class="text-[11px] leading-tight">Reportar Avería</span>
            </a>
        </div>
    </nav>

    <!-- Modal de instrucciones PWA para LuxStay Housekeeping -->
    <div
        data-pwa-install-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="hk-pwa-modal-title"
        class="fixed inset-0 z-50 hidden items-end justify-center bg-slate-950/60 p-4 backdrop-blur-[1px] sm:items-center"
    >
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('icons/icon-192.png') }}" alt="LuxStay Housekeeping" class="h-11 w-11 shrink-0 rounded-xl shadow-sm">
                    <div>
                        <h3 id="hk-pwa-modal-title" class="text-base font-extrabold text-slate-900">Instalar LuxStay Housekeeping</h3>
                        <p class="text-xs text-slate-500">App móvil independiente para tu turno de limpieza</p>
                    </div>
                </div>
                <button
                    type="button"
                    data-pwa-modal-close
                    aria-label="Cerrar instrucciones"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="mt-4 space-y-3 text-xs text-slate-700">
                <div data-pwa-ios-guide class="rounded-xl border border-blue-200 bg-blue-50/70 p-3.5">
                    <p class="font-extrabold uppercase tracking-wide text-blue-900">iPhone / iPad (Safari)</p>
                    <ol class="mt-2 list-inside list-decimal space-y-1.5">
                        <li>Toca <strong>Compartir</strong> (cuadrado con flecha hacia arriba).</li>
                        <li>Elige <strong>Agregar a pantalla de inicio</strong>.</li>
                        <li>Pulsa <strong>Agregar</strong> para instalar LuxStay Housekeeping.</li>
                    </ol>
                </div>

                <div data-pwa-generic-guide class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                    <p class="font-extrabold uppercase tracking-wide text-slate-800">Android (Chrome / Edge)</p>
                    <p class="mt-1.5 text-slate-600">
                        Abre el menú (<strong>⋮</strong>) del navegador y toca <strong>Instalar aplicación</strong> o <strong>Agregar a la pantalla principal</strong>.
                    </p>
                </div>
            </div>

            <button
                type="button"
                data-pwa-modal-close
                class="mt-5 min-h-12 w-full rounded-xl bg-[#0b192c] px-4 py-3 text-sm font-bold text-white transition hover:bg-slate-800"
            >
                Entendido
            </button>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
