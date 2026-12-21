<?php

namespace Database\Seeders;

use App\Models\HospitalSetting;
use Illuminate\Database\Seeder;

class HospitalSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'hospital_name', 'value' => 'RS PKU Muhammadiyah Pamotan', 'group' => 'hospital', 'description' => 'Nama resmi rumah sakit'],
            ['key' => 'hospital_code', 'value' => '3171001', 'group' => 'hospital', 'description' => 'Kode Fasyankes Kemkes'],
            ['key' => 'hospital_address', 'value' => 'Jl. Kesehatan Raya No. 100, Jakarta', 'group' => 'hospital', 'description' => 'Alamat lengkap rumah sakit'],
            ['key' => 'hospital_phone', 'value' => '(021) 555-0199', 'group' => 'hospital', 'description' => 'Nomor telepon rumah sakit'],
            ['key' => 'satusehat_env', 'value' => 'sandbox', 'group' => 'satusehat', 'description' => 'Environment aktif integrasi SATUSEHAT'],
            ['key' => 'session_timeout_minutes', 'value' => '30', 'group' => 'security', 'description' => 'Batas waktu idle sesi pengguna (menit)'],
        ];

        foreach ($settings as $item) {
            HospitalSetting::setValue(
                $item['key'],
                $item['value'],
                $item['group'],
                false,
                $item['description']
            );
        }
    }
}
