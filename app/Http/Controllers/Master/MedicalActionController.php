<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\MedicalActionRequest;
use App\Models\MedicalAction;
use App\Models\Polyclinic;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicalActionController extends Controller
{
    public function __construct(private readonly MasterDataService $masterService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $polyclinicId = $request->input('polyclinic_id');

        $actions = MedicalAction::query()
            ->with('polyclinic:id,code,name')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('icd9cm_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when(filled($polyclinicId), fn ($q) => $q->where('polyclinic_id', $polyclinicId))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $polyclinics = Polyclinic::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);

        return view('master.actions.index', compact('actions', 'polyclinics', 'search', 'polyclinicId'));
    }

    public function store(MedicalActionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->masterService->createRecord(
            MedicalAction::class,
            $data,
            'master_actions',
            "Menambahkan master tindakan medis: {$data['name']} ({$data['code']})"
        );

        return redirect()->route('master.actions.index')
            ->with('success', "Tindakan {$data['name']} berhasil ditambahkan.");
    }

    public function update(MedicalActionRequest $request, MedicalAction $action): RedirectResponse
    {
        $this->masterService->updateRecord(
            $action,
            $request->validated(),
            'master_actions',
            "Memperbarui master tindakan medis: {$action->name} ({$action->code})"
        );

        return redirect()->route('master.actions.index')
            ->with('success', "Tindakan {$action->name} berhasil diperbarui.");
    }

    public function destroy(MedicalAction $action): RedirectResponse
    {
        $name = $action->name;
        $this->masterService->deleteRecord(
            $action,
            'master_actions',
            "Menghapus (arsip) master tindakan medis: {$name} ({$action->code})"
        );

        return redirect()->route('master.actions.index')
            ->with('success', "Tindakan {$name} berhasil diarsipkan.");
    }
}
