<?php

namespace App\Http\Requests\Emr;

use App\Enums\TriageLevel;
use App\Http\Requests\Emr\Concerns\HasClinicalAssessmentRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveIgdTriageRequest extends FormRequest
{
    use HasClinicalAssessmentRules;

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('emr.igd.write') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'trauma_case' => $this->boolean('trauma_case'),
        ]);
    }

    public function rules(): array
    {
        return array_merge([
            'triage_level' => ['required', Rule::in(array_column(TriageLevel::cases(), 'value'))],
            'arrival_mode' => ['required', 'string', 'max:50'],
            'trauma_case' => ['required', 'boolean'],
            'airway_status' => ['required', 'string', 'max:100'],
            'breathing_status' => ['required', 'string', 'max:100'],
            'circulation_status' => ['required', 'string', 'max:100'],
            'chief_complaint' => ['required', 'string', 'max:2000'],
            'allergy_history' => ['nullable', 'string', 'max:1000'],
            'gcs_eye' => ['nullable', 'integer', 'min:1', 'max:4'],
            'gcs_verbal' => ['nullable', 'integer', 'min:1', 'max:5'],
            'gcs_motor' => ['nullable', 'integer', 'min:1', 'max:6'],
        ], $this->vitalSignRules());
    }
}
