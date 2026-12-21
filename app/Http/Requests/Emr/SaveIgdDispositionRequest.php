<?php

namespace App\Http\Requests\Emr;

use App\Enums\IgdDisposition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveIgdDispositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('emr.igd.write') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'inpatient_room_id' => $this->filled('inpatient_room_id') ? $this->input('inpatient_room_id') : null,
            'inpatient_doctor_id' => $this->filled('inpatient_doctor_id') ? $this->input('inpatient_doctor_id') : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'disposition' => ['required', Rule::in(array_column(IgdDisposition::cases(), 'value'))],
            'disposition_notes' => ['nullable', 'string', 'max:2000'],
            'referred_to' => ['required_if:disposition,rujuk', 'nullable', 'string', 'max:150'],
            'inpatient_room_id' => ['nullable', 'exists:rooms,id'],
            'inpatient_doctor_id' => ['nullable', 'exists:doctors,id'],
        ];
    }
}
