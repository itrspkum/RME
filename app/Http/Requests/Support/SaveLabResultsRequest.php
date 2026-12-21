<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class SaveLabResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('support.lab.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'results' => ['required', 'array', 'min:1'],
            'results.*.result_value' => ['required', 'string', 'max:150'],
            'results.*.is_abnormal' => ['nullable', 'boolean'],
            'results.*.interpretation' => ['nullable', 'string', 'max:100'],
            'results.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
