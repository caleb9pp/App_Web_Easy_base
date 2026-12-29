<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sublevel extends Model
{
    protected $fillable = [
        'stage_id',
        'code',
        'label',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'sublevel_id');
    }

    public function placedStudents(): HasMany
    {
        return $this->hasMany(Student::class, 'placement_sublevel_id');
    }
}
