<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    public function __construct(
        private readonly MasterDataService $masterDataService,
    ) {
    }

    public function register(array $data, int $userId): Registration
    {
        return DB::transaction(function () use ($data, $userId): Registration {
            $date = ! empty($data['registration_date'])
                ? Carbon::parse($data['registration_date'])
                : Carbon::today();

            if (($data['patient_mode'] ?? 'existing') === 'new') {
                $patient = $this->masterDataService->createPatient($data['new_patient']);
                $visitType = 'baru';
            } else {
                $patient = Patient::query()->findOrFail((int) $data['patient_id']);
                $visitType = $patient->registrations()->exists() ? 'lama' : 'baru';
            }

            $polyclinicId = ! empty($data['polyclinic_id']) ? (int) $data['polyclinic_id'] : null;
            $queueNumber = null;
            $queueCode = null;

            if ($polyclinicId !== null) {
                $queue = $this->allocateQueue($polyclinicId, $date);
                $queueNumber = $queue['number'];
                $queueCode = $queue['code'];
            }

            $serviceType = EncounterType::from($data['service_type']);
            $roomId = ! empty($data['room_id']) ? (int) $data['room_id'] : null;

            $registrationNumber = $this->generateDailySequence(
                Registration::class,
                'registration_number',
                'REG-' . $date->format('Ymd') . '-',
                4
            );

            $encounterNumber = $this->generateDailySequence(
                Encounter::class,
                'encounter_number',
                'ENC-' . $date->format('Ymd') . '-',
                4
            );

            /** @var Registration $registration */
            $registration = Registration::query()->create([
                'registration_number' => $registrationNumber,
                'patient_id' => $patient->id,
                'polyclinic_id' => $polyclinicId,
                'doctor_id' => ! empty($data['doctor_id']) ? (int) $data['doctor_id'] : null,
                'room_id' => $roomId,
                'registered_by' => $userId,
                'registration_date' => $date->toDateString(),
                'service_type' => $serviceType->value,
                'visit_type' => $visitType,
                'payment_type' => $data['payment_type'] ?? $patient->insurance_type ?? 'Umum',
                'insurance_number' => $data['insurance_number'] ?? $patient->insurance_number,
                'sep_number' => $data['sep_number'] ?? null,
                'referral_source' => $data['referral_source'] ?? 'Datang Sendiri',
                'chief_complaint_initial' => $data['chief_complaint_initial'] ?? null,
                'queue_number' => $queueNumber,
                'queue_code' => $queueCode,
                'status' => EncounterStatus::ARRIVED->value,
                'notes' => $data['notes'] ?? null,
            ]);

            Encounter::query()->create([
                'encounter_number' => $encounterNumber,
                'registration_id' => $registration->id,
                'patient_id' => $patient->id,
                'polyclinic_id' => $polyclinicId,
                'doctor_id' => $registration->doctor_id,
                'room_id' => $roomId,
                'encounter_type' => $serviceType->value,
                'status' => EncounterStatus::ARRIVED->value,
                'arrived_at' => now(),
                'satusehat_status' => 'pending',
            ]);

            if ($serviceType === EncounterType::RAWAT_INAP && $roomId !== null) {
                $room = Room::query()->lockForUpdate()->find($roomId);
                if ($room && $room->occupied_beds < $room->bed_capacity) {
                    $room->increment('occupied_beds');
                }
            }

            $registration->load(['patient', 'polyclinic', 'doctor', 'room', 'encounter']);

            AuditService::log(
                AuditAction::CREATE,
                'registration',
                "Pendaftaran kunjungan {$registration->registration_number} untuk {$patient->name} (No. RM {$patient->medical_record_number})",
                $registration,
                null,
                [
                    'registration_number' => $registration->registration_number,
                    'encounter_number' => $registration->encounter?->encounter_number,
                    'patient_rm' => $patient->medical_record_number,
                    'service_type' => $serviceType->value,
                    'polyclinic' => $registration->polyclinic?->name,
                    'queue_code' => $registration->queue_code,
                    'payment_type' => $registration->payment_type,
                ]
            );

            return $registration;
        });
    }

    public function updateStatus(Registration $registration, EncounterStatus $targetStatus): Registration
    {
        return DB::transaction(function () use ($registration, $targetStatus): Registration {
            $registration->loadMissing('encounter', 'patient');
            $previousStatus = $registration->status;

            $registration->update(['status' => $targetStatus->value]);

            if ($encounter = $registration->encounter) {
                $encounterUpdate = ['status' => $targetStatus->value];

                if ($targetStatus === EncounterStatus::IN_PROGRESS && ! $encounter->started_at) {
                    $encounterUpdate['started_at'] = now();
                }

                if ($targetStatus === EncounterStatus::FINISHED && ! $encounter->discharged_at) {
                    $encounterUpdate['discharged_at'] = now();
                }

                $encounter->update($encounterUpdate);
            }

            $wasActive = in_array($previousStatus, [EncounterStatus::ARRIVED, EncounterStatus::IN_PROGRESS], true);
            $nowClosed = in_array($targetStatus, [EncounterStatus::FINISHED, EncounterStatus::CANCELLED], true);

            if ($wasActive && $nowClosed && $registration->service_type === EncounterType::RAWAT_INAP && $registration->room_id) {
                $room = Room::query()->lockForUpdate()->find($registration->room_id);
                if ($room && $room->occupied_beds > 0) {
                    $room->decrement('occupied_beds');
                }
            }

            AuditService::log(
                AuditAction::UPDATE,
                'registration',
                "Mengubah status kunjungan {$registration->registration_number} ({$registration->patient?->name}) dari {$previousStatus->label()} ke {$targetStatus->label()}",
                $registration,
                ['status' => $previousStatus->value],
                ['status' => $targetStatus->value]
            );

            return $registration->fresh(['patient', 'polyclinic', 'doctor', 'room', 'encounter']);
        });
    }

    /**
     * @return array<string, int>
     */
    public function getTodaySummary(Carbon $date): array
    {
        $base = Registration::query()->whereDate('registration_date', $date);

        return [
            'total_today' => (clone $base)->count(),
            'rawat_jalan' => (clone $base)->where('service_type', EncounterType::RAWAT_JALAN->value)->count(),
            'igd' => (clone $base)->where('service_type', EncounterType::IGD->value)->count(),
            'rawat_inap' => (clone $base)->where('service_type', EncounterType::RAWAT_INAP->value)->count(),
            'waiting' => (clone $base)->where('status', EncounterStatus::ARRIVED->value)->count(),
            'in_progress' => (clone $base)->where('status', EncounterStatus::IN_PROGRESS->value)->count(),
            'finished' => (clone $base)->where('status', EncounterStatus::FINISHED->value)->count(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getQueueBoard(Carbon $date): Collection
    {
        $polyclinics = Polyclinic::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $registrations = Registration::query()
            ->with(['patient:id,medical_record_number,name', 'doctor:id,name'])
            ->whereDate('registration_date', $date)
            ->whereNotNull('polyclinic_id')
            ->where('status', '!=', EncounterStatus::CANCELLED->value)
            ->orderBy('queue_number')
            ->get()
            ->groupBy('polyclinic_id');

        return $polyclinics->map(function (Polyclinic $poli) use ($registrations): array {
            /** @var Collection<int, Registration> $items */
            $items = $registrations->get($poli->id, collect());
            $serving = $items->first(fn (Registration $r) => $r->status === EncounterStatus::IN_PROGRESS);
            $nextWaiting = $items->first(fn (Registration $r) => $r->status === EncounterStatus::ARRIVED);

            return [
                'polyclinic' => $poli,
                'serving' => $serving,
                'next_waiting' => $nextWaiting,
                'waiting_count' => $items->where('status', EncounterStatus::ARRIVED)->count(),
                'finished_count' => $items->where('status', EncounterStatus::FINISHED)->count(),
                'items' => $items,
            ];
        });
    }

    /**
     * @return array{number: int, code: string}
     */
    private function allocateQueue(int $polyclinicId, Carbon $date): array
    {
        $polyclinic = Polyclinic::query()->lockForUpdate()->findOrFail($polyclinicId);

        $activeCount = Registration::query()
            ->where('polyclinic_id', $polyclinicId)
            ->whereDate('registration_date', $date)
            ->where('status', '!=', EncounterStatus::CANCELLED->value)
            ->count();

        if ($polyclinic->daily_quota > 0 && $activeCount >= $polyclinic->daily_quota) {
            throw ValidationException::withMessages([
                'polyclinic_id' => "Kuota harian {$polyclinic->name} ({$polyclinic->daily_quota} pasien) telah penuh.",
            ]);
        }

        $maxQueue = Registration::withTrashed()
            ->where('polyclinic_id', $polyclinicId)
            ->whereDate('registration_date', $date)
            ->lockForUpdate()
            ->max('queue_number');

        $nextNumber = $maxQueue ? ((int) $maxQueue) + 1 : 1;

        return [
            'number' => $nextNumber,
            'code' => $polyclinic->code . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT),
        ];
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function generateDailySequence(string $modelClass, string $column, string $prefix, int $padLength): string
    {
        $latest = $modelClass::withTrashed()
            ->where($column, 'like', $prefix . '%')
            ->lockForUpdate()
            ->max($column);

        $nextSequence = 1;
        if ($latest && str_starts_with((string) $latest, $prefix)) {
            $suffix = substr((string) $latest, strlen($prefix));
            $nextSequence = ((int) $suffix) + 1;
        }

        return $prefix . str_pad((string) $nextSequence, $padLength, '0', STR_PAD_LEFT);
    }
}
