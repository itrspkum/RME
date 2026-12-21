<?php

namespace App\Http\Requests\Documents;

use Illuminate\Foundation\Http\FormRequest;

class SaveMedicalSummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $u = $this->user();

        return (bool) ($u && ($u->hasPermission('emr.outpatient.write') || $u->hasPermission('emr.igd.write') || $u->hasPermission('emr.inpatient.write') || $u->hasPermission('casemix.verify')));
    }

    public function rules(): array
    {
        return [
            'admission_reason' => ['required', 'string', 'max:2000'],
            'clinical_summary' => ['nullable', 'string', 'max:5000'],
            'physical_summary' => ['nullable', 'string', 'max:3000'],
            'supporting_exam_summary' => ['nullable', 'string', 'max:4000'],
            'final_diagnoses_text' => ['required', 'string', 'max:3000'],
            'procedures_text' => ['nullable', 'string', 'max:3000'],
            'medications_text' => ['nullable', 'string', 'max:3000'],
            'discharge_condition' => ['required', 'string', 'max:60'],
            'follow_up_instruction' => ['nullable', 'string', 'max:2000'],
            'follow_up_date' => ['nullable', 'date'],
        ];
    }
}
