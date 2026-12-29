<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSucursal;
use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    use BelongsToSucursal;

    protected $fillable = [
        'sucursal_id',
        'school_name',
        'contact_email',
        'contact_phone',
        'cutoff_day',
        'late_fee_policy',
        'receipt_prefix',
        'plan_name',
        'migration_status',
        'training_progress',
        'next_folio_number',
    ];

    protected function casts(): array
    {
        return [
            'next_folio_number' => 'integer',
        ];
    }
}
