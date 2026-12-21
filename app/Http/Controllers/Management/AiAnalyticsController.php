<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Services\ExportService;
use App\Services\Management\AiAnalyticsService;
use App\Services\Management\PeriodFilter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiAnalyticsController extends Controller
{
    public function __construct(
        private readonly AiAnalyticsService $service,
        private readonly ExportService $exportService
    ) {
    }

    public function index(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $includeFinance = $request->user()->hasPermission('finance.view');
        $data = $this->service->generateInsights($filter, $includeFinance);

        return view('management.ai-analytics.index', [
            'filter' => $filter->toViewArray(),
            'includeFinance' => $includeFinance,
            ...$data,
        ]);
    }

    public function export(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $includeFinance = $request->user()->hasPermission('finance.view');
        $data = $this->service->generateInsights($filter, $includeFinance);

        $headers = ['Kategori', 'Judul Temuan', 'Analisis Data Aktual', 'Rekomendasi', 'Sumber Data', 'Periode', 'Keyakinan'];
        $rows = array_map(fn ($i) => [
            $i['category'],
            $i['title'],
            $i['analysis'],
            $i['recommendation'],
            $i['source_tables'],
            $i['period'],
            $i['confidence'],
        ], $data['insights']);

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('ai_analytics_rs.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('ai_analytics_rs.pdf', 'Ringkasan AI Analytics Kinerja Rumah Sakit', $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('ai_analytics_rs.xls', 'Ringkasan AI Analytics Kinerja Rumah Sakit', $headers, $rows);
    }
}
