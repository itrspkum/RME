<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\PractitionerRequest;
use App\Models\Polyclinic;
use App\Models\Practitioner;
use App\Models\User;
use App\Services\MasterDataService;
use App\Traits\HasEncryptedNik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PractitionerController extends Controller
{
    public function __construct(private readonly MasterDataService $masterService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $profession = $request->input('profession');
        $status = $request->input('status');

        $practitioners = Practitioner::query()
            ->with(['polyclinic:id,code,name', 'user:id,name,username'])
            ->when($search !== '', function ($query) use ($search) {
                $nikHash = HasEncryptedNik::hashNik($search);
                $query->where(function ($sub) use ($search, $nikHash) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('profession', 'like', "%{$search}%")
                        ->orWhere('unit_name', 'like', "%{$search}%")
                        ->orWhere('sip', 'like', "%{$search}%");

                    if ($nikHash !== null) {
                        $sub->orWhere('nik_hash', $nikHash);
                    }
                });
            })
            ->when(filled($profession), fn ($q) => $q->where('profession', $profession))
            ->when($status !== null && $status !== '', fn ($q) => $q->where('is_active', (bool) $status))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $polyclinics = Polyclinic::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $users = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'username']);
        $professions = ['Perawat', 'Bidan', 'Apoteker', 'Tenaga Teknis Kefarmasian', 'Analis Laboratorium', 'Radiografer', 'Perekam Medis', 'Ahli Gizi'];

        return view('master.practitioners.index', compact('practitioners', 'polyclinics', 'users', 'professions', 'search', 'profession', 'status'));
    }

    public function store(PractitionerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        /** @var Practitioner $practitioner */
        $practitioner = $this->masterService->createRecord(
            Practitioner::class,
            $data,
            'master_practitioners',
            "Menambahkan master tenaga kesehatan: {$data['name']} ({$data['profession']})"
        );

        return redirect()->route('master.practitioners.index')
            ->with('success', "Data tenaga kesehatan {$practitioner->name} berhasil ditambahkan.");
    }

    public function update(PractitionerRequest $request, Practitioner $practitioner): RedirectResponse
    {
        $this->masterService->updateRecord(
            $practitioner,
            $request->validated(),
            'master_practitioners',
            "Memperbarui master tenaga kesehatan: {$practitioner->name}"
        );

        return redirect()->route('master.practitioners.index')
            ->with('success', "Data tenaga kesehatan {$practitioner->name} berhasil diperbarui.");
    }

    public function destroy(Practitioner $practitioner): RedirectResponse
    {
        $name = $practitioner->name;
        $this->masterService->deleteRecord(
            $practitioner,
            'master_practitioners',
            "Menghapus (arsip) master tenaga kesehatan: {$name}"
        );

        return redirect()->route('master.practitioners.index')
            ->with('success', "Data tenaga kesehatan {$name} berhasil diarsipkan.");
    }
}
