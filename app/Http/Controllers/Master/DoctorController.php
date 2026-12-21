<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\DoctorRequest;
use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\User;
use App\Services\MasterDataService;
use App\Traits\HasEncryptedNik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorController extends Controller
{
    public function __construct(private readonly MasterDataService $masterService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $polyclinicId = $request->input('polyclinic_id');
        $status = $request->input('status');

        $doctors = Doctor::query()
            ->with(['polyclinic:id,code,name', 'user:id,name,username'])
            ->when($search !== '', function ($query) use ($search) {
                $nikHash = HasEncryptedNik::hashNik($search);
                $query->where(function ($sub) use ($search, $nikHash) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('specialization', 'like', "%{$search}%")
                        ->orWhere('sip', 'like', "%{$search}%")
                        ->orWhere('ihs_number', 'like', "%{$search}%");

                    if ($nikHash !== null) {
                        $sub->orWhere('nik_hash', $nikHash);
                    }
                });
            })
            ->when(filled($polyclinicId), fn ($q) => $q->where('polyclinic_id', $polyclinicId))
            ->when($status !== null && $status !== '', fn ($q) => $q->where('is_active', (bool) $status))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $polyclinics = Polyclinic::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);
        $doctorUsers = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('code', 'dokter'))
            ->orderBy('name')
            ->get(['id', 'name', 'username']);

        return view('master.doctors.index', compact('doctors', 'polyclinics', 'doctorUsers', 'search', 'polyclinicId', 'status'));
    }

    public function store(DoctorRequest $request): RedirectResponse
    {
        $data = $request->validated();
        /** @var Doctor $doctor */
        $doctor = $this->masterService->createRecord(
            Doctor::class,
            $data,
            'master_doctors',
            "Menambahkan master dokter: {$data['name']} ({$data['code']})"
        );

        return redirect()->route('master.doctors.index')
            ->with('success', "Data dokter {$doctor->name} berhasil ditambahkan.");
    }

    public function update(DoctorRequest $request, Doctor $doctor): RedirectResponse
    {
        $this->masterService->updateRecord(
            $doctor,
            $request->validated(),
            'master_doctors',
            "Memperbarui master dokter: {$doctor->name} ({$doctor->code})"
        );

        return redirect()->route('master.doctors.index')
            ->with('success', "Data dokter {$doctor->name} berhasil diperbarui.");
    }

    public function destroy(Doctor $doctor): RedirectResponse
    {
        $name = $doctor->name;
        $this->masterService->deleteRecord(
            $doctor,
            'master_doctors',
            "Menghapus (arsip) master dokter: {$name} ({$doctor->code})"
        );

        return redirect()->route('master.doctors.index')
            ->with('success', "Data dokter {$name} berhasil diarsipkan.");
    }
}
