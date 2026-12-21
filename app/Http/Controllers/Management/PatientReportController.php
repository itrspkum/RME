<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Polyclinic;
use App\Services\ExportService;
use App\Services\Management\PatientReportService;
use App\Services\Management\PeriodFilter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientReportController extends Controller
{
    public function __construct(
        private readonly PatientReportService $service,
        private readonly ExportService $exportService
    ) {
    }

    public function index(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getReportData($request, $filter, true);

        return view('management.reports.patients', [
            'filter' => $filter->toViewArray(),
            'polyclinics' => Polyclinic::query()->where('is_active', true)->orderBy('name')->get(),
            'doctors' => Doctor::query()->where('is_active', true)->orderBy('name')->get(),
            ...$data,
        ]);
    }

    public function show(Encounter $encounter): View
    {
        $encounter->load(['patient', 'registration', 'polyclinic', 'doctor', 'room', 'diagnosisDetails', 'prescriptions.details', 'laboratoryOrders.results', 'radiologyOrders.results', 'inpatientRecord']);

        return view('management.reports.patient-detail', compact('encounter'));
    }

    public function export(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getReportData($request, $filter, false);

        $headers = ['Tanggal', 'No. Encounter', 'No. RM', 'Nama Pasien', 'Jenis Kelamin', 'Kecamatan', 'Unit/Poli', 'Dokter', 'Pembayaran', 'Status/Outcome'];
        $rows = $data['allVisits']->map(fn (Encounter $enc) => [
            ($enc->arrived_at ?? $enc->created_at)?->format('d/m/Y H:i'),
            $enc->encounter_number,
            $enc->patient?->medical_record_number ?? '-',
            $enc->patient?->name ?? '-',
            $enc->patient?->gender ?? '-',
            $enc->patient?->district_name ?? '-',
            $enc->polyclinic?->name ?? $enc->encounter_type->label(),
            $enc->doctor?->name ?? '-',
            $enc->registration?->payment_type ?? 'Umum',
            $enc->visit_outcome ?? $enc->status->label(),
        ])->all();

        $title = $data['activeReportTitle'];
        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('laporan_pasien.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('laporan_pasien.pdf', $title, $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('laporan_pasien.xls', $title, $headers, $rows);
    }
}
