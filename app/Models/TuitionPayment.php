<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TuitionPayment extends Model
{
    use BelongsToSucursal;

    protected $fillable = [
        'sucursal_id',
        'student_id',
        'billing_period_id',
        'calendar_id',
        'cycle_number',
        'is_renewal',
        'pago_hub',
        'pago_material',
        'pago_base',
        'pago_inscripcion',
        'monto_total',
        'amount',
        'status',
        'period_start',
        'due_date',
        'paid_at',
        'payment_method',
        'receipt_folio',
        'registered_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'cycle_number' => 'integer',
            'is_renewal' => 'boolean',
            'pago_hub' => 'decimal:2',
            'pago_material' => 'decimal:2',
            'pago_base' => 'decimal:2',
            'pago_inscripcion' => 'decimal:2',
            'monto_total' => 'decimal:2',
            'amount' => 'decimal:2',
            'period_start' => 'date',
            'due_date' => 'date',
            'paid_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (TuitionPayment $payment) {
            $total = round(
                (float) $payment->pago_base
                + (float) $payment->pago_material
                + (float) $payment->pago_inscripcion
                - (float) $payment->pago_hub,
                2
            );
            $payment->monto_total = $total;
            $payment->amount = $total;
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function billingPeriod(): BelongsTo
    {
        return $this->belongsTo(BillingPeriod::class);
    }

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
