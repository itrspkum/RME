<?php

namespace App\Http\Requests\Satusehat;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSatusehatConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('satusehat.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'simulation_mode' => $this->boolean('simulation_mode'),
        ]);
    }

    public function rules(): array
    {
        return [
            'environment' => ['required', Rule::in(['sandbox', 'production'])],
            'organization_id' => ['required', 'string', 'max:100'],
            'client_id' => ['nullable', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:255'],
            'auth_url' => ['required', 'url', 'max:255'],
            'fhir_base_url' => ['required', 'url', 'max:255'],
            'simulation_mode' => ['required', 'boolean'],
        ];
    }
}
