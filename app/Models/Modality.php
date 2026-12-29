<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Modality extends Model
{
    use BelongsToSucursal;

    protected $fillable = [
        'sucursal_id',
        'name',
        'description',
    ];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
