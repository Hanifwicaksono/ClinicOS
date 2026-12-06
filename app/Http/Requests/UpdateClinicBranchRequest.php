<?php

namespace App\Http\Requests;

use App\Models\ClinicBranch;
use App\Models\DoctorSchedule;
use Illuminate\Validation\Validator;

class UpdateClinicBranchRequest extends StoreClinicBranchRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('branch'));
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var ClinicBranch $branch */
            $branch = $this->route('branch');

            if (! $validator->errors()->hasAny(['opening_time', 'closing_time'])) {
                $this->rejectHoursThatExcludeActiveSchedules($validator, $branch);
            }

            if ($this->boolean('is_active') || ! $branch->is_active) {
                return;
            }

            if ($branch->doctorSchedules()->where('is_active', true)->exists()) {
                $validator->errors()->add('is_active', 'Cabang masih dipakai jadwal aktif. Nonaktifkan atau pindahkan jadwalnya terlebih dahulu.');
            } elseif (! ClinicBranch::query()->where('clinic_id', $branch->clinic_id)->where('is_active', true)->whereKeyNot($branch->getKey())->exists()) {
                $validator->errors()->add('is_active', 'Klinik harus memiliki minimal satu cabang aktif.');
            }
        }];
    }

    private function rejectHoursThatExcludeActiveSchedules(Validator $validator, ClinicBranch $branch): void
    {
        $newHours = new ClinicBranch($this->only(['opening_time', 'closing_time']));
        $settings = $this->user()->clinic?->settings;

        $conflicts = $branch->doctorSchedules()
            ->where('is_active', true)
            ->with('doctor.user:id,name')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->reject(fn (DoctorSchedule $schedule): bool => $newHours->allowsSession($settings, $schedule->start_time, $schedule->end_time))
            ->map(fn (DoctorSchedule $schedule): string => sprintf(
                '%s %s–%s (%s)',
                $schedule->day_name,
                substr($schedule->start_time, 0, 5),
                substr($schedule->end_time, 0, 5),
                $schedule->doctor->user->name,
            ));

        if ($conflicts->isNotEmpty()) {
            $validator->errors()->add('opening_time', 'Jam baru tidak mencakup jadwal aktif berikut: '.$conflicts->join(', ').'. Ubah atau nonaktifkan jadwalnya terlebih dahulu.');
        }
    }
}
