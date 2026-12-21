<?php

namespace App\Services\Management;

use App\Models\Encounter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientReportService
{
    public const REPORT_TYPES = [
        'daily' => '1. Kunjungan Pasien Harian',
        'monthly' => '2. Kunjungan Pasien Bulanan',
        'yearly' => '3. Kunjungan Pasien Tahunan',
        'outpatient' => '4. Pasien Rawat Jalan',
        'inpatient' => '5. Pasien Rawat Inap',
        'igd' => '6. Pasien IGD',
        'by_polyclinic' => '7. Pasien Berdasarkan Poli',
        'by_doctor' => '8. Pasien Berdasarkan Dokter',
        'by_diagnosis' => '9. Pasien Berdasarkan Diagnosis (ICD-10)',
        'by_age' => '10. Pasien Berdasarkan Kelompok Umur',
        'by_gender' => '11. Pasien Berdasarkan Jenis Kelamin',
        'by_district' => '12. Pasien Berdasarkan Kecamatan',
        'by_payment' => '13. Pasien Berdasarkan Jenis Pembayaran',
        'bpjs' => '14. Pasien BPJS Kesehatan',
        'umum' => '15. Pasien Umum / Tunai',
        'asuransi' => '16. Pasien Asuransi Lainnya',
        'referral' => '17. Pasien Rujukan',
        'control' => '18. Pasien Kontrol',
        'deceased' => '19. Pasien Meninggal',
        'cancelled' => '20. Pasien Batal Berobat',
    ];

    public function getReportData(Request $request, PeriodFilter $filter, bool $paginate = true): array
    {
        $reportType = (string) $request->input('report_type', 'daily');
        if (! array_key_exists($reportType, self::REPORT_TYPES)) {
            $reportType = 'daily';
        }

        $doctorId = $request->filled('doctor_id') ? (int) $request->input('doctor_id') : null;
        $paymentType = $request->filled('payment_type') ? (string) $request->input('payment_type') : null;
        $searchRm = trim((string) $request->input('search_rm', ''));

        $baseQuery = Encounter::query()
            ->with([
                'patient:id,medical_record_number,name,birth_date,gender,district_name,insurance_type',
                'registration:id,registration_number,registration_date,payment_type,is_referred,is_control,referral_source,status',
                'polyclinic:id,code,name',
                'doctor:id,name,specialization',
                'diagnosisDetails:id,encounter_id,icd10_code,icd10_name,diagnosis_type',
            ])
            ->whereBetween(DB::raw('COALESCE(arrived_at, created_at)'), [$filter->startDate, $filter->endDate])
            ->when($filter->polyclinicId, fn ($q) => $q->where('polyclinic_id', $filter->polyclinicId))
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->when($paymentType, fn ($q) => $q->whereHas('registration', fn ($rq) => $rq->where('payment_type', 'like', "%{$paymentType}%")))
            ->when($searchRm !== '', fn ($q) => $q->whereHas('patient', function ($pq) use ($searchRm) {
                $pq->where('medical_record_number', 'like', "%{$searchRm}%")
                    ->orWhere('name', 'like', "%{$searchRm}%");
            }));

        // Apply report-type specific filters
        match ($reportType) {
            'outpatient' => $baseQuery->where('encounter_type', 'rawat_jalan'),
            'inpatient' => $baseQuery->where('encounter_type', 'rawat_inap'),
            'igd' => $baseQuery->where('encounter_type', 'igd'),
            'bpjs' => $baseQuery->whereHas('registration', fn ($rq) => $rq->where('payment_type', 'like', '%BPJS%')),
            'umum' => $baseQuery->whereHas('registration', fn ($rq) => $rq->where('payment_type', 'Umum')),
            'asuransi' => $baseQuery->whereHas('registration', fn ($rq) => $rq->where('payment_type', 'not like', '%BPJS%')->where('payment_type', '<>', 'Umum')),
            'referral' => $baseQuery->whereHas('registration', fn ($rq) => $rq->where('is_referred', true)->orWhereNotNull('referral_source')),
            'control' => $baseQuery->whereHas('registration', fn ($rq) => $rq->where('is_control', true)->orWhere('visit_type', 'lama')),
            'deceased' => $baseQuery->where('visit_outcome', 'meninggal'),
            'cancelled' => $baseQuery->where(fn ($q) => $q->where('visit_outcome', 'batal')->orWhere('status', 'cancelled')),
            default => null,
        };

        $totalFiltered = (clone $baseQuery)->count();
        $prevPeriodTotal = Encounter::query()
            ->whereBetween(DB::raw('COALESCE(arrived_at, created_at)'), [$filter->prevStartDate, $filter->prevEndDate])
            ->when($filter->polyclinicId, fn ($q) => $q->where('polyclinic_id', $filter->polyclinicId))
            ->count();

        $allMatching = (clone $baseQuery)->latest('arrived_at')->get();
        $visits = $paginate ? (clone $baseQuery)->latest('arrived_at')->paginate(15)->withQueryString() : $allMatching;

        $aggregation = $this->buildAggregation($reportType, $allMatching);
        $trendChart = $this->buildTrendChart($filter, $reportType);

        return [
            'reportTypes' => self::REPORT_TYPES,
            'activeReportType' => $reportType,
            'activeReportTitle' => self::REPORT_TYPES[$reportType],
            'visits' => $visits,
            'allVisits' => $allMatching,
            'totalFiltered' => $totalFiltered,
            'prevPeriodTotal' => $prevPeriodTotal,
            'aggregation' => $aggregation,
            'trendChart' => $trendChart,
        ];
    }

    private function buildAggregation(string $reportType, $collection): array
    {
        $rows = match ($reportType) {
            'by_polyclinic' => $collection->groupBy(fn ($e) => $e->polyclinic?->name ?? 'Tanpa Poli')->map->count()->sortDesc(),
            'by_doctor' => $collection->groupBy(fn ($e) => $e->doctor?->name ?? 'Belum Ditentukan')->map->count()->sortDesc(),
            'by_diagnosis' => $collection->flatMap(fn ($e) => $e->diagnosisDetails)->groupBy(fn ($d) => $d->icd10_code.' - '.$d->icd10_name)->map->count()->sortDesc()->take(15),
            'by_age' => $collection->groupBy(function ($e) {
                if (! $e->patient?->birth_date) {
                    return 'Tidak Diketahui';
                }
                $age = Carbon::parse($e->patient->birth_date)->age;

                return match (true) {
                    $age < 5 => 'Balita (0-4 th)',
                    $age < 15 => 'Anak (5-14 th)',
                    $age < 25 => 'Remaja/Dewasa Muda (15-24 th)',
                    $age < 45 => 'Produktif (25-44 th)',
                    $age < 60 => 'Pra-Lansia (45-59 th)',
                    default => 'Lansia (>= 60 th)',
                };
            })->map->count(),
            'by_gender' => $collection->groupBy(fn ($e) => $e->patient?->gender === 'L' ? 'Laki-laki' : ($e->patient?->gender === 'P' ? 'Perempuan' : 'Lainnya'))->map->count(),
            'by_district' => $collection->groupBy(fn ($e) => $e->patient?->district_name ?: ($e->registration?->district_name ?: 'Belum Diisi'))->map->count()->sortDesc(),
            'by_payment', 'bpjs', 'umum', 'asuransi' => $collection->groupBy(fn ($e) => $e->registration?->payment_type ?? 'Umum')->map->count()->sortDesc(),
            default => $collection->groupBy(fn ($e) => $e->encounter_type->label())->map->count(),
        };

        $total = max(1, (int) $rows->sum());

        return $rows->map(fn ($cnt, $label) => [
            'label' => $label,
            'count' => (int) $cnt,
            'percentage' => round(($cnt / $total) * 100, 1),
        ])->values()->all();
    }

    private function buildTrendChart(PeriodFilter $filter, string $reportType): array
    {
        $labels = [];
        $values = [];
        $days = min(30, max(1, (int) $filter->startDate->diffInDays($filter->endDate) + 1));

        for ($i = 0; $i < $days; $i++) {
            $d = $filter->startDate->copy()->addDays($i);
            $labels[] = $d->format('d/m');
            $q = Encounter::query()->whereDate(DB::raw('COALESCE(arrived_at, created_at)'), $d);
            if ($filter->polyclinicId) {
                $q->where('polyclinic_id', $filter->polyclinicId);
            }
            if ($reportType === 'outpatient') {
                $q->where('encounter_type', 'rawat_jalan');
            } elseif ($reportType === 'inpatient') {
                $q->where('encounter_type', 'rawat_inap');
            } elseif ($reportType === 'igd') {
                $q->where('encounter_type', 'igd');
            }
            $values[] = $q->count();
        }

        return compact('labels', 'values');
    }
}
