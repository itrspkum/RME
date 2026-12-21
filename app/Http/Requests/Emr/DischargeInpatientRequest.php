<?php

namespace App\Http\Requests\Emr;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DischargeInpatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('emr.inpatient.write') ?? false;
    }

    public function rules(): array
    {
        return [
            'discharge_condition' => ['required', Rule::in(['Sembuh', 'Membaik', 'Pulang Paksa', 'Dirujuk', 'Meninggal'])],
            'discharge_diagnosis' => ['required', 'string', 'max:2000'],
            'discharge_summary' => ['required', 'string', 'max:4000'],
            'discharge_instructions' => ['nullable', 'string', 'max:3000'],
            'follow_up_date' => ['nullable', 'date'],
            'discharged_at' => ['nullable', 'date'],
        ];
    }
}
