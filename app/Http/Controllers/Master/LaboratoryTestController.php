<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\LaboratoryTestRequest;
use App\Models\LaboratoryTest;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaboratoryTestController extends Controller
{
    public function __construct(private readonly MasterDataService $masterService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $category = $request->input('category');

        $labTests = LaboratoryTest::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('loinc_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('specimen_type', 'like', "%{$search}%");
                });
            })
            ->when(filled($category), fn ($q) => $q->where('category', $category))
            ->orderBy('category')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('master.lab-tests.index', compact('labTests', 'search', 'category'));
    }

    public function store(LaboratoryTestRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->masterService->createRecord(
            LaboratoryTest::class,
            $data,
            'master_laboratory',
            "Menambahkan master pemeriksaan lab: {$data['name']} ({$data['code']})"
        );

        return redirect()->route('master.lab-tests.index')
            ->with('success', "Pemeriksaan lab {$data['name']} berhasil ditambahkan.");
    }

    public function update(LaboratoryTestRequest $request, LaboratoryTest $labTest): RedirectResponse
    {
        $this->masterService->updateRecord(
            $labTest,
            $request->validated(),
            'master_laboratory',
            "Memperbarui master pemeriksaan lab: {$labTest->name} ({$labTest->code})"
        );

        return redirect()->route('master.lab-tests.index')
            ->with('success', "Pemeriksaan lab {$labTest->name} berhasil diperbarui.");
    }

    public function destroy(LaboratoryTest $labTest): RedirectResponse
    {
        $name = $labTest->name;
        $this->masterService->deleteRecord(
            $labTest,
            'master_laboratory',
            "Menghapus (arsip) pemeriksaan lab: {$name} ({$labTest->code})"
        );

        return redirect()->route('master.lab-tests.index')
            ->with('success', "Pemeriksaan lab {$name} berhasil diarsipkan.");
    }
}
