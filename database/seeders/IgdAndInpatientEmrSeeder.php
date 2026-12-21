<?php

namespace Database\Seeders;

use App\Enums\EncounterType;
use App\Enums\TriageLevel;
use App\Models\Encounter;
use App\Models\IgdTriage;
use App\Models\InpatientRecord;
use App\Models\Medication;
use App\Models\User;
use App\Services\IgdEmrService;
use App\Services\InpatientEmrService;
use Illuminate\Database\Seeder;

class IgdAndInpatientEmrSeeder extends Seeder
{
    public function run(): void
    {
        if (IgdTriage::query()->exists() || InpatientRecord::withTrashed()->exists()) {
            return;
        }

        $doctorUser = User::query()->where('username', 'dr.hendra')->first();
        $nurseUser = User::query()->where('username', 'ns.siti')->first();

        if (! $doctorUser || ! $nurseUser) {
            return;
        }

        $igdEncounter = Encounter::query()
            ->where('encounter_type', EncounterType::IGD->value)
            ->first();

        if ($igdEncounter) {
            $igdService = app(IgdEmrService::class);
            $igdService->saveTriage($igdEncounter, [
                'triage_level' => TriageLevel::KUNING->value,
                'arrival_mode' => 'Datang Sendiri',
                'trauma_case' => false,
                'airway_status' => 'Bebas / Paten',
                'breathing_status' => 'Spontan Adekuat',
                'circulation_status' => 'Nadi Teraba Kuat',
                'chief_complaint' => 'Demam tinggi sejak 2 hari disertai nyeri ulu hati',
                'systolic_bp' => 112,
                'diastolic_bp' => 74,
                'heart_rate' => 98,
                'respiratory_rate' => 20,
                'temperature' => 38.7,
                'spo2' => 98,
            ], $nurseUser);

            $igdService->addObservation($igdEncounter, [
                'consciousness' => 'Compos Mentis',
                'systolic_bp' => 115,
                'diastolic_bp' => 75,
                'heart_rate' => 92,
                'temperature' => 38.1,
                'spo2' => 99,
                'emergency_action' => 'Pemasangan IVFD RL 20 tpm, injeksi Paracetamol 1 g IV, cek darah lengkap.',
                'response_notes' => 'Pasien tampak lebih nyaman, demam mulai turun.',
            ], $doctorUser);
        }

        $inpatientEncounter = Encounter::query()
            ->where('encounter_type', EncounterType::RAWAT_INAP->value)
            ->first();

        if ($inpatientEncounter) {
            $ranapService = app(InpatientEmrService::class);
            $ranapService->saveInitialAssessment($inpatientEncounter, [
                'chief_complaint' => 'Demam hari ke-5 disertai lemas dan mual',
                'admission_diagnosis' => 'Observasi Demam Tifoid (A01.0)',
                'initial_assessment_notes' => 'Pasien masuk ruang rawat inap untuk terapi cairan dan antibiotik IV.',
                'fall_risk_level' => 'Sedang',
                'functional_status' => 'Dibantu Sebagian',
                'diet_plan' => 'Diet Lunak Rendah Serat',
                'systolic_bp' => 110,
                'diastolic_bp' => 70,
                'heart_rate' => 92,
                'respiratory_rate' => 20,
                'temperature' => 38.4,
                'spo2' => 98,
                'thorax_cardio_pulmo' => 'BJ I-II reguler, vesikuler (+/+)',
                'soap_planning' => 'Terapi cairan RL, antibiotik IV, monitor suhu tiap 6 jam.',
            ], $doctorUser);

            $cppt = $ranapService->addCppt($inpatientEncounter, [
                'profession' => 'Perawat',
                'subjective' => 'Pasien masih mengeluh demam ringan dan nafsu makan menurun.',
                'objective' => 'TD 110/70 mmHg, N 88x/m, S 37.9 C, SpO2 99%, infus RL lancar.',
                'assessment' => 'Hipertermia berhubungan dengan proses infeksi.',
                'planning' => 'Lanjutkan monitoring TTV per shift, kompres hangat, anjurkan minum air putih.',
            ], $nurseUser);

            $ranapService->verifyCppt($cppt, $doctorUser);

            $ranapService->addInstruction($inpatientEncounter, [
                'category' => 'Medikamentosa',
                'instruction' => 'Ceftriaxone 1 g IV dalam NaCl 0.9% 100 mL',
                'frequency' => 'Tiap 12 jam',
            ], $doctorUser);

            $ceftriaxone = Medication::query()->where('code', 'OBT-010')->first();
            $ranapService->addMedicationAdministration($inpatientEncounter, [
                'medication_id' => $ceftriaxone?->id,
                'medication_name' => $ceftriaxone?->name ?? 'Ceftriaxone 1 g Injeksi',
                'dose' => '1 gram',
                'route' => 'IV',
                'status' => 'given',
                'notes' => 'Diberikan via drip NaCl 0.9% tanpa reaksi alergi.',
            ], $nurseUser);
        }
    }
}
