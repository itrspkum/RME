<?php

namespace App\Http\Requests\Emr;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicationAdministrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('emr.inpatient.write') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'medication_id' => $this->filled('medication_id') ? $this->input('medication_id') : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'medication_id' => ['nullable', 'exists:medications,id'],
            'medication_name' => ['required_without:medication_id', 'nullable', 'string', 'max:150'],
            'dose' => ['required', 'string', 'max:80'],
            'route' => ['required', Rule::in(['Oral', 'IV', 'IM', 'SC', 'Topikal', 'Inhalasi', 'Rektal'])],
            'administered_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['given', 'held', 'refused'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
