<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\PolyclinicRequest;
use App\Models\Polyclinic;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PolyclinicController extends Controller
{
    public function __construct(private readonly MasterDataService $masterService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $status = $request->input('status');

        $polyclinics = Polyclinic::query()
            ->withCount(['doctors', 'rooms'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%");
                });
            })
            ->when($status !== null && $status !== '', fn ($q) => $q->where('is_active', (bool) $status))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('master.polyclinics.index', compact('polyclinics', 'search', 'status'));
    }

    public function store(PolyclinicRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->masterService->createRecord(
            Polyclinic::class,
            $data,
            'master_polyclinics',
            "Menambahkan master poli: {$data['name']} ({$data['code']})"
        );

        return redirect()->route('master.polyclinics.index')
            ->with('success', "Poliklinik {$data['name']} berhasil ditambahkan.");
    }

    public function update(PolyclinicRequest $request, Polyclinic $polyclinic): RedirectResponse
    {
        $this->masterService->updateRecord(
            $polyclinic,
            $request->validated(),
            'master_polyclinics',
            "Memperbarui master poli: {$polyclinic->name} ({$polyclinic->code})"
        );

        return redirect()->route('master.polyclinics.index')
            ->with('success', "Poliklinik {$polyclinic->name} berhasil diperbarui.");
    }

    public function destroy(Polyclinic $polyclinic): RedirectResponse
    {
        $name = $polyclinic->name;
        $this->masterService->deleteRecord(
            $polyclinic,
            'master_polyclinics',
            "Menghapus (arsip) master poli: {$name} ({$polyclinic->code})"
        );

        return redirect()->route('master.polyclinics.index')
            ->with('success', "Poliklinik {$name} berhasil diarsipkan.");
    }
}
