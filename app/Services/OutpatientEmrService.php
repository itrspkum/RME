<?php

namespace App\Services;

use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Models\Encounter;
use App\Models\MedicalRecord;
use App\Models\User;
use Carbon\Carbon;

class OutpatientEmrService
{
    public function __construct(private readonly ClinicalRecordService $clinicalRecordService)
    {
    }

    /**
     * @return array<string, int>
     */
    public function getTodaySummary(Carbon $date): array
    {
        $encounters = Encounter::query()
            ->where('encounter_type', EncounterType::RAWAT_JALAN->value)
            ->whereHas('registration', fn ($q) => $q->whereDate('registration_date', $date));

        return [
            'total' => (clone $encounters)->count(),
            'waiting' => (clone $encounters)->where('status', EncounterStatus::ARRIVED->value)->count(),
            'in_progress' => (clone $encounters)->where('status', EncounterStatus::IN_PROGRESS->value)->count(),
            'finished' => (clone $encounters)->where('status', EncounterStatus::FINISHED->value)->count(),
            'signed' => MedicalRecord::query()
                ->where('record_type', EncounterType::RAWAT_JALAN->value)
                ->where('is_signed', true)
                ->whereHas('registration', fn ($q) => $q->whereDate('registration_date', $date))
                ->count(),
        ];
    }

    public function saveClinicalData(Encounter $encounter, array $data, User $actor): MedicalRecord
    {
        return $this->clinicalRecordService->upsertCoreAssessment(
            $encounter,
            $data,
            $actor,
            $encounter->encounter_type?->value ?? EncounterType::RAWAT_JALAN->value,
            'emr_outpatient',
            'EMR Rawat Jalan'
        );
    }

    public function signRecord(Encounter $encounter, User $signer): MedicalRecord
    {
        return $this->clinicalRecordService->signMedicalRecord(
            $encounter,
            $signer,
            'emr_outpatient',
            'EMR'
        );
    }
}
