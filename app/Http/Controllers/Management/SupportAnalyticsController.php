<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\LaboratoryResult;
use App\Models\RadiologyResult;
use App\Services\ExportService;
use App\Services\Management\PeriodFilter;
use App\Services\Management\SupportAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportAnalyticsController extends Controller
{
    public function __construct(
        private readonly SupportAnalyticsService $service,
        private readonly ExportService $exportService
    ) {
    }

    public function index(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getLabRadiologyData($filter);
        $includeFinance = $request->user()->hasPermission('finance.view');

        return view('management.support.index', [
            'filter' => $filter->toViewArray(),
            'includeFinance' => $includeFinance,
            ...$data,
        ]);
    }

    public function validateLab(Request $request, LaboratoryResult $result): RedirectResponse
    {
        $this->service->validateLabResult($result, $request->user());

        return back()->with('success', "Hasil laboratorium {$result->test_name} telah divalidasi.");
    }

    public function markRadRead(Request $request, RadiologyResult $result): RedirectResponse
    {
        $this->service->markRadiologyRead($result, $request->user());

        return back()->with('success', "Expertise radiologi {$result->test_name} ditandai sudah dibaca & terkirim RIS/PACS.");
    }

    public function export(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getLabRadiologyData($filter);

        $headers = ['Instalasi', 'No. Order', 'Tanggal', 'Pasien', 'Dokter Pengirim', 'Prioritas', 'Status Order', 'Status Kritis/Baca'];
        $rows = [];
        foreach ($data['labOrders'] as $o) {
            $crit = $o->results->where('is_critical', true)->count();
            $rows[] = ['Laboratorium', $o->order_number, $o->ordered_at?->format('d/m/Y H:i'), $o->patient?->name ?? '-', $o->doctor?->name ?? '-', strtoupper($o->priority), strtoupper($o->status), $crit > 0 ? "{$crit} Hasil Kritis" : $o->result_delivery_status];
        }
        foreach ($data['radOrders'] as $o) {
            $unread = $o->results->where('is_read', false)->count();
            $rows[] = ['Radiologi', $o->order_number, $o->ordered_at?->format('d/m/Y H:i'), $o->patient?->name ?? '-', $o->doctor?->name ?? '-', strtoupper($o->priority), strtoupper($o->status), "RIS/PACS: {$o->ris_pacs_status}".($unread > 0 ? " | {$unread} Belum Dibaca" : '')];
        }

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('laporan_lab_radiologi.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('laporan_lab_radiologi.pdf', 'Laporan Kinerja Laboratorium & Radiologi', $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('laporan_lab_radiologi.xls', 'Laporan Kinerja Laboratorium & Radiologi', $headers, $rows);
    }
}
