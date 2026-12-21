<?php

namespace App\Http\Requests\Master;

use App\Models\Medication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) ($user && ($user->hasPermission('master.manage') || $user->hasPermission('support.pharmacy.manage')));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_formulary' => $this->has('is_formulary') ? $this->boolean('is_formulary') : $this->isMethod('POST'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : $this->isMethod('POST'),
        ]);
    }

    public function rules(): array
    {
        $param = $this->route('medication');
        $ignoreId = $param instanceof Medication ? $param->id : ($param ? (int) $param : null);

        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('medications', 'code')->ignore($ignoreId)],
            'kfa_code' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:150'],
            'generic_name' => ['nullable', 'string', 'max:150'],
            'dosage_form' => ['required', 'string', 'max:60'],
            'strength' => ['nullable', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:30'],
            'category' => ['nullable', 'string', 'max:80'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_formulary' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
