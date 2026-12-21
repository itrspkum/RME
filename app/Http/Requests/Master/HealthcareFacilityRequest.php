<?php

namespace App\Http\Requests\Master;

use App\Models\HealthcareFacility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HealthcareFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('master.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_main' => $this->boolean('is_main'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : $this->isMethod('POST'),
        ]);
    }

    public function rules(): array
    {
        $param = $this->route('facility');
        $ignoreId = $param instanceof HealthcareFacility ? $param->id : ($param ? (int) $param : null);

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('healthcare_facilities', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:150'],
            'facility_type' => ['required', 'string', 'max:60'],
            'hospital_class' => ['nullable', 'string', 'max:20'],
            'satusehat_organization_id' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'website' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:15'],
            'is_main' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
