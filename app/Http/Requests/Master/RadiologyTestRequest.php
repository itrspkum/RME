<?php

namespace App\Http\Requests\Master;

use App\Models\RadiologyTest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RadiologyTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) ($user && ($user->hasPermission('master.manage') || $user->hasPermission('support.radiology.manage')));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : $this->isMethod('POST'),
        ]);
    }

    public function rules(): array
    {
        $param = $this->route('radiologyTest');
        $ignoreId = $param instanceof RadiologyTest ? $param->id : ($param ? (int) $param : null);

        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('radiology_tests', 'code')->ignore($ignoreId)],
            'loinc_code' => ['nullable', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'modality' => ['required', Rule::in(['X-Ray', 'USG', 'CT-Scan', 'MRI', 'EKG', 'Mamografi', 'Lainnya'])],
            'tariff' => ['required', 'numeric', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
