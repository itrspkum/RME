<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\BpjsClaim;
use App\Services\ExportService;
use App\Services\Management\CasemixManagementService;
use App\Services\Management\PeriodFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CasemixManagementController extends Controller
{
    public function __construct(
        private readonly CasemixManagementService $service,
        private readonly ExportService $exportService
    ) {
    }

    public function index(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $statusFilter = $request->filled('claim_status') ? (string) $request->input('claim_status') : null;
        $data = $this->service->getCasemixDashboardData($filter, $statusFilter);

        return view('management.casemix.index', [
            'filter' => $filter->toViewArray(),
            'activeClaimStatus' => $statusFilter,
            ...$data,
        ]);
    }

    public function updateStatus(Request $request, BpjsClaim $claim): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:draft,diajukan,terkirim,pending,dispute,tidak_layak,dibayar'],
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
            'pending_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'document_completeness_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'pending_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->updateClaimStatus($claim, $validated, $request->user());

        return back()->with('success', "Status klaim {$claim->sep_number} berhasil diperbarui.");
    }

    public function export(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $statusFilter = $request->filled('claim_status') ? (string) $request->input('claim_status') : null;
        $data = $this->service->getCasemixDashboardData($filter, $statusFilter);

        $headers = ['No. SEP', 'Tanggal Klaim', 'Pasien', 'Dokter', 'Jenis Layanan', 'ICD-10', 'INA-CBG', 'Diajukan', 'Disetujui', 'Pending', 'Status', 'Kelengkapan'];
        $rows = $data['claims']->map(fn (BpjsClaim $c) => [
            $c->sep_number,
            $c->claim_date?->format('d/m/Y'),
            $c->patient?->name ?? '-',
            $c->doctor?->name ?? '-',
            strtoupper(str_replace('_', ' ', $c->service_type)),
            $c->primary_icd10_code ?? '-',
            $c->inacbg_code ?? '-',
            'Rp '.number_format((float) $c->submitted_amount, 0, ',', '.'),
            'Rp '.number_format((float) $c->approved_amount, 0, ',', '.'),
            'Rp '.number_format((float) $c->pending_amount, 0, ',', '.'),
            strtoupper($c->status),
            $c->document_completeness_score.'%',
        ])->all();

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('laporan_klaim_bpjs_casemix.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('laporan_klaim_bpjs_casemix.pdf', 'Laporan Klaim BPJS & Casemix INA-CBG', $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('laporan_klaim_bpjs_casemix.xls', 'Laporan Klaim BPJS & Casemix INA-CBG', $headers, $rows);
    }
}
