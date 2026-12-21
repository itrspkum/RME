<?php

namespace App\Http\Requests\Clinical;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        $u = $this->user();

        return (bool) ($u && ($u->hasPermission('emr.outpatient.write') || $u->hasPermission('emr.igd.write') || $u->hasPermission('emr.inpatient.write')));
    }

    public function rules(): array
    {
        return [
            'icd10_id' => ['required', 'exists:icd10_codes,id'],
            'diagnosis_type' => ['required', Rule::in(['primary', 'secondary'])],
            'clinical_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
