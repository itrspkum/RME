<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IcdCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('master.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'type' => $this->input('type', 'icd10'),
            'code' => strtoupper(trim((string) $this->input('code'))),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : $this->isMethod('POST'),
        ]);
    }

    public function rules(): array
    {
        $type = $this->input('type', 'icd10');
        $table = $type === 'icd9cm' ? 'icd9cm_codes' : 'icd10_codes';
        $ignoreId = $this->route('id') ? (int) $this->route('id') : null;

        return [
            'type' => ['required', Rule::in(['icd10', 'icd9cm'])],
            'code' => ['required', 'string', 'max:20', Rule::unique($table, 'code')->ignore($ignoreId)],
            'name_en' => ['required', 'string', 'max:255'],
            'name_id' => ['nullable', 'string', 'max:255'],
            'chapter' => ['nullable', 'string', 'max:120'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
