<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            $user?->loadMissing('role');

            return redirect()->route($user?->isSuperAdmin() ? 'superadmin.index' : 'dashboard');
        }

        return view('login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'password.required' => 'Ingresa tu contraseña.',
        ]);

        $user = User::with(['role', 'sucursal'])->where('email', $credentials['email'])->first();

        if ($user && ! $user->isActive()) {
            return back()->withInput($request->only('email', 'remember'))->withErrors([
                'email' => 'Tu cuenta está desactivada. Contacta a Dirección General.',
            ]);
        }

        if ($user && ! $user->isSuperAdmin() && (! $user->sucursal || ! $user->sucursal->isActiva())) {
            return back()->withInput($request->only('email', 'remember'))->withErrors([
                'email' => 'La sucursal asignada está inactiva. Contacta al Super Administrador.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email', 'remember'))->withErrors([
                'email' => 'Las credenciales no coinciden con nuestros registros.',
            ]);
        }

        $request->session()->regenerate();

        $authenticated = Auth::user();
        if ($authenticated) {
            $authenticated->loadMissing('role');
            $authenticated->forceFill(['last_login_at' => now()])->save();

            if ($authenticated->isSuperAdmin()) {
                return redirect()->route('superadmin.index');
            }
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Has cerrado sesión correctamente.');
    }
}
