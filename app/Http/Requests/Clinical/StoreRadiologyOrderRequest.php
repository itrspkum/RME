<?php

namespace App\Http\Requests\Clinical;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRadiologyOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $u = $this->user();

        return (bool) ($u && ($u->hasPermission('emr.outpatient.write') || $u->hasPermission('emr.igd.write') || $u->hasPermission('emr.inpatient.write')));
    }

    public function rules(): array
    {
        return [
            'test_ids' => ['required', 'array', 'min:1'],
            'test_ids.*' => ['required', 'exists:radiology_tests,id'],
            'priority' => ['required', Rule::in(['routine', 'cito'])],
            'clinical_indication' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
