<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingPeriod extends Model
{
    protected $fillable = [
        'code',
        'label',
        'short_label',
        'monthly_goal',
        'prev_growth_label',
        'due_day',
        'is_selectable',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'monthly_goal' => 'decimal:2',
            'due_day' => 'integer',
            'is_selectable' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TuitionPayment::class);
    }
}
