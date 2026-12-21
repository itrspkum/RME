<?php

namespace App\Http\Requests\Casemix;

use Illuminate\Foundation\Http\FormRequest;

class UploadCasemixTxtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'txt_file' => ['required', 'file', 'max:51200'], // 50 MB in KB
            'profile_id' => ['nullable', 'integer', 'exists:casemix_parser_profiles,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'txt_file.required' => 'Pilih file TXT hasil ekspor E-Klaim / INA-CBG terlebih dahulu.',
            'txt_file.file' => 'Upload harus berupa berkas yang valid.',
            'txt_file.max' => 'Ukuran file maksimal adalah 50 MB.',
        ];
    }
}
