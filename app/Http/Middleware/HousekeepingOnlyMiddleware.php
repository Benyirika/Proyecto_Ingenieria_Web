<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HousekeepingOnlyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('hk.login');
        }

        if (! $user->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('hk.login')->withErrors([
                'email' => 'La cuenta está inactiva. Contacta a administración.',
            ]);
        }

        if (! $user->isHousekeeping()) {
            abort(403, 'Esta aplicación móvil es exclusiva para personal de limpieza.');
        }

        $user->loadMissing('branch');

        if ($user->branch_id === null || ! $user->branch?->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('hk.login')->withErrors([
                'email' => 'Tu cuenta no tiene una sucursal activa asignada.',
            ]);
        }

        return $next($request);
    }
}
