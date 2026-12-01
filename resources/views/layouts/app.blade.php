<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0b192c">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="LuxStay PMS">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/luxstay.svg') }}" type="image/svg+xml">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>@yield('title', 'LuxStay PMS')</title>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col lg:flex-row overflow-x-clip">

    <!-- Barra superior móvil (< lg) con acceso cómodo con una mano -->
    <div class="sticky top-0 z-30 flex items-center justify-between gap-2 bg-[#0b192c] px-3 py-2.5 text-white shadow-md lg:hidden">
        <div class="flex min-w-0 items-center gap-2.5">
            <button
                type="button"
                data-sidebar-open
                aria-controls="app-sidebar"
                aria-expanded="false"
                aria-label="Abrir menú de navegación"
                class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-800/90 text-white hover:bg-slate-700 active:scale-95 transition"
            >
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
            <div class="min-w-0">
                <p class="truncate text-sm font-bold tracking-tight">LuxStay PMS</p>
                <p class="truncate text-[11px] text-slate-300">
                    @if(auth()->user()->isAdmin())
                        Master Multi-Sede
                    @else
                        {{ auth()->user()->branch?->name ?? 'Sucursal' }}
                    @endif
                </p>
            </div>
        </div>

        <button
            type="button"
            data-pwa-install-trigger
            class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-xl bg-blue-600 px-3 py-2 text-xs font-bold text-white shadow hover:bg-blue-500 active:scale-95 transition"
        >
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
            </svg>
            <span>Instalar App</span>
        </button>
    </div>

    <!-- Fondo oscuro del drawer en móvil -->
    <div
        data-sidebar-backdrop
        class="fixed inset-0 z-40 hidden bg-slate-950/60 backdrop-blur-[1px] lg:hidden"
        aria-hidden="true"
    ></div>

    <!-- Sidebar Unificado LuxStay PMS (Drawer deslizable en < lg; sticky independiente del scroll en lg+) -->
    <aside
        id="app-sidebar"
        data-sidebar-drawer
        class="fixed inset-y-0 left-0 z-50 flex h-[100dvh] w-72 max-w-[85vw] -translate-x-full flex-col justify-between overflow-y-auto bg-[#0b192c] text-white shadow-xl transition-transform duration-200 ease-out shrink-0 lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:w-64 lg:translate-x-0"
    >
        <div>
            <div class="flex items-center justify-between gap-3 border-b border-slate-800 p-4 lg:p-5">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="shrink-0 rounded-lg bg-blue-600 p-2 text-lg font-bold">🏢</div>
                    <div class="min-w-0">
                        <h1 class="truncate text-base font-bold tracking-tight">LuxStay PMS</h1>
                        <p class="truncate text-xs text-slate-400">
                            @if(auth()->user()->isAdmin())
                                👑 Master Multi-Sede
                            @else
                                📍 Sede: {{ auth()->user()->branch?->name }}
                            @endif
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    data-sidebar-close
                    aria-label="Cerrar menú de navegación"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-800/80 text-slate-200 hover:bg-slate-700 active:scale-95 transition lg:hidden"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="space-y-1.5 p-3.5" aria-label="Menú principal">
                @if(in_array(auth()->user()->role, ['admin', 'recepcion']))
                    <a href="{{ route('dashboard', ['branch_id' => request('branch_id')]) }}"
                       data-sidebar-link
                       class="flex min-h-12 items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-medium transition lg:min-h-0 lg:rounded-lg lg:py-2.5 {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>📊</span>
                        <span class="truncate">Recepción y Reservas</span>
                    </a>
                    <a href="{{ route('reservations.create', ['branch_id' => request('branch_id')]) }}"
                       data-sidebar-link
                       class="flex min-h-12 items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-medium transition lg:min-h-0 lg:rounded-lg lg:py-2.5 {{ request()->routeIs('reservations.create') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>🛎️</span>
                        <span class="truncate">Nuevo Check-in</span>
                    </a>
                @endif
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.index') }}"
                       data-sidebar-link
                       class="flex min-h-12 items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-medium transition lg:min-h-0 lg:rounded-lg lg:py-2.5 {{ request()->routeIs('admin.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>⚙️</span>
                        <span class="truncate">Administración</span>
                    </a>
                @endif

                <a href="{{ route('housekeeping.index', ['branch_id' => request('branch_id')]) }}"
                   data-sidebar-link
                   class="flex min-h-12 items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-medium transition lg:min-h-0 lg:rounded-lg lg:py-2.5 {{ request()->routeIs('housekeeping.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>🧹</span>
                    <span class="truncate">Centro Housekeeping</span>
                </a>
            </nav>
        </div>

        <div class="space-y-3 border-t border-slate-800 bg-[#07111e] p-3.5 pb-[max(1rem,env(safe-area-inset-bottom))]">
            <button
                type="button"
                data-pwa-install-trigger
                class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-blue-400/40 bg-blue-600/20 px-3 py-2.5 text-xs font-bold text-blue-200 transition hover:bg-blue-600 hover:text-white active:scale-[0.99] lg:min-h-0 lg:rounded-lg lg:py-2"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
                </svg>
                <span>Instalar App</span>
            </button>

            <div class="min-w-0">
                <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                <span class="mt-1 inline-block rounded border border-blue-400/30 bg-blue-500/20 px-2 py-0.5 text-[11px] font-bold uppercase text-blue-300">
                    Rol: {{ auth()->user()->role }}
                </span>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button
                    type="submit"
                    class="min-h-11 w-full rounded-xl bg-red-600/90 px-3 py-2.5 text-xs font-semibold text-white transition hover:bg-red-600 active:scale-[0.99] lg:min-h-0 lg:rounded-lg lg:py-2"
                >
                    Cerrar Sesión Segura
                </button>
            </form>
        </div>
    </aside>

    <!-- Contenido Principal -->
    <div class="flex min-w-0 flex-1 flex-col">
        <!-- Topbar: Selector de los 3 locales EXCLUSIVO para el Master Admin -->
        <header class="flex flex-col items-start justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3.5 sm:flex-row sm:items-center sm:px-6 lg:px-8 lg:py-4">
            <div class="min-w-0">
                <h2 class="truncate text-lg font-bold text-slate-900 sm:text-xl">@yield('title', 'Panel Operativo')</h2>
                <p class="text-xs text-slate-500">@yield('subtitle', 'Datos sincronizados en tiempo real con MySQL')</p>
            </div>

            @if(auth()->user()->isAdmin())
                <div class="flex w-full max-w-full flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-100 p-1.5 sm:w-auto">
                    <span class="px-2 text-xs font-bold text-slate-600">Vista Master (3 Locales):</span>
                    <a href="{{ request()->fullUrlWithQuery(['branch_id' => null]) }}"
                       class="whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ !request('branch_id') ? 'bg-[#0b192c] text-white shadow' : 'text-slate-600 hover:bg-white' }}">
                        🌐 Consolidado (3 Sedes)
                    </a>
                    @foreach($branches ?? collect() as $b)
                        <a href="{{ request()->fullUrlWithQuery(['branch_id' => $b->id]) }}"
                           class="whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ request('branch_id') == $b->id ? 'bg-[#0b192c] text-white shadow' : 'text-slate-600 hover:bg-white' }}">
                            🏨 {{ $b->name }}
                        </a>
                    @endforeach
                </div>
            @else
                <div class="max-w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-700">
                    🏨 Sucursal Asignada: <span class="font-bold text-blue-700">{{ auth()->user()->branch?->name }}</span>
                </div>
            @endif
        </header>

        <main class="min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
            @if(session('success'))
                <div class="mb-5 flex items-center justify-between rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm">
                    <span class="break-words">✅ {{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-800 shadow-sm">
                    <p class="mb-1 font-bold">⚠️ Se detectaron errores de validación en el servidor:</p>
                    <ul class="list-inside list-disc space-y-0.5 break-words">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Modal de instrucciones de instalación PWA (iOS Safari / navegadores sin prompt automático) -->
    <div
        data-pwa-install-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="pwa-install-modal-title"
        class="fixed inset-0 z-50 hidden items-end justify-center bg-slate-950/60 p-4 backdrop-blur-[1px] sm:items-center"
    >
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('icons/icon-192.png') }}" alt="LuxStay PMS" class="h-11 w-11 shrink-0 rounded-xl shadow-sm">
                    <div>
                        <h3 id="pwa-install-modal-title" class="text-base font-extrabold text-slate-900">Instalar LuxStay PMS</h3>
                        <p class="text-xs text-slate-500">Acceso directo en pantalla de inicio como app nativa</p>
                    </div>
                </div>
                <button
                    type="button"
                    data-pwa-modal-close
                    aria-label="Cerrar instrucciones de instalación"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="mt-4 space-y-3 text-sm text-slate-700">
                <div data-pwa-ios-guide class="rounded-xl border border-blue-200 bg-blue-50/70 p-3.5">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-blue-900">iPhone / iPad (Safari)</p>
                    <ol class="mt-2 list-inside list-decimal space-y-1.5 text-xs text-slate-700">
                        <li>Toca el botón <strong>Compartir</strong> (cuadrado con flecha hacia arriba) en la barra de Safari.</li>
                        <li>Desplázate y selecciona <strong>Agregar a pantalla de inicio</strong>.</li>
                        <li>Pulsa <strong>Agregar</strong> para crear el acceso directo de LuxStay PMS.</li>
                    </ol>
                </div>

                <div data-pwa-generic-guide class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-slate-800">Android (Chrome / Edge) o Escritorio</p>
                    <p class="mt-1.5 text-xs text-slate-600">
                        Abre el menú del navegador (<strong>⋮</strong>) y elige <strong>Instalar aplicación</strong> o <strong>Agregar a la pantalla principal</strong>. En escritorio, usa el ícono de instalación en la barra de direcciones.
                    </p>
                </div>
            </div>

            <button
                type="button"
                data-pwa-modal-close
                class="mt-5 min-h-12 w-full rounded-xl bg-[#0b192c] px-4 py-3 text-sm font-bold text-white transition hover:bg-slate-800 active:scale-[0.99]"
            >
                Entendido
            </button>
        </div>
    </div>
</body>
</html>
