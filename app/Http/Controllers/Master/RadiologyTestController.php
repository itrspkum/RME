<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\RadiologyTestRequest;
use App\Models\RadiologyTest;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RadiologyTestController extends Controller
{
    public function __construct(private readonly MasterDataService $masterService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $modality = $request->input('modality');

        $radiologyTests = RadiologyTest::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('loinc_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('modality', 'like', "%{$search}%");
                });
            })
            ->when(filled($modality), fn ($q) => $q->where('modality', $modality))
            ->orderBy('modality')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('master.radiology-tests.index', compact('radiologyTests', 'search', 'modality'));
    }

    public function store(RadiologyTestRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->masterService->createRecord(
            RadiologyTest::class,
            $data,
            'master_radiology',
            "Menambahkan master pemeriksaan radiologi: {$data['name']} ({$data['code']})"
        );

        return redirect()->route('master.radiology-tests.index')
            ->with('success', "Pemeriksaan radiologi {$data['name']} berhasil ditambahkan.");
    }

    public function update(RadiologyTestRequest $request, RadiologyTest $radiologyTest): RedirectResponse
    {
        $this->masterService->updateRecord(
            $radiologyTest,
            $request->validated(),
            'master_radiology',
            "Memperbarui master pemeriksaan radiologi: {$radiologyTest->name} ({$radiologyTest->code})"
        );

        return redirect()->route('master.radiology-tests.index')
            ->with('success', "Pemeriksaan radiologi {$radiologyTest->name} berhasil diperbarui.");
    }

    public function destroy(RadiologyTest $radiologyTest): RedirectResponse
    {
        $name = $radiologyTest->name;
        $this->masterService->deleteRecord(
            $radiologyTest,
            'master_radiology',
            "Menghapus (arsip) pemeriksaan radiologi: {$name} ({$radiologyTest->code})"
        );

        return redirect()->route('master.radiology-tests.index')
            ->with('success', "Pemeriksaan radiologi {$name} berhasil diarsipkan.");
    }
}
