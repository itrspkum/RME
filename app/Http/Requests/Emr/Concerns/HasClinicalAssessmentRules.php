<?php

namespace App\Http\Requests\Emr\Concerns;

trait HasClinicalAssessmentRules
{
    /**
     * @return array<string, array<int, string>>
     */
    protected function vitalSignRules(): array
    {
        return [
            'systolic_bp' => ['nullable', 'integer', 'min:40', 'max:300'],
            'diastolic_bp' => ['nullable', 'integer', 'min:20', 'max:200'],
            'heart_rate' => ['nullable', 'integer', 'min:20', 'max:250'],
            'respiratory_rate' => ['nullable', 'integer', 'min:5', 'max:80'],
            'temperature' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'spo2' => ['nullable', 'integer', 'min:30', 'max:100'],
            'weight_kg' => ['nullable', 'numeric', 'min:0.5', 'max:400'],
            'height_cm' => ['nullable', 'numeric', 'min:20', 'max:260'],
            'pain_scale' => ['nullable', 'integer', 'min:0', 'max:10'],
            'consciousness' => ['nullable', 'string', 'max:50'],
            'vital_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function clinicalAssessmentRules(): array
    {
        return array_merge([
            'chief_complaint' => ['required', 'string', 'max:2000'],
            'history_of_present_illness' => ['nullable', 'string', 'max:4000'],
            'past_medical_history' => ['nullable', 'string', 'max:2000'],
            'family_history' => ['nullable', 'string', 'max:2000'],
            'allergy_history' => ['nullable', 'string', 'max:1000'],
            'medication_history' => ['nullable', 'string', 'max:2000'],
            'psychosocial_history' => ['nullable', 'string', 'max:2000'],

            'general_appearance' => ['nullable', 'string', 'max:100'],
            'gcs_eye' => ['nullable', 'integer', 'min:1', 'max:4'],
            'gcs_verbal' => ['nullable', 'integer', 'min:1', 'max:5'],
            'gcs_motor' => ['nullable', 'integer', 'min:1', 'max:6'],
            'head_neck' => ['nullable', 'string', 'max:2000'],
            'thorax_cardio_pulmo' => ['nullable', 'string', 'max:2000'],
            'abdomen' => ['nullable', 'string', 'max:2000'],
            'extremities' => ['nullable', 'string', 'max:2000'],
            'neurological' => ['nullable', 'string', 'max:2000'],
            'skin_integument' => ['nullable', 'string', 'max:2000'],
            'other_findings' => ['nullable', 'string', 'max:2000'],

            'soap_subjective' => ['nullable', 'string', 'max:4000'],
            'soap_objective' => ['nullable', 'string', 'max:4000'],
            'soap_assessment' => ['nullable', 'string', 'max:4000'],
            'soap_planning' => ['nullable', 'string', 'max:4000'],
            'therapy_plan' => ['nullable', 'string', 'max:4000'],
            'patient_education' => ['nullable', 'string', 'max:2000'],
            'follow_up_instruction' => ['nullable', 'string', 'max:1000'],
            'follow_up_date' => ['nullable', 'date'],
        ], $this->vitalSignRules());
    }
}
