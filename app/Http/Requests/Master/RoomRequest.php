<?php

namespace App\Http\Requests\Master;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomRequest extends FormRequest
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
        $param = $this->route('room');
        $ignoreId = $param instanceof Room ? $param->id : ($param ? (int) $param : null);

        return [
            'polyclinic_id' => ['nullable', 'exists:polyclinics,id'],
            'room_code' => ['required', 'string', 'max:30', Rule::unique('rooms', 'room_code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:120'],
            'room_type' => ['required', Rule::in(['rawat_inap', 'poli', 'igd', 'icu', 'operasi', 'penunjang'])],
            'ward_name' => ['nullable', 'string', 'max:80'],
            'class_name' => ['nullable', 'string', 'max:40'],
            'floor' => ['nullable', 'string', 'max:30'],
            'bed_capacity' => ['required', 'integer', 'min:0', 'max:500'],
            'occupied_beds' => ['required', 'integer', 'min:0', 'lte:bed_capacity'],
            'daily_tariff' => ['required', 'numeric', 'min:0'],
            'satusehat_location_id' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
