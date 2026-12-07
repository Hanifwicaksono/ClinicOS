<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ClinicBranch;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Queue;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use App\QueueStatus;
use App\Services\ClinicSetupProgress;
use App\VisitStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Clinic Admin dashboard.
     */
    public function index(Request $request, ClinicSetupProgress $clinicSetupProgress): View
    {
        $clinic = $request->user()->clinic;
        $clinicId = $clinic?->id;
        $timezone = $clinic?->settings?->timezone ?? 'Asia/Jakarta';
        $today = now($timezone)->toDateString();
        $request->merge([
            'from' => $request->input('from') ?? $today,
            'to' => $request->input('to') ?? $today,
        ]);
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'branch' => ['nullable', 'integer', Rule::exists(ClinicBranch::class, 'id')->where('clinic_id', $clinicId)],
        ], [
            'from.date_format' => 'Tanggal awal harus menggunakan format tanggal yang valid.',
            'to.date_format' => 'Tanggal akhir harus menggunakan format tanggal yang valid.',
            'to.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
            'branch.exists' => 'Cabang tidak ditemukan.',
        ]);
        $from = CarbonImmutable::parse($validated['from'] ?? now($timezone)->toDateString(), $timezone)->startOfDay();
        $to = CarbonImmutable::parse($validated['to'] ?? now($timezone)->toDateString(), $timezone)->endOfDay();
        $branchId = isset($validated['branch']) ? (int) $validated['branch'] : null;
        $atBranch = fn (string $scheduleRelation) => fn ($query) => $query->when($branchId !== null, fn ($scoped) => $scoped->whereHas($scheduleRelation, fn ($schedule) => $schedule->where('clinic_branch_id', $branchId)));

        $metrics = [
            'doctors' => $clinicId === null ? 0 : Doctor::query()->where('clinic_id', $clinicId)->where('is_active', true)->count(),
            'receptionists' => $clinicId === null ? 0 : User::query()->where('clinic_id', $clinicId)->role('Receptionist')->where('is_active', true)->count(),
            'services' => $clinicId === null ? 0 : Service::query()->where('clinic_id', $clinicId)->where('is_active', true)->count(),
            'schedules' => $clinicId === null ? 0 : DoctorSchedule::query()
                ->whereHas('doctor', fn ($query) => $query->where('clinic_id', $clinicId))
                ->where('is_active', true)
                ->count(),
        ];

        $recentStaff = User::query()
            ->when($clinicId !== null, fn ($query) => $query->where('clinic_id', $clinicId))
            ->when($clinicId === null, fn ($query) => $query->whereRaw('1 = 0'))
            ->role(['Doctor', 'Receptionist'])
            ->with('roles')
            ->latest()
            ->limit(5)
            ->get();

        $appointmentQuery = Appointment::query()
            ->where('clinic_id', $clinicId)
            ->where('appointment_date', '>=', $from->toDateString())
            ->where('appointment_date', '<', $to->addDay()->toDateString())
            ->tap($atBranch('schedule'));
        $completedVisitQuery = Visit::query()
            ->where('clinic_id', $clinicId)
            ->where('status', VisitStatus::Completed->value)
            ->whereBetween('completed_at', [$from->utc(), $to->utc()])
            ->tap($atBranch('appointment.schedule'));
        $operationalMetrics = [
            'unique_patients' => (clone $appointmentQuery)->distinct()->count('patient_id'),
            'bookings' => (clone $appointmentQuery)->count(),
            'completed_visits' => (clone $completedVisitQuery)->count(),
            'active_queues' => Queue::query()
                ->where('clinic_id', $clinicId)
                ->whereBetween('queue_date', [$from->toDateString(), $to->toDateString()])
                ->whereIn('status', [QueueStatus::Waiting->value, QueueStatus::Called->value, QueueStatus::InProgress->value])
                ->tap($atBranch('schedule'))
                ->count(),
            'service_value' => (float) (clone $completedVisitQuery)->sum('total_amount'),
        ];
        $recentVisits = (clone $completedVisitQuery)
            ->with(['patient:id,name', 'doctor.user:id,name'])
            ->latest('completed_at')
            ->limit(6)
            ->get();

        $activeBranches = ClinicBranch::query()->where('clinic_id', $clinicId)->where('is_active', true)->orderBy('id')->pluck('name', 'id');
        // The report filter bar has no "all" option by design; the dashboard adds it explicitly.
        $branches = $activeBranches->count() > 1 ? ['' => 'Semua cabang'] + $activeBranches->all() : [];

        return view('admin.dashboard', [
            'clinic' => $clinic,
            'metrics' => $metrics,
            'setupSteps' => $clinic === null ? [] : $clinicSetupProgress->steps($clinic),
            'recentStaff' => $recentStaff,
            'operationalMetrics' => $operationalMetrics,
            'recentVisits' => $recentVisits,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'timezone' => $timezone,
            'branchId' => $branchId,
            'branches' => $branches,
        ]);
    }
}
