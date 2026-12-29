<?php

namespace App\Http\Controllers;

use App\Models\BillingPeriod;
use App\Models\SchoolNotification;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\TuitionPayment;
use App\Services\SchoolCalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function calendarPreview(Request $request, SchoolCalendarService $calendarService): JsonResponse
    {
        $validated = $request->validate([
            'startDate' => ['required', 'date'],
            'calendarNumber' => ['nullable', 'integer', 'between:1,4'],
            'cycleNumber' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $preview = $calendarService->computeCycleDates(
            $validated['startDate'],
            (int) ($validated['cycleNumber'] ?? 1),
            ! empty($validated['calendarNumber']) ? (int) $validated['calendarNumber'] : null
        );

        return response()->json($preview);
    }

    public function storeCharge(Request $request, Student $student, SchoolCalendarService $calendarService): JsonResponse
    {
        $this->authorizeModule('pagos');

        $validated = $request->validate([
            'isRenewal' => ['required', 'boolean'],
            'pagoBase' => ['required', 'numeric', 'min:0.01'],
            'pagoHub' => ['required', 'numeric', 'min:0'],
            'pagoMaterial' => ['nullable', 'numeric', 'min:0'],
            'pagoInscripcion' => ['nullable', 'numeric', 'min:0'],
            'periodStart' => ['nullable', 'date'],
            'dueDate' => ['nullable', 'date'],
            'status' => ['required', 'in:Pagado,Pendiente,Vencido'],
            'paymentMethod' => ['nullable', 'in:Transferencia,Tarjeta,Efectivo,Por definir'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'pagoBase.min' => 'El Pago Base debe ser mayor a 0.',
            'pagoHub.min' => 'El Pago HUB no puede ser negativo.',
        ]);

        $checkBase = round((float) $validated['pagoBase'], 2);
        $checkHub = round((float) $validated['pagoHub'], 2);
        $checkMat = ! empty($validated['isRenewal']) ? 0.0 : round((float) ($validated['pagoMaterial'] ?? 0), 2);
        $checkIns = ! empty($validated['isRenewal']) ? 0.0 : round((float) ($validated['pagoInscripcion'] ?? 0), 2);

        if (($checkBase + $checkMat + $checkIns - $checkHub) < 0) {
            return response()->json([
                'message' => 'El descuento al HUB no puede ser mayor a la suma de Pago Base, Material e Inscripción.',
            ], 422);
        }

        $charge = DB::transaction(function () use ($validated, $student, $calendarService) {
            $student->loadMissing('calendar');
            $lastCharge = $student->payments()->first();
            $nextCycle = $lastCharge ? ($lastCharge->cycle_number + 1) : 1;

            $baseDate = $lastCharge?->due_date?->toDateString()
                ?? $student->start_date?->toDateString()
                ?? now()->toDateString();

            $calendarNum = $student->calendar?->number;

            if (! empty($validated['periodStart'])) {
                $periodStart = $validated['periodStart'];
                $computed = $calendarService->computeCycleDates($periodStart, 1, $calendarNum);
                $dueDate = ! empty($validated['dueDate']) ? $validated['dueDate'] : $computed['due_date'];
                $calendarId = $computed['calendar_id'] ?? $student->calendar_id;
            } else {
                $computed = $calendarService->computeCycleDates(
                    $student->start_date?->toDateString() ?? $baseDate,
                    $nextCycle,
                    $calendarNum
                );
                $periodStart = $computed['period_start'];
                $dueDate = ! empty($validated['dueDate']) ? $validated['dueDate'] : $computed['due_date'];
                $calendarId = $computed['calendar_id'] ?? $student->calendar_id;
            }

            $isRenewal = (bool) $validated['isRenewal'];
            $pagoBase = round((float) $validated['pagoBase'], 2);
            $pagoHub = round((float) $validated['pagoHub'], 2);
            $pagoMaterial = $isRenewal ? 0.0 : round((float) ($validated['pagoMaterial'] ?? 0), 2);
            $pagoInscripcion = $isRenewal ? 0.0 : round((float) ($validated['pagoInscripcion'] ?? 0), 2);

            $isPaid = $validated['status'] === 'Pagado';
            $folio = null;
            if ($isPaid) {
                $settings = SchoolSetting::lockForUpdate()->first();
                $prefix = $settings ? $settings->receipt_prefix : 'EB-2026-';
                $folioNum = $settings ? $settings->next_folio_number : 1214;
                $folio = "{$prefix}{$folioNum}";
                if ($settings) {
                    $settings->increment('next_folio_number');
                }
            }

            $periodCode = substr($periodStart, 0, 7);
            $billingPeriod = BillingPeriod::where('code', $periodCode)->first();

            $method = $isPaid
                ? (($validated['paymentMethod'] ?? 'Transferencia') === 'Por definir' ? 'Transferencia' : ($validated['paymentMethod'] ?? 'Transferencia'))
                : 'Por definir';

            $student->update(['monthly_fee' => max(0, $pagoBase - $pagoHub)]);

            return TuitionPayment::create([
                'student_id' => $student->id,
                'billing_period_id' => $billingPeriod?->id,
                'calendar_id' => $calendarId,
                'cycle_number' => $nextCycle,
                'is_renewal' => $isRenewal,
                'pago_hub' => $pagoHub,
                'pago_material' => $pagoMaterial,
                'pago_base' => $pagoBase,
                'pago_inscripcion' => $pagoInscripcion,
                'status' => $validated['status'],
                'period_start' => $periodStart,
                'due_date' => $dueDate,
                'paid_at' => $isPaid ? now()->toDateString() : null,
                'payment_method' => $method,
                'receipt_folio' => $folio,
                'registered_by' => $isPaid ? Auth::id() : null,
                'notes' => trim($validated['notes'] ?? '') ?: null,
            ]);
        });

        return response()->json([
            'message' => "Cargo ciclo #{$charge->cycle_number} generado para {$student->name} (Total: $" . number_format((float) $charge->monto_total, 2) . ").",
            'charge_id' => $charge->id,
        ], 201);
    }

    public function updateCharge(Request $request, TuitionPayment $payment): JsonResponse
    {
        $this->authorizeModule('pagos');

        $validated = $request->validate([
            'pagoBase' => ['required', 'numeric', 'min:0.01'],
            'pagoHub' => ['required', 'numeric', 'min:0'],
            'pagoMaterial' => ['nullable', 'numeric', 'min:0'],
            'pagoInscripcion' => ['nullable', 'numeric', 'min:0'],
            'periodStart' => ['required', 'date'],
            'dueDate' => ['required', 'date'],
            'status' => ['required', 'in:Pagado,Pendiente,Vencido'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        if ((round((float) $validated['pagoBase'], 2) + round((float) ($validated['pagoMaterial'] ?? 0), 2) + round((float) ($validated['pagoInscripcion'] ?? 0), 2) - round((float) $validated['pagoHub'], 2)) < 0) {
            return response()->json([
                'message' => 'El descuento al HUB no puede ser mayor a la suma de Pago Base, Material e Inscripción.',
            ], 422);
        }

        DB::transaction(function () use ($validated, $payment) {
            $isPaid = $validated['status'] === 'Pagado';
            $folio = $payment->receipt_folio;
            $paidAt = $payment->paid_at;
            $method = $payment->payment_method;

            if ($isPaid && ! $folio) {
                $settings = SchoolSetting::lockForUpdate()->first();
                $prefix = $settings ? $settings->receipt_prefix : 'EB-2026-';
                $folioNum = $settings ? $settings->next_folio_number : 1214;
                $folio = "{$prefix}{$folioNum}";
                $paidAt = now()->toDateString();
                $method = $method === 'Por definir' ? 'Transferencia' : $method;
                if ($settings) {
                    $settings->increment('next_folio_number');
                }
            } elseif (! $isPaid) {
                $folio = null;
                $paidAt = null;
                $method = 'Por definir';
            }

            $payment->update([
                'pago_base' => round((float) $validated['pagoBase'], 2),
                'pago_hub' => round((float) $validated['pagoHub'], 2),
                'pago_material' => round((float) ($validated['pagoMaterial'] ?? 0), 2),
                'pago_inscripcion' => round((float) ($validated['pagoInscripcion'] ?? 0), 2),
                'period_start' => $validated['periodStart'],
                'due_date' => $validated['dueDate'],
                'status' => $validated['status'],
                'paid_at' => $paidAt,
                'payment_method' => $method,
                'receipt_folio' => $folio,
                'notes' => trim($validated['notes'] ?? '') ?: null,
            ]);
        });

        return response()->json([
            'message' => 'Montos y fechas del cargo actualizados.',
        ]);
    }

    public function pay(Request $request, Student $student): JsonResponse
    {
        $this->authorizeModule('pagos');

        $validated = $request->validate([
            'paymentId' => ['nullable', 'integer', 'exists:tuition_payments,id'],
            'method' => ['required', 'in:Transferencia,Tarjeta,Efectivo'],
            'paymentDate' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'method.in' => 'Método de pago no válido.',
            'paymentDate.date' => 'La fecha de cobro no es válida.',
        ]);

        $folio = DB::transaction(function () use ($validated, $student) {
            $charge = ! empty($validated['paymentId'])
                ? TuitionPayment::where('id', $validated['paymentId'])->where('student_id', $student->id)->firstOrFail()
                : $student->payments()->whereIn('status', ['Pendiente', 'Vencido'])->first() ?? $student->payments()->first();

            $settings = SchoolSetting::lockForUpdate()->first();
            $prefix = $settings ? $settings->receipt_prefix : 'EB-2026-';
            $folioNum = $settings ? $settings->next_folio_number : 1214;
            $newFolio = "{$prefix}{$folioNum}";

            if ($charge) {
                $folio = $charge->receipt_folio ?: $newFolio;
                if (! $charge->receipt_folio && $settings) {
                    $settings->increment('next_folio_number');
                }
                $charge->update([
                    'status' => 'Pagado',
                    'paid_at' => $validated['paymentDate'],
                    'payment_method' => $validated['method'],
                    'receipt_folio' => $folio,
                    'registered_by' => Auth::id(),
                    'notes' => trim($validated['notes'] ?? '') ?: $charge->notes,
                ]);
                return $folio;
            }

            if ($settings) {
                $settings->increment('next_folio_number');
            }

            TuitionPayment::create([
                'student_id' => $student->id,
                'calendar_id' => $student->calendar_id,
                'cycle_number' => 1,
                'is_renewal' => false,
                'pago_hub' => 0,
                'pago_material' => 0,
                'pago_base' => $student->monthly_fee,
                'pago_inscripcion' => 0,
                'status' => 'Pagado',
                'period_start' => $student->start_date?->toDateString() ?? now()->toDateString(),
                'due_date' => now()->toDateString(),
                'paid_at' => $validated['paymentDate'],
                'payment_method' => $validated['method'],
                'receipt_folio' => $newFolio,
                'registered_by' => Auth::id(),
                'notes' => trim($validated['notes'] ?? '') ?: null,
            ]);

            return $newFolio;
        });

        return response()->json([
            'message' => "Pago liquidado al 100%. Folio {$folio} emitido para {$student->name}.",
            'folio' => $folio,
        ]);
    }

    public function remind(Request $request, Student $student): JsonResponse
    {
        $this->authorizeModule('pagos');

        SchoolNotification::create([
            'title' => "Recordatorio enviado: {$student->name}",
            'detail' => "Aviso de colegiatura pendiente al {$student->phone} ({$student->email}).",
            'route' => 'pagos/adeudos',
            'is_read' => true,
            'occurred_at' => now(),
        ]);

        return response()->json([
            'message' => "Recordatorio registrado para {$student->name} ({$student->phone}).",
        ]);
    }
}
