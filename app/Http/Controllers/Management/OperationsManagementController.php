<?php

namespace App\Http\Controllers\Management;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetMaintenance;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeShift;
use App\Models\InventoryItem;
use App\Models\InventoryProcurement;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Referral;
use App\Services\AuditService;
use App\Services\ExportService;
use App\Services\Management\OperationsManagementService;
use App\Services\Management\PeriodFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperationsManagementController extends Controller
{
    public function __construct(
        private readonly OperationsManagementService $service,
        private readonly ExportService $exportService
    ) {
    }

    // === 1. MANAJEMEN SDM ===
    public function hrIndex(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getHrData($filter);

        return view('management.hr.index', [
            'filter' => $filter->toViewArray(),
            ...$data,
        ]);
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', 'unique:employees,employee_code'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:dokter,perawat,nakes_lain,non_medis'],
            'position' => ['required', 'string', 'max:100'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'employment_status' => ['required', 'in:aktif,cuti,nonaktif'],
            'performance_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $emp = Employee::query()->create(array_merge($validated, [
            'competency_status' => 'valid',
            'is_active' => $validated['employment_status'] !== 'nonaktif',
        ]));

        AuditService::log(AuditAction::CREATE, 'Employee', "Menambah SDM {$emp->employee_code} - {$emp->name}", $emp);

        return back()->with('success', "Data karyawan {$emp->name} berhasil ditambahkan.");
    }

    public function storeShiftOrAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'record_type' => ['required', 'in:shift,attendance'],
            'employee_id' => ['required', 'exists:employees,id'],
            'date' => ['required', 'date'],
            'shift_name' => ['nullable', 'string', 'max:30'],
            'overtime_hours' => ['nullable', 'numeric', 'min:0'],
            'attendance_status' => ['nullable', 'in:hadir,terlambat,cuti,izin,alpha'],
        ]);

        if ($validated['record_type'] === 'shift') {
            $emp = Employee::query()->findOrFail($validated['employee_id']);
            EmployeeShift::query()->create([
                'employee_id' => $emp->id,
                'department_id' => $emp->department_id,
                'shift_date' => $validated['date'],
                'shift_name' => $validated['shift_name'] ?? 'Pagi',
                'start_time' => '07:30:00',
                'end_time' => '14:30:00',
                'overtime_hours' => (float) ($validated['overtime_hours'] ?? 0),
                'status' => 'scheduled',
            ]);
        } else {
            EmployeeAttendance::query()->create([
                'employee_id' => $validated['employee_id'],
                'attendance_date' => $validated['date'],
                'check_in' => ($validated['attendance_status'] ?? 'hadir') === 'hadir' ? '07:30:00' : null,
                'check_out' => ($validated['attendance_status'] ?? 'hadir') === 'hadir' ? '14:30:00' : null,
                'status' => $validated['attendance_status'] ?? 'hadir',
                'overtime_minutes' => (int) round(((float) ($validated['overtime_hours'] ?? 0)) * 60),
            ]);
        }

        return back()->with('success', 'Data shift/kehadiran SDM berhasil disimpan.');
    }

    public function hrExport(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getHrData($filter);
        $headers = ['NIP/Kode', 'Nama', 'Kategori', 'Jabatan', 'Unit', 'Status', 'Kompetensi', 'Skor Kinerja'];
        $rows = $data['employees']->map(fn (Employee $e) => [
            $e->employee_code, $e->name, strtoupper($e->category), $e->position,
            $e->department?->name ?? '-', strtoupper($e->employment_status),
            strtoupper($e->competency_status), $e->performance_score,
        ])->all();

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('laporan_sdm_rs.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('laporan_sdm_rs.pdf', 'Laporan Sumber Daya Manusia (SDM) Rumah Sakit', $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('laporan_sdm_rs.xls', 'Laporan Sumber Daya Manusia (SDM) Rumah Sakit', $headers, $rows);
    }

    // === 2. LOGISTIK & ASET ===
    public function assetsIndex(): View
    {
        return view('management.assets.index', $this->service->getAssetAndLogisticsData());
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_code' => ['required', 'string', 'max:40', 'unique:assets,asset_code'],
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:60'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'location' => ['nullable', 'string', 'max:120'],
            'current_value' => ['required', 'numeric', 'min:0'],
            'condition_status' => ['required', 'in:baik,rusak_ringan,rusak_berat,dalam_pemeliharaan'],
            'is_medical_device' => ['nullable', 'boolean'],
            'next_calibration_date' => ['nullable', 'date'],
            'next_maintenance_date' => ['nullable', 'date'],
        ]);

        $asset = Asset::query()->create(array_merge($validated, [
            'acquisition_cost' => $validated['current_value'],
            'acquisition_date' => now()->toDateString(),
            'is_inventoried' => true,
            'is_medical_device' => (bool) ($validated['is_medical_device'] ?? false),
        ]));

        AuditService::log(AuditAction::CREATE, 'Asset', "Menambah aset {$asset->asset_code} - {$asset->name}", $asset);

        return back()->with('success', "Aset {$asset->name} berhasil didaftarkan.");
    }

    public function storeMaintenance(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'maintenance_type' => ['required', 'in:pemeliharaan,kalibrasi,perbaikan'],
            'performed_date' => ['required', 'date'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'technician_name' => ['nullable', 'string', 'max:120'],
            'next_due_date' => ['nullable', 'date'],
        ]);

        AssetMaintenance::query()->create([
            'asset_id' => $asset->id,
            'maintenance_type' => $validated['maintenance_type'],
            'scheduled_date' => $validated['performed_date'],
            'performed_date' => $validated['performed_date'],
            'cost' => $validated['cost'] ?? 0,
            'technician_name' => $validated['technician_name'] ?? 'Tim IPSRS',
            'result_status' => 'pass',
        ]);

        $updates = ['condition_status' => 'baik'];
        if ($validated['maintenance_type'] === 'kalibrasi') {
            $updates['last_calibration_date'] = $validated['performed_date'];
            if (! empty($validated['next_due_date'])) {
                $updates['next_calibration_date'] = $validated['next_due_date'];
            }
        } else {
            $updates['last_maintenance_date'] = $validated['performed_date'];
            if (! empty($validated['next_due_date'])) {
                $updates['next_maintenance_date'] = $validated['next_due_date'];
            }
        }
        $asset->update($updates);

        return back()->with('success', "Catatan {$validated['maintenance_type']} untuk {$asset->name} disimpan.");
    }

    public function restockInventory(Request $request, InventoryItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'supplier_name' => ['required', 'string', 'max:150'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        InventoryProcurement::query()->create([
            'procurement_number' => 'PO-'.now()->format('YmdHis'),
            'inventory_item_id' => $item->id,
            'supplier_name' => $validated['supplier_name'],
            'procurement_date' => now()->toDateString(),
            'quantity' => $validated['quantity'],
            'unit_cost' => $validated['unit_cost'],
            'total_cost' => $validated['quantity'] * $validated['unit_cost'],
            'status' => 'received',
        ]);

        $item->increment('stock', (int) $validated['quantity']);
        $item->update(['last_restocked_at' => now()]);

        return back()->with('success', "Pengadaan {$item->name} (+{$validated['quantity']} {$item->unit}) berhasil dicatat.");
    }

    public function assetsExport(Request $request)
    {
        $data = $this->service->getAssetAndLogisticsData();
        $headers = ['Kode Aset', 'Nama Aset', 'Kategori', 'Unit', 'Kondisi', 'Nilai Saat Ini', 'Kalibrasi Berikutnya', 'Maintenance Berikutnya'];
        $rows = $data['assets']->map(fn (Asset $a) => [
            $a->asset_code, $a->name, $a->category, $a->department?->name ?? '-',
            strtoupper(str_replace('_', ' ', $a->condition_status)),
            'Rp '.number_format((float) $a->current_value, 0, ',', '.'),
            $a->next_calibration_date?->format('d/m/Y') ?? '-',
            $a->next_maintenance_date?->format('d/m/Y') ?? '-',
        ])->all();

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('laporan_aset_rs.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('laporan_aset_rs.pdf', 'Laporan Logistik, Aset & Kalibrasi Rumah Sakit', $headers, $rows);
        }

        return $this->exportService->downloadExcel('laporan_aset_rs.xls', 'Laporan Logistik, Aset & Kalibrasi Rumah Sakit', $headers, $rows);
    }

    // === 3. RUJUKAN ===
    public function referralsIndex(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getReferralData($filter);

        return view('management.referrals.index', [
            'filter' => $filter->toViewArray(),
            'polyclinics' => Polyclinic::query()->where('is_active', true)->orderBy('name')->get(),
            'patients' => Patient::query()->orderBy('name')->limit(50)->get(),
            ...$data,
        ]);
    }

    public function storeReferral(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', 'in:masuk,keluar'],
            'referral_date' => ['required', 'date'],
            'patient_id' => ['nullable', 'exists:patients,id'],
            'polyclinic_id' => ['nullable', 'exists:polyclinics,id'],
            'origin_facility_name' => ['required', 'string', 'max:150'],
            'origin_facility_type' => ['required', 'string', 'max:40'],
            'destination_facility_name' => ['required', 'string', 'max:150'],
            'district_name' => ['nullable', 'string', 'max:100'],
            'icd10_code' => ['nullable', 'string', 'max:20'],
            'diagnosis_name' => ['nullable', 'string', 'max:200'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        Referral::query()->create(array_merge($validated, [
            'referral_number' => 'RJK-'.now()->format('YmdHis'),
            'status' => 'processed',
        ]));

        return back()->with('success', 'Data rujukan berhasil dicatat.');
    }

    public function referralsExport(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getReferralData($filter);
        $headers = ['No. Rujukan', 'Arah', 'Tanggal', 'Pasien', 'Faskes Asal', 'Faskes Tujuan', 'Kecamatan', 'Poli', 'Diagnosis'];
        $rows = $data['referrals']->map(fn (Referral $r) => [
            $r->referral_number, strtoupper($r->direction), $r->referral_date?->format('d/m/Y'),
            $r->patient?->name ?? '-', $r->origin_facility_name, $r->destination_facility_name,
            $r->district_name ?? '-', $r->polyclinic?->name ?? '-', ($r->icd10_code ?? '').' '.$r->diagnosis_name,
        ])->all();

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('laporan_rujukan.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('laporan_rujukan.pdf', 'Laporan Manajemen Rujukan Pasien', $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('laporan_rujukan.xls', 'Laporan Manajemen Rujukan Pasien', $headers, $rows);
    }

    // === 4. INDIKATOR MUTU ===
    public function qualityIndex(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getQualityIndicatorData($filter);

        return view('management.quality.index', [
            'filter' => $filter->toViewArray(),
            ...$data,
        ]);
    }

    public function storeQuality(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'indicator_code' => ['required', 'string', 'max:40'],
            'indicator_name' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:60'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'period_year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'period_month' => ['required', 'integer', 'min:1', 'max:12'],
            'target_value' => ['required', 'numeric'],
            'actual_value' => ['required', 'numeric'],
            'unit_label' => ['required', 'string', 'max:30'],
            'comparison_operator' => ['required', 'in:>=,<='],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->storeQualityIndicator($validated);

        return back()->with('success', 'Capaian indikator mutu rumah sakit berhasil disimpan.');
    }

    public function qualityExport(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $data = $this->service->getQualityIndicatorData($filter);
        $headers = ['Kode', 'Indikator Mutu', 'Kategori', 'Unit', 'Target', 'Capaian', 'Status'];
        $rows = $data['indicators']->map(fn ($i) => [
            $i->indicator_code, $i->indicator_name, $i->category, $i->department?->name ?? 'RS',
            $i->comparison_operator.' '.$i->target_value.' '.$i->unit_label,
            $i->actual_value.' '.$i->unit_label,
            strtoupper($i->status_color),
        ])->all();

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('laporan_indikator_mutu.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('laporan_indikator_mutu.pdf', 'Laporan Indikator Mutu Rumah Sakit', $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('laporan_indikator_mutu.xls', 'Laporan Indikator Mutu Rumah Sakit', $headers, $rows);
    }
}
