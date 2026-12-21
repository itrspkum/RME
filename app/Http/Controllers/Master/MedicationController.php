<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\MedicationRequest;
use App\Models\Medication;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicationController extends Controller
{
    public function __construct(private readonly MasterDataService $masterService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $dosageForm = $request->input('dosage_form');
        $lowStockOnly = $request->boolean('low_stock');

        $medications = Medication::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('kfa_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('generic_name', 'like', "%{$search}%");
                });
            })
            ->when(filled($dosageForm), fn ($q) => $q->where('dosage_form', $dosageForm))
            ->when($lowStockOnly, fn ($q) => $q->whereColumn('stock', '<=', 'min_stock'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $dosageForms = ['Tablet', 'Kapsul', 'Sirup', 'Injeksi', 'Infus', 'Salep', 'Tetes'];

        return view('master.medications.index', compact('medications', 'search', 'dosageForm', 'dosageForms', 'lowStockOnly'));
    }

    public function store(MedicationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->masterService->createRecord(
            Medication::class,
            $data,
            'master_medications',
            "Menambahkan master obat: {$data['name']} ({$data['code']})"
        );

        return redirect()->route('master.medications.index')
            ->with('success', "Obat {$data['name']} berhasil ditambahkan.");
    }

    public function update(MedicationRequest $request, Medication $medication): RedirectResponse
    {
        $this->masterService->updateRecord(
            $medication,
            $request->validated(),
            'master_medications',
            "Memperbarui master obat: {$medication->name} ({$medication->code})"
        );

        return redirect()->route('master.medications.index')
            ->with('success', "Obat {$medication->name} berhasil diperbarui.");
    }

    public function destroy(Medication $medication): RedirectResponse
    {
        $name = $medication->name;
        $this->masterService->deleteRecord(
            $medication,
            'master_medications',
            "Menghapus (arsip) master obat: {$name} ({$medication->code})"
        );

        return redirect()->route('master.medications.index')
            ->with('success', "Obat {$name} berhasil diarsipkan.");
    }
}
