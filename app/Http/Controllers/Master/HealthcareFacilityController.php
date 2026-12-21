<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\HealthcareFacilityRequest;
use App\Models\HealthcareFacility;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HealthcareFacilityController extends Controller
{
    public function __construct(private readonly MasterDataService $masterService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));

        $facilities = HealthcareFacility::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('master.facilities.index', compact('facilities', 'search'));
    }

    public function store(HealthcareFacilityRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if (! empty($data['is_main'])) {
            HealthcareFacility::query()->update(['is_main' => false]);
        }

        $this->masterService->createRecord(
            HealthcareFacility::class,
            $data,
            'master_facilities',
            "Menambahkan fasilitas pelayanan kesehatan: {$data['name']} ({$data['code']})"
        );

        return redirect()->route('master.facilities.index')
            ->with('success', "Faskes {$data['name']} berhasil ditambahkan.");
    }

    public function update(HealthcareFacilityRequest $request, HealthcareFacility $facility): RedirectResponse
    {
        $data = $request->validated();
        if (! empty($data['is_main'])) {
            HealthcareFacility::query()->where('id', '!=', $facility->id)->update(['is_main' => false]);
        }

        $this->masterService->updateRecord(
            $facility,
            $data,
            'master_facilities',
            "Memperbarui fasilitas pelayanan kesehatan: {$facility->name} ({$facility->code})"
        );

        return redirect()->route('master.facilities.index')
            ->with('success', "Faskes {$facility->name} berhasil diperbarui.");
    }

    public function destroy(HealthcareFacility $facility): RedirectResponse
    {
        if ($facility->is_main) {
            return redirect()->route('master.facilities.index')
                ->with('error', 'Faskes utama rumah sakit tidak dapat dihapus.');
        }

        $name = $facility->name;
        $this->masterService->deleteRecord(
            $facility,
            'master_facilities',
            "Menghapus faskes: {$name} ({$facility->code})"
        );

        return redirect()->route('master.facilities.index')
            ->with('success', "Faskes {$name} berhasil dihapus.");
    }
}
