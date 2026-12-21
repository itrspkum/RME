<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Enums\IgdDisposition;
use App\Enums\TriageLevel;
use App\Models\Encounter;
use App\Models\IgdObservation;
use App\Models\IgdTriage;
use App\Models\MedicalRecord;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IgdEmrService
{
    public function __construct(
        private readonly ClinicalRecordService $clinicalRecordService,
        private readonly RegistrationService $registrationService,
    ) {
    }

    /**
     * @return array<string, int>
     */
    public function getTodaySummary(Carbon $date): array
    {
        $encounters = Encounter::query()
            ->where('encounter_type', EncounterType::IGD->value)
            ->whereHas('registration', fn ($q) => $q->whereDate('registration_date', $date));

        return [
            'total' => (clone $encounters)->count(),
            'active' => (clone $encounters)->whereIn('status', [EncounterStatus::ARRIVED->value, EncounterStatus::IN_PROGRESS->value])->count(),
            'merah' => IgdTriage::query()
                ->where('triage_level', TriageLevel::MERAH->value)
                ->whereHas('encounter.registration', fn ($q) => $q->whereDate('registration_date', $date))
                ->count(),
            'kuning' => IgdTriage::query()
                ->where('triage_level', TriageLevel::KUNING->value)
                ->whereHas('encounter.registration', fn ($q) => $q->whereDate('registration_date', $date))
                ->count(),
            'finished' => (clone $encounters)->where('status', EncounterStatus::FINISHED->value)->count(),
        ];
    }

    public function saveTriage(Encounter $encounter, array $data, User $actor): IgdTriage
    {
        return DB::transaction(function () use ($encounter, $data, $actor): IgdTriage {
            $encounter->loadMissing(['registration', 'patient', 'medicalRecord']);
            if ($encounter->medicalRecord?->is_signed) {
                throw ValidationException::withMessages([
                    'medical_record' => 'Rekam medis IGD sudah ditandatangani (TTE) dan terkunci.',
                ]);
            }

            /** @var IgdTriage $triage */
            $triage = IgdTriage::query()->updateOrCreate(
                ['encounter_id' => $encounter->id],
                [
                    'patient_id' => $encounter->patient_id,
                    'triaged_by' => $actor->id,
                    'triage_level' => $data['triage_level'],
                    'arrival_mode' => $data['arrival_mode'] ?? 'Datang Sendiri',
                    'trauma_case' => (bool) ($data['trauma_case'] ?? false),
                    'airway_status' => $data['airway_status'] ?? 'Bebas / Paten',
                    'breathing_status' => $data['breathing_status'] ?? 'Spontan Adekuat',
                    'circulation_status' => $data['circulation_status'] ?? 'Nadi Teraba Kuat',
                    'chief_complaint' => $data['chief_complaint'],
                    'triaged_at' => $encounter->igdTriage?->triaged_at ?? now(),
                ]
            );

            // Ensure core MedicalRecord + initial vital snapshot exist if vital values provided
            $this->clinicalRecordService->upsertCoreAssessment(
                $encounter,
                $data,
                $actor,
                EncounterType::IGD->value,
                'emr_igd',
                'EMR IGD'
            );

            AuditService::log(
                AuditAction::UPDATE,
                'emr_igd',
                "Menyimpan Triase IGD ({$triage->triage_level->shortLabel()}) untuk {$encounter->patient?->name} ({$encounter->encounter_number})",
                $triage,
                null,
                ['triage_level' => $triage->triage_level->value, 'arrival_mode' => $triage->arrival_mode]
            );

            return $triage;
        });
    }

    public function saveClinicalAssessment(Encounter $encounter, array $data, User $actor): MedicalRecord
    {
        return $this->clinicalRecordService->upsertCoreAssessment(
            $encounter,
            $data,
            $actor,
            EncounterType::IGD->value,
            'emr_igd',
            'EMR IGD'
        );
    }

    public function addObservation(Encounter $encounter, array $data, User $actor): IgdObservation
    {
        return DB::transaction(function () use ($encounter, $data, $actor): IgdObservation {
            $encounter->load(['medicalRecord', 'patient']);

            if ($encounter->medicalRecord?->is_signed) {
                throw ValidationException::withMessages([
                    'medical_record' => 'Rekam medis IGD sudah ditandatangani (TTE) dan terkunci.',
                ]);
            }

            $record = $encounter->medicalRecord ?? $this->clinicalRecordService->upsertCoreAssessment(
                $encounter,
                [
                    'chief_complaint' => $encounter->igdTriage?->chief_complaint ?? $encounter->registration?->chief_complaint_initial ?? 'Observasi IGD',
                ],
                $actor,
                EncounterType::IGD->value,
                'emr_igd',
                'EMR IGD'
            );

            /** @var IgdObservation $obs */
            $obs = IgdObservation::query()->create([
                'encounter_id' => $encounter->id,
                'medical_record_id' => $record->id,
                'observed_by' => $actor->id,
                'observed_at' => ! empty($data['observed_at']) ? Carbon::parse($data['observed_at']) : now(),
                'consciousness' => $data['consciousness'] ?? 'Compos Mentis',
                'systolic_bp' => $data['systolic_bp'] ?? null,
                'diastolic_bp' => $data['diastolic_bp'] ?? null,
                'heart_rate' => $data['heart_rate'] ?? null,
                'respiratory_rate' => $data['respiratory_rate'] ?? null,
                'temperature' => $data['temperature'] ?? null,
                'spo2' => $data['spo2'] ?? null,
                'emergency_action' => $data['emergency_action'],
                'response_notes' => $data['response_notes'] ?? null,
            ]);

            AuditService::log(
                AuditAction::CREATE,
                'emr_igd',
                "Menambah catatan observasi/tindakan IGD pada {$encounter->encounter_number} ({$encounter->patient?->name})",
                $obs
            );

            return $obs;
        });
    }

    public function saveDisposition(Encounter $encounter, array $data, User $actor): array
    {
        return DB::transaction(function () use ($encounter, $data, $actor): array {
            $encounter->load(['igdTriage', 'registration', 'patient', 'medicalRecord']);

            $disposition = IgdDisposition::from($data['disposition']);

            $triage = $encounter->igdTriage ?? IgdTriage::query()->create([
                'encounter_id' => $encounter->id,
                'patient_id' => $encounter->patient_id,
                'triaged_by' => $actor->id,
                'triage_level' => TriageLevel::KUNING->value,
                'chief_complaint' => $encounter->registration?->chief_complaint_initial ?? 'Pasien IGD',
                'triaged_at' => $encounter->arrived_at ?? now(),
            ]);

            $triage->update([
                'disposition' => $disposition->value,
                'disposition_notes' => $data['disposition_notes'] ?? null,
                'referred_to' => $data['referred_to'] ?? null,
                'disposition_at' => now(),
            ]);

            $inpatientEncounter = null;

            if ($disposition === IgdDisposition::RAWAT_INAP) {
                $roomId = ! empty($data['inpatient_room_id']) ? (int) $data['inpatient_room_id'] : null;
                if ($roomId) {
                    $room = Room::query()->findOrFail($roomId);
                    if ($room->occupied_beds >= $room->bed_capacity) {
                        throw ValidationException::withMessages([
                            'inpatient_room_id' => "Kamar {$room->name} sudah penuh.",
                        ]);
                    }
                }

                $reg = $this->registrationService->register([
                    'patient_mode' => 'existing',
                    'patient_id' => $encounter->patient_id,
                    'registration_date' => Carbon::today()->toDateString(),
                    'service_type' => EncounterType::RAWAT_INAP->value,
                    'polyclinic_id' => $encounter->polyclinic_id,
                    'doctor_id' => ! empty($data['inpatient_doctor_id']) ? (int) $data['inpatient_doctor_id'] : $encounter->doctor_id,
                    'room_id' => $roomId,
                    'payment_type' => $encounter->registration?->payment_type ?? 'Umum',
                    'insurance_number' => $encounter->registration?->insurance_number,
                    'referral_source' => "Alih Rawat Inap dari IGD ({$encounter->encounter_number})",
                    'chief_complaint_initial' => $triage->chief_complaint,
                ], $actor->id);

                $inpatientEncounter = $reg->encounter;
                if ($inpatientEncounter) {
                    app(InpatientEmrService::class)->ensureInpatientRecord($inpatientEncounter, $actor, [
                        'admission_diagnosis' => $data['disposition_notes'] ?? $encounter->medicalRecord?->soap_assessment,
                    ]);
                }
            }

            if ($disposition !== IgdDisposition::OBSERVASI) {
                $encounter->update([
                    'status' => EncounterStatus::FINISHED->value,
                    'started_at' => $encounter->started_at ?? now(),
                    'discharged_at' => $encounter->discharged_at ?? now(),
                ]);
                $encounter->registration?->update(['status' => EncounterStatus::FINISHED->value]);
            }

            AuditService::log(
                AuditAction::UPDATE,
                'emr_igd',
                "Menetapkan tindak lanjut IGD ({$disposition->label()}) untuk {$encounter->encounter_number}",
                $triage,
                null,
                ['disposition' => $disposition->value, 'inpatient_encounter' => $inpatientEncounter?->encounter_number]
            );

            return [
                'triage' => $triage->fresh(),
                'inpatient_encounter' => $inpatientEncounter,
            ];
        });
    }

    public function signIgdRecord(Encounter $encounter, User $signer): MedicalRecord
    {
        $encounter->loadMissing('igdTriage');
        $shouldFinish = $encounter->igdTriage?->disposition !== IgdDisposition::OBSERVASI;

        return $this->clinicalRecordService->signMedicalRecord(
            $encounter,
            $signer,
            'emr_igd',
            'EMR IGD',
            $shouldFinish
        );
    }
}
