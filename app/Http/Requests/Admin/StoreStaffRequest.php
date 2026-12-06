<?php

namespace App\Http\Requests\Admin;

use App\Models\ClinicBranch;
use App\Models\Service;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreStaffRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', [User::class, $this->input('role')]);
    }

    /**
     * A clinic with a single active branch hides the branch choice, so assign that branch.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('branch_ids')) {
            $activeBranchIds = ClinicBranch::query()->where('clinic_id', $this->user()->clinic_id)->where('is_active', true)->pluck('id');
            if ($activeBranchIds->count() === 1) {
                $this->merge(['branch_ids' => $activeBranchIds->all()]);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['branch_ids.required' => 'Pilih minimal satu cabang tugas.'];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', Rule::in(['Doctor', 'Receptionist'])],
            'specialization' => ['nullable', 'required_if:role,Doctor', 'string', 'max:150'],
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
}
