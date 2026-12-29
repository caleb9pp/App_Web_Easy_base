<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sucursal extends Model
{
    protected $table = 'sucursales';

    protected $fillable = [
        'nombre',
        'slug',
        'telefono',
        'email',
        'direccion',
        'estado',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class)->withoutGlobalScopes();
    }

    public function modalities(): HasMany
    {
        return $this->hasMany(Modality::class)->withoutGlobalScopes();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TuitionPayment::class)->withoutGlobalScopes();
    }

    public function settings(): HasOne
    {
        return $this->hasOne(SchoolSetting::class)->withoutGlobalScopes();
    }

    public function isActiva(): bool
    {
        return $this->estado === 'Activa';
    }
}
