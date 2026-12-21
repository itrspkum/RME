<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Services\ExportService;
use App\Services\Management\PeriodFilter;
use App\Services\Management\PharmacyAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacyManagementController extends Controller
{
    public function __construct(
        private readonly PharmacyAnalyticsService $service,
        private readonly ExportService $exportService
    ) {
    }

    public function index(Request $request): View
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $depotId = $request->filled('depot_id') ? (int) $request->input('depot_id') : null;
        $data = $this->service->getPharmacyDashboardData($filter, $depotId);

        return view('management.pharmacy.index', [
            'filter' => $filter->toViewArray(),
            'activeDepotId' => $depotId,
            ...$data,
        ]);
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_type' => ['required', 'in:pembelian,distribusi,pemakaian_pasien,mutasi_masuk,mutasi_keluar,penyesuaian,kadaluarsa'],
            'pharmacy_depot_id' => ['required', 'exists:pharmacy_depots,id'],
            'destination_depot_id' => ['nullable', 'exists:pharmacy_depots,id'],
            'medication_id' => ['required', 'exists:medications,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'batch_number' => ['nullable', 'string', 'max:60'],
            'expired_date' => ['nullable', 'date'],
            'payment_type' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->recordStockTransaction($validated, $request->user());

        return back()->with('success', 'Mutasi / transaksi stok obat berhasil dicatat dan stok diperbarui.');
    }

    public function export(Request $request)
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $depotId = $request->filled('depot_id') ? (int) $request->input('depot_id') : null;
        $data = $this->service->getPharmacyDashboardData($filter, $depotId);

        $headers = ['Kode Obat', 'Nama Obat', 'Stok Saat Ini', 'Stok Minimum', 'Harga Satuan', 'Nilai Persediaan', 'Formularium', 'Pemakaian 30 Hari', 'Kategori Gerak'];
        $rows = $data['movementClassification']->map(fn ($r) => [
            $r['code'],
            $r['name'],
            $r['stock'],
            $r['min_stock'],
            'Rp '.number_format($r['price'], 0, ',', '.'),
            'Rp '.number_format($r['inventory_value'], 0, ',', '.'),
            $r['is_formulary'] ? 'Ya' : 'Tidak',
            $r['used_30d'],
            $r['velocity'],
        ])->all();

        $format = $request->input('format', 'excel');
        if ($format === 'csv') {
            return $this->exportService->streamCsv('laporan_farmasi.csv', $headers, $rows);
        }
        if ($format === 'pdf') {
            return $this->exportService->downloadPdf('laporan_farmasi.pdf', 'Laporan Persediaan & Mutasi Farmasi', $headers, $rows, "Periode: {$filter->label}");
        }

        return $this->exportService->downloadExcel('laporan_farmasi.xls', 'Laporan Persediaan & Mutasi Farmasi', $headers, $rows);
    }
}
