<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\EncounterStatus;
use App\Enums\RoleCode;
use App\Models\Anamnesis;
use App\Models\Encounter;
use App\Models\MedicalRecord;
use App\Models\PhysicalExamination;
use App\Models\User;
use App\Models\VitalSign;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicalRecordService
{
    public function upsertCoreAssessment(
        Encounter $encounter,
        array $data,
        User $actor,
        string $recordType,
        string $auditModule,
        string $auditTitle,
        bool $appendVital = false
    ): MedicalRecord {
        return DB::transaction(function () use ($encounter, $data, $actor, $recordType, $auditModule, $auditTitle, $appendVital): MedicalRecord {
            $encounter->load(['registration', 'patient', 'medicalRecord']);

            $existing = $encounter->medicalRecord;
            if ($existing && $existing->is_signed) {
                throw ValidationException::withMessages([
                    'medical_record' => 'Rekam medis telah ditandatangani secara elektronik dan tidak dapat diubah.',
                ]);
            }

            $isNew = $existing === null;
            $recordNumber = $existing?->record_number ?? $this->generateRecordNumber(Carbon::today());

            $recordPayload = [
                'record_number' => $recordNumber,
                'encounter_id' => $encounter->id,
                'registration_id' => $encounter->registration_id,
                'patient_id' => $encounter->patient_id,
                'doctor_id' => $encounter->doctor_id,
                'polyclinic_id' => $encounter->polyclinic_id,
                'recorded_by' => $actor->id,
                'record_type' => $recordType,
                'soap_subjective' => $data['soap_subjective'] ?? $existing?->soap_subjective,
                'soap_objective' => $data['soap_objective'] ?? $existing?->soap_objective,
                'soap_assessment' => $data['soap_assessment'] ?? $existing?->soap_assessment,
                'soap_planning' => $data['soap_planning'] ?? $existing?->soap_planning,
                'therapy_plan' => $data['therapy_plan'] ?? $existing?->therapy_plan,
                'patient_education' => $data['patient_education'] ?? $existing?->patient_education,
                'follow_up_instruction' => $data['follow_up_instruction'] ?? $existing?->follow_up_instruction,
                'follow_up_date' => $data['follow_up_date'] ?? $existing?->follow_up_date,
                'status' => ! empty($data['soap_assessment']) ? 'completed' : ($existing?->status ?? 'draft'),
            ];

            if ($actor->hasRole(RoleCode::PERAWAT->value)) {
                $recordPayload['nurse_id'] = $actor->id;
            }

            /** @var MedicalRecord $record */
            $record = $existing
                ? tap($existing)->update($recordPayload)
                : MedicalRecord::query()->create($recordPayload);

            if (! empty($data['chief_complaint'])) {
                Anamnesis::query()->updateOrCreate(
                    ['medical_record_id' => $record->id],
                    [
                        'chief_complaint' => $data['chief_complaint'],
                        'history_of_present_illness' => $data['history_of_present_illness'] ?? null,
                        'past_medical_history' => $data['past_medical_history'] ?? null,
                        'family_history' => $data['family_history'] ?? null,
                        'allergy_history' => $data['allergy_history'] ?? null,
                        'medication_history' => $data['medication_history'] ?? null,
                        'psychosocial_history' => $data['psychosocial_history'] ?? null,
                        'recorded_by' => $actor->id,
                    ]
                );
            }

            if (! empty($data['allergy_history']) && $encounter->patient) {
                $encounter->patient->update(['allergy_notes' => $data['allergy_history']]);
            }

            $this->saveVitalSnapshot($record, $encounter, $data, $actor, $appendVital);

            PhysicalExamination::query()->updateOrCreate(
                ['medical_record_id' => $record->id],
                [
                    'general_appearance' => $data['general_appearance'] ?? 'Tampak Sakit Ringan',
                    'gcs_eye' => $data['gcs_eye'] ?? 4,
                    'gcs_verbal' => $data['gcs_verbal'] ?? 5,
                    'gcs_motor' => $data['gcs_motor'] ?? 6,
                    'head_neck' => $data['head_neck'] ?? null,
                    'thorax_cardio_pulmo' => $data['thorax_cardio_pulmo'] ?? null,
                    'abdomen' => $data['abdomen'] ?? null,
                    'extremities' => $data['extremities'] ?? null,
                    'neurological' => $data['neurological'] ?? null,
                    'skin_integument' => $data['skin_integument'] ?? null,
                    'other_findings' => $data['other_findings'] ?? null,
                    'examined_by' => $actor->id,
                ]
            );

            if ($encounter->status === EncounterStatus::ARRIVED) {
                $encounter->update([
                    'status' => EncounterStatus::IN_PROGRESS->value,
                    'started_at' => $encounter->started_at ?? now(),
                ]);
                $encounter->registration?->update(['status' => EncounterStatus::IN_PROGRESS->value]);
            }

            $record->load(['anamnesis', 'latestVitalSign', 'physicalExamination', 'patient']);
            $encounter->setRelation('medicalRecord', $record);

            AuditService::log(
                $isNew ? AuditAction::CREATE : AuditAction::UPDATE,
                $auditModule,
                ($isNew ? 'Membuat' : 'Memperbarui') . " {$auditTitle} {$record->record_number} untuk {$record->patient?->name} (No. RM {$record->patient?->medical_record_number})",
                $record,
                null,
                [
                    'record_number' => $record->record_number,
                    'encounter_number' => $encounter->encounter_number,
                    'record_type' => $recordType,
                    'status' => $record->status,
                ]
            );

            return $record;
        });
    }

    public function saveVitalSnapshot(
        MedicalRecord $record,
        Encounter $encounter,
        array $data,
        User $actor,
        bool $append = false
    ): VitalSign {
        $weight = isset($data['weight_kg']) && $data['weight_kg'] !== '' ? (float) $data['weight_kg'] : null;
        $height = isset($data['height_cm']) && $data['height_cm'] !== '' ? (float) $data['height_cm'] : null;
        $bmi = ($weight && $height && $height > 0)
            ? round($weight / (($height / 100) ** 2), 2)
            : null;

        $payload = [
            'medical_record_id' => $record->id,
            'encounter_id' => $encounter->id,
            'systolic_bp' => $data['systolic_bp'] ?? null,
            'diastolic_bp' => $data['diastolic_bp'] ?? null,
            'heart_rate' => $data['heart_rate'] ?? null,
            'respiratory_rate' => $data['respiratory_rate'] ?? null,
            'temperature' => $data['temperature'] ?? null,
            'spo2' => $data['spo2'] ?? null,
            'weight_kg' => $weight,
            'height_cm' => $height,
            'bmi' => $bmi,
            'pain_scale' => $data['pain_scale'] ?? null,
            'consciousness' => $data['consciousness'] ?? 'Compos Mentis',
            'notes' => $data['vital_notes'] ?? ($data['notes'] ?? null),
            'recorded_by' => $actor->id,
            'measured_at' => ! empty($data['measured_at']) ? Carbon::parse($data['measured_at']) : now(),
        ];

        if (! $append) {
            $latest = VitalSign::query()->where('medical_record_id', $record->id)->latest('id')->first();
            if ($latest) {
                $latest->update($payload);

                return $latest;
            }
        }

        return VitalSign::query()->create($payload);
    }

    public function signMedicalRecord(
        Encounter $encounter,
        User $signer,
        string $auditModule,
        string $auditLabel,
        bool $finishEncounter = true
    ): MedicalRecord {
        return DB::transaction(function () use ($encounter, $signer, $auditModule, $auditLabel, $finishEncounter): MedicalRecord {
            $encounter->load(['medicalRecord.anamnesis', 'medicalRecord.latestVitalSign', 'registration', 'patient']);
            $record = $encounter->medicalRecord;

            if (! $record) {
                throw ValidationException::withMessages([
                    'medical_record' => 'Simpan data asesmen & SOAP terlebih dahulu sebelum melakukan tanda tangan elektronik.',
                ]);
            }

            if ($record->is_signed) {
                throw ValidationException::withMessages([
                    'medical_record' => 'Rekam medis ini sudah ditandatangani secara elektronik.',
                ]);
            }

            $signedAt = now();
            $payloadToSign = json_encode([
                'record_number' => $record->record_number,
                'patient_rm' => $encounter->patient?->medical_record_number,
                'encounter_number' => $encounter->encounter_number,
                'soap_subjective' => $record->soap_subjective,
                'soap_objective' => $record->soap_objective,
                'soap_assessment' => $record->soap_assessment,
                'soap_planning' => $record->soap_planning,
                'signer_id' => $signer->id,
                'signed_at' => $signedAt->toIso8601String(),
            ]);

            $signatureHash = hash_hmac('sha256', (string) $payloadToSign, (string) config('app.key'));

            $record->update([
                'status' => 'signed',
                'is_signed' => true,
                'signed_by' => $signer->id,
                'signed_at' => $signedAt,
                'signature_hash' => $signatureHash,
            ]);

            if ($finishEncounter) {
                $encounter->update([
                    'status' => EncounterStatus::FINISHED->value,
                    'started_at' => $encounter->started_at ?? $signedAt,
                    'discharged_at' => $encounter->discharged_at ?? $signedAt,
                ]);

                $encounter->registration?->update([
                    'status' => EncounterStatus::FINISHED->value,
                ]);
            }

            AuditService::log(
                AuditAction::UPDATE,
                $auditModule,
                "Menandatangani secara elektronik (TTE) {$auditLabel} {$record->record_number} — {$encounter->patient?->name}",
                $record,
                ['is_signed' => false],
                ['is_signed' => true, 'signed_by' => $signer->username, 'signature_hash' => $signatureHash]
            );

            return $record->fresh(['anamnesis', 'latestVitalSign', 'physicalExamination', 'signedBy']);
        });
    }

    public function generateRecordNumber(Carbon $date): string
    {
        $prefix = 'RME-' . $date->format('Ymd') . '-';
        $latest = MedicalRecord::withTrashed()
            ->where('record_number', 'like', $prefix . '%')
            ->lockForUpdate()
            ->max('record_number');

        $next = 1;
        if ($latest && str_starts_with((string) $latest, $prefix)) {
            $next = ((int) substr((string) $latest, strlen($prefix))) + 1;
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
