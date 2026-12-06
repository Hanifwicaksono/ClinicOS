<?php

namespace App\Http\Requests;

use App\Models\ClinicBranch;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDoctorScheduleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $schedule = $this->route('doctor_schedule');

        return $schedule instanceof DoctorSchedule
            ? $this->user()->can('update', $schedule)
            : $this->user()->can('create', DoctorSchedule::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'doctor_id' => [
                'required',
                Rule::exists(Doctor::class, 'id')->where('clinic_id', $this->user()->clinic_id),
            ],
            'clinic_branch_id' => [
                'required',
                Rule::exists(ClinicBranch::class, 'id')
                    ->where('clinic_id', $this->user()->clinic_id)
                    ->where('is_active', true),
            ],
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i', 'before:end_time'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'quota' => ['required', 'integer', 'min:1', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $branch = ClinicBranch::query()->findOrFail($this->integer('clinic_branch_id'));
            $current = $this->route('doctor_schedule');
            $isNewPlacement = ! $current instanceof DoctorSchedule
                || $current->clinic_branch_id !== $branch->id
                || $current->doctor_id !== $this->integer('doctor_id');
            $doctorUserId = Doctor::query()->whereKey($this->integer('doctor_id'))->value('user_id');

            // Only a new doctor/branch pairing is checked, so editing the quota of an existing session never gets stuck.
            if ($isNewPlacement && ! $branch->users()->whereKey($doctorUserId)->exists()) {
                $validator->errors()->add('clinic_branch_id', 'Dokter belum ditugaskan di cabang ini. Tambahkan cabang ini di data staf dokter terlebih dahulu.');
            }

            if (! $branch->allowsSession($this->user()->clinic?->settings, $this->string('start_time')->toString(), $this->string('end_time')->toString())) {
                [$opening, $closing] = $branch->hours($this->user()->clinic?->settings);
                $validator->errors()->add('start_time', "Jadwal harus berada di dalam jam operasional cabang ({$opening}–{$closing}).");
            }

            $schedule = $this->route('doctor_schedule');
            $overlap = DoctorSchedule::query()
                ->where('doctor_id', $this->integer('doctor_id'))
                ->where('day_of_week', $this->integer('day_of_week'))
                ->where('start_time', '<', $this->string('end_time')->toString())
                ->where('end_time', '>', $this->string('start_time')->toString())
                ->when(
                    $schedule instanceof DoctorSchedule,
                    fn ($query) => $query->whereKeyNot($schedule->getKey()),
                )
                ->exists();

            if ($overlap) {
                $validator->errors()->add('start_time', 'Jadwal bertabrakan dengan sesi dokter yang sudah ada.');
            }
        });
    }
}
