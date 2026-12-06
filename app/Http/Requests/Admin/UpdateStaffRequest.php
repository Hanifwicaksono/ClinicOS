<?php

namespace App\Http\Requests\Admin;

use App\Models\ClinicBranch;
use App\Models\Service;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/** Shares the single-branch default and messages with {@see StoreStaffRequest}. */
class UpdateStaffRequest extends StoreStaffRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('staff'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $staff = $this->route('staff');

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($staff)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', Password::defaults()],
            'is_active' => ['required', 'boolean'],
            'specialization' => [$staff->hasRole('Doctor') ? 'required' : 'nullable', 'string', 'max:150'],
            'license_number' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1500'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => [
                'integer',
                Rule::exists(Service::class, 'id')->where('clinic_id', $this->user()->clinic_id),
            ],
            'branch_ids' => ['required', 'array', 'min:1'],
            'branch_ids.*' => [
                'integer', 'distinct',
                Rule::exists(ClinicBranch::class, 'id')->where('clinic_id', $this->user()->clinic_id)->where('is_active', true),
            ],
        ];
    }

    /**
     * A doctor keeps every branch that still has one of their active schedules.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $doctor = $this->route('staff')->doctor;
            if ($validator->errors()->isNotEmpty() || $doctor === null) {
                return;
            }

            $stillScheduled = ClinicBranch::query()
                ->whereIn('id', $doctor->schedules()->where('is_active', true)->select('clinic_branch_id'))
                ->whereNotIn('id', array_map('intval', $this->input('branch_ids', [])))
                ->orderBy('name')
                ->pluck('name');

            if ($stillScheduled->isNotEmpty()) {
                $validator->errors()->add('branch_ids', 'Dokter masih punya jadwal aktif di '.$stillScheduled->join(', ').'. Nonaktifkan atau pindahkan jadwalnya terlebih dahulu.');
            }
        }];
    }
}
