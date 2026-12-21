<?php

namespace App\Http\Requests\Emr;

use App\Http\Requests\Emr\Concerns\HasClinicalAssessmentRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreVitalMonitoringRequest extends FormRequest
{
    use HasClinicalAssessmentRules;

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('emr.inpatient.write') ?? false;
    }

    public function rules(): array
    {
        return array_merge([
            'measured_at' => ['nullable', 'date'],
        ], $this->vitalSignRules());
    }
}
