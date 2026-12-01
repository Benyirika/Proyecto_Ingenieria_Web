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
    <link rel="manifest" href="{{ route('hk.manifest') }}">
    <link rel="icon" href="{{ asset('icons/luxstay.svg') }}" type="image/svg+xml">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>Acceso Housekeeping - LuxStay</title>
</head>
<body
    data-sw-url="{{ route('hk.sw') }}"
    data-sw-scope="/hk/"
    class="flex min-h-[100dvh] flex-col items-center justify-center bg-gradient-to-b from-[#0b192c] via-slate-900 to-slate-950 px-4 py-8 text-slate-900"
>
    <div class="w-full max-w-sm rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl">
        <div class="text-center">
            <img src="{{ asset('icons/icon-192.png') }}" alt="LuxStay Housekeeping" class="mx-auto h-16 w-16 rounded-2xl shadow-md">
            <span class="mt-3 inline-block rounded-full bg-blue-50 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-blue-800">
                App Móvil de Limpieza
            </span>
            <h1 class="mt-2 text-2xl font-black text-[#0b192c]">LuxStay Housekeeping</h1>
            <p class="mt-1 text-xs text-slate-500">Ingreso exclusivo para personal de limpieza por sucursal</p>
        </div>

        @if($errors->any())
            <div class="mt-5 rounded-2xl border border-red-200 bg-red-50 p-3.5 text-xs font-semibold text-red-800">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('hk.login.post') }}" method="POST" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Correo del trabajador</label>
                <input
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="email"
                    placeholder="limpieza@luxstay.pe"
                    class="min-h-12 w-full rounded-xl border border-slate-300 px-4 py-3 text-base focus:border-[#0b192c] focus:outline-none focus:ring-2 focus:ring-[#0b192c]/20"
                >
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Contraseña</label>
                <input
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••••••"
                    class="min-h-12 w-full rounded-xl border border-slate-300 px-4 py-3 text-base focus:border-[#0b192c] focus:outline-none focus:ring-2 focus:ring-[#0b192c]/20"
                >
            </div>

            <button
                type="submit"
                class="min-h-13 w-full rounded-xl bg-[#0b192c] px-4 py-3.5 text-base font-extrabold text-white shadow-lg transition hover:bg-slate-800 active:scale-[0.99]"
            >
                Ingresar a mi Turno →
            </button>
        </form>

        <div class="mt-5 border-t border-slate-100 pt-4">
            <button
                type="button"
                data-pwa-install-trigger
                class="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-xs font-extrabold text-blue-800 transition hover:bg-blue-100 active:scale-[0.99]"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
                </svg>
                <span>Instalar App LuxStay Housekeeping</span>
            </button>
        </div>
    </div>

    <!-- Modal de instrucciones PWA -->
    <div
        data-pwa-install-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="hk-login-pwa-title"
        class="fixed inset-0 z-50 hidden items-end justify-center bg-slate-950/70 p-4 backdrop-blur-[1px] sm:items-center"
    >
        <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl">
            <h2 id="hk-login-pwa-title" class="text-base font-extrabold text-slate-900">Instalar LuxStay Housekeeping</h2>
            <p class="mt-1 text-xs text-slate-500">Accede directamente a tu cola de limpieza desde la pantalla de inicio.</p>

            <div class="mt-4 space-y-3 text-xs text-slate-700">
                <div data-pwa-ios-guide class="rounded-xl border border-blue-200 bg-blue-50/70 p-3.5">
                    <p class="font-extrabold uppercase text-blue-900">iPhone / iPad (Safari)</p>
                    <p class="mt-1">Toca <strong>Compartir</strong> → <strong>Agregar a pantalla de inicio</strong> → <strong>Agregar</strong>.</p>
                </div>
                <div data-pwa-generic-guide class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                    <p class="font-extrabold uppercase text-slate-800">Android (Chrome / Edge)</p>
                    <p class="mt-1">Abre el menú (<strong>⋮</strong>) y selecciona <strong>Instalar aplicación</strong>.</p>
                </div>
            </div>

            <button
                type="button"
                data-pwa-modal-close
                class="mt-4 min-h-12 w-full rounded-xl bg-[#0b192c] px-4 py-3 text-sm font-bold text-white"
            >
                Entendido
            </button>
        </div>
    </div>
</body>
</html>
