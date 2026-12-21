<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Polyclinic;
use App\Services\ExportService;
use App\Services\Management\ExecutiveDashboardService;
use App\Services\Management\PeriodFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExecutiveDashboardController extends Controller
{
    public function __construct(
        private readonly ExecutiveDashboardService $service,
        private readonly ExportService $exportService
    ) {
    }

    public function index(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $includeFinance = $request->user()->hasPermission('finance.view');
        $data = $this->service->getDashboardData($filter, $includeFinance);

        return view('management.executive.index', [
            'filter' => $filter->toViewArray(),
            'polyclinics' => Polyclinic::query()->where('is_active', true)->orderBy('name')->get(),
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            ...$data,
        ]);
    }

    public function statsJson(Request $request): JsonResponse
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $includeFinance = $request->user()->hasPermission('finance.view');

        return response()->json($this->service->getDashboardData($filter, $includeFinance));
    }

    public function export(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $includeFinance = $request->user()->hasPermission('finance.view');
        $data = $this->service->getDashboardData($filter, $includeFinance);
        $k = $data['kpis'];

        $headers = ['Kategori', 'Indikator Kinerja RS', 'Nilai', 'Keterangan'];
        $rows = [
            ['Pelayanan', 'Total Pasien Hari Ini', $k['today_visits'], 'Kunjungan hari ini'],
            ['Pelayanan', 'Total Pasien Periode', $k['period_total_visits'], $filter->label],
            ['Pelayanan', 'Pasien Rawat Jalan', $k['outpatient_count'], 'Periode filter'],
            ['Pelayanan', 'Pasien Rawat Inap Aktif', $k['inpatient_count'], 'Sedang dirawat'],
            ['Pelayanan', 'Pasien IGD', $k['igd_count'], 'Periode filter'],
            ['Pembayaran', 'Pasien BPJS / Umum / Asuransi', "{$k['bpjs_patients']} / {$k['umum_patients']} / {$k['asuransi_patients']}", 'Komposisi pasien'],
            ['Tempat Tidur', 'BOR / ALOS / TOI / BTO', "{$k['bor']}% / {$k['alos']} hr / {$k['toi']} hr / {$k['bto']}x", "Bed terisi {$k['occupied_beds']}/{$k['total_beds']}"],
            ['Klaim BPJS', 'Total / Pending / Dispute / Tidak Layak', "{$k['total_claims']} / {$k['pending_claims']} / {$k['dispute_claims']} / {$k['ineligible_claims']}", 'Status klaim'],
        ];

        if ($includeFinance) {
            $rows[] = ['Keuangan', 'Total Pendapatan RS', 'Rp '.number_format($k['total_income'], 0, ',', '.'), $filter->label];
            $rows[] = ['Keuangan', 'Total Pengeluaran RS', 'Rp '.number_format($k['total_expense'], 0, ',', '.'), $filter->label];
            $rows[] = ['Keuangan', 'Pendapatan Farmasi / Lab / Rad', 'Rp '.number_format($k['pharmacy_income'], 0, ',', '.').' / Rp '.number_format($k['lab_income'], 0, ',', '.').' / Rp '.number_format($k['radiology_income'], 0, ',', '.'), 'Penunjang'];
            $rows[] = ['Keuangan', 'Piutang BPJS / Umum', 'Rp '.number_format($k['bpjs_receivable'], 0, ',', '.').' / Rp '.number_format($k['umum_receivable'], 0, ',', '.'), 'Outstanding'];
        }

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('dashboard_direksi.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('dashboard_direksi.pdf', 'Ringkasan Eksekutif Kinerja Rumah Sakit', $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('dashboard_direksi.xls', 'Ringkasan Eksekutif Kinerja Rumah Sakit', $headers, $rows);
    }
}
