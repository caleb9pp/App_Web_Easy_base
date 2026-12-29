<?php

namespace App\Models\Concerns;

use App\Models\Scopes\SucursalScope;
use App\Models\Sucursal;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToSucursal
{
    public static function bootBelongsToSucursal(): void
    {
        static::addGlobalScope(new SucursalScope());

        static::creating(function ($model) {
            if (empty($model->sucursal_id) && Auth::hasUser()) {
                $user = Auth::user();
                if ($user && $user->sucursal_id) {
                    $model->sucursal_id = $user->sucursal_id;
                }
            }
        });
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }
}
