<?php

namespace App\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    protected function authorizeModule(string $moduleKey): void
    {
        $user = Auth::user();
        $user?->loadMissing('role.permissions');

        if (! $user || ! $user->hasPermission($moduleKey)) {
            throw new HttpResponseException(
                response()->json([
                    'message' => "Tu rol no tiene privilegios para acceder al módulo '{$moduleKey}'.",
                ], 403)
            );
        }
    }
}
