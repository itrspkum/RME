<?php

namespace App\Http\Requests\Master;

use App\Models\Polyclinic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PolyclinicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('master.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : $this->isMethod('POST'),
        ]);
    }

    public function rules(): array
    {
        $param = $this->route('polyclinic');
        $ignoreId = $param instanceof Polyclinic ? $param->id : ($param ? (int) $param : null);

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('polyclinics', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:120'],
            'department' => ['nullable', 'string', 'max:80'],
            'floor' => ['nullable', 'string', 'max:30'],
            'phone_ext' => ['nullable', 'string', 'max:20'],
            'daily_quota' => ['required', 'integer', 'min:1', 'max:1000'],
            'satusehat_location_id' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
