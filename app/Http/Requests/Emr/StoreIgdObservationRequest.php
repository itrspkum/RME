<?php

namespace App\Http\Requests\Emr;

use App\Http\Requests\Emr\Concerns\HasClinicalAssessmentRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreIgdObservationRequest extends FormRequest
{
    use HasClinicalAssessmentRules;

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('emr.igd.write') ?? false;
    }

    public function rules(): array
    {
        return array_merge([
            'observed_at' => ['nullable', 'date'],
            'emergency_action' => ['required', 'string', 'max:2000'],
            'response_notes' => ['nullable', 'string', 'max:2000'],
        ], $this->vitalSignRules());
    }
}
