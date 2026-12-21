<?php

namespace App\Http\Requests\Documents;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicalDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $u = $this->user();

        return (bool) ($u && ($u->hasPermission('documents.view') || $u->hasPermission('emr.outpatient.write')));
    }

    public function rules(): array
    {
        return [
            'document_type' => ['required', Rule::in(['surat_rujukan', 'surat_sakit', 'surat_sehat'])],
            'title' => ['required', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'payload' => ['nullable', 'array'],
            'payload.destination_hospital' => ['nullable', 'string', 'max:150'],
            'payload.destination_department' => ['nullable', 'string', 'max:120'],
            'payload.rest_days' => ['nullable', 'integer', 'min:1', 'max:60'],
            'payload.start_date' => ['nullable', 'date'],
            'payload.end_date' => ['nullable', 'date'],
            'payload.health_purpose' => ['nullable', 'string', 'max:200'],
        ];
    }
}
