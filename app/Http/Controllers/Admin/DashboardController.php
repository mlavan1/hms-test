<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Drug;
use App\Models\DrugDispensing;
use App\Models\FluidLog;
use App\Models\FoodLog;
use App\Models\HospitalSetting;
use App\Models\LabOrder;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\RoundAssignment;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $stats)
    {
    }

    /** Stat-card factory — kills the label/count/target/icon array boilerplate. */
    private function stat(string $label, $count, string $color, string $icon, string $trend, ?string $trendIcon = null): array
    {
        return [
            'label'     => $label,
            'count'     => $count,
            'target'    => $count,
            'color'     => $color,
            'icon'      => $icon,
            'trend'     => $trend,
            'trendIcon' => $trendIcon ?? $icon,
        ];
    }

    private function hospitalSettings()
    {
        return Cache::get('hospital_settings') ?? HospitalSetting::get();
    }

    private function commonStats(array $core): array
    {
        $mainStats = [
            $this->stat('Total Patients', $core['totalPatients'], 'primary', 'tabler-users', 'All registered'),
            $this->stat('Active Patients', $core['activePatients'], 'success', 'tabler-user-check', 'Currently active'),
            $this->stat("Today's Appointments", $core['todayAppointments'], 'warning', 'tabler-calendar', now()->format('d M Y')),
            $this->stat('Available Beds', $core['availableBeds'], 'info', 'tabler-bed', 'Ready for admission'),
        ];

        $currency = config('hospital.currency', 'LKR');

        $secondaryStats = [
            $this->stat('Total Doctors', $core['totalDoctors'], 'primary', 'tabler-stethoscope', 'Active staff', 'tabler-trending-up'),
            $this->stat('Total Revenue', $currency . ' ' . number_format($core['totalRevenue']), 'success', 'tabler-currency-dollar', 'Paid invoices', 'tabler-trending-up'),
            $this->stat('Pending Bills', $core['pendingBills'], 'warning', 'tabler-file-invoice', 'Unpaid invoices', 'tabler-trending-down'),
            $this->stat('Low Stock Drugs', $core['lowStockDrugs'], 'danger', 'tabler-pill', 'Need restock', 'tabler-trending-down'),
        ];

        return [$mainStats, $secondaryStats];
    }

    public function superAdmin()
    {
        $core = $this->stats->coreCounts();
        [$mainStats, $secondaryStats] = $this->commonStats($core);

        $hospitalSettings = $this->hospitalSettings();
        $trends           = $this->stats->monthlyTrends();

        $moduleStatus = [
            ['key' => 'lab',            'name' => 'Laboratory',     'icon' => 'tabler-flask',             'color' => 'warning'],
            ['key' => 'pharmacy',       'name' => 'Pharmacy',       'icon' => 'tabler-pill',              'color' => 'danger'],
            ['key' => 'billing',        'name' => 'Billing',        'icon' => 'tabler-file-invoice',      'color' => 'success'],
            ['key' => 'ward',           'name' => 'Ward',           'icon' => 'tabler-building-hospital', 'color' => 'info'],
            ['key' => 'food_intake',    'name' => 'Food Intake',    'icon' => 'tabler-meat',              'color' => 'warning'],
            ['key' => 'fluid_intake',   'name' => 'Fluid Intake',   'icon' => 'tabler-droplet',           'color' => 'info'],
            ['key' => 'staff_rounds',   'name' => 'Staff Rounds',   'icon' => 'tabler-clock-check',       'color' => 'primary'],
            ['key' => 'consent_forms',  'name' => 'Consent Forms',  'icon' => 'tabler-writing',           'color' => 'secondary'],
            ['key' => 'referrals',      'name' => 'Referrals',      'icon' => 'tabler-transfer',          'color' => 'success'],
            ['key' => 'reports',        'name' => 'Reports',        'icon' => 'tabler-chart-bar',         'color' => 'primary'],
            ['key' => 'patient_portal', 'name' => 'Patient Portal', 'icon' => 'tabler-user-circle',       'color' => 'info'],
        ];

        return view('admin.dashboard', [
            'mainStats'         => $mainStats,
            'secondaryStats'    => $secondaryStats,
            'departments'       => \App\Models\Department::active()->get(),
            'todayAppointments' => $this->stats->todayAppointmentsList(),
            'recentPatients'    => $this->stats->recentPatients(),
            'currentRole'       => 'super_admin',
            'systemHealth'      => $this->stats->systemHealth(),
            'usersByRole'       => $this->stats->usersByRole(),
            'systemAlerts'      => $this->stats->systemAlerts(),
            'moduleStatus'      => $moduleStatus,
            'features'          => $hospitalSettings->features_enabled ?? HospitalSetting::DEFAULT_FEATURES,
            'recentActivity'    => ActivityLog::with('user')->latest()->take(8)->get(),
            'monthlyPatients'   => $trends['patients'],
            'monthlyRevenue'    => $trends['revenue'],
        ]);
    }

    public function admin()
    {
        $core = $this->stats->coreCounts();
        [$mainStats, $secondaryStats] = $this->commonStats($core);
        $trends = $this->stats->monthlyTrends();

        return view('admin.dashboard', [
            'mainStats'         => $mainStats,
            'secondaryStats'    => $secondaryStats,
            'departments'       => \App\Models\Department::active()->get(),
            'todayAppointments' => $this->stats->todayAppointmentsList(),
            'recentPatients'    => $this->stats->recentPatients(),
            'currentRole'       => 'admin',
            'hospitalSettings'  => $this->hospitalSettings(),
            'systemAlerts'      => $this->stats->systemAlerts(),
            'monthlyPatients'   => $trends['patients'],
            'monthlyRevenue'    => $trends['revenue'],
        ]);
    }

    public function reception()
    {
        $core = $this->stats->coreCounts();

        $mainStats = [
            $this->stat("Today's Appointments", $core['todayAppointments'], 'primary', 'tabler-calendar', now()->format('d M Y')),
            $this->stat('Total Patients', $core['totalPatients'], 'success', 'tabler-users', 'All registered'),
            $this->stat('Pending Invoices', $core['pendingBills'], 'warning', 'tabler-file-invoice', 'Unpaid'),
            $this->stat('Available Beds', $core['availableBeds'], 'info', 'tabler-bed', 'Ready'),
        ];

        return view('admin.dashboard', [
            'mainStats'         => $mainStats,
            'secondaryStats'    => [],
            'departments'       => collect([]),
            'todayAppointments' => $this->stats->todayAppointmentsList(),
            'recentPatients'    => $this->stats->recentPatients(),
            'currentRole'       => 'receptionist',
        ]);
    }

    public function doctor()
    {
        $doctorRecord = Doctor::where('email', auth()->user()->email)->first();
        $doctorId     = $doctorRecord?->id;

        $myAppointments    = Appointment::when($doctorId, fn($q) => $q->where('doctor_id', $doctorId))->count();
        $todayAppointments = Appointment::when($doctorId, fn($q) => $q->where('doctor_id', $doctorId))->whereDate('appointment_date', today())->count();
        $myPrescriptions   = Prescription::when($doctorId, fn($q) => $q->where('doctor_id', $doctorId))->count();
        $myLabOrders       = LabOrder::when($doctorId, fn($q) => $q->where('doctor_id', $doctorId))->count();

        $mainStats = [
            $this->stat('My Appointments', $myAppointments, 'primary', 'tabler-calendar', 'Total'),
            $this->stat("Today's Appts", $todayAppointments, 'warning', 'tabler-clock', 'Today'),
            $this->stat('Prescriptions', $myPrescriptions, 'success', 'tabler-pill', 'Total'),
            $this->stat('Lab Orders', $myLabOrders, 'info', 'tabler-flask', 'Total'),
        ];

        return view('admin.dashboard', [
            'mainStats'         => $mainStats,
            'secondaryStats'    => [],
            'departments'       => collect([]),
            'todayAppointments' => $this->stats->todayAppointmentsList($doctorId, $doctorRecord?->name),
            'recentPatients'    => $this->stats->recentPatients($doctorId),
            'currentRole'       => 'doctor',
        ]);
    }

    public function lab()
    {
        $pending   = LabOrder::where('status', 'pending')->count();
        $doneToday = LabOrder::where('status', 'completed')->whereDate('updated_at', today())->count();

        $mainStats = [
            $this->stat('Pending Orders', $pending, 'warning', 'tabler-clock', 'Awaiting'),
            $this->stat('Completed Today', $doneToday, 'success', 'tabler-circle-check', 'Today'),
            $this->stat('Total Orders', LabOrder::count(), 'primary', 'tabler-flask', 'All time'),
            $this->stat('Lab Tests', LabTest::count(), 'info', 'tabler-test-pipe', 'Available'),
        ];

        return view('admin.dashboard', [
            'mainStats'         => $mainStats,
            'secondaryStats'    => [],
            'departments'       => collect([]),
            'todayAppointments' => collect([]),
            'recentPatients'    => collect([]),
            'currentRole'       => 'lab_assistant',
        ]);
    }

    public function pharmacist()
    {
        $lowStockThreshold = config('hospital.low_stock', 10);
        $nearExpiryDays    = config('hospital.near_expiry', 30);

        $lowStock   = Drug::where('current_stock', '<=', $lowStockThreshold)->count();
        $nearExpiry = Drug::where('expiry_date', '<=', now()->addDays($nearExpiryDays))->count();

        $mainStats = [
            $this->stat('Total Drugs', Drug::count(), 'primary', 'tabler-pill', 'In stock'),
            $this->stat('Low Stock', $lowStock, 'danger', 'tabler-alert-triangle', 'Need restock'),
            $this->stat('Dispensed Today', DrugDispensing::whereDate('created_at', today())->count(), 'success', 'tabler-clipboard-list', 'Today'),
            $this->stat('Near Expiry', $nearExpiry, 'warning', 'tabler-calendar-x', "Within {$nearExpiryDays} days"),
        ];

        return view('admin.dashboard', [
            'mainStats'         => $mainStats,
            'secondaryStats'    => [],
            'departments'       => collect([]),
            'todayAppointments' => collect([]),
            'recentPatients'    => collect([]),
            'currentRole'       => 'pharmacist',
        ]);
    }

    public function nurse()
    {
        $userId = auth()->id();

        $overdueRounds    = RoundAssignment::where('staff_id', $userId)->where('status', 'active')->where('next_round_at', '<=', now())->count();
        $todayFoodLogs    = FoodLog::whereDate('log_date', today())->count();
        $todayFluidLogs   = FluidLog::whereDate('log_date', today())->count();
        $admittedPatients = Patient::where('patient_type', 'ip')->active()->count();

        $mainStats = [
            $this->stat('IP Patients', $admittedPatients, 'primary', 'tabler-bed', 'Currently admitted'),
            $this->stat('Overdue Rounds', $overdueRounds, $overdueRounds > 0 ? 'danger' : 'success', 'tabler-clock-exclamation',
                $overdueRounds > 0 ? 'Need attention!' : 'All on track',
                $overdueRounds > 0 ? 'tabler-alert-triangle' : 'tabler-check'),
            $this->stat('Food Logs Today', $todayFoodLogs, 'warning', 'tabler-meat', 'Meals logged'),
            $this->stat('Fluid Logs Today', $todayFluidLogs, 'info', 'tabler-droplet', 'Fluid entries'),
        ];

        return view('admin.dashboard', [
            'mainStats'         => $mainStats,
            'secondaryStats'    => [],
            'departments'       => collect([]),
            'todayAppointments' => $this->stats->todayAppointmentsList(),
            'recentPatients'    => $this->stats->recentPatients(null, 'ip'),
            'currentRole'       => 'nurse',
        ]);
    }

    public function staff()
    {
        $userId = auth()->id();

        $myRounds      = RoundAssignment::where('staff_id', $userId)->where('status', 'active')->count();
        $overdueRounds = RoundAssignment::where('staff_id', $userId)->where('status', 'active')->where('next_round_at', '<=', now())->count();
        $myFoodLogs    = FoodLog::whereDate('log_date', today())->where('logged_by', $userId)->count();
        $myFluidLogs   = FluidLog::whereDate('log_date', today())->where('logged_by', $userId)->count();

        $mainStats = [
            $this->stat('My Assigned Wards', $myRounds, 'primary', 'tabler-building-hospital', 'Active assignments'),
            $this->stat('Overdue Rounds', $overdueRounds, $overdueRounds > 0 ? 'danger' : 'success', 'tabler-clock-exclamation',
                $overdueRounds > 0 ? 'Need attention!' : 'All on track',
                $overdueRounds > 0 ? 'tabler-alert-triangle' : 'tabler-check'),
            $this->stat('My Food Logs Today', $myFoodLogs, 'warning', 'tabler-meat', 'Logged by me'),
            $this->stat('My Fluid Logs Today', $myFluidLogs, 'info', 'tabler-droplet', 'Logged by me'),
        ];

        return view('admin.dashboard', [
            'mainStats'         => $mainStats,
            'secondaryStats'    => [],
            'departments'       => collect([]),
            'todayAppointments' => collect([]),
            'recentPatients'    => $this->stats->recentPatients(null, 'ip'),
            'currentRole'       => 'staff',
        ]);
    }

    public function patient()
    {
        $patientRecord = Patient::where('user_id', auth()->id())->first();

        $appointments = collect([]);
        $total = $today = $labs = 0;

        if ($patientRecord) {
            $appointments = Appointment::with('doctor')
                ->where('patient_id', $patientRecord->id)
                ->orderBy('appointment_date', 'desc')
                ->take(5)->get();

            $total = Appointment::where('patient_id', $patientRecord->id)->count();
            $today = Appointment::where('patient_id', $patientRecord->id)->whereDate('appointment_date', today())->count();
            $labs  = LabOrder::where('patient_id', $patientRecord->id)->count();
        }

        $mainStats = [
            $this->stat('My Appointments', $total, 'primary', 'tabler-calendar', 'Total booked'),
            $this->stat("Today's Appts", $today, 'warning', 'tabler-clock', 'Today'),
            $this->stat('Lab Orders', $labs, 'info', 'tabler-flask', 'Total'),
            [
                'label'     => 'MRN',
                'count'     => $patientRecord?->mrn ?? 'N/A',
                'target'    => 0,
                'color'     => 'success',
                'icon'      => 'tabler-id',
                'trend'     => 'Patient ID',
                'trendIcon' => 'tabler-id',
            ],
        ];

        return view('admin.dashboard', [
            'mainStats'         => $mainStats,
            'secondaryStats'    => [],
            'departments'       => collect([]),
            'todayAppointments' => collect([]),
            'recentPatients'    => collect([]),
            'currentRole'       => 'patient',
            'patientRecord'     => $patientRecord,
            'appointments'      => $appointments,
        ]);
    }
}
