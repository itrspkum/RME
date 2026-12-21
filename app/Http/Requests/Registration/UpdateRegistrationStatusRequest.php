<?php

namespace App\Http\Requests\Registration;

use App\Enums\EncounterStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRegistrationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('registration.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_column(EncounterStatus::cases(), 'value'))],
        ];
    }
}
