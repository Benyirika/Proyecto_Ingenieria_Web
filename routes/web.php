<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HkAuthController;
use App\Http\Controllers\HkPanelController;
use App\Http\Controllers\HousekeepingController;
use App\Http\Controllers\HousekeepingReportController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReservationWorkflowController;
use App\Http\Middleware\HousekeepingOnlyMiddleware;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicBookingController::class, 'index'])->name('home');
Route::post('/pre-reservations', [PublicBookingController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('pre-reservations.store');
Route::get('/pre-reservations/{reference}/confirmation', [PublicBookingController::class, 'confirmation'])
    ->where('reference', '[A-Za-z0-9-]+')
    ->name('pre-reservations.confirmation');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
Route::get('/register', fn () => redirect()->route('login'))->name('register');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| App Móvil Independiente de Housekeeping (/hk)
|--------------------------------------------------------------------------
*/
Route::prefix('hk')->name('hk.')->group(function (): void {
    Route::get('/', fn () => auth()->check() && auth()->user()->isHousekeeping()
        ? redirect()->route('hk.panel')
        : redirect()->route('hk.login'))->name('index');

    Route::get('/manifest.webmanifest', function (): Response {
        $manifest = [
            'id' => '/hk/',
            'name' => 'LuxStay Housekeeping',
            'short_name' => 'LuxStay HK',
            'description' => 'Aplicación móvil operativa exclusiva para el personal de limpieza de LuxStay',
            'lang' => 'es',
            'start_url' => '/hk/login',
            'scope' => '/hk/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => '#0b192c',
            'theme_color' => '#0b192c',
            'icons' => [
                [
                    'src' => '/icons/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/icons/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/icons/icon-512-maskable.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
                [
                    'src' => '/icons/luxstay.svg',
                    'sizes' => 'any',
                    'type' => 'image/svg+xml',
                    'purpose' => 'any',
                ],
            ],
        ];

        return response(json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))
            ->header('Content-Type', 'application/manifest+json; charset=utf-8')
            ->header('Cache-Control', 'public, max-age=3600');
    })->name('manifest');

    Route::get('/sw.js', function (): Response {
        $script = <<<'JS'
const CACHE_NAME = 'luxstay-hk-static-v1';
const OFFLINE_URL = '/offline.html';
const PRECACHE_URLS = [
    OFFLINE_URL,
    '/hk/manifest.webmanifest',
    '/icons/luxstay.svg',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS)),
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => Promise.all(
            cacheNames
                .filter((cacheName) => cacheName.startsWith('luxstay-hk-static-') && cacheName !== CACHE_NAME)
                .map((cacheName) => caches.delete(cacheName)),
        )),
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL)),
        );
        return;
    }

    const isStaticAsset = url.pathname.startsWith('/build/assets/')
        || url.pathname.startsWith('/icons/')
        || url.pathname === '/hk/manifest.webmanifest';

    if (!isStaticAsset) {
        return;
    }

    event.respondWith(
        caches.match(request).then((cachedResponse) => {
            if (cachedResponse) {
                return cachedResponse;
            }

            return fetch(request).then((response) => {
                if (response.ok && response.type === 'basic') {
                    return caches.open(CACHE_NAME)
                        .then((cache) => cache.put(request, response.clone()))
                        .then(() => response);
                }

                return response;
            });
        }),
    );
});
JS;

        return response($script)
            ->header('Content-Type', 'application/javascript; charset=utf-8')
            ->header('Service-Worker-Allowed', '/hk/')
            ->header('Cache-Control', 'no-cache');
    })->name('sw');

    Route::get('/login', [HkAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [HkAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
    Route::post('/logout', [HkAuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware([HousekeepingOnlyMiddleware::class])->group(function (): void {
        Route::get('/panel', [HkPanelController::class, 'index'])->name('panel');
        Route::get('/panel/feed', [HkPanelController::class, 'feed'])->name('panel.feed');
        Route::patch('/rooms/{room}/start', [HkPanelController::class, 'startCleaning'])->name('rooms.start');
        Route::patch('/rooms/{room}/clean', [HkPanelController::class, 'markClean'])->name('rooms.clean');
        Route::post('/reports', [HkPanelController::class, 'reportBreakage'])->name('reports.store');
    });
});

Route::middleware(['auth'])->group(function (): void {
    Route::middleware([RoleMiddleware::class.':admin,recepcion'])->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/reservations/create', [ReservationController::class, 'create'])->name('reservations.create');
        Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');

        Route::post('/reservations/{reservation}/confirm', [ReservationWorkflowController::class, 'confirm'])
            ->name('reservations.confirm');
        Route::post('/reservations/{reservation}/check-in', [ReservationWorkflowController::class, 'checkIn'])
            ->name('reservations.check-in');
        Route::post('/reservations/{reservation}/check-out', [ReservationWorkflowController::class, 'checkOut'])
            ->name('reservations.check-out');
        Route::post('/reservations/{reservation}/checkout', [ReservationWorkflowController::class, 'checkOut'])
            ->name('reservations.checkout');
        Route::post('/reservations/{reservation}/cancel', [ReservationWorkflowController::class, 'cancel'])
            ->name('reservations.cancel');
        Route::post('/reservations/{reservation}/no-show', [ReservationWorkflowController::class, 'noShow'])
            ->name('reservations.no-show');
        Route::post('/reservations/{reservation}/relocate', [ReservationWorkflowController::class, 'relocate'])
            ->name('reservations.relocate');

        Route::post('/reservations/{reservation}/payments', [PaymentController::class, 'store'])
            ->name('payments.store');
        Route::patch('/payments/{payment}', [PaymentController::class, 'updateStatus'])
            ->name('payments.update');
    });

    Route::middleware([RoleMiddleware::class.':admin'])->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/branches', [AdminController::class, 'storeBranch'])->name('branches.store');
        Route::patch('/branches/{branch}', [AdminController::class, 'updateBranch'])->name('branches.update');
        Route::patch('/branches/{branch}/rates/{category}', [AdminController::class, 'updateRoomRate'])
            ->name('branches.rates.update');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::post('/exchange-rates', [AdminController::class, 'storeExchangeRate'])->name('exchange-rates.store');
    });

    Route::middleware([RoleMiddleware::class.':admin,limpieza,recepcion'])->group(function (): void {
        Route::get('/housekeeping', [HousekeepingController::class, 'index'])->name('housekeeping.index');
        Route::patch('/housekeeping/rooms/{room}', [HousekeepingController::class, 'updateStatus'])->name('housekeeping.update');
        Route::post('/housekeeping/rooms/{room}/reports', [HousekeepingReportController::class, 'store'])
            ->name('housekeeping.reports.store');
        Route::post('/housekeeping/reports/{report}/resolve', [HousekeepingReportController::class, 'resolve'])
            ->name('housekeeping.reports.resolve');
    });
});
