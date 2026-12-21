<?php

namespace App\Http\Requests\Emr;

use App\Http\Requests\Emr\Concerns\HasClinicalAssessmentRules;
use Illuminate\Foundation\Http\FormRequest;

class SaveInpatientAssessmentRequest extends FormRequest
{
    use HasClinicalAssessmentRules;

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('emr.inpatient.write') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'room_id' => $this->filled('room_id') ? $this->input('room_id') : null,
            'attending_doctor_id' => $this->filled('attending_doctor_id') ? $this->input('attending_doctor_id') : null,
        ]);
    }

    public function rules(): array
    {
        return array_merge($this->clinicalAssessmentRules(), [
            'room_id' => ['nullable', 'exists:rooms,id'],
            'attending_doctor_id' => ['nullable', 'exists:doctors,id'],
            'admission_diagnosis' => ['nullable', 'string', 'max:1000'],
            'initial_assessment_notes' => ['nullable', 'string', 'max:2000'],
            'fall_risk_level' => ['nullable', 'string', 'max:30'],
            'functional_status' => ['nullable', 'string', 'max:80'],
            'diet_plan' => ['nullable', 'string', 'max:150'],
        ]);
    }
}
