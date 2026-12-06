<?php

namespace App\Http\Requests;

use App\Models\ClinicBranch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreClinicBranchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', ClinicBranch::class);
    }

    /**
     * An empty slug keeps the current one when editing; a new branch gets one from its name.
     */
    protected function prepareForValidation(): void
    {
        $slug = Str::lower(trim((string) $this->input('slug')));
        $branch = $this->route('branch');

        $this->merge(['slug' => $slug === '' ? ($branch instanceof ClinicBranch ? $branch->slug : null) : $slug]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique(ClinicBranch::class)
                    ->where('clinic_id', $this->user()->clinic_id)
                    ->ignore($this->route('branch')),
            ],
            'slug' => [
                'nullable', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique(ClinicBranch::class)
                    ->where('clinic_id', $this->user()->clinic_id)
                    ->ignore($this->route('branch')),
            ],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'opening_time' => ['nullable', 'date_format:H:i', 'required_with:closing_time', 'before:closing_time'],
            'closing_time' => ['nullable', 'date_format:H:i', 'required_with:opening_time', 'after:opening_time'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Alamat link hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'opening_time.required_with' => 'Isi jam buka dan jam tutup, atau kosongkan keduanya untuk memakai jam klinik.',
            'closing_time.required_with' => 'Isi jam buka dan jam tutup, atau kosongkan keduanya untuk memakai jam klinik.',
        ];
    }
}
