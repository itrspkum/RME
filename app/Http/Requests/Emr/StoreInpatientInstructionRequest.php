<?php

namespace App\Http\Requests\Emr;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInpatientInstructionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('emr.inpatient.write') ?? false;
    }

    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(['Medikamentosa', 'Observasi', 'Diet', 'Mobilisasi', 'Penunjang', 'Konsultasi'])],
            'instruction' => ['required', 'string', 'max:2000'],
            'frequency' => ['nullable', 'string', 'max:60'],
        ];
    }
}
