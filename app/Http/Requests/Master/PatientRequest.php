<?php

namespace App\Http\Requests\Master;

use App\Models\Patient;
use App\Rules\UniqueHashedNik;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) ($user && ($user->hasPermission('master.manage') || $user->hasPermission('registration.manage')));
    }

    protected function prepareForValidation(): void
    {
        $bloodType = $this->input('blood_type');

        $this->merge([
            'blood_type' => ($bloodType === '-' || $bloodType === '') ? null : $bloodType,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : $this->isMethod('POST'),
        ]);
    }

    public function rules(): array
    {
        $param = $this->route('patient');
        $ignoreId = $param instanceof Patient ? $param->id : ($param ? (int) $param : null);

        return [
            'medical_record_number' => [
                'nullable',
                'digits:6',
                Rule::unique('patients', 'medical_record_number')->ignore($ignoreId),
            ],
            'nik' => [
                'nullable',
                'digits:16',
                new UniqueHashedNik('patients', $ignoreId, 'NIK pasien'),
            ],
            'ihs_number' => ['nullable', 'string', 'max:60', Rule::unique('patients', 'ihs_number')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:150'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'blood_type' => ['nullable', Rule::in(['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
            'marital_status' => ['nullable', 'string', 'max:30'],
            'religion' => ['nullable', 'string', 'max:30'],
            'education' => ['nullable', 'string', 'max:50'],
            'occupation' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:1000'],
            'rt' => ['nullable', 'string', 'max:5'],
            'rw' => ['nullable', 'string', 'max:5'],
            'village_name' => ['nullable', 'string', 'max:100'],
            'district_name' => ['nullable', 'string', 'max:100'],
            'regency_name' => ['nullable', 'string', 'max:100'],
            'province_name' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:15'],
            'insurance_type' => ['required', 'string', 'max:40'],
            'insurance_number' => ['nullable', 'string', 'max:60'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:50'],
            'allergy_notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
