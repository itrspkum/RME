<?php

namespace Database\Seeders;

use App\Enums\EncounterType;
use App\Models\Diagnosis;
use App\Models\Encounter;
use App\Models\Icd10Code;
use App\Models\LaboratoryTest;
use App\Models\MedicalAction;
use App\Models\Medication;
use App\Models\Prescription;
use App\Models\RadiologyTest;
use App\Models\User;
use App\Services\ClinicalOrderService;
use App\Services\SupportFulfillmentService;
use Illuminate\Database\Seeder;

class ClinicalOrdersAndSupportSeeder extends Seeder
{
    public function run(): void
    {
        if (Diagnosis::query()->exists() || Prescription::withTrashed()->exists()) {
            return;
        }

        $doctorUser = User::query()->where('username', 'dr.hendra')->first();
        $pharmacyUser = User::query()->where('username', 'apt.budi')->first();
        $labUser = User::query()->where('username', 'lab.dewi')->first();

        if (! $doctorUser || ! $pharmacyUser || ! $labUser) {
            return;
        }

        $orderService = app(ClinicalOrderService::class);
        $supportService = app(SupportFulfillmentService::class);

        $outpatientEnc = Encounter::query()->where('encounter_type', EncounterType::RAWAT_JALAN->value)->first();
        $igdEnc = Encounter::query()->where('encounter_type', EncounterType::IGD->value)->first();
        $ranapEnc = Encounter::query()->where('encounter_type', EncounterType::RAWAT_INAP->value)->first();

        $icdI10 = Icd10Code::query()->where('code', 'I10')->first();
        $icdK30 = Icd10Code::query()->where('code', 'K30')->first();
        $icdA01 = Icd10Code::query()->where('code', 'A01.0')->first();

        if ($outpatientEnc && $icdI10) {
            $orderService->addDiagnosis($outpatientEnc, [
                'icd10_id' => $icdI10->id,
                'diagnosis_type' => 'primary',
                'clinical_notes' => 'Hipertensi esensial terkontrol parsial',
            ], $doctorUser);

            if ($act = MedicalAction::query()->where('code', 'TND-002')->first()) {
                $orderService->addProcedure($outpatientEnc, [
                    'medical_action_id' => $act->id,
                    'quantity' => 1,
                ], $doctorUser);
            }

            if ($med = Medication::query()->where('code', 'OBT-003')->first()) {
                $rx = $orderService->createPrescription($outpatientEnc, [[
                    'medication_id' => $med->id,
                    'frequency' => '1x1 pagi',
                    'route' => 'Oral',
                    'quantity' => 30,
                    'instructions' => 'Sesudah sarapan',
                ]], 'Terapi rutin hipertensi 1 bulan', $doctorUser);

                $supportService->dispensePrescription($rx, [$rx->details->first()->id => 30], $pharmacyUser);
            }
        }

        if ($igdEnc && $icdK30) {
            $orderService->addDiagnosis($igdEnc, [
                'icd10_id' => $icdK30->id,
                'diagnosis_type' => 'primary',
            ], $doctorUser);

            $labTests = LaboratoryTest::query()->whereIn('code', ['LAB-001', 'LAB-002', 'LAB-003'])->pluck('id')->all();
            if (! empty($labTests)) {
                $labOrder = $orderService->createLabOrder($igdEnc, $labTests, 'cito', 'Evaluasi demam hari ke-2', $doctorUser);
                $supportService->markLabSampleTaken($labOrder, $labUser);

                $resultsPayload = [];
                foreach ($labOrder->results as $r) {
                    $resultsPayload[$r->id] = [
                        'result_value' => match ($r->test_code) {
                            'LAB-001' => '13.4',
                            'LAB-002' => '11.8',
                            default => '185',
                        },
                        'is_abnormal' => $r->test_code === 'LAB-002',
                        'interpretation' => $r->test_code === 'LAB-002' ? 'Leukositosis ringan' : 'Normal',
                    ];
                }
                $supportService->saveLabResults($labOrder, $resultsPayload, $labUser);
            }

            if ($medPct = Medication::query()->where('code', 'OBT-001')->first()) {
                $orderService->createPrescription($igdEnc, [[
                    'medication_id' => $medPct->id,
                    'frequency' => '3x1 bila demam',
                    'route' => 'Oral',
                    'quantity' => 10,
                ]], 'Antipiretik IGD', $doctorUser);
            }
        }

        if ($ranapEnc && $icdA01) {
            $orderService->addDiagnosis($ranapEnc, [
                'icd10_id' => $icdA01->id,
                'diagnosis_type' => 'primary',
            ], $doctorUser);

            $radTests = RadiologyTest::query()->whereIn('code', ['RAD-001'])->pluck('id')->all();
            if (! empty($radTests)) {
                $orderService->createRadiologyOrder($ranapEnc, $radTests, 'routine', 'Evaluasi infiltrat paru pada demam berkepanjangan', $doctorUser);
            }
        }
    }
}
