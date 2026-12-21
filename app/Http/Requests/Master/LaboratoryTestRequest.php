<?php

namespace App\Http\Requests\Master;

use App\Models\LaboratoryTest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LaboratoryTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) ($user && ($user->hasPermission('master.manage') || $user->hasPermission('support.lab.manage')));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : $this->isMethod('POST'),
        ]);
    }

    public function rules(): array
    {
        $param = $this->route('labTest');
        $ignoreId = $param instanceof LaboratoryTest ? $param->id : ($param ? (int) $param : null);

        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('laboratory_tests', 'code')->ignore($ignoreId)],
            'loinc_code' => ['nullable', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'specimen_type' => ['required', 'string', 'max:60'],
            'unit' => ['nullable', 'string', 'max:40'],
            'normal_range' => ['nullable', 'string', 'max:120'],
            'tariff' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
