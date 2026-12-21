<?php

namespace App\Http\Requests\Master;

use App\Models\Doctor;
use App\Rules\UniqueHashedNik;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('master.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : $this->isMethod('POST'),
            'user_id' => $this->filled('user_id') ? $this->input('user_id') : null,
            'polyclinic_id' => $this->filled('polyclinic_id') ? $this->input('polyclinic_id') : null,
        ]);
    }

    public function rules(): array
    {
        $param = $this->route('doctor');
        $ignoreId = $param instanceof Doctor ? $param->id : ($param ? (int) $param : null);

        return [
            'user_id' => ['nullable', 'exists:users,id'],
            'polyclinic_id' => ['nullable', 'exists:polyclinics,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('doctors', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:150'],
            'specialization' => ['required', 'string', 'max:100'],
            'nik' => ['nullable', 'digits:16', new UniqueHashedNik('doctors', $ignoreId, 'NIK dokter')],
            'nip' => ['nullable', 'string', 'max:50'],
            'sip' => ['nullable', 'string', 'max:80'],
            'str_number' => ['nullable', 'string', 'max:80'],
            'ihs_number' => ['nullable', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'consultation_fee' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
