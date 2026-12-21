<?php

namespace App\Services\Management;

use App\Enums\AuditAction;
use App\Models\Asset;
use App\Models\AssetMaintenance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeShift;
use App\Models\EmployeeTraining;
use App\Models\InventoryItem;
use App\Models\InventoryProcurement;
use App\Models\QualityIndicator;
use App\Models\Referral;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OperationsManagementService
{
    public function getHrData(PeriodFilter $filter): array
    {
        $today = Carbon::today();
        $employees = Employee::query()->with('department:id,name')->orderBy('category')->orderBy('name')->get();
        $shifts = EmployeeShift::query()->with(['employee:id,name,category,position', 'department:id,name'])
            ->whereBetween('shift_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()])
            ->orderByDesc('shift_date')
            ->get();
        $attendances = EmployeeAttendance::query()->with('employee:id,employee_code,name,category,department_id')
            ->whereBetween('attendance_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()])
            ->orderByDesc('attendance_date')
            ->get();
        $trainings = EmployeeTraining::query()->with('employee:id,name,category')->latest('training_date')->get();

        $totalEmployees = $employees->count();
        $absentToday = EmployeeAttendance::query()->whereDate('attendance_date', $today)->whereIn('status', ['alpha', 'izin'])->count();

        $byDepartment = $employees->groupBy(fn ($e) => $e->department?->name ?? 'Lainnya')
            ->map(fn ($grp, $dept) => [
                'department' => $dept,
                'total' => $grp->count(),
                'avg_performance' => round((float) $grp->avg('performance_score'), 1),
            ])->values();

        return [
            'kpis' => [
                'total_employees' => $totalEmployees,
                'doctors_count' => $employees->where('category', 'dokter')->count(),
                'nurses_count' => $employees->where('category', 'perawat')->count(),
                'other_health_count' => $employees->where('category', 'nakes_lain')->count(),
                'non_medical_count' => $employees->where('category', 'non_medis')->count(),
                'active_count' => $employees->where('employment_status', 'aktif')->count(),
                'leave_count' => $employees->where('employment_status', 'cuti')->count(),
                'absent_count' => $absentToday,
                'shifts_count' => $shifts->count(),
                'overtime_hours' => round((float) $shifts->sum('overtime_hours') + ((float) $attendances->sum('overtime_minutes') / 60), 1),
                'trainings_count' => $trainings->count(),
                'avg_performance' => round((float) $employees->avg('performance_score'), 1),
            ],
            'employees' => $employees,
            'shifts' => $shifts,
            'attendances' => $attendances,
            'trainings' => $trainings,
            'byDepartment' => $byDepartment,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    public function getAssetAndLogisticsData(): array
    {
        $today = Carbon::today();
        $assets = Asset::query()->with('department:id,name')->orderBy('asset_code')->get();
        $maintenances = AssetMaintenance::query()->with('asset:id,asset_code,name,category')->latest('scheduled_date')->get();
        $inventoryItems = InventoryItem::query()->with('department:id,name')->orderBy('name')->get();
        $procurements = InventoryProcurement::query()->with('item:id,item_code,name,unit')->latest('procurement_date')->get();

        return [
            'kpis' => [
                'total_assets' => $assets->count(),
                'total_asset_value' => (float) $assets->sum('current_value'),
                'damaged_assets' => $assets->whereIn('condition_status', ['rusak_ringan', 'rusak_berat'])->count(),
                'in_maintenance_assets' => $assets->where('condition_status', 'dalam_pemeliharaan')->count(),
                'uninventoried_assets' => $assets->where('is_inventoried', false)->count(),
                'calibration_due' => $assets->filter(fn ($a) => $a->is_medical_device && $a->next_calibration_date && $a->next_calibration_date->lte($today->copy()->addDays(30)))->count(),
                'maintenance_due' => $assets->filter(fn ($a) => $a->next_maintenance_date && $a->next_maintenance_date->lte($today->copy()->addDays(14)))->count(),
                'inventory_low_stock' => $inventoryItems->filter(fn ($i) => $i->stock <= $i->min_stock)->count(),
                'inventory_empty' => $inventoryItems->where('stock', '<=', 0)->count(),
                'total_procurement' => (float) $procurements->sum('total_cost'),
            ],
            'assets' => $assets,
            'assetsByUnit' => $assets->groupBy(fn ($a) => $a->department?->name ?? 'Lainnya')->map(fn ($grp, $dept) => [
                'unit' => $dept,
                'count' => $grp->count(),
                'value' => (float) $grp->sum('current_value'),
            ])->values(),
            'maintenances' => $maintenances,
            'inventoryItems' => $inventoryItems,
            'procurements' => $procurements,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    public function getReferralData(PeriodFilter $filter): array
    {
        $referrals = Referral::query()
            ->with(['patient:id,medical_record_number,name', 'polyclinic:id,name', 'doctor:id,name'])
            ->whereBetween('referral_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()])
            ->latest('referral_date')
            ->get();

        $monthlyTrend = DB::table('referrals')
            ->selectRaw("DATE_FORMAT(referral_date, '%Y-%m') as ym, SUM(CASE WHEN direction='masuk' THEN 1 ELSE 0 END) as masuk, SUM(CASE WHEN direction='keluar' THEN 1 ELSE 0 END) as keluar")
            ->groupBy('ym')
            ->orderBy('ym')
            ->limit(12)
            ->get();

        return [
            'kpis' => [
                'total_referrals' => $referrals->count(),
                'incoming_count' => $referrals->where('direction', 'masuk')->count(),
                'outgoing_count' => $referrals->where('direction', 'keluar')->count(),
                'fktp_count' => $referrals->whereIn('origin_facility_type', ['FKTP', 'Puskesmas', 'Klinik'])->count(),
            ],
            'referrals' => $referrals,
            'byFacility' => $referrals->groupBy(fn ($r) => $r->direction === 'masuk' ? ($r->origin_facility_name ?: '-') : ($r->destination_facility_name ?: '-'))->map->count()->sortDesc(),
            'byDistrict' => $referrals->groupBy(fn ($r) => $r->district_name ?: 'Tidak Diketahui')->map->count()->sortDesc(),
            'byPolyclinic' => $referrals->groupBy(fn ($r) => $r->polyclinic?->name ?? 'Lainnya')->map->count()->sortDesc(),
            'byDiagnosis' => $referrals->groupBy(fn ($r) => ($r->icd10_code ?: '').' '.$r->diagnosis_name)->map->count()->sortDesc(),
            'monthlyTrend' => $monthlyTrend,
        ];
    }

    public function getQualityIndicatorData(PeriodFilter $filter): array
    {
        $yr = (int) $filter->startDate->format('Y');
        $mo = (int) $filter->startDate->format('m');

        $indicators = QualityIndicator::query()
            ->with('department:id,name')
            ->where('period_year', $yr)
            ->where('period_month', $mo)
            ->orderBy('category')
            ->orderBy('indicator_code')
            ->get();

        if ($indicators->isEmpty()) {
            $indicators = QualityIndicator::query()->with('department:id,name')->latest('period_year')->latest('period_month')->get();
        }

        return [
            'indicators' => $indicators,
            'summary' => [
                'total' => $indicators->count(),
                'green' => $indicators->where('status_color', 'green')->count(),
                'yellow' => $indicators->where('status_color', 'yellow')->count(),
                'red' => $indicators->where('status_color', 'red')->count(),
            ],
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    public function computeStatusColor(float $actual, float $target, string $operator): string
    {
        if ($operator === '<=') {
            if ($actual <= $target) {
                return 'green';
            }
            return $actual <= ($target * 1.15) ? 'yellow' : 'red';
        }

        if ($actual >= $target) {
            return 'green';
        }

        return $actual >= ($target * 0.85) ? 'yellow' : 'red';
    }

    public function storeQualityIndicator(array $data): QualityIndicator
    {
        $color = $this->computeStatusColor((float) $data['actual_value'], (float) $data['target_value'], $data['comparison_operator']);

        $ind = QualityIndicator::query()->updateOrCreate(
            [
                'indicator_code' => $data['indicator_code'],
                'period_year' => $data['period_year'],
                'period_month' => $data['period_month'],
            ],
            [
                'indicator_name' => $data['indicator_name'],
                'category' => $data['category'],
                'department_id' => $data['department_id'] ?? null,
                'target_value' => $data['target_value'],
                'actual_value' => $data['actual_value'],
                'unit_label' => $data['unit_label'] ?? '%',
                'comparison_operator' => $data['comparison_operator'],
                'status_color' => $color,
                'notes' => $data['notes'] ?? null,
            ]
        );

        AuditService::log(AuditAction::UPDATE, 'QualityIndicator', "Input capaian mutu {$ind->indicator_code}: {$ind->actual_value} ({$color})", $ind);

        return $ind;
    }
}
