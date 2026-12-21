<?php

namespace Database\Seeders;

use App\Enums\EncounterType;
use App\Models\Encounter;
use App\Models\MedicalSummary;
use App\Models\User;
use App\Services\MedicalDocumentService;
use Illuminate\Database\Seeder;

class MedicalDocumentSeeder extends Seeder
{
    public function run(): void
    {
        if (MedicalSummary::withTrashed()->exists()) {
            return;
        }

        $doctor = User::query()->where('username', 'dr.hendra')->first();
        $casemix = User::query()->where('username', 'casemix.nadia')->first();
        $outpatientEnc = Encounter::query()->where('encounter_type', EncounterType::RAWAT_JALAN->value)->first();

        if (! $doctor || ! $casemix || ! $outpatientEnc) {
            return;
        }

        $service = app(MedicalDocumentService::class);
        $summary = $service->generateOrLoadSummary($outpatientEnc, $doctor);

        $service->verifyCasemix($summary, [
            'ina_cbg_code' => 'Q-5-44-0',
            'casemix_notes' => 'Koding ICD-10 (I10) dan konsultasi spesialis sesuai berkas klaim.',
        ], $casemix);

        $service->finalizeSummary($summary, $doctor);

        $service->createDocument($outpatientEnc, [
            'document_type' => 'surat_rujukan',
            'title' => 'Surat Rujukan Balik Kontrol Hipertensi',
            'notes' => 'Pasien hipertensi esensial terkontrol parsial, terapi Amlodipine 5 mg 1x1 dilanjutkan.',
            'payload' => [
                'destination_hospital' => 'FKTP Puskesmas Kemayoran',
                'destination_department' => 'Program Rujuk Balik (PRB)',
            ],
        ], $doctor);
    }
}
