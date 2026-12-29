<?php

namespace App\Http\Controllers;

use App\Models\BillingPeriod;
use App\Models\Student;
use App\Models\TuitionPayment;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function export(Request $request, string $type): StreamedResponse
    {
        if (! in_array($type, ['alumnos', 'pagos'], true)) {
            abort(404);
        }

        $user = $request->user();
        $user?->loadMissing('role.permissions');
        if ($type === 'alumnos') {
            if (! $user || (! $user->hasPermission('reportes') && ! $user->hasPermission('alumnos'))) {
                abort(403, 'No tienes privilegios para exportar alumnos.');
            }
        } else {
            if (! $user || (! $user->hasPermission('reportes') && ! $user->hasPermission('pagos'))) {
                abort(403, 'No tienes privilegios para exportar pagos.');
            }
        }

        $periodCode = $request->query('period', 'ALL');
        $period = ($periodCode && $periodCode !== 'ALL')
            ? BillingPeriod::where('code', $periodCode)->first()
            : null;

        $filename = "easybase-{$type}-" . ($period?->code ?? 'actual') . '.csv';

        return response()->streamDownload(function () use ($type, $period) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $students = Student::with([
                'stage.block',
                'sublevel',
                'placementSublevel',
                'modality',
                'calendar',
                'payments.calendar',
            ])
                ->where('status', 'Activo')
                ->orderBy('id')
                ->get();

            if ($type === 'alumnos') {
                fputcsv($handle, [
                    'Matrícula',
                    'Nombre',
                    'Fecha Nacimiento',
                    'Correo',
                    'Teléfono',
                    'Tutor / Guardian',
                    'Modalidad',
                    'Calendario',
                    'Fecha Inicio',
                    'Etapa',
                    'Subnivel',
                    'Pago Base',
                    'Pago HUB',
                    'Material',
                    'Inscripción',
                    'Monto Total',
                    'Estado',
                ]);

                foreach ($students as $student) {
                    $charge = $period
                        ? $student->payments->firstWhere('billing_period_id', $period->id)
                        : $student->payments->first();
                    $charge ??= $student->payments->first();

                    fputcsv($handle, [
                        $student->student_code,
                        $student->name,
                        $student->birth_date?->format('Y-m-d') ?? '-',
                        $student->email,
                        $student->phone,
                        $student->guardian,
                        $student->modality?->name ?? 'Sin modalidad',
                        $charge?->calendar?->name ?? $student->calendar?->name ?? 'Calendario 1',
                        $student->start_date?->format('Y-m-d') ?? $student->enrolled_at->format('Y-m-d'),
                        $student->stage->short_label,
                        $student->sublevel->code,
                        number_format((float) ($charge?->pago_base ?? 0), 2, '.', ''),
                        number_format((float) ($charge?->pago_hub ?? 0), 2, '.', ''),
                        number_format((float) ($charge?->pago_material ?? 0), 2, '.', ''),
                        number_format((float) ($charge?->pago_inscripcion ?? 0), 2, '.', ''),
                        number_format((float) ($charge?->monto_total ?? $student->monthly_fee), 2, '.', ''),
                        $charge?->status ?? 'Pendiente',
                    ]);
                }
            } else {
                fputcsv($handle, [
                    'Folio',
                    'Matrícula',
                    'Alumno',
                    'Modalidad',
                    'Calendario',
                    'Ciclo',
                    'Inicio Periodo',
                    'Vencimiento',
                    'Pago Base',
                    'Pago HUB',
                    'Material',
                    'Inscripción',
                    'Monto Total',
                    'Fecha Pago',
                    'Método',
                    'Estado',
                ]);

                foreach ($students as $student) {
                    $charge = $period
                        ? $student->payments->firstWhere('billing_period_id', $period->id)
                        : $student->payments->first();
                    $charge ??= $student->payments->first();

                    fputcsv($handle, [
                        $charge?->receipt_folio ?? 'N/A',
                        $student->student_code,
                        $student->name,
                        $student->modality?->name ?? '-',
                        $charge?->calendar?->name ?? $student->calendar?->name ?? '-',
                        $charge?->cycle_number ?? 1,
                        $charge?->period_start?->format('Y-m-d') ?? '-',
                        $charge?->due_date?->format('Y-m-d') ?? '-',
                        number_format((float) ($charge?->pago_base ?? 0), 2, '.', ''),
                        number_format((float) ($charge?->pago_hub ?? 0), 2, '.', ''),
                        number_format((float) ($charge?->pago_material ?? 0), 2, '.', ''),
                        number_format((float) ($charge?->pago_inscripcion ?? 0), 2, '.', ''),
                        number_format((float) ($charge?->monto_total ?? $student->monthly_fee), 2, '.', ''),
                        $charge?->paid_at?->format('Y-m-d') ?? '-',
                        $charge?->payment_method ?? 'Por definir',
                        $charge?->status ?? 'Pendiente',
                    ]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
