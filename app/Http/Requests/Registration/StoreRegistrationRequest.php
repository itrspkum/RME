<?php

namespace App\Http\Requests\Registration;

use App\Enums\EncounterType;
use App\Rules\UniqueHashedNik;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('registration.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $newPatient = $this->input('new_patient', []);
        if (is_array($newPatient) && isset($newPatient['blood_type']) && ($newPatient['blood_type'] === '-' || $newPatient['blood_type'] === '')) {
            $newPatient['blood_type'] = null;
        }

        $this->merge([
            'patient_mode' => $this->input('patient_mode', 'existing'),
            'polyclinic_id' => $this->filled('polyclinic_id') ? $this->input('polyclinic_id') : null,
            'doctor_id' => $this->filled('doctor_id') ? $this->input('doctor_id') : null,
            'room_id' => $this->filled('room_id') ? $this->input('room_id') : null,
            'new_patient' => $newPatient,
        ]);
    }

    public function rules(): array
    {
        $isNew = $this->input('patient_mode') === 'new';

        return [
            'patient_mode' => ['required', Rule::in(['existing', 'new'])],
            'patient_id' => [
                Rule::requiredIf(! $isNew),
                'nullable',
                'exists:patients,id',
            ],
            'new_patient' => [Rule::requiredIf($isNew), 'array'],
            'new_patient.name' => [Rule::requiredIf($isNew), 'nullable', 'string', 'max:150'],
            'new_patient.nik' => [
                'nullable',
                'digits:16',
                new UniqueHashedNik('patients', null, 'NIK pasien'),
            ],
            'new_patient.birth_place' => ['nullable', 'string', 'max:100'],
            'new_patient.birth_date' => [Rule::requiredIf($isNew), 'nullable', 'date', 'before_or_equal:today'],
            'new_patient.gender' => [Rule::requiredIf($isNew), 'nullable', Rule::in(['L', 'P'])],
            'new_patient.blood_type' => ['nullable', Rule::in(['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
            'new_patient.marital_status' => ['nullable', 'string', 'max:30'],
            'new_patient.phone' => ['nullable', 'string', 'max:30'],
            'new_patient.address' => ['nullable', 'string', 'max:1000'],
            'new_patient.regency_name' => ['nullable', 'string', 'max:100'],
            'new_patient.province_name' => ['nullable', 'string', 'max:100'],
            'new_patient.insurance_type' => ['nullable', 'string', 'max:40'],
            'new_patient.insurance_number' => ['nullable', 'string', 'max:60'],
            'new_patient.allergy_notes' => ['nullable', 'string', 'max:1000'],

            'registration_date' => ['nullable', 'date'],
            'service_type' => ['required', Rule::in(array_column(EncounterType::cases(), 'value'))],
            'polyclinic_id' => ['required_if:service_type,rawat_jalan', 'nullable', 'exists:polyclinics,id'],
            'doctor_id' => ['nullable', 'exists:doctors,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'payment_type' => ['required', Rule::in(['Umum', 'BPJS', 'Asuransi Lain'])],
            'insurance_number' => ['nullable', 'string', 'max:60'],
            'sep_number' => ['nullable', 'string', 'max:50'],
            'referral_source' => ['nullable', 'string', 'max:120'],
            'chief_complaint_initial' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
