<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HkAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->isHousekeeping()) {
                return redirect()->route('hk.panel');
            }

            return redirect()->route('dashboard');
        }

        return view('hk.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt([...$credentials, 'is_active' => true])) {
            $user = Auth::user()->load('branch');

            if (! $user->isHousekeeping()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Acceso exclusivo para personal de Housekeeping (limpieza). Utiliza el portal principal para otros roles.',
                ])->onlyInput('email');
            }

            if (! $user->branch_id || ! $user->branch?->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Tu cuenta no tiene una sucursal activa asignada.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();

            return redirect()->route('hk.panel');
        }

        return back()->withErrors([
            'email' => 'Credenciales inválidas o cuenta inactiva.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('hk.login');
    }
}
