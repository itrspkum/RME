<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\InpatientRecord;
use App\Services\ExportService;
use App\Services\Management\InpatientManagementService;
use App\Services\Management\PeriodFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InpatientManagementController extends Controller
{
    public function __construct(
        private readonly InpatientManagementService $service,
        private readonly ExportService $exportService
    ) {
    }

    public function index(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getInpatientDashboardData($filter);

        return view('management.inpatient.index', [
            'filter' => $filter->toViewArray(),
            ...$data,
        ]);
    }

    public function transferRoom(Request $request, InpatientRecord $inpatientRecord): RedirectResponse
    {
        $validated = $request->validate([
            'to_room_id' => ['required', 'exists:rooms,id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->transferPatientRoom($inpatientRecord, (int) $validated['to_room_id'], $validated['reason'] ?? null, $request->user());

        return back()->with('success', "Pasien {$inpatientRecord->admission_number} berhasil dipindahkan ruangannya.");
    }

    public function updateDischargeReadiness(Request $request, InpatientRecord $inpatientRecord): RedirectResponse
    {
        $validated = $request->validate([
            'discharge_readiness' => ['required', 'in:perawatan,potensi_pulang,siap_pulang'],
            'expected_discharge_date' => ['nullable', 'date'],
        ]);

        $inpatientRecord->update($validated);

        return back()->with('success', 'Status rencana pulang pasien diperbarui.');
    }

    public function export(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getInpatientDashboardData($filter);

        $headers = ['No. Admisi', 'No. RM', 'Nama Pasien', 'Ruangan / Kelas', 'DPJP', 'Tgl Masuk', 'LOS (Hari)', 'Status Pulang'];
        $rows = $data['activePatients']->map(fn (InpatientRecord $r) => [
            $r->admission_number,
            $r->patient?->medical_record_number ?? '-',
            $r->patient?->name ?? '-',
            ($r->room?->name ?? '-').' ('.($r->room?->class_name ?? '-').')',
            $r->attendingDoctor?->name ?? '-',
            $r->admitted_at?->format('d/m/Y H:i'),
            $r->current_los.' hari'.($r->is_high_los ? ' [LOS TINGGI]' : ''),
            strtoupper(str_replace('_', ' ', $r->discharge_readiness)),
        ])->all();

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('monitoring_rawat_inap.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('monitoring_rawat_inap.pdf', 'Monitoring Rawat Inap & Tempat Tidur', $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('monitoring_rawat_inap.xls', 'Monitoring Rawat Inap & Tempat Tidur', $headers, $rows);
    }
}
