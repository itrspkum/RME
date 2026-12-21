<?php

namespace App\Services\Management;

use App\Enums\EncounterType;
use App\Models\Bed;
use App\Models\BpjsClaim;
use App\Models\Encounter;
use App\Models\FinanceTransaction;
use App\Models\HospitalBudget;
use App\Models\InpatientRecord;
use App\Models\Receivable;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ExecutiveDashboardService
{
    public function getDashboardData(PeriodFilter $filter, bool $includeFinance = true): array
    {
        $today = Carbon::today();
        $daysInPeriod = max(1, (int) $filter->startDate->diffInDays($filter->endDate) + 1);

        $encounterBase = Encounter::query()
            ->when($filter->polyclinicId, fn ($q) => $q->where('polyclinic_id', $filter->polyclinicId));

        $todayVisits = (clone $encounterBase)->whereDate('arrived_at', $today)->count();
        $periodEncounters = (clone $encounterBase)
            ->whereBetween(DB::raw('COALESCE(arrived_at, created_at)'), [$filter->startDate, $filter->endDate]);

        $outpatientCount = (clone $periodEncounters)->where('encounter_type', EncounterType::RAWAT_JALAN->value)->count();
        $inpatientActiveCount = InpatientRecord::query()->where('status', 'active')->count();
        $inpatientPeriodCount = (clone $periodEncounters)->where('encounter_type', EncounterType::RAWAT_INAP->value)->count();
        $igdCount = (clone $periodEncounters)->where('encounter_type', EncounterType::IGD->value)->count();

        // Pembayaran dari registrations terkait encounters
        $paymentBreakdown = DB::table('encounters')
            ->join('registrations', 'registrations.id', '=', 'encounters.registration_id')
            ->whereNull('encounters.deleted_at')
            ->whereBetween(DB::raw('COALESCE(encounters.arrived_at, encounters.created_at)'), [$filter->startDate, $filter->endDate])
            ->when($filter->polyclinicId, fn ($q) => $q->where('encounters.polyclinic_id', $filter->polyclinicId))
            ->selectRaw("
                SUM(CASE WHEN registrations.payment_type LIKE '%BPJS%' THEN 1 ELSE 0 END) as bpjs_count,
                SUM(CASE WHEN registrations.payment_type = 'Umum' THEN 1 ELSE 0 END) as umum_count,
                SUM(CASE WHEN registrations.payment_type NOT LIKE '%BPJS%' AND registrations.payment_type <> 'Umum' THEN 1 ELSE 0 END) as asuransi_count
            ")
            ->first();

        // Tempat tidur & indikator efisiensi rawat inap (BOR, ALOS, TOI, BTO)
        $inpatientRooms = Room::query()->whereIn('room_type', ['rawat_inap', 'icu'])->where('is_active', true)->get();
        $totalBeds = Bed::query()->where('is_active', true)->whereHas('room', fn ($q) => $q->whereIn('room_type', ['rawat_inap', 'icu']))->count();
        if ($totalBeds === 0) {
            $totalBeds = (int) $inpatientRooms->sum('bed_capacity');
        }
        $occupiedBeds = Bed::query()->where('status', 'occupied')->whereHas('room', fn ($q) => $q->whereIn('room_type', ['rawat_inap', 'icu']))->count();
        if ($occupiedBeds === 0) {
            $occupiedBeds = (int) $inpatientRooms->sum('occupied_beds');
        }
        $availableBeds = max(0, $totalBeds - $occupiedBeds);

        $inpatientStats = $this->calculateBedIndicators($totalBeds, $occupiedBeds, $daysInPeriod, $filter);

        // Klaim BPJS (selalu tampilkan jumlah klaim untuk Casemix/Direksi, nilai keuangan mengikuti izin)
        $claimQuery = BpjsClaim::query()
            ->whereBetween('claim_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()]);
        $totalClaims = (clone $claimQuery)->count();
        $pendingClaims = (clone $claimQuery)->where('status', 'pending')->count();
        $disputeClaims = (clone $claimQuery)->where('status', 'dispute')->count();
        $ineligibleClaims = (clone $claimQuery)->where('status', 'tidak_layak')->count();

        // Keuangan Aktual
        $finMetrics = [
            'total_income' => 0.0,
            'total_expense' => 0.0,
            'pharmacy_income' => 0.0,
            'lab_income' => 0.0,
            'radiology_income' => 0.0,
            'bpjs_receivable' => 0.0,
            'umum_receivable' => 0.0,
            'prev_income' => 0.0,
            'revenue_target' => 0.0,
            'target_realization_pct' => 0.0,
        ];

        if ($includeFinance) {
            $finBase = FinanceTransaction::query()
                ->where('status', 'posted')
                ->when($filter->departmentId, fn ($q) => $q->where('department_id', $filter->departmentId))
                ->whereBetween('transaction_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()]);

            $finMetrics['total_income'] = (float) (clone $finBase)->where('entry_type', 'income')->sum('amount');
            $finMetrics['total_expense'] = (float) (clone $finBase)->where('entry_type', 'expense')->sum('amount');
            $finMetrics['pharmacy_income'] = (float) (clone $finBase)->where('entry_type', 'income')->where('category', 'farmasi')->sum('amount');
            $finMetrics['lab_income'] = (float) (clone $finBase)->where('entry_type', 'income')->where('category', 'laboratorium')->sum('amount');
            $finMetrics['radiology_income'] = (float) (clone $finBase)->where('entry_type', 'income')->where('category', 'radiologi')->sum('amount');

            $finMetrics['bpjs_receivable'] = (float) Receivable::query()
                ->where('receivable_type', 'BPJS')
                ->whereIn('status', ['unpaid', 'partial', 'dispute', 'overdue'])
                ->sum('remaining_amount');
            $finMetrics['umum_receivable'] = (float) Receivable::query()
                ->where('receivable_type', 'Umum')
                ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                ->sum('remaining_amount');

            $finMetrics['prev_income'] = (float) FinanceTransaction::query()
                ->where('status', 'posted')
                ->where('entry_type', 'income')
                ->whereBetween('transaction_date', [$filter->prevStartDate->toDateString(), $filter->prevEndDate->toDateString()])
                ->sum('amount');

            $finMetrics['revenue_target'] = (float) HospitalBudget::query()
                ->where('fiscal_year', (int) $filter->startDate->format('Y'))
                ->where('fiscal_month', (int) $filter->startDate->format('m'))
                ->where('budget_type', 'revenue_target')
                ->sum('target_amount');

            $finMetrics['target_realization_pct'] = $finMetrics['revenue_target'] > 0
                ? round(($finMetrics['total_income'] / $finMetrics['revenue_target']) * 100, 1)
                : 0.0;
        }

        $prevVisitsCount = (clone $encounterBase)
            ->whereBetween(DB::raw('COALESCE(arrived_at, created_at)'), [$filter->prevStartDate, $filter->prevEndDate])
            ->count();
        $currentPeriodTotalVisits = $outpatientCount + $inpatientPeriodCount + $igdCount;

        $kpis = [
            'today_visits' => $todayVisits,
            'period_total_visits' => $currentPeriodTotalVisits,
            'prev_period_visits' => $prevVisitsCount,
            'visits_growth_pct' => $prevVisitsCount > 0 ? round((($currentPeriodTotalVisits - $prevVisitsCount) / $prevVisitsCount) * 100, 1) : 0.0,
            'outpatient_count' => $outpatientCount,
            'inpatient_count' => $inpatientActiveCount,
            'inpatient_period_count' => $inpatientPeriodCount,
            'igd_count' => $igdCount,
            'bpjs_patients' => (int) ($paymentBreakdown->bpjs_count ?? 0),
            'umum_patients' => (int) ($paymentBreakdown->umum_count ?? 0),
            'asuransi_patients' => (int) ($paymentBreakdown->asuransi_count ?? 0),
            'bor' => $inpatientStats['bor'],
            'alos' => $inpatientStats['alos'],
            'toi' => $inpatientStats['toi'],
            'bto' => $inpatientStats['bto'],
            'available_beds' => $availableBeds,
            'occupied_beds' => $occupiedBeds,
            'total_beds' => $totalBeds,
            'total_claims' => $totalClaims,
            'pending_claims' => $pendingClaims,
            'dispute_claims' => $disputeClaims,
            'ineligible_claims' => $ineligibleClaims,
            ...$finMetrics,
        ];

        return [
            'kpis' => $kpis,
            'charts' => $this->buildCharts($filter, $includeFinance, $totalBeds, $occupiedBeds),
            'unitPerformance' => $this->buildUnitPerformance($filter, $includeFinance),
            'recentClaims' => BpjsClaim::query()->with(['patient:id,name,medical_record_number', 'doctor:id,name'])->latest('claim_date')->limit(6)->get(),
            'includeFinance' => $includeFinance,
        ];
    }

    public function calculateBedIndicators(int $totalBeds, int $occupiedBeds, int $daysInPeriod, PeriodFilter $filter): array
    {
        if ($totalBeds <= 0) {
            return ['bor' => 0.0, 'alos' => 0.0, 'toi' => 0.0, 'bto' => 0.0];
        }

        $records = InpatientRecord::query()
            ->where('admitted_at', '<=', $filter->endDate)
            ->where(function ($q) use ($filter) {
                $q->whereNull('discharged_at')
                    ->orWhere('discharged_at', '>=', $filter->startDate);
            })
            ->get();

        $totalPatientDays = 0;
        foreach ($records as $rec) {
            $effStart = $rec->admitted_at->gt($filter->startDate) ? $rec->admitted_at : $filter->startDate;
            $effEnd = ($rec->discharged_at && $rec->discharged_at->lt($filter->endDate)) ? $rec->discharged_at : $filter->endDate;
            $totalPatientDays += max(1, (int) $effStart->startOfDay()->diffInDays($effEnd->copy()->startOfDay()) + 1);
        }

        // Fallback ke jumlah bed terisi saat ini jika belum ada inpatient_records historis di periode
        if ($totalPatientDays === 0 && $occupiedBeds > 0) {
            $totalPatientDays = $occupiedBeds * $daysInPeriod;
        }

        $dischargedCount = InpatientRecord::query()
            ->whereNotNull('discharged_at')
            ->whereBetween('discharged_at', [$filter->startDate, $filter->endDate])
            ->count();

        $bor = round(min(100, ($totalPatientDays / ($totalBeds * $daysInPeriod)) * 100), 1);
        $alos = $dischargedCount > 0 ? round($totalPatientDays / $dischargedCount, 1) : ($records->count() > 0 ? round($totalPatientDays / $records->count(), 1) : 0.0);
        $bto = round(($dischargedCount > 0 ? $dischargedCount : $occupiedBeds) / $totalBeds, 2);
        $emptyBedDays = max(0, ($totalBeds * $daysInPeriod) - $totalPatientDays);
        $toi = $dischargedCount > 0 ? round($emptyBedDays / $dischargedCount, 1) : 0.0;

        return [
            'bor' => $bor,
            'alos' => $alos,
            'toi' => $toi,
            'bto' => $bto,
        ];
    }

    private function buildCharts(PeriodFilter $filter, bool $includeFinance, int $totalBeds, int $occupiedBeds): array
    {
        // 1. Kunjungan Harian (14 hari terakhir dari endDate / today)
        $dailyLabels = [];
        $dailyRj = [];
        $dailyRi = [];
        $dailyIgd = [];
        $anchor = $filter->endDate->gt(Carbon::today()) ? Carbon::today() : $filter->endDate->copy();
        for ($i = 13; $i >= 0; $i--) {
            $d = $anchor->copy()->subDays($i);
            $dailyLabels[] = $d->translatedFormat('d M');
            $dailyRj[] = Encounter::query()->where('encounter_type', 'rawat_jalan')->whereDate(DB::raw('COALESCE(arrived_at, created_at)'), $d)->count();
            $dailyRi[] = Encounter::query()->where('encounter_type', 'rawat_inap')->whereDate(DB::raw('COALESCE(arrived_at, created_at)'), $d)->count();
            $dailyIgd[] = Encounter::query()->where('encounter_type', 'igd')->whereDate(DB::raw('COALESCE(arrived_at, created_at)'), $d)->count();
        }

        // 2. Pendapatan & Pengeluaran Bulanan + Target (6 bulan terakhir)
        $monthLabels = [];
        $monthlyIncome = [];
        $monthlyExpense = [];
        $monthlyTarget = [];
        $borLabels = [];
        $borValues = [];
        $baseBor = $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100, 1) : 0.0;

        for ($m = 5; $m >= 0; $m--) {
            $dt = Carbon::today()->subMonths($m);
            $monthLabels[] = $dt->translatedFormat('M Y');
            $borLabels[] = $dt->translatedFormat('M Y');

            $mStart = $dt->copy()->startOfMonth();
            $mEnd = $dt->copy()->endOfMonth();
            $recCount = InpatientRecord::query()->where('admitted_at', '<=', $mEnd)
                ->where(fn ($q) => $q->whereNull('discharged_at')->orWhere('discharged_at', '>=', $mStart))->count();
            $borValues[] = $m === 0 ? $baseBor : ($totalBeds > 0 ? round(min(100, ($recCount / $totalBeds) * 100), 1) : 0.0);

            if ($includeFinance) {
                $monthlyIncome[] = (float) FinanceTransaction::query()->where('status', 'posted')->where('entry_type', 'income')
                    ->whereYear('transaction_date', $dt->year)->whereMonth('transaction_date', $dt->month)->sum('amount');
                $monthlyExpense[] = (float) FinanceTransaction::query()->where('status', 'posted')->where('entry_type', 'expense')
                    ->whereYear('transaction_date', $dt->year)->whereMonth('transaction_date', $dt->month)->sum('amount');
                $monthlyTarget[] = (float) HospitalBudget::query()->where('budget_type', 'revenue_target')
                    ->where('fiscal_year', $dt->year)->where('fiscal_month', $dt->month)->sum('target_amount');
            } else {
                $monthlyIncome[] = 0;
                $monthlyExpense[] = 0;
                $monthlyTarget[] = 0;
            }
        }

        // 3. Pasien per Jenis Pembayaran
        $paymentRows = DB::table('encounters')
            ->join('registrations', 'registrations.id', '=', 'encounters.registration_id')
            ->whereNull('encounters.deleted_at')
            ->whereBetween(DB::raw('COALESCE(encounters.arrived_at, encounters.created_at)'), [$filter->startDate, $filter->endDate])
            ->select('registrations.payment_type', DB::raw('COUNT(*) as total'))
            ->groupBy('registrations.payment_type')
            ->get();

        // 4. Performa Unit Pelayanan
        $unitRows = DB::table('encounters')
            ->leftJoin('polyclinics', 'polyclinics.id', '=', 'encounters.polyclinic_id')
            ->whereNull('encounters.deleted_at')
            ->whereBetween(DB::raw('COALESCE(encounters.arrived_at, encounters.created_at)'), [$filter->startDate, $filter->endDate])
            ->selectRaw("COALESCE(polyclinics.name, encounters.encounter_type) as unit_name, COUNT(*) as total")
            ->groupBy('unit_name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return [
            'dailyVisits' => ['labels' => $dailyLabels, 'rj' => $dailyRj, 'ri' => $dailyRi, 'igd' => $dailyIgd],
            'monthlyFinance' => ['labels' => $monthLabels, 'income' => $monthlyIncome, 'expense' => $monthlyExpense, 'target' => $monthlyTarget],
            'paymentMix' => [
                'labels' => $paymentRows->pluck('payment_type')->all() ?: ['Belum ada data'],
                'values' => $paymentRows->pluck('total')->map(fn ($v) => (int) $v)->all() ?: [0],
            ],
            'monthlyBor' => ['labels' => $borLabels, 'values' => $borValues],
            'unitPerformance' => [
                'labels' => $unitRows->pluck('unit_name')->all() ?: ['Belum ada data'],
                'values' => $unitRows->pluck('total')->map(fn ($v) => (int) $v)->all() ?: [0],
            ],
        ];
    }

    private function buildUnitPerformance(PeriodFilter $filter, bool $includeFinance): array
    {
        $rows = DB::table('polyclinics')
            ->leftJoin('encounters', function ($join) use ($filter) {
                $join->on('encounters.polyclinic_id', '=', 'polyclinics.id')
                    ->whereNull('encounters.deleted_at')
                    ->whereBetween(DB::raw('COALESCE(encounters.arrived_at, encounters.created_at)'), [$filter->startDate, $filter->endDate]);
            })
            ->select(
                'polyclinics.id',
                'polyclinics.code',
                'polyclinics.name',
                'polyclinics.department',
                DB::raw('COUNT(encounters.id) as visits_count')
            )
            ->groupBy('polyclinics.id', 'polyclinics.code', 'polyclinics.name', 'polyclinics.department')
            ->orderByDesc('visits_count')
            ->get();

        return $rows->map(function ($r) use ($filter, $includeFinance) {
            $revenue = 0.0;
            if ($includeFinance) {
                $revenue = (float) DB::table('finance_transactions')
                    ->join('encounters', 'encounters.id', '=', 'finance_transactions.encounter_id')
                    ->where('finance_transactions.entry_type', 'income')
                    ->where('finance_transactions.status', 'posted')
                    ->where('encounters.polyclinic_id', $r->id)
                    ->whereBetween('finance_transactions.transaction_date', [$filter->startDate->toDateString(), $filter->endDate->toDateString()])
                    ->sum('finance_transactions.amount');
            }

            return [
                'code' => $r->code,
                'name' => $r->name,
                'department' => $r->department ?? 'Pelayanan',
                'visits_count' => (int) $r->visits_count,
                'revenue' => $revenue,
            ];
        })->all();
    }
}
