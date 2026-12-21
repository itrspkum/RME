<?php

namespace App\Http\Controllers\Management;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\BpjsLog;
use App\Models\SatusehatLog;
use App\Services\AuditService;
use App\Services\ExportService;
use App\Services\Management\PeriodFilter;
use App\Services\Satusehat\SatusehatDispatcherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IntegrationManagementController extends Controller
{
    public const SATUSEHAT_RESOURCES = [
        'Patient',
        'Encounter',
        'Condition',
        'Observation',
        'Procedure',
        'MedicationRequest',
        'MedicationDispense',
        'ServiceRequest',
        'DiagnosticReport',
    ];

    public function __construct(
        private readonly SatusehatDispatcherService $satusehatDispatcher,
        private readonly ExportService $exportService
    ) {
    }

    public function index(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');

        $ssQuery = SatusehatLog::query()
            ->with('encounter:id,encounter_number')
            ->whereBetween('created_at', [$filter->startDate, $filter->endDate]);

        $ssLogs = (clone $ssQuery)->latest('id')->limit(60)->get();

        $ssResourceMatrix = [];
        foreach (self::SATUSEHAT_RESOURCES as $res) {
            $resBase = (clone $ssQuery)->where('resource_type', $res);
            $ssResourceMatrix[] = [
                'resource_type' => $res,
                'success' => (clone $resBase)->where('status', 'success')->whereBetween('response_status', [200, 299])->count(),
                'failed' => (clone $resBase)->where('status', 'failed')->count(),
                'pending' => (clone $resBase)->where('status', 'pending')->count(),
                'total' => (clone $resBase)->count(),
            ];
        }

        $bpjsQuery = BpjsLog::query()
            ->whereBetween('created_at', [$filter->startDate, $filter->endDate]);
        $bpjsLogs = (clone $bpjsQuery)->latest('id')->limit(60)->get();

        $bpjsServices = ['vclaim' => 'BPJS VClaim', 'antrean_online' => 'Antrean Online', 'mobile_jkn' => 'Mobile JKN', 'rs_online' => 'SIRS RS Online'];
        $bpjsMatrix = [];
        foreach ($bpjsServices as $key => $label) {
            $bBase = (clone $bpjsQuery)->where('service_name', $key);
            $bpjsMatrix[] = [
                'service_key' => $key,
                'service_label' => $label,
                'success' => (clone $bBase)->where('status', 'success')->whereBetween('response_status', [200, 299])->count(),
                'failed' => (clone $bBase)->where('status', 'failed')->count(),
                'pending' => (clone $bBase)->where('status', 'pending')->count(),
            ];
        }

        $summary = [
            'ss_success' => (clone $ssQuery)->where('status', 'success')->whereBetween('response_status', [200, 299])->count(),
            'ss_failed' => (clone $ssQuery)->where('status', 'failed')->count(),
            'ss_pending' => (clone $ssQuery)->where('status', 'pending')->count(),
            'bpjs_success' => (clone $bpjsQuery)->where('status', 'success')->whereBetween('response_status', [200, 299])->count(),
            'bpjs_failed' => (clone $bpjsQuery)->where('status', 'failed')->count(),
            'bpjs_pending' => (clone $bpjsQuery)->where('status', 'pending')->count(),
        ];

        return view('management.integrations.index', [
            'filter' => $filter->toViewArray(),
            'summary' => $summary,
            'ssResourceMatrix' => $ssResourceMatrix,
            'ssLogs' => $ssLogs,
            'bpjsMatrix' => $bpjsMatrix,
            'bpjsLogs' => $bpjsLogs,
        ]);
    }

    public function retrySatusehat(Request $request, SatusehatLog $log): RedirectResponse
    {
        $updated = $this->satusehatDispatcher->retryLog($log, $request->user());

        return back()->with(
            $updated->status === 'success' ? 'success' : 'warning',
            $updated->status === 'success'
                ? "Retry SATUSEHAT {$log->resource_type} berhasil dikirim (HTTP {$updated->response_status})."
                : "Retry SATUSEHAT {$log->resource_type} masih gagal: {$updated->error_message}"
        );
    }

    public function retryBpjs(Request $request, BpjsLog $log): RedirectResponse
    {
        // Tidak memalsukan status berhasil jika belum menerima respons sukses HTTP aktual dari endpoint tujuan
        $log->increment('retry_count');
        $log->update([
            'status' => 'pending',
            'error_message' => 'Menunggu antrean sinkronisasi gateway BPJS/RS Online eksternal (endpoint belum mengembalikan HTTP 2xx aktual).',
            'sent_at' => now(),
            'triggered_by' => $request->user()->id,
        ]);

        AuditService::log(AuditAction::UPDATE, 'BpjsLog', "Menjadwalkan retry {$log->service_name} ({$log->reference_number})", $log);

        return back()->with('warning', "Retry untuk {$log->service_name} dijadwalkan sebagai pending hingga menerima respons HTTP 2xx aktual dari server tujuan.");
    }

    public function export(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $ssLogs = SatusehatLog::query()->whereBetween('created_at', [$filter->startDate, $filter->endDate])->latest('id')->get();
        $bpjsLogs = BpjsLog::query()->whereBetween('created_at', [$filter->startDate, $filter->endDate])->latest('id')->get();

        $headers = ['Sistem', 'Resource/Layanan', 'Endpoint', 'Status HTTP', 'Status', 'Error'];
        $rows = [];
        foreach ($ssLogs as $l) {
            $rows[] = ['SATUSEHAT', $l->resource_type, $l->endpoint, $l->response_status ?? '-', strtoupper($l->status), $l->error_message ?? '-'];
        }
        foreach ($bpjsLogs as $l) {
            $rows[] = ['BPJS/RS Online', $l->service_name, $l->endpoint, $l->response_status ?? '-', strtoupper($l->status), $l->error_message ?? '-'];
        }

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('log_integrasi_eksternal.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('log_integrasi_eksternal.pdf', 'Laporan Monitoring Integrasi SATUSEHAT & BPJS', $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('log_integrasi_eksternal.xls', 'Laporan Monitoring Integrasi SATUSEHAT & BPJS', $headers, $rows);
    }
}
