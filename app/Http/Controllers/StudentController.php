<?php

namespace App\Http\Controllers;

use App\Models\BillingPeriod;
use App\Models\Modality;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Sublevel;
use App\Models\TuitionPayment;
use App\Services\SchoolCalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function store(Request $request, SchoolCalendarService $calendarService): JsonResponse
    {
        $this->authorizeModule('alumnos');

        $sucursalId = Auth::user()?->sucursal_id;

        $validated = $request->validate([
            'studentCode' => ['required', 'string', 'max:20', Rule::unique('students', 'student_code')->where('sucursal_id', $sucursalId)],
            'name' => ['required', 'string', 'max:120'],
            'birthDate' => ['nullable', 'date'],
            'email' => ['required', 'email', 'max:160', Rule::unique('students', 'email')->where('sucursal_id', $sucursalId)],
            'phone' => ['required', 'string', 'max:30'],
            'guardian' => ['nullable', 'string', 'max:120'],
            'sublevel' => ['required', 'string', 'exists:sublevels,code'],
            'modalityName' => ['nullable', 'string', 'max:80', 'required_without:modalityId'],
            'modalityId' => ['nullable', 'integer', Rule::exists('modalities', 'id')->where('sucursal_id', $sucursalId), 'required_without:modalityName'],
            'startDate' => ['required', 'date'],
            'calendarNumber' => ['nullable', 'integer', 'between:1,4'],
            'pagoBase' => ['required', 'numeric', 'min:0.01'],
            'pagoHub' => ['required', 'numeric', 'min:0'],
            'pagoMaterial' => ['nullable', 'numeric', 'min:0'],
            'pagoInscripcion' => ['nullable', 'numeric', 'min:0'],
            'paymentStatus' => ['required', 'in:Pagado,Pendiente,Vencido'],
            'paymentMethod' => ['nullable', 'in:Transferencia,Tarjeta,Efectivo,Por definir'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'studentCode.required' => 'Captura la matrícula del alumno manualmente.',
            'studentCode.unique' => 'Esa matrícula ya está asignada a otro alumno.',
            'email.unique' => 'Ya existe un alumno registrado con ese correo electrónico.',
            'modalityName.required_without' => 'Escribe o selecciona una modalidad.',
            'modalityId.required_without' => 'Escribe o selecciona una modalidad.',
            'pagoBase.required' => 'El Pago Base es obligatorio.',
            'pagoBase.min' => 'El Pago Base debe ser mayor a 0.',
            'pagoHub.required' => 'El descuento / Pago HUB es obligatorio (puedes capturar 0).',
            'pagoHub.min' => 'El Pago HUB no puede ser negativo.',
        ]);

        $pagoBase = round((float) $validated['pagoBase'], 2);
        $pagoHub = round((float) $validated['pagoHub'], 2);
        $pagoMaterial = round((float) ($validated['pagoMaterial'] ?? 0), 2);
        $pagoInscripcion = round((float) ($validated['pagoInscripcion'] ?? 0), 2);

        if (($pagoBase + $pagoMaterial + $pagoInscripcion - $pagoHub) < 0) {
            return response()->json([
                'message' => 'El descuento al HUB no puede ser mayor a la suma de Pago Base, Material e Inscripción.',
            ], 422);
        }

        $student = DB::transaction(function () use ($validated, $calendarService, $sucursalId, $pagoBase, $pagoHub, $pagoMaterial, $pagoInscripcion) {
            $sublevel = Sublevel::with('stage')->where('code', $validated['sublevel'])->firstOrFail();

            $modalityId = $this->resolveModalityId($validated, $sucursalId);

            $cycleInfo = $calendarService->computeCycleDates(
                $validated['startDate'],
                1,
                ! empty($validated['calendarNumber']) ? (int) $validated['calendarNumber'] : null
            );

            $periodCode = substr($cycleInfo['period_start'], 0, 7);
            $billingPeriod = BillingPeriod::where('code', $periodCode)->first();

            $student = Student::create([
                'student_code' => trim($validated['studentCode']),
                'name' => trim($validated['name']),
                'birth_date' => $validated['birthDate'] ?? null,
                'email' => trim($validated['email']),
                'phone' => trim($validated['phone']),
                'guardian' => trim($validated['guardian'] ?? '') ?: 'N/A (Adulto)',
                'stage_id' => $sublevel->stage_id,
                'sublevel_id' => $sublevel->id,
                'placement_sublevel_id' => $sublevel->id,
                'modality_id' => $modalityId,
                'calendar_id' => $cycleInfo['calendar_id'],
                'monthly_fee' => max(0, $pagoBase - $pagoHub),
                'enrolled_at' => now()->toDateString(),
                'start_date' => $cycleInfo['period_start'],
                'status' => 'Activo',
                'notes' => trim($validated['notes'] ?? '') ?: "Colocado en {$sublevel->code} · {$cycleInfo['calendar_name']}.",
            ]);

            $isPaid = $validated['paymentStatus'] === 'Pagado';
            $folio = null;
            if ($isPaid) {
                $settings = SchoolSetting::lockForUpdate()->first();
                $folioNumber = $settings ? $settings->next_folio_number : 1214;
                $prefix = $settings ? $settings->receipt_prefix : 'EB-2026-';
                $folio = "{$prefix}{$folioNumber}";
                if ($settings) {
                    $settings->increment('next_folio_number');
                }
            }

            $method = $isPaid
                ? (($validated['paymentMethod'] ?? 'Transferencia') === 'Por definir' ? 'Transferencia' : ($validated['paymentMethod'] ?? 'Transferencia'))
                : 'Por definir';

            TuitionPayment::create([
                'student_id' => $student->id,
                'billing_period_id' => $billingPeriod?->id,
                'calendar_id' => $cycleInfo['calendar_id'],
                'cycle_number' => 1,
                'is_renewal' => false,
                'pago_hub' => $pagoHub,
                'pago_material' => $pagoMaterial,
                'pago_base' => $pagoBase,
                'pago_inscripcion' => $pagoInscripcion,
                'status' => $validated['paymentStatus'],
                'period_start' => $cycleInfo['period_start'],
                'due_date' => $cycleInfo['due_date'],
                'paid_at' => $isPaid ? now()->toDateString() : null,
                'payment_method' => $method,
                'receipt_folio' => $folio,
                'registered_by' => $isPaid ? Auth::id() : null,
            ]);

            return $student;
        });

        return response()->json([
            'message' => "{$student->name} ({$student->student_code}) fue registrado correctamente.",
            'student_id' => $student->id,
        ], 201);
    }

    public function update(Request $request, Student $student, SchoolCalendarService $calendarService): JsonResponse
    {
        $this->authorizeModule('alumnos');

        $sucursalId = Auth::user()?->sucursal_id;

        $validated = $request->validate([
            'studentCode' => ['required', 'string', 'max:20', Rule::unique('students', 'student_code')->where('sucursal_id', $sucursalId)->ignore($student->id)],
            'name' => ['required', 'string', 'max:120'],
            'birthDate' => ['nullable', 'date'],
            'email' => ['required', 'email', 'max:160', Rule::unique('students', 'email')->where('sucursal_id', $sucursalId)->ignore($student->id)],
            'phone' => ['required', 'string', 'max:30'],
            'guardian' => ['nullable', 'string', 'max:120'],
            'sublevel' => ['required', 'string', 'exists:sublevels,code'],
            'modalityName' => ['nullable', 'string', 'max:80', 'required_without:modalityId'],
            'modalityId' => ['nullable', 'integer', Rule::exists('modalities', 'id')->where('sucursal_id', $sucursalId), 'required_without:modalityName'],
            'startDate' => ['required', 'date'],
            'calendarNumber' => ['nullable', 'integer', 'between:1,4'],
            'pagoBase' => ['required', 'numeric', 'min:0.01'],
            'pagoHub' => ['required', 'numeric', 'min:0'],
            'pagoMaterial' => ['nullable', 'numeric', 'min:0'],
            'pagoInscripcion' => ['nullable', 'numeric', 'min:0'],
            'paymentStatus' => ['required', 'in:Pagado,Pendiente,Vencido'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'studentCode.unique' => 'Esa matrícula ya pertenece a otro alumno.',
            'email.unique' => 'Otro alumno ya utiliza ese correo electrónico.',
            'modalityName.required_without' => 'Escribe o selecciona una modalidad.',
            'modalityId.required_without' => 'Escribe o selecciona una modalidad.',
            'pagoBase.min' => 'El Pago Base debe ser mayor a 0.',
            'pagoHub.min' => 'El Pago HUB no puede ser negativo.',
        ]);

        $pagoBase = round((float) $validated['pagoBase'], 2);
        $pagoHub = round((float) $validated['pagoHub'], 2);
        $pagoMaterial = round((float) ($validated['pagoMaterial'] ?? 0), 2);
        $pagoInscripcion = round((float) ($validated['pagoInscripcion'] ?? 0), 2);

        if (($pagoBase + $pagoMaterial + $pagoInscripcion - $pagoHub) < 0) {
            return response()->json([
                'message' => 'El descuento al HUB no puede ser mayor a la suma de Pago Base, Material e Inscripción.',
            ], 422);
        }

        DB::transaction(function () use ($validated, $student, $calendarService, $sucursalId, $pagoBase, $pagoHub, $pagoMaterial, $pagoInscripcion) {
            $sublevel = Sublevel::with('stage')->where('code', $validated['sublevel'])->firstOrFail();

            $modalityId = $this->resolveModalityId($validated, $sucursalId);

            $cycleInfo = $calendarService->computeCycleDates(
                $validated['startDate'],
                1,
                ! empty($validated['calendarNumber']) ? (int) $validated['calendarNumber'] : null
            );

            $student->update([
                'student_code' => trim($validated['studentCode']),
                'name' => trim($validated['name']),
                'birth_date' => $validated['birthDate'] ?? null,
                'email' => trim($validated['email']),
                'phone' => trim($validated['phone']),
                'guardian' => trim($validated['guardian'] ?? '') ?: 'N/A (Adulto)',
                'stage_id' => $sublevel->stage_id,
                'sublevel_id' => $sublevel->id,
                'modality_id' => $modalityId,
                'calendar_id' => $cycleInfo['calendar_id'],
                'monthly_fee' => max(0, $pagoBase - $pagoHub),
                'start_date' => $cycleInfo['period_start'],
                'notes' => trim($validated['notes'] ?? ''),
            ]);

            $payment = $student->payments()->first();

            $isPaid = $validated['paymentStatus'] === 'Pagado';
            $folio = $payment?->receipt_folio;
            $method = $payment?->payment_method ?? 'Por definir';
            $paidAt = $payment?->paid_at;

            if ($isPaid && ! $folio) {
                $settings = SchoolSetting::lockForUpdate()->first();
                $folioNumber = $settings ? $settings->next_folio_number : 1214;
                $prefix = $settings ? $settings->receipt_prefix : 'EB-2026-';
                $folio = "{$prefix}{$folioNumber}";
                $method = $method === 'Por definir' ? 'Transferencia' : $method;
                $paidAt = now()->toDateString();
                if ($settings) {
                    $settings->increment('next_folio_number');
                }
            } elseif (! $isPaid) {
                $folio = null;
                $paidAt = null;
                $method = 'Por definir';
            }

            if ($payment) {
                $payment->update([
                    'calendar_id' => $cycleInfo['calendar_id'],
                    'pago_hub' => $pagoHub,
                    'pago_material' => $pagoMaterial,
                    'pago_base' => $pagoBase,
                    'pago_inscripcion' => $pagoInscripcion,
                    'status' => $validated['paymentStatus'],
                    'paid_at' => $paidAt,
                    'payment_method' => $method,
                    'receipt_folio' => $folio,
                    'registered_by' => $isPaid ? ($payment->registered_by ?? Auth::id()) : null,
                ]);
            } else {
                $periodCode = substr($cycleInfo['period_start'], 0, 7);
                $billingPeriod = BillingPeriod::where('code', $periodCode)->first();
                TuitionPayment::create([
                    'student_id' => $student->id,
                    'billing_period_id' => $billingPeriod?->id,
                    'calendar_id' => $cycleInfo['calendar_id'],
                    'cycle_number' => 1,
                    'is_renewal' => false,
                    'pago_hub' => $pagoHub,
                    'pago_material' => $pagoMaterial,
                    'pago_base' => $pagoBase,
                    'pago_inscripcion' => $pagoInscripcion,
                    'status' => $validated['paymentStatus'],
                    'period_start' => $cycleInfo['period_start'],
                    'due_date' => $cycleInfo['due_date'],
                    'paid_at' => $paidAt,
                    'payment_method' => $method,
                    'receipt_folio' => $folio,
                    'registered_by' => $isPaid ? Auth::id() : null,
                ]);
            }
        });

        return response()->json([
            'message' => "Se guardaron los cambios de {$student->name}.",
        ]);
    }

    public function destroy(Student $student): JsonResponse
    {
        $this->authorizeModule('alumnos');

        $name = $student->name;
        DB::transaction(function () use ($student) {
            $student->delete();
        });

        return response()->json([
            'message' => "El expediente de {$name} fue eliminado.",
        ]);
    }

    private function resolveModalityId(array $validated, ?int $sucursalId): int
    {
        $rawName = trim((string) ($validated['modalityName'] ?? ''));
        if ($rawName !== '') {
            $existing = Modality::where('sucursal_id', $sucursalId)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($rawName)])
                ->first();

            if ($existing) {
                return $existing->id;
            }

            $created = Modality::create([
                'sucursal_id' => $sucursalId,
                'name' => $rawName,
            ]);

            return $created->id;
        }

        return (int) $validated['modalityId'];
    }
}
