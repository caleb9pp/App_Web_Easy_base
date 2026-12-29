<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isActive()) {
            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Tu cuenta está inactiva o tu sesión expiró.',
                ], 401);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Tu cuenta está inactiva. Contacta a Dirección General.',
            ]);
        }

        $user->loadMissing('role.permissions', 'sucursal');

        if (! $user->isSuperAdmin() && (! $user->sucursal || ! $user->sucursal->isActiva())) {
            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'La sucursal asignada está inactiva.',
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'La sucursal asignada a tu cuenta está inactiva. Contacta al Super Administrador.',
            ]);
        }

        return $next($request);
    }
}
