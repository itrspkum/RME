<?php

namespace Database\Seeders;

use App\Enums\EncounterType;
use App\Models\Encounter;
use App\Models\MedicalRecord;
use App\Models\User;
use App\Services\OutpatientEmrService;
use Illuminate\Database\Seeder;

class OutpatientEmrSeeder extends Seeder
{
    public function run(): void
    {
        if (MedicalRecord::withTrashed()->exists()) {
            return;
        }

        $encounter = Encounter::query()
            ->where('encounter_type', EncounterType::RAWAT_JALAN->value)
            ->first();

        $doctorUser = User::query()->where('username', 'dr.hendra')->first();

        if (! $encounter || ! $doctorUser) {
            return;
        }

        $service = app(OutpatientEmrService::class);

        $service->saveClinicalData($encounter, [
            'chief_complaint' => 'Kontrol hipertensi dan nyeri kepala ringan sejak 2 hari',
            'history_of_present_illness' => 'Pasien datang kontrol rutin hipertensi, mengeluh tengkuk terasa berat sejak 2 hari lalu, tidak ada mual/muntah atau pandangan kabur.',
            'past_medical_history' => 'Hipertensi esensial sejak 2021',
            'allergy_history' => 'Tidak ada alergi obat',
            'medication_history' => 'Amlodipine 5 mg 1x1 pagi',
            'systolic_bp' => 142,
            'diastolic_bp' => 88,
            'heart_rate' => 78,
            'respiratory_rate' => 18,
            'temperature' => 36.6,
            'spo2' => 98,
            'weight_kg' => 68.0,
            'height_cm' => 168.0,
            'pain_scale' => 2,
            'consciousness' => 'Compos Mentis',
            'general_appearance' => 'Baik',
            'gcs_eye' => 4,
            'gcs_verbal' => 5,
            'gcs_motor' => 6,
            'head_neck' => 'Konjungtiva anemis (-/-), sklera ikterik (-/-)',
            'thorax_cardio_pulmo' => 'BJ I-II reguler, murmur (-), vesikuler (+/+)',
            'abdomen' => 'Supel, nyeri tekan (-), bising usus (+) normal',
            'extremities' => 'Akral hangat, edema (-/-)',
            'soap_subjective' => 'Kontrol hipertensi, tengkuk terasa berat sejak 2 hari.',
            'soap_objective' => 'TD 142/88 mmHg, N 78x/m, RR 18x/m, S 36.6 C, SpO2 98%, GCS 15.',
            'soap_assessment' => 'Hipertensi Esensial Terkontrol Parsial (ICD-10: I10)',
            'soap_planning' => 'Lanjutkan Amlodipine 5 mg 1x1, edukasi diet rendah garam, kontrol 1 bulan.',
            'therapy_plan' => 'Amlodipine 5 mg tab No. XXX (1x1 pagi)',
            'patient_education' => 'Kurangi asupan garam, olahraga ringan rutin 30 menit/hari, minum obat teratur.',
            'follow_up_instruction' => 'Kontrol ulang Poliklinik Penyakit Dalam 30 hari lagi.',
            'follow_up_date' => today()->addDays(30)->toDateString(),
        ], $doctorUser);

        $service->signRecord($encounter, $doctorUser);
    }
}
