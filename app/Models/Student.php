<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use BelongsToSucursal;

    protected $fillable = [
        'sucursal_id',
        'student_code',
        'name',
        'birth_date',
        'email',
        'phone',
        'guardian',
        'stage_id',
        'sublevel_id',
        'placement_sublevel_id',
        'modality_id',
        'calendar_id',
        'monthly_fee',
        'enrolled_at',
        'start_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'monthly_fee' => 'decimal:2',
            'enrolled_at' => 'date',
            'start_date' => 'date',
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function sublevel(): BelongsTo
    {
        return $this->belongsTo(Sublevel::class, 'sublevel_id');
    }

    public function placementSublevel(): BelongsTo
    {
        return $this->belongsTo(Sublevel::class, 'placement_sublevel_id');
    }

    public function modality(): BelongsTo
    {
        return $this->belongsTo(Modality::class);
    }

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TuitionPayment::class)->orderByDesc('cycle_number')->orderByDesc('id');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(TuitionPayment::class)->latestOfMany('cycle_number');
    }
}
