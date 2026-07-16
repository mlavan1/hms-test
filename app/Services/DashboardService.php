<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Drug;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\RoundAssignment;
use App\Models\Ward;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Aggregation queries behind the role dashboards.
 *
 * Every method that hits multiple tables is cached briefly (CACHE_TTL) so a
 * dashboard refresh doesn't re-run 15+ COUNT/SUM queries. TTL is short enough
 * that the numbers stay effectively live for hospital use.
 */
class DashboardService
{
    private const CACHE_TTL = 60; // seconds

    /** @return array<string, int|float> */
    public function coreCounts(): array
    {
        return Cache::remember('dashboard.core_counts', self::CACHE_TTL, fn() => [
            'totalPatients'     => Patient::count(),
            'activePatients'    => Patient::where('status', 'active')->count(),
            'totalDoctors'      => Doctor::count(),
            'todayAppointments' => Appointment::whereDate('appointment_date', today())->count(),
            'totalRevenue'      => (float) Invoice::where('status', 'paid')->sum('total'),
            'pendingBills'      => Invoice::where('status', 'unpaid')->count(),
            'lowStockDrugs'     => Drug::where('current_stock', '<=', config('hospital.low_stock', 10))->count(),
            'availableBeds'     => (int) Ward::sum('available_beds'),
        ]);
    }

    /** @return array<int, array{type: string, icon: string, msg: string}> */
    public function systemAlerts(): array
    {
        return Cache::remember('dashboard.system_alerts', self::CACHE_TTL, function () {
            $threshold   = config('hospital.low_stock', 10);
            $nearExpDays = config('hospital.near_expiry', 30);

            // Each count computed exactly once.
            $lowStock      = Drug::where('current_stock', '<=', $threshold)->count();
            $nearExpiry    = Drug::where('expiry_date', '<=', now()->addDays($nearExpDays))->count();
            $unpaid        = Invoice::where('status', 'unpaid')->count();
            $overdueRounds = RoundAssignment::where('status', 'active')->where('next_round_at', '<=', now())->count();
            $pendingLabs   = LabOrder::where('status', 'pending')->count();

            $alerts = [];
            if ($lowStock > 0)      $alerts[] = ['type' => 'danger',  'icon' => 'tabler-pill',         'msg' => "{$lowStock} drugs below stock threshold"];
            if ($nearExpiry > 0)    $alerts[] = ['type' => 'warning', 'icon' => 'tabler-calendar-x',   'msg' => "{$nearExpiry} drugs near expiry"];
            if ($unpaid > 0)        $alerts[] = ['type' => 'warning', 'icon' => 'tabler-file-invoice', 'msg' => "{$unpaid} unpaid invoices outstanding"];
            if ($overdueRounds > 0) $alerts[] = ['type' => 'danger',  'icon' => 'tabler-clock',        'msg' => "{$overdueRounds} overdue staff rounds"];
            if ($pendingLabs > 0)   $alerts[] = ['type' => 'info',    'icon' => 'tabler-flask',        'msg' => "{$pendingLabs} lab orders pending"];

            return $alerts;
        });
    }

