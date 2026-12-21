<?php

namespace App\Http\Requests\Emr;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCpptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('emr.inpatient.write') ?? false;
    }

    public function rules(): array
    {
        return [
            'profession' => ['required', Rule::in(['Dokter', 'Perawat', 'Bidan', 'Farmasi', 'Gizi'])],
            'recorded_at' => ['nullable', 'date'],
            'subjective' => ['nullable', 'string', 'max:3000'],
            'objective' => ['nullable', 'string', 'max:3000'],
            'assessment' => ['required', 'string', 'max:3000'],
            'planning' => ['nullable', 'string', 'max:3000'],
            'instruction' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
