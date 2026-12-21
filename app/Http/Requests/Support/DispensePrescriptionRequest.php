<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class DispensePrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('support.pharmacy.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'quantities' => ['nullable', 'array'],
            'quantities.*' => ['integer', 'min:0', 'max:10000'],
        ];
    }
}
