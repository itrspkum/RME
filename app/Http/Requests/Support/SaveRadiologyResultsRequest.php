<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

class SaveRadiologyResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('support.radiology.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'results' => ['required', 'array', 'min:1'],
            'results.*.findings' => ['required', 'string', 'max:4000'],
            'results.*.impression' => ['required', 'string', 'max:2000'],
            'results.*.recommendation' => ['nullable', 'string', 'max:2000'],
            'results.*.radiologist_name' => ['nullable', 'string', 'max:120'],
        ];
    }
}