    /**
     * Six-month patient registration + paid-revenue trend.
     * Two grouped queries instead of the previous twelve.
     *
     * @return array{patients: array, revenue: array}
     */
    public function monthlyTrends(): array
    {
        return Cache::remember('dashboard.monthly_trends', self::CACHE_TTL * 5, function () {
            $from = now()->subMonths(5)->startOfMonth();

            $patientCounts = Patient::where('created_at', '>=', $from)
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as cnt")
                ->groupBy('ym')->pluck('cnt', 'ym');

            $revenueSums = Invoice::where('status', 'paid')
                ->where('created_at', '>=', $from)
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, SUM(total) as amt")
                ->groupBy('ym')->pluck('amt', 'ym');

            $patients = [];
            $revenue  = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = now()->subMonths($i);
                $ym    = $month->format('Y-m');
                $patients[] = ['month' => $month->format('M'), 'count'  => (int) ($patientCounts[$ym] ?? 0)];
                $revenue[]  = ['month' => $month->format('M'), 'amount' => (float) ($revenueSums[$ym] ?? 0)];
            }

            return ['patients' => $patients, 'revenue' => $revenue];
        });
    }

    /** Today's scheduled/confirmed appointments, mapped for the dashboard widget. */
    public function todayAppointmentsList(?int $doctorId = null, ?string $doctorName = null)
    {
        return Appointment::with(['patient:id,name,mrn', 'doctor:id,name'])
            ->whereDate('appointment_date', today())
            ->when($doctorId, fn($q) => $q->where('doctor_id', $doctorId))
            ->whereIn('status', ['scheduled', 'confirmed'])
            ->latest()->take(5)->get()
            ->map(fn($a) => [
                'id'     => $a->id,
                'name'   => $a->patient->name ?? 'N/A',
                'doctor' => 'Dr. ' . ($doctorName ?? $a->doctor->name ?? 'N/A'),
                'time'   => \Carbon\Carbon::parse($a->appointment_time)->format('h:i A'),
                'type'   => strtoupper($a->type),
                'color'  => $a->type === 'op' ? 'primary' : 'danger',
            ]);
    }

    /** Latest registered patients, mapped for the dashboard widget. */
    public function recentPatients(?int $doctorId = null, ?string $patientType = null)
    {
        return Patient::query()
            ->when($doctorId, fn($q) => $q->whereHas('appointments', fn($aq) => $aq->where('doctor_id', $doctorId)))
            ->when($patientType, fn($q) => $q->where('patient_type', $patientType)->where('status', 'active'))
            ->latest()->take(5)->get()
            ->map(fn($p) => [
                'id'     => $p->id,
                'name'   => $p->name,
                'mrn'    => $p->mrn,
                'status' => $p->status,
            ]);
    }

    /**
     * All values consumed by the dashboard stat-detail modals and side cards.
     * Previously ~40 separate queries were embedded in @php blocks inside
     * admin/dashboard.blade.php and ran on EVERY dashboard load. Now computed
     * here once, cached for 60s, and shared with the view via composer.
     */
    public function detailStats(): array
    {
        return Cache::remember('dashboard.detail_stats', self::CACHE_TTL, function () {
            $threshold   = config('hospital.low_stock', 10);
            $nearExpDays = config('hospital.near_expiry', 30);

            // One grouped query per dimension instead of a COUNT per status.
            $pStatus = Patient::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
            $pType   = Patient::selectRaw('patient_type, COUNT(*) as c')->groupBy('patient_type')->pluck('c', 'patient_type');
            $aToday  = Appointment::whereDate('appointment_date', today())
                ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
            $aTypeToday = Appointment::whereDate('appointment_date', today())
                ->selectRaw('type, COUNT(*) as c')->groupBy('type')->pluck('c', 'type');
            $invAgg = Invoice::selectRaw("status, COUNT(*) as c, SUM(total) as t, SUM(balance) as b")
                ->groupBy('status')->get()->keyBy('status');

            return [
                'patients' => [
                    'total'      => (int) $pStatus->sum(),
                    'active'     => (int) ($pStatus['active'] ?? 0),
                    'discharged' => (int) ($pStatus['discharged'] ?? 0),
                    'deceased'   => (int) ($pStatus['deceased'] ?? 0),
                    'ip'         => (int) ($pType['ip'] ?? 0),
                    'op'         => (int) ($pType['op'] ?? 0),
                    'today'      => Patient::whereDate('created_at', today())->count(),
                    'month'      => Patient::whereMonth('created_at', now()->month)->count(),
                    'activeIp'   => Patient::active()->where('patient_type', 'ip')->count(),
                    'activeOp'   => Patient::active()->where('patient_type', 'op')->count(),
                    'recent'     => Patient::active()->latest()->take(5)->get(['id', 'name', 'mrn', 'status']),
                ],
                'appointments' => [
                    'scheduledToday' => (int) ($aToday['scheduled'] ?? 0),
                    'completedToday' => (int) ($aToday['completed'] ?? 0),
                    'cancelledToday' => (int) ($aToday['cancelled'] ?? 0),
                    'opToday'        => (int) ($aTypeToday['op'] ?? 0),
                    'emergencyToday' => (int) ($aTypeToday['emergency'] ?? 0),
                    'total'          => Appointment::count(),
                    'topDoctors'     => Appointment::with('doctor:id,name,specialization')
                        ->whereMonth('appointment_date', now()->month)
                        ->whereYear('appointment_date', now()->year)
                        ->select('doctor_id', DB::raw('count(*) as total'))
                        ->groupBy('doctor_id')->orderByDesc('total')->take(5)->get(),
                ],
                'wards' => [
                    'total'         => Ward::count(),
                    'totalBeds'     => (int) Ward::sum('total_beds'),
                    'availableBeds' => (int) Ward::sum('available_beds'),
                    'list'          => Ward::take(5)->get(),
                ],
                'doctors' => [
                    'active'   => Doctor::active()->count(),
                    'inactive' => Doctor::where('status', 'inactive')->count(),
                    'recent'   => Doctor::latest()->take(5)->get(),
                ],
                'revenue' => [
                    'total'       => (float) ($invAgg['paid']->t ?? 0),
                    'today'       => (float) Invoice::where('status', 'paid')->whereDate('created_at', today())->sum('total'),
                    'month'       => (float) Invoice::where('status', 'paid')->whereMonth('created_at', now()->month)->sum('total'),
                    'outstanding' => (float) ($invAgg['unpaid']->b ?? 0),
                    'invoices'    => (int) $invAgg->sum('c'),
                    'paidCount'   => (int) ($invAgg['paid']->c ?? 0),
                    'unpaidCount' => (int) ($invAgg['unpaid']->c ?? 0),
                    'unpaidTotal' => (float) ($invAgg['unpaid']->t ?? 0),
                    'pendingList' => Invoice::with('patient:id,name,mrn')->where('status', 'unpaid')->latest()->take(5)->get(),
                ],
                'drugs' => [
                    'total'      => Drug::count(),
                    'lowStock'   => Drug::where('current_stock', '<=', $threshold)->get(),
                    'nearExpiry' => Drug::where('expiry_date', '<=', now()->addDays($nearExpDays))->get(),
                ],
                'pending' => [
                    'consentForms' => \App\Models\ConsentForm::where('status', 'pending')->count(),
                    'referrals'    => \App\Models\Referral::where('status', 'pending')->count(),
                    'labOrders'    => LabOrder::where('status', 'pending')->count(),
                    'invoices'     => (int) ($invAgg['unpaid']->c ?? 0),
                    'rounds'       => RoundAssignment::where('status', 'active')->where('next_round_at', '<=', now())->count(),
                ],
                'staffCount' => \App\Models\User::role(['nurse', 'staff', 'receptionist', 'lab_assistant', 'pharmacist'])->count(),
            ];
        });
    }

    /** MySQL-only DB size lookup for the super-admin health card. */
    public function systemHealth(): array
    {
        $dbSize = Cache::remember('dashboard.db_size', self::CACHE_TTL * 5, function () {
            try {
                return DB::select("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size FROM information_schema.tables WHERE table_schema = DATABASE()")[0]->size ?? 0;
            } catch (\Throwable) {
                return 0; // non-MySQL driver (e.g. sqlite in tests)
            }
        });

        return [
            'db_size'         => $dbSize . ' MB',
            'total_users'     => \App\Models\User::count(),
            'php_version'     => phpversion(),
            'laravel_version' => app()->version(),
            'server_time'     => now()->format('d M Y H:i'),
        ];
    }

    /** User counts per role for the super-admin dashboard. */
    public function usersByRole(): array
    {
        return Cache::remember('dashboard.users_by_role', self::CACHE_TTL, function () {
            $roles = [
                ['super_admin', 'Super Admin', 'danger'],
                ['admin', 'Admin', 'warning'],
                ['doctor', 'Doctor', 'primary'],
                ['nurse', 'Nurse', 'info'],
                ['receptionist', 'Receptionist', 'success'],
                ['lab_assistant', 'Lab Assistant', 'warning'],
                ['pharmacist', 'Pharmacist', 'danger'],
                ['staff', 'Staff', 'secondary'],
                ['patient', 'Patient', 'success'],
            ];

            // One grouped query instead of nine.
            $counts = DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->selectRaw('roles.name as role, COUNT(*) as cnt')
                ->groupBy('roles.name')
                ->pluck('cnt', 'role');

            return collect($roles)->map(fn($r) => [
                'role'  => $r[1],
                'count' => (int) ($counts[$r[0]] ?? 0),
                'color' => $r[2],
            ])->all();
        });
    }
}
