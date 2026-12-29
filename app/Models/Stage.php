<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stage extends Model
{
    protected $fillable = [
        'program_block_id',
        'code',
        'short_label',
        'name',
        'duration_label',
        'description',
        'monthly_fee',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'monthly_fee' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(ProgramBlock::class, 'program_block_id');
    }

    public function sublevels(): HasMany
    {
        return $this->hasMany(Sublevel::class)->orderBy('sort_order');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
