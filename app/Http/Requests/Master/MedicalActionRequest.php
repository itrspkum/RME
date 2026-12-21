<?php

namespace App\Http\Requests\Master;

use App\Models\MedicalAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicalActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('master.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : $this->isMethod('POST'),
            'polyclinic_id' => $this->filled('polyclinic_id') ? $this->input('polyclinic_id') : null,
        ]);
    }

    public function rules(): array
    {
        $param = $this->route('action');
        $ignoreId = $param instanceof MedicalAction ? $param->id : ($param ? (int) $param : null);

        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('medical_actions', 'code')->ignore($ignoreId)],
            'icd9cm_code' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'polyclinic_id' => ['nullable', 'exists:polyclinics,id'],
            'tariff' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
