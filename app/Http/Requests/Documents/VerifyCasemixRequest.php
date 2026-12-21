<?php

namespace App\Http\Requests\Documents;

use Illuminate\Foundation\Http\FormRequest;

class VerifyCasemixRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('casemix.verify') ?? false;
    }

    public function rules(): array
    {
        return [
            'ina_cbg_code' => ['nullable', 'string', 'max:40'],
            'casemix_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
