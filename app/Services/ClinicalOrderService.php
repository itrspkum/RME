<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\Diagnosis;
use App\Models\DiagnosisDetail;
use App\Models\Encounter;
use App\Models\Icd10Code;
use App\Models\Icd9cmCode;
use App\Models\LaboratoryOrder;
use App\Models\LaboratoryResult;
use App\Models\LaboratoryTest;
use App\Models\MedicalAction;
use App\Models\Medication;
use App\Models\Prescription;
use App\Models\PrescriptionDetail;
use App\Models\Procedure;
use App\Models\RadiologyOrder;
use App\Models\RadiologyResult;
use App\Models\RadiologyTest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicalOrderService
{
    public function addDiagnosis(Encounter $encounter, array $data, User $actor): DiagnosisDetail
    {
        return DB::transaction(function () use ($encounter, $data, $actor): DiagnosisDetail {
            $encounter->loadMissing(['medicalRecord', 'patient']);
            $icd10 = Icd10Code::query()->findOrFail((int) $data['icd10_id']);

            $header = Diagnosis::query()->firstOrCreate(
                ['encounter_id' => $encounter->id],
                [
                    'medical_record_id' => $encounter->medicalRecord?->id,
                    'patient_id' => $encounter->patient_id,
                    'doctor_id' => $encounter->doctor_id,
                ]
            );

            $alreadyExists = DiagnosisDetail::query()
                ->where('diagnosis_id', $header->id)
                ->where('icd10_code', $icd10->code)
                ->exists();

            if ($alreadyExists) {
                throw ValidationException::withMessages([
                    'icd10_id' => "Diagnosis {$icd10->code} sudah tercatat pada kunjungan ini.",
                ]);
            }

            if (($data['diagnosis_type'] ?? 'primary') === 'primary') {
                DiagnosisDetail::query()
                    ->where('diagnosis_id', $header->id)
                    ->where('diagnosis_type', 'primary')
                    ->update(['diagnosis_type' => 'secondary']);
            }

            /** @var DiagnosisDetail $detail */
            $detail = DiagnosisDetail::query()->create([
                'diagnosis_id' => $header->id,
                'encounter_id' => $encounter->id,
                'icd10_id' => $icd10->id,
                'icd10_code' => $icd10->code,
                'icd10_name' => $icd10->name_id ?: $icd10->name_en,
                'diagnosis_type' => $data['diagnosis_type'] ?? 'primary',
                'clinical_notes' => $data['clinical_notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            AuditService::log(
                AuditAction::CREATE,
                'clinical_diagnosis',
                "Menambah diagnosis ICD-10 {$detail->icd10_code} ({$detail->diagnosis_type}) pada {$encounter->encounter_number}",
                $detail
            );

            return $detail;
        });
    }

    public function removeDiagnosisDetail(DiagnosisDetail $detail): void
    {
        $code = $detail->icd10_code;
        $detail->delete();

        AuditService::log(
            AuditAction::DELETE,
            'clinical_diagnosis',
            "Menghapus diagnosis ICD-10 {$code} pada encounter #{$detail->encounter_id}",
            $detail
        );
    }

    public function addProcedure(Encounter $encounter, array $data, User $actor): Procedure
    {
        return DB::transaction(function () use ($encounter, $data, $actor): Procedure {
            $encounter->loadMissing(['medicalRecord', 'patient']);

            $action = ! empty($data['medical_action_id'])
                ? MedicalAction::query()->findOrFail((int) $data['medical_action_id'])
                : null;

            $icd9 = ! empty($data['icd9cm_id'])
                ? Icd9cmCode::query()->findOrFail((int) $data['icd9cm_id'])
                : ($action?->icd9cm_code ? Icd9cmCode::query()->where('code', $action->icd9cm_code)->first() : null);

            $name = trim((string) ($data['procedure_name'] ?? '')) ?: ($action?->name ?? ($icd9?->name_id ?: $icd9?->name_en ?? 'Tindakan Medis'));
            $icd9Code = $icd9?->code ?? $action?->icd9cm_code;
            $qty = max(1, (int) ($data['quantity'] ?? 1));
            $tariff = isset($data['tariff']) && $data['tariff'] !== '' ? (float) $data['tariff'] : (float) ($action?->tariff ?? 0);

            /** @var Procedure $procedure */
            $procedure = Procedure::query()->create([
                'encounter_id' => $encounter->id,
                'medical_record_id' => $encounter->medicalRecord?->id,
                'patient_id' => $encounter->patient_id,
                'medical_action_id' => $action?->id,
                'icd9cm_id' => $icd9?->id,
                'icd9cm_code' => $icd9Code,
                'procedure_name' => $name,
                'quantity' => $qty,
                'tariff' => $tariff,
                'total_tariff' => round($tariff * $qty, 2),
                'performed_by' => $actor->id,
                'performed_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            AuditService::log(
                AuditAction::CREATE,
                'clinical_procedure',
                "Menambah tindakan {$procedure->procedure_name} pada {$encounter->encounter_number}",
                $procedure
            );

            return $procedure;
        });
    }

    public function removeProcedure(Procedure $procedure): void
    {
        $name = $procedure->procedure_name;
        $procedure->delete();

        AuditService::log(
            AuditAction::DELETE,
            'clinical_procedure',
            "Menghapus tindakan {$name} pada encounter #{$procedure->encounter_id}",
            $procedure
        );
    }

    public function createPrescription(Encounter $encounter, array $items, ?string $notes, User $actor): Prescription
    {
        return DB::transaction(function () use ($encounter, $items, $notes, $actor): Prescription {
            $encounter->loadMissing(['medicalRecord', 'patient']);

            $number = $this->generateDailyOrderNumber(Prescription::class, 'prescription_number', 'RSP-' . Carbon::today()->format('Ymd') . '-');

            /** @var Prescription $prescription */
            $prescription = Prescription::query()->create([
                'prescription_number' => $number,
                'encounter_id' => $encounter->id,
                'medical_record_id' => $encounter->medicalRecord?->id,
                'patient_id' => $encounter->patient_id,
                'doctor_id' => $encounter->doctor_id,
                'prescribed_by' => $actor->id,
                'prescribed_at' => now(),
                'status' => 'pending',
                'notes' => $notes,
            ]);

            foreach ($items as $item) {
                $med = Medication::query()->findOrFail((int) $item['medication_id']);
                $qty = max(1, (int) $item['quantity']);
                $unitPrice = (float) $med->price;

                PrescriptionDetail::query()->create([
                    'prescription_id' => $prescription->id,
                    'medication_id' => $med->id,
                    'medication_name' => $med->name,
                    'kfa_code' => $med->kfa_code,
                    'dosage' => $item['dosage'] ?? $med->strength,
                    'frequency' => $item['frequency'],
                    'route' => $item['route'] ?? 'Oral',
                    'duration' => $item['duration'] ?? null,
                    'quantity' => $qty,
                    'dispensed_quantity' => 0,
                    'unit_price' => $unitPrice,
                    'subtotal' => round($unitPrice * $qty, 2),
                    'instructions' => $item['instructions'] ?? null,
                ]);
            }

            $prescription->load('details');

            AuditService::log(
                AuditAction::CREATE,
                'clinical_prescription',
                "Membuat resep {$prescription->prescription_number} ({$prescription->details->count()} item) untuk {$encounter->patient?->name}",
                $prescription
            );

            return $prescription;
        });
    }

    public function createLabOrder(Encounter $encounter, array $testIds, string $priority, ?string $clinicalNotes, User $actor): LaboratoryOrder
    {
        return DB::transaction(function () use ($encounter, $testIds, $priority, $clinicalNotes, $actor): LaboratoryOrder {
            $encounter->loadMissing(['medicalRecord', 'patient']);

            $number = $this->generateDailyOrderNumber(LaboratoryOrder::class, 'order_number', 'LAB-' . Carbon::today()->format('Ymd') . '-');

            /** @var LaboratoryOrder $order */
            $order = LaboratoryOrder::query()->create([
                'order_number' => $number,
                'encounter_id' => $encounter->id,
                'medical_record_id' => $encounter->medicalRecord?->id,
                'patient_id' => $encounter->patient_id,
                'doctor_id' => $encounter->doctor_id,
                'ordered_by' => $actor->id,
                'ordered_at' => now(),
                'priority' => $priority,
                'clinical_notes' => $clinicalNotes,
                'status' => 'ordered',
            ]);

            $tests = LaboratoryTest::query()->whereIn('id', $testIds)->get();
            foreach ($tests as $test) {
                LaboratoryResult::query()->create([
                    'laboratory_order_id' => $order->id,
                    'laboratory_test_id' => $test->id,
                    'test_code' => $test->code,
                    'loinc_code' => $test->loinc_code,
                    'test_name' => $test->name,
                    'unit' => $test->unit,
                    'normal_range' => $test->normal_range,
                ]);
            }

            $order->load('results');

            AuditService::log(
                AuditAction::CREATE,
                'clinical_lab',
                "Mengirim order laboratorium {$order->order_number} ({$order->results->count()} pemeriksaan) untuk {$encounter->patient?->name}",
                $order
            );

            return $order;
        });
    }

    public function createRadiologyOrder(Encounter $encounter, array $testIds, string $priority, ?string $clinicalIndication, User $actor): RadiologyOrder
    {
        return DB::transaction(function () use ($encounter, $testIds, $priority, $clinicalIndication, $actor): RadiologyOrder {
            $encounter->loadMissing(['medicalRecord', 'patient']);

            $number = $this->generateDailyOrderNumber(RadiologyOrder::class, 'order_number', 'RAD-' . Carbon::today()->format('Ymd') . '-');

            /** @var RadiologyOrder $order */
            $order = RadiologyOrder::query()->create([
                'order_number' => $number,
                'encounter_id' => $encounter->id,
                'medical_record_id' => $encounter->medicalRecord?->id,
                'patient_id' => $encounter->patient_id,
                'doctor_id' => $encounter->doctor_id,
                'ordered_by' => $actor->id,
                'ordered_at' => now(),
                'priority' => $priority,
                'clinical_indication' => $clinicalIndication,
                'status' => 'ordered',
            ]);

            $tests = RadiologyTest::query()->whereIn('id', $testIds)->get();
            foreach ($tests as $test) {
                RadiologyResult::query()->create([
                    'radiology_order_id' => $order->id,
                    'radiology_test_id' => $test->id,
                    'test_code' => $test->code,
                    'loinc_code' => $test->loinc_code,
                    'test_name' => $test->name,
                    'modality' => $test->modality,
                ]);
            }

            $order->load('results');

            AuditService::log(
                AuditAction::CREATE,
                'clinical_radiology',
                "Mengirim order radiologi {$order->order_number} ({$order->results->count()} pemeriksaan) untuk {$encounter->patient?->name}",
                $order
            );

            return $order;
        });
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function generateDailyOrderNumber(string $modelClass, string $column, string $prefix): string
    {
        $latest = $modelClass::withTrashed()
            ->where($column, 'like', $prefix . '%')
            ->lockForUpdate()
            ->max($column);

        $next = 1;
        if ($latest && str_starts_with((string) $latest, $prefix)) {
            $next = ((int) substr((string) $latest, strlen($prefix))) + 1;
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
