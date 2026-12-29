<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role')
            ->withPivot('allowed')
            ->withTimestamps();
    }

    public function hasPermission(string $moduleKey): bool
    {
        $permission = $this->permissions->firstWhere('module_key', $moduleKey);
        if ($permission) {
            return (bool) $permission->pivot->allowed;
        }

        return $this->permissions()
            ->where('module_key', $moduleKey)
            ->wherePivot('allowed', true)
            ->exists();
    }
}
