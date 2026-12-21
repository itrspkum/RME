<?php

namespace App\Http\Requests\Casemix;

use Illuminate\Foundation\Http\FormRequest;

class SaveCasemixMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mappings' => ['required', 'array'],
            'mappings.*' => ['nullable', 'string', 'max:80'],
            'custom_delimiter' => ['nullable', 'string', 'max:10'],
            'has_header' => ['nullable', 'boolean'],
            'save_as_profile' => ['nullable', 'boolean'],
            'profile_name' => ['nullable', 'required_if:save_as_profile,1', 'string', 'max:120'],
        ];
    }
}
