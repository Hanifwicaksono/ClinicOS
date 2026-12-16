<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDoctorScheduleRequest;
use App\Http\Requests\UpdateDoctorScheduleRequest;
use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DoctorScheduleController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', DoctorSchedule::class);

        $schedules = DoctorSchedule::query()
            ->whereHas('doctor', fn ($query) => $query->where('clinic_id', request()->user()->clinic_id))
            ->with(['doctor.user', 'branch:id,name'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->paginate(20);

        return view('admin.schedules.index', compact('schedules'));
    }

    public function create(): View
    {
        $this->authorize('create', DoctorSchedule::class);

        return view('admin.schedules.form', [
            'doctors' => $this->clinicDoctors(),
            'branches' => $this->clinicBranches(),
        ]);
    }

    public function store(
        StoreDoctorScheduleRequest $request,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $auditLogger): void {
            $schedule = DoctorSchedule::query()->create($request->validated());
            $auditLogger->record($request->user(), 'doctor_schedule.created', $schedule);
        });

        return $this->redirectToIndexOrSetup($request, 'admin.doctor-schedules.index')
            ->with('status', 'Jadwal dokter berhasil ditambahkan.');
    }

    public function edit(DoctorSchedule $doctorSchedule): View
    {
        $this->authorize('update', $doctorSchedule);

        return view('admin.schedules.form', [
            'schedule' => $doctorSchedule,
            'doctors' => $this->clinicDoctors(),
            'branches' => $this->clinicBranches(),
        ]);
    }

    public function update(
        UpdateDoctorScheduleRequest $request,
        DoctorSchedule $doctorSchedule,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $doctorSchedule, $auditLogger): void {
            Clinic::query()->lockForUpdate()->findOrFail($request->user()->clinic_id);
            $schedule = DoctorSchedule::query()->lockForUpdate()->findOrFail($doctorSchedule->id);
            $this->authorize('update', $schedule);
            $data = $request->validated();
            if ($schedule->appointments()->exists() || $schedule->queues()->exists()) {
                $original = ['doctor_id' => $schedule->doctor_id, 'clinic_branch_id' => $schedule->clinic_branch_id, 'day_of_week' => $schedule->day_of_week,
                    'start_time' => substr($schedule->start_time, 0, 5), 'end_time' => substr($schedule->end_time, 0, 5)];
                foreach ($original as $field => $value) {
                    if ((string) $data[$field] !== (string) $value) {
                        throw ValidationException::withMessages([
                            $field => 'Dokter, cabang, hari, dan jam sesi yang sudah memiliki booking atau antrean tidak dapat diganti. Buat sesi baru untuk perubahan jadwal.',
                        ]);
                    }
                }
            }
            $schedule->update($data);
            $auditLogger->record($request->user(), 'doctor_schedule.updated', $schedule);
        }, 3);

        return redirect()->route('admin.doctor-schedules.index')
            ->with('status', 'Jadwal dokter berhasil diperbarui.');
    }

    /** @return Collection<int, ClinicBranch> */
    private function clinicBranches(): Collection
    {
        return ClinicBranch::query()
            ->where('clinic_id', request()->user()->clinic_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /** @return Collection<int, Doctor> */
    private function clinicDoctors(): Collection
    {
        return Doctor::query()
            ->where('clinic_id', request()->user()->clinic_id)
            ->where('is_active', true)
            ->with('user')
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->get()
            ->sortBy('user.name')
            ->values();
    }
}
