<?php

namespace App\Http\Requests\Clinical;

use Illuminate\Foundation\Http\FormRequest;

class StoreProcedureRequest extends FormRequest
{
    public function authorize(): bool
    {
        $u = $this->user();

        return (bool) ($u && ($u->hasPermission('emr.outpatient.write') || $u->hasPermission('emr.igd.write') || $u->hasPermission('emr.inpatient.write')));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'medical_action_id' => $this->filled('medical_action_id') ? $this->input('medical_action_id') : null,
            'icd9cm_id' => $this->filled('icd9cm_id') ? $this->input('icd9cm_id') : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'medical_action_id' => ['nullable', 'exists:medical_actions,id'],
            'icd9cm_id' => ['nullable', 'exists:icd9cm_codes,id'],
            'procedure_name' => ['required_without_all:medical_action_id,icd9cm_id', 'nullable', 'string', 'max:200'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'tariff' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
