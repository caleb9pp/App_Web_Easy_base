<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSucursal;
use Illuminate\Database\Eloquent\Model;

class SchoolNotification extends Model
{
    use BelongsToSucursal;

    protected $fillable = [
        'sucursal_id',
        'title',
        'detail',
        'route',
        'is_read',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'occurred_at' => 'datetime',
        ];
    }
}
