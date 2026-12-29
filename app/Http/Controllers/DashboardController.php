<?php

namespace App\Http\Controllers;

use App\Models\BillingPeriod;
use App\Models\Calendar;
use App\Models\CalendarEvent;
use App\Models\Modality;
use App\Models\Permission;
use App\Models\ProgramBlock;
use App\Models\Role;
use App\Models\SchoolNotification;
use App\Models\SchoolSetting;
use App\Models\Stage;
use App\Models\Student;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();
        $user?->loadMissing('role');
        if ($user?->isSuperAdmin()) {
            return redirect()->route('superadmin.index');
        }

        return view('dashboard', [
            'initialPayload' => $this->buildPayload($request),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return response()->json($this->buildPayload($request));
    }

    public function buildPayload(Request $request): array
    {
        /** @var User $user */
        $user = Auth::user();
        $user->loadMissing('role.permissions');

        $allowedModules = $user->role
            ? $user->role->permissions
                ->filter(fn ($perm) => (bool) $perm->pivot->allowed)
                ->pluck('module_key')
                ->values()
                ->all()
            : [];

        $selectablePeriods = BillingPeriod::where('is_selectable', true)
            ->orderByDesc('sort_order')
            ->get();

        $requestedPeriodCode = $request->query('period');
        $activePeriodCode = ($requestedPeriodCode && $requestedPeriodCode !== 'ALL')
            ? $requestedPeriodCode
            : 'ALL';

        $activePeriod = $activePeriodCode !== 'ALL'
            ? $selectablePeriods->firstWhere('code', $activePeriodCode)
            : null;

        $blocks = ProgramBlock::with(['stages.sublevels'])->orderBy('sort_order')->get();
        $stages = Stage::with('block')->orderBy('sort_order')->get();
        $modalities = Modality::withCount('students')->orderBy('name')->get();
        $calendars = Calendar::orderBy('number')->get();
        $calendarEvents = CalendarEvent::orderBy('start_date')->get();

        $studentsCollection = Student::with([
            'stage.block',
            'sublevel',
            'placementSublevel',
            'modality',
            'calendar',
            'payments.calendar',
            'payments.registeredBy',
        ])
            ->where('status', 'Activo')
            ->orderByDesc('id')
            ->get();

        $students = $studentsCollection->map(function (Student $student) use ($activePeriod) {
            $charge = null;
            if ($activePeriod) {
                $charge = $student->payments->firstWhere('billing_period_id', $activePeriod->id);
            }
            if (! $charge) {
                $charge = $student->payments->first();
            }

            $pagoBase = $charge ? (float) $charge->pago_base : (float) $student->monthly_fee;
            $pagoHub = $charge ? (float) $charge->pago_hub : 0.0;
            $pagoMaterial = $charge ? (float) $charge->pago_material : 0.0;
            $pagoInscripcion = $charge ? (float) $charge->pago_inscripcion : 0.0;
            $montoTotal = $charge ? (float) $charge->monto_total : ($pagoBase + $pagoMaterial + $pagoInscripcion - $pagoHub);

            return [
                'id' => $student->id,
                'code' => $student->student_code,
                'name' => $student->name,
                'birthDate' => $student->birth_date?->format('Y-m-d'),
                'email' => $student->email,
                'phone' => $student->phone,
                'guardian' => $student->guardian,
                'stage' => $student->stage->code,
                'stageLabel' => $student->stage->short_label,
                'stageName' => $student->stage->name,
                'blockName' => $student->stage->block->name,
                'sublevel' => $student->sublevel->code,
                'placementStart' => $student->placementSublevel->code,
                'modalityId' => $student->modality_id,
                'modalityName' => $student->modality?->name ?? 'Sin modalidad',
                'calendarId' => $student->calendar_id,
                'calendarNumber' => $charge?->calendar?->number ?? $student->calendar?->number ?? 1,
                'calendarName' => $charge?->calendar?->name ?? $student->calendar?->name ?? 'Calendario 1',
                'calendarColor' => $charge?->calendar?->color_hex ?? $student->calendar?->color_hex ?? '#0f172a',
                'startDate' => $student->start_date?->format('Y-m-d') ?? $student->enrolled_at->format('Y-m-d'),
                'enrolledAt' => $student->enrolled_at->format('Y-m-d'),
                'notes' => $student->notes ?? '',
                // Active / latest charge fields
                'paymentId' => $charge?->id,
                'cycleNumber' => $charge?->cycle_number ?? 1,
                'isRenewal' => (bool) ($charge?->is_renewal ?? false),
                'pagoBase' => $pagoBase,
                'pagoHub' => $pagoHub,
                'pagoMaterial' => $pagoMaterial,
                'pagoInscripcion' => $pagoInscripcion,
                'fee' => $montoTotal,
                'montoTotal' => $montoTotal,
                'paymentStatus' => $charge ? $charge->status : 'Pendiente',
                'periodStart' => $charge?->period_start?->format('Y-m-d') ?? $student->start_date?->format('Y-m-d'),
                'dueDate' => $charge?->due_date?->format('Y-m-d') ?? now()->addWeeks(4)->toDateString(),
                'paymentDate' => $charge?->paid_at?->format('Y-m-d'),
                'method' => $charge ? $charge->payment_method : 'Por definir',
                'receipt' => $charge?->receipt_folio,
                'chargeNotes' => $charge?->notes ?? '',
                'charges' => $student->payments->map(fn (TuitionPayment $p) => [
                    'id' => $p->id,
                    'cycleNumber' => $p->cycle_number,
                    'isRenewal' => (bool) $p->is_renewal,
                    'calendarNumber' => $p->calendar?->number ?? $student->calendar?->number ?? 1,
                    'calendarName' => $p->calendar?->name ?? $student->calendar?->name ?? 'Calendario 1',
                    'pagoBase' => (float) $p->pago_base,
                    'pagoHub' => (float) $p->pago_hub,
                    'pagoMaterial' => (float) $p->pago_material,
                    'pagoInscripcion' => (float) $p->pago_inscripcion,
                    'montoTotal' => (float) $p->monto_total,
                    'status' => $p->status,
                    'periodStart' => $p->period_start?->format('Y-m-d'),
                    'dueDate' => $p->due_date?->format('Y-m-d'),
                    'paidAt' => $p->paid_at?->format('Y-m-d'),
                    'method' => $p->payment_method,
                    'receipt' => $p->receipt_folio,
                    'registeredBy' => $p->registeredBy?->name,
                    'notes' => $p->notes ?? '',
                ])->values()->all(),
            ];
        })->values()->all();

        // 6-month historical series calculated directly from MySQL monto_total
        $refPeriod = $activePeriod ?? $selectablePeriods->first() ?? BillingPeriod::orderByDesc('sort_order')->first();
        $historyPeriods = BillingPeriod::where('sort_order', '<=', $refPeriod?->sort_order ?? 99)
            ->orderBy('sort_order')
            ->get()
            ->take(-6)
            ->values();

        $historyAgg = TuitionPayment::selectRaw("
                billing_period_id,
                SUM(CASE WHEN status = 'Pagado' THEN monto_total ELSE 0 END) as collected_sum,
                SUM(CASE WHEN status IN ('Pendiente', 'Vencido') THEN monto_total ELSE 0 END) as pending_sum
            ")
            ->whereIn('billing_period_id', $historyPeriods->pluck('id'))
            ->groupBy('billing_period_id')
            ->get()
            ->keyBy('billing_period_id');

        $history = $historyPeriods->map(function (BillingPeriod $period) use ($historyAgg) {
            $row = $historyAgg->get($period->id);
            return [
                'code' => $period->code,
                'month' => $period->short_label,
                'collected' => (float) ($row->collected_sum ?? 0),
                'pending' => (float) ($row->pending_sum ?? 0),
            ];
        })->all();

        $settings = SchoolSetting::first();
        $notifications = SchoolNotification::orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn (SchoolNotification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'detail' => $n->detail,
                'route' => $n->route,
                'read' => (bool) $n->is_read,
                'time' => $n->occurred_at ? $n->occurred_at->diffForHumans() : 'Reciente',
            ])->all();

        $canConfig = in_array('configuracion', $allowedModules, true);

        $users = $canConfig
            ? User::with('role')
                ->where('sucursal_id', $user->sucursal_id)
                ->orderBy('id')
                ->get()
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'roleId' => $u->role_id,
                    'roleSlug' => $u->role?->slug,
                    'roleName' => $u->role?->name ?? 'Sin rol',
                    'status' => $u->status,
                    'lastAccess' => $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Sin acceso aún',
                ])->all()
            : [];

        $roles = $canConfig
            ? Role::with('permissions')
                ->where('slug', '!=', 'super_admin')
                ->orderBy('id')
                ->get()
                ->map(fn (Role $r) => [
                    'id' => $r->id,
                    'slug' => $r->slug,
                    'name' => $r->name,
                    'description' => $r->description,
                ])->all()
            : [];

        $permissionsMatrix = $canConfig
            ? Permission::with(['roles' => fn ($q) => $q->where('slug', '!=', 'super_admin')])->orderBy('sort_order')->get()->map(function (Permission $perm) {
                $roleFlags = [];
                foreach ($perm->roles as $role) {
                    $roleFlags[$role->slug] = (bool) $role->pivot->allowed;
                }
                return [
                    'id' => $perm->id,
                    'moduleKey' => $perm->module_key,
                    'moduleName' => $perm->module_name,
                    'roles' => $roleFlags,
                ];
            })->all()
            : [];

        return [
            'authUser' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roleName' => $user->role?->name ?? 'Usuario',
                'roleSlug' => $user->role?->slug ?? '',
                'sucursalId' => $user->sucursal_id,
                'sucursalName' => $user->sucursal?->nombre ?? '',
                'allowedModules' => $allowedModules,
            ],
            'activePeriod' => [
                'code' => $activePeriod?->code ?? 'ALL',
                'label' => $activePeriod?->label ?? 'Ciclo actual (Todos)',
                'prevGrowth' => $refPeriod?->prev_growth_label ?? '+12%',
                'monthlyGoal' => (float) ($refPeriod?->monthly_goal ?? 31500),
                'history' => $history,
            ],
            'periods' => $selectablePeriods->map(fn (BillingPeriod $p) => [
                'code' => $p->code,
                'label' => $p->label,
            ])->values()->all(),
            'programBlocks' => $blocks->map(fn (ProgramBlock $b) => [
                'id' => $b->code,
                'name' => $b->name,
                'duration' => $b->duration_label,
                'badge' => $b->badge_label,
                'goal' => $b->goal,
                'includes' => $b->includes_text,
                'stages' => $b->stages->pluck('code')->values()->all(),
            ])->all(),
            'stages' => $stages->map(fn (Stage $s) => [
                'code' => $s->code,
                'shortLabel' => $s->short_label,
                'name' => $s->name,
                'blockId' => $s->block->code,
                'blockName' => $s->block->name,
                'duration' => $s->duration_label,
                'description' => $s->description,
                'sublevels' => $s->sublevels->pluck('code')->values()->all(),
            ])->all(),
            'modalities' => $modalities->map(fn (Modality $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'description' => $m->description ?? '',
                'studentsCount' => $m->students_count,
            ])->all(),
            'calendars' => $calendars->map(fn (Calendar $c) => [
                'id' => $c->id,
                'number' => $c->number,
                'name' => $c->name,
                'color' => $c->color_hex,
                'description' => $c->description,
            ])->all(),
            'calendarEvents' => $calendarEvents->map(fn (CalendarEvent $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'type' => $e->event_type,
                'startDate' => $e->start_date->format('Y-m-d'),
                'endDate' => $e->end_date->format('Y-m-d'),
            ])->all(),
            'students' => $students,
            'notifications' => $notifications,
            'schoolSettings' => $settings ? [
                'schoolName' => $settings->school_name,
                'contactEmail' => $settings->contact_email,
                'contactPhone' => $settings->contact_phone,
                'cutoffDay' => $settings->cutoff_day,
                'lateFee' => $settings->late_fee_policy,
                'receiptPrefix' => $settings->receipt_prefix,
                'plan' => $settings->plan_name,
                'migrationStatus' => $settings->migration_status,
                'trainingProgress' => $settings->training_progress,
            ] : null,
            'users' => $users,
            'roles' => $roles,
            'permissionsMatrix' => $permissionsMatrix,
        ];
    }
}
