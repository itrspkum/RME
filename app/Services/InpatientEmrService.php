<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Models\CpptRecord;
use App\Models\Encounter;
use App\Models\InpatientInstruction;
use App\Models\InpatientRecord;
use App\Models\Medication;
use App\Models\MedicationAdministration;
use App\Models\Room;
use App\Models\User;
use App\Models\VitalSign;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InpatientEmrService
{
    public function __construct(private readonly ClinicalRecordService $clinicalRecordService)
    {
    }

    /**
     * @return array<string, int>
     */
    public function getSummary(): array
    {
        $base = InpatientRecord::query();

        return [
            'active' => (clone $base)->where('status', 'active')->count(),
            'discharged_today' => (clone $base)->where('status', 'discharged')->whereDate('discharged_at', Carbon::today())->count(),
            'cppt_today' => CpptRecord::query()->whereDate('recorded_at', Carbon::today())->count(),
            'unverified_cppt' => CpptRecord::query()->where('is_verified', false)->count(),
        ];
    }

    public function ensureInpatientRecord(Encounter $encounter, ?User $actor = null, array $defaults = []): InpatientRecord
    {
        return DB::transaction(function () use ($encounter, $actor, $defaults): InpatientRecord {
            $encounter->loadMissing(['inpatientRecord', 'registration', 'medicalRecord']);
            if ($encounter->inpatientRecord) {
                return $encounter->inpatientRecord;
            }

            $admissionNumber = $this->generateAdmissionNumber(Carbon::today());

            /** @var InpatientRecord $inpatient */
            $inpatient = InpatientRecord::query()->create([
                'admission_number' => $admissionNumber,
                'encounter_id' => $encounter->id,
                'medical_record_id' => $encounter->medicalRecord?->id,
                'patient_id' => $encounter->patient_id,
                'room_id' => $encounter->room_id,
                'attending_doctor_id' => $encounter->doctor_id,
                'admitted_by' => $actor?->id,
                'admitted_at' => $encounter->arrived_at ?? now(),
                'admission_diagnosis' => $defaults['admission_diagnosis'] ?? null,
                'status' => $encounter->status === EncounterStatus::FINISHED ? 'discharged' : 'active',
            ]);

            $inpatient->refresh();
            $encounter->setRelation('inpatientRecord', $inpatient);

            return $inpatient;
        });
    }

    public function saveInitialAssessment(Encounter $encounter, array $data, User $actor): InpatientRecord
    {
        return DB::transaction(function () use ($encounter, $data, $actor): InpatientRecord {
            $inpatient = $this->ensureInpatientRecord($encounter, $actor);

            if ($inpatient->status === 'discharged') {
                throw ValidationException::withMessages([
                    'inpatient' => 'Pasien rawat inap sudah dipulangkan.',
                ]);
            }

            $record = $this->clinicalRecordService->upsertCoreAssessment(
                $encounter,
                $data,
                $actor,
                EncounterType::RAWAT_INAP->value,
                'emr_inpatient',
                'Asesmen Awal Rawat Inap'
            );

            $oldRoomId = $inpatient->room_id;
            $newRoomId = ! empty($data['room_id']) ? (int) $data['room_id'] : $oldRoomId;

            if ($newRoomId && $newRoomId !== $oldRoomId) {
                $newRoom = Room::query()->lockForUpdate()->findOrFail($newRoomId);
                if ($newRoom->occupied_beds >= $newRoom->bed_capacity) {
                    throw ValidationException::withMessages([
                        'room_id' => "Kamar {$newRoom->name} sudah penuh.",
                    ]);
                }
                if ($oldRoomId) {
                    $oldRoom = Room::query()->lockForUpdate()->find($oldRoomId);
                    if ($oldRoom && $oldRoom->occupied_beds > 0) {
                        $oldRoom->decrement('occupied_beds');
                    }
                }
                $newRoom->increment('occupied_beds');
                $encounter->update(['room_id' => $newRoomId]);
                $encounter->registration?->update(['room_id' => $newRoomId]);
            }

            $attendingDoctorId = ! empty($data['attending_doctor_id']) ? (int) $data['attending_doctor_id'] : $inpatient->attending_doctor_id;
            if ($attendingDoctorId) {
                $encounter->update(['doctor_id' => $attendingDoctorId]);
                $record->update(['doctor_id' => $attendingDoctorId]);
            }

            $inpatient->update([
                'medical_record_id' => $record->id,
                'room_id' => $newRoomId,
                'attending_doctor_id' => $attendingDoctorId,
                'admission_diagnosis' => $data['admission_diagnosis'] ?? $inpatient->admission_diagnosis,
                'initial_assessment_notes' => $data['initial_assessment_notes'] ?? $inpatient->initial_assessment_notes,
                'fall_risk_level' => $data['fall_risk_level'] ?? $inpatient->fall_risk_level ?? 'Rendah',
                'functional_status' => $data['functional_status'] ?? $inpatient->functional_status ?? 'Mandiri',
                'diet_plan' => $data['diet_plan'] ?? $inpatient->diet_plan,
            ]);

            return $inpatient->fresh(['room', 'attendingDoctor', 'medicalRecord']);
        });
    }

    public function addCppt(Encounter $encounter, array $data, User $actor): CpptRecord
    {
        return DB::transaction(function () use ($encounter, $data, $actor): CpptRecord {
            $inpatient = $this->ensureInpatientRecord($encounter, $actor);

            /** @var CpptRecord $cppt */
            $cppt = CpptRecord::query()->create([
                'inpatient_record_id' => $inpatient->id,
                'encounter_id' => $encounter->id,
                'recorded_by' => $actor->id,
                'profession' => $data['profession'],
                'recorded_at' => ! empty($data['recorded_at']) ? Carbon::parse($data['recorded_at']) : now(),
                'subjective' => $data['subjective'] ?? null,
                'objective' => $data['objective'] ?? null,
                'assessment' => $data['assessment'] ?? null,
                'planning' => $data['planning'] ?? null,
                'instruction' => $data['instruction'] ?? null,
            ]);

            AuditService::log(
                AuditAction::CREATE,
                'emr_inpatient',
                "Menambah CPPT ({$cppt->profession}) pada {$inpatient->admission_number}",
                $cppt
            );

            return $cppt;
        });
    }

    public function verifyCppt(CpptRecord $cppt, User $verifier): CpptRecord
    {
        $cppt->update([
            'is_verified' => true,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
        ]);

        AuditService::log(
            AuditAction::UPDATE,
            'emr_inpatient',
            "Verifikasi DPJP atas CPPT #{$cppt->id} pada encounter #{$cppt->encounter_id}",
            $cppt
        );

        return $cppt->fresh('verifiedBy');
    }

    public function addInstruction(Encounter $encounter, array $data, User $actor): InpatientInstruction
    {
        return DB::transaction(function () use ($encounter, $data, $actor): InpatientInstruction {
            $inpatient = $this->ensureInpatientRecord($encounter, $actor);

            /** @var InpatientInstruction $instruction */
            $instruction = InpatientInstruction::query()->create([
                'inpatient_record_id' => $inpatient->id,
                'encounter_id' => $encounter->id,
                'instructed_by' => $actor->id,
                'category' => $data['category'],
                'instruction' => $data['instruction'],
                'frequency' => $data['frequency'] ?? null,
                'status' => 'active',
                'instructed_at' => now(),
            ]);

            AuditService::log(
                AuditAction::CREATE,
                'emr_inpatient',
                "Menambah instruksi dokter ({$instruction->category}) pada {$inpatient->admission_number}",
                $instruction
            );

            return $instruction;
        });
    }

    public function addVitalMonitoring(Encounter $encounter, array $data, User $actor): VitalSign
    {
        return DB::transaction(function () use ($encounter, $data, $actor): VitalSign {
            $inpatient = $this->ensureInpatientRecord($encounter, $actor);
            $encounter->loadMissing('medicalRecord');

            $record = $encounter->medicalRecord ?? $this->clinicalRecordService->upsertCoreAssessment(
                $encounter,
                ['chief_complaint' => $inpatient->admission_diagnosis ?? 'Monitoring Rawat Inap'],
                $actor,
                EncounterType::RAWAT_INAP->value,
                'emr_inpatient',
                'Monitoring TTV Rawat Inap'
            );

            $vital = $this->clinicalRecordService->saveVitalSnapshot($record, $encounter, $data, $actor, true);

            AuditService::log(
                AuditAction::CREATE,
                'emr_inpatient',
                "Menambah monitoring TTV rawat inap pada {$inpatient->admission_number}",
                $vital
            );

            return $vital;
        });
    }

    public function addMedicationAdministration(Encounter $encounter, array $data, User $actor): MedicationAdministration
    {
        return DB::transaction(function () use ($encounter, $data, $actor): MedicationAdministration {
            $inpatient = $this->ensureInpatientRecord($encounter, $actor);

            $medicationId = ! empty($data['medication_id']) ? (int) $data['medication_id'] : null;
            $medicationName = trim((string) ($data['medication_name'] ?? ''));

            if ($medicationId && $medicationName === '') {
                $medicationName = (string) Medication::query()->findOrFail($medicationId)->name;
            }

            /** @var MedicationAdministration $entry */
            $entry = MedicationAdministration::query()->create([
                'inpatient_record_id' => $inpatient->id,
                'encounter_id' => $encounter->id,
                'medication_id' => $medicationId,
                'medication_name' => $medicationName,
                'dose' => $data['dose'],
                'route' => $data['route'],
                'administered_at' => ! empty($data['administered_at']) ? Carbon::parse($data['administered_at']) : now(),
                'status' => $data['status'] ?? 'given',
                'notes' => $data['notes'] ?? null,
                'administered_by' => $actor->id,
            ]);

            AuditService::log(
                AuditAction::CREATE,
                'emr_inpatient',
                "Mencatat pemberian obat ({$entry->medication_name} {$entry->dose}) pada {$inpatient->admission_number}",
                $entry
            );

            return $entry;
        });
    }

    public function dischargePatient(Encounter $encounter, array $data, User $actor): InpatientRecord
    {
        return DB::transaction(function () use ($encounter, $data, $actor): InpatientRecord {
            $inpatient = $this->ensureInpatientRecord($encounter, $actor);

            if ($inpatient->status === 'discharged') {
                throw ValidationException::withMessages([
                    'inpatient' => 'Pasien rawat inap ini sudah dipulangkan.',
                ]);
            }

            $dischargedAt = ! empty($data['discharged_at']) ? Carbon::parse($data['discharged_at']) : now();

            $inpatient->update([
                'status' => 'discharged',
                'discharged_at' => $dischargedAt,
                'discharge_condition' => $data['discharge_condition'],
                'discharge_diagnosis' => $data['discharge_diagnosis'],
                'discharge_summary' => $data['discharge_summary'],
                'discharge_instructions' => $data['discharge_instructions'] ?? null,
                'follow_up_date' => $data['follow_up_date'] ?? null,
                'discharged_by' => $actor->id,
            ]);

            if ($inpatient->room_id) {
                $room = Room::query()->lockForUpdate()->find($inpatient->room_id);
                if ($room && $room->occupied_beds > 0) {
                    $room->decrement('occupied_beds');
                }
            }

            $encounter->loadMissing('medicalRecord');
            if ($encounter->medicalRecord && ! $encounter->medicalRecord->is_signed && $actor->hasPermission('emr.sign')) {
                $this->clinicalRecordService->signMedicalRecord($encounter, $actor, 'emr_inpatient', 'EMR Rawat Inap', false);
            }

            $encounter->update([
                'status' => EncounterStatus::FINISHED->value,
                'started_at' => $encounter->started_at ?? $inpatient->admitted_at,
                'discharged_at' => $dischargedAt,
            ]);

            $encounter->registration?->update([
                'status' => EncounterStatus::FINISHED->value,
            ]);

            AuditService::log(
                AuditAction::UPDATE,
                'emr_inpatient',
                "Memulangkan pasien rawat inap {$inpatient->admission_number} ({$data['discharge_condition']})",
                $inpatient
            );

            return $inpatient->fresh(['room', 'dischargedBy']);
        });
    }

    private function generateAdmissionNumber(Carbon $date): string
    {
        $prefix = 'RANAP-' . $date->format('Ymd') . '-';
        $latest = InpatientRecord::withTrashed()
            ->where('admission_number', 'like', $prefix . '%')
            ->lockForUpdate()
            ->max('admission_number');

        $next = 1;
        if ($latest && str_starts_with((string) $latest, $prefix)) {
            $next = ((int) substr((string) $latest, strlen($prefix))) + 1;
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
