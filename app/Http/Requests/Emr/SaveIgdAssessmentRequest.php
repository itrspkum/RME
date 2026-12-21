<?php

namespace App\Http\Requests\Emr;

use App\Http\Requests\Emr\Concerns\HasClinicalAssessmentRules;
use Illuminate\Foundation\Http\FormRequest;

class SaveIgdAssessmentRequest extends FormRequest
{
    use HasClinicalAssessmentRules;

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('emr.igd.write') ?? false;
    }

    public function rules(): array
    {
        return $this->clinicalAssessmentRules();
    }
}
