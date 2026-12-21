<?php

namespace App\Services\Management;

use App\Enums\AuditAction;
use App\Models\Bed;
use App\Models\InpatientRecord;
use App\Models\Room;
use App\Models\RoomTransfer;
use App\Models\User;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InpatientManagementService
{
    public function __construct(private readonly ExecutiveDashboardService $executiveService)
    {
    }

    public function getInpatientDashboardData(PeriodFilter $filter): array
    {
        $now = Carbon::now();
        $daysInPeriod = max(1, (int) $filter->startDate->diffInDays($filter->endDate) + 1);

        $rooms = Room::query()->with(['beds.currentPatient:id,medical_record_number,name'])
            ->whereIn('room_type', ['rawat_inap', 'icu', 'igd'])
            ->where('is_active', true)
            ->orderBy('room_type')
            ->orderBy('name')
            ->get();

        $inpatientRooms = $rooms->whereIn('room_type', ['rawat_inap', 'icu']);
        $totalBeds = Bed::query()->where('is_active', true)->whereHas('room', fn ($q) => $q->whereIn('room_type', ['rawat_inap', 'icu']))->count();
        if ($totalBeds === 0) {
            $totalBeds = (int) $inpatientRooms->sum('bed_capacity');
        }
        $occupiedBeds = Bed::query()->where('status', 'occupied')->whereHas('room', fn ($q) => $q->whereIn('room_type', ['rawat_inap', 'icu']))->count();
        if ($occupiedBeds === 0) {
            $occupiedBeds = (int) $inpatientRooms->sum('occupied_beds');
        }
        $availableBeds = max(0, $totalBeds - $occupiedBeds);

        $indicators = $this->executiveService->calculateBedIndicators($totalBeds, $occupiedBeds, $daysInPeriod, $filter);

        $admittedCount = InpatientRecord::query()->whereBetween('admitted_at', [$filter->startDate, $filter->endDate])->count();
        $dischargedRecords = InpatientRecord::query()->whereNotNull('discharged_at')->whereBetween('discharged_at', [$filter->startDate, $filter->endDate])->get();
        $dischargedCount = $dischargedRecords->count();
        $deceasedCount = $dischargedRecords->filter(fn ($r) => str_contains(strtolower((string) $r->discharge_condition), 'meninggal'))->count();
        $homeDischargedCount = max(0, $dischargedCount - $deceasedCount);
        $transferCount = RoomTransfer::query()->whereBetween('transferred_at', [$filter->startDate, $filter->endDate])->count();

        $activePatients = InpatientRecord::query()
            ->with(['patient:id,medical_record_number,name,gender,insurance_type', 'room:id,room_code,name,ward_name,class_name', 'attendingDoctor:id,name,specialization'])
            ->where('status', 'active')
            ->orderBy('admitted_at')
            ->get()
            ->map(function ($rec) use ($now) {
                $los = max(1, (int) $rec->admitted_at->startOfDay()->diffInDays($now->copy()->startOfDay()) + 1);
                $rec->current_los = $los;
                $rec->is_high_los = $los >= 7;

                return $rec;
            });

        $byClass = $inpatientRooms->groupBy(fn ($r) => $r->class_name ?? 'Lainnya')
            ->map(function ($grp, $class) {
                $beds = Bed::query()->whereIn('room_id', $grp->pluck('id'))->get();
                $cap = $beds->count() > 0 ? $beds->count() : (int) $grp->sum('bed_capacity');
                $occ = $beds->count() > 0 ? $beds->where('status', 'occupied')->count() : (int) $grp->sum('occupied_beds');

                return [
                    'class_name' => $class,
                    'capacity' => $cap,
                    'occupied' => $occ,
                    'available' => max(0, $cap - $occ),
                    'occupancy_pct' => $cap > 0 ? round(($occ / $cap) * 100, 1) : 0.0,
                ];
            })->values();

        $byDoctor = $activePatients->groupBy(fn ($p) => $p->attendingDoctor?->name ?? 'Belum Ditentukan')
            ->map(fn ($grp, $name) => [
                'doctor_name' => $name,
                'patient_count' => $grp->count(),
                'avg_los' => round($grp->avg('current_los'), 1),
                'high_los_count' => $grp->where('is_high_los', true)->count(),
            ])->values();

        $transfers = RoomTransfer::query()
            ->with(['patient:id,medical_record_number,name', 'fromRoom:id,name', 'toRoom:id,name', 'transferredBy:id,name'])
            ->latest('transferred_at')
            ->limit(25)
            ->get();

        return [
            'kpis' => [
                'total_beds' => $totalBeds,
                'available_beds' => $availableBeds,
                'occupied_beds' => $occupiedBeds,
                'admitted_count' => $admittedCount,
                'discharged_count' => $dischargedCount,
                'transfer_count' => $transferCount,
                'deceased_count' => $deceasedCount,
                'home_discharged_count' => $homeDischargedCount,
                'bor' => $indicators['bor'],
                'alos' => $indicators['alos'],
                'toi' => $indicators['toi'],
                'bto' => $indicators['bto'],
            ],
            'rooms' => $rooms,
            'activePatients' => $activePatients,
            'highLosPatients' => $activePatients->where('is_high_los', true)->values(),
            'potentialDischarges' => $activePatients->whereIn('discharge_readiness', ['potensi_pulang', 'siap_pulang'])->values(),
            'byClass' => $byClass,
            'byDoctor' => $byDoctor,
            'transfers' => $transfers,
        ];
    }

    public function transferPatientRoom(InpatientRecord $inpatientRecord, int $toRoomId, ?string $reason, User $actor): RoomTransfer
    {
        return DB::transaction(function () use ($inpatientRecord, $toRoomId, $reason, $actor) {
            $fromRoomId = $inpatientRecord->room_id;
            $fromBedId = $inpatientRecord->bed_id;

            if ($fromBedId) {
                Bed::query()->where('id', $fromBedId)->update([
                    'status' => 'available',
                    'current_inpatient_record_id' => null,
                    'current_patient_id' => null,
                ]);
            }

            $targetBed = Bed::query()->where('room_id', $toRoomId)->where('status', 'available')->first();
            if ($targetBed) {
                $targetBed->update([
                    'status' => 'occupied',
                    'current_inpatient_record_id' => $inpatientRecord->id,
                    'current_patient_id' => $inpatientRecord->patient_id,
                ]);
            }

            $inpatientRecord->update([
                'room_id' => $toRoomId,
                'bed_id' => $targetBed?->id,
            ]);
            $inpatientRecord->encounter?->update(['room_id' => $toRoomId]);

            foreach (array_filter([$fromRoomId, $toRoomId]) as $rid) {
                $occ = Bed::query()->where('room_id', $rid)->where('status', 'occupied')->count();
                Room::query()->where('id', $rid)->update(['occupied_beds' => $occ]);
            }

            $transfer = RoomTransfer::query()->create([
                'inpatient_record_id' => $inpatientRecord->id,
                'encounter_id' => $inpatientRecord->encounter_id,
                'patient_id' => $inpatientRecord->patient_id,
                'from_room_id' => $fromRoomId,
                'from_bed_id' => $fromBedId,
                'to_room_id' => $toRoomId,
                'to_bed_id' => $targetBed?->id,
                'transferred_at' => now(),
                'transferred_by' => $actor->id,
                'reason' => $reason ?: 'Mutasi ruangan pasien rawat inap',
            ]);

            AuditService::log(AuditAction::UPDATE, 'RoomTransfer', "Mutasi kamar pasien {$inpatientRecord->admission_number} ke Room #{$toRoomId}", $transfer);

            return $transfer;
        });
    }
}
