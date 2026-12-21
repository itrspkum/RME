<?php

namespace Database\Seeders;

use App\Models\CasemixColumnMapping;
use App\Models\CasemixParserProfile;
use Illuminate\Database\Seeder;

class CasemixParserProfileSeeder extends Seeder
{
    public function run(): void
    {
        $profile = CasemixParserProfile::query()->updateOrCreate(
            ['code' => 'eklaim_5_10_unencrypted_tab'],
            [
                'name' => 'E-Klaim / INA-CBG Unencrypted Detail Export (Tab-Delimited)',
                'format_type' => 'eklaim_unencrypted',
                'file_version' => '5.10.x',
                'encoding' => 'UTF-8',
                'delimiter' => "\t",
                'has_header' => true,
                'header_signature' => [
                    'KODE_RS', 'KELAS_RAWAT', 'PTD', 'ADMISSION_DATE', 'DISCHARGE_DATE',
                    'BIRTH_DATE', 'SEX', 'DIAGLIST', 'PROCLIST', 'INACBG',
                    'DESKRIPSI_INACBG', 'TARIF_INACBG', 'TOTAL_TARIF', 'TARIF_RS',
                    'NAMA_PASIEN', 'SEP', 'NOKARTU', 'VERSI_INACBG',
                ],
                'is_system' => true,
                'is_active' => true,
            ]
        );

        $mappings = [
            ['SEP', 'nomor_sep'],
            ['NOKARTU', 'nomor_kartu'],
            ['NAMA_PASIEN', 'nama_pasien'],
            ['BIRTH_DATE', 'tanggal_lahir'],
            ['SEX', 'jenis_kelamin'],
            ['PTD', 'jenis_pelayanan'],
            ['ADMISSION_DATE', 'tanggal_masuk'],
            ['DISCHARGE_DATE', 'tanggal_keluar'],
            ['KELAS_RAWAT', 'kelas_rawat'],
            ['KODE_RS', 'kode_rs'],
            ['DIAGLIST', 'kode_icd10'],
            ['PROCLIST', 'kode_icd9cm'],
            ['INACBG', 'kode_inacbg'],
            ['DESKRIPSI_INACBG', 'deskripsi_inacbg'],
            ['TARIF_INACBG', 'tarif_inacbg'],
            ['TARIF_RS', 'tarif_rs'],
            ['TOTAL_TARIF', 'total_tarif'],
        ];

        foreach ($mappings as $idx => [$src, $target]) {
            CasemixColumnMapping::query()->updateOrCreate(
                [
                    'profile_id' => $profile->id,
                    'source_column' => $src,
                    'record_type' => 'CLAIM',
                ],
                [
                    'target_field' => $target,
                    'sort_order' => $idx,
                ]
            );
        }
    }
}
