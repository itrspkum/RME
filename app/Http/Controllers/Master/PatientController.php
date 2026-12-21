<?php

namespace App\Http\Controllers\Master;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\PatientRequest;
use App\Models\Patient;
use App\Services\AuditService;
use App\Services\MasterDataService;
use App\Services\MedicalRecordNumberService;
use App\Traits\HasEncryptedNik;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function __construct(
        private readonly MasterDataService $masterService,
        private readonly MedicalRecordNumberService $rmService,
    ) {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $gender = $request->input('gender');
        $insurance = $request->input('insurance_type');

        $patients = Patient::query()
            ->when($search !== '', function ($query) use ($search) {
                $nikHash = HasEncryptedNik::hashNik($search);
                $query->where(function ($sub) use ($search, $nikHash) {
                    $sub->where('medical_record_number', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('ihs_number', 'like', "%{$search}%");

                    if ($nikHash !== null) {
                        $sub->orWhere('nik_hash', $nikHash);
                    }
                });
            })
            ->when(filled($gender), fn ($q) => $q->where('gender', $gender))
            ->when(filled($insurance), fn ($q) => $q->where('insurance_type', $insurance))
            ->orderByDesc('medical_record_number')
            ->paginate(12)
            ->withQueryString();

        $nextRm = $this->rmService->peekNext();

        return view('master.patients.index', compact('patients', 'search', 'gender', 'insurance', 'nextRm'));
    }

    public function show(Request $request, Patient $patient): RedirectResponse|JsonResponse
    {
        AuditService::log(
            AuditAction::VIEW,
            'master_patients',
            "Melihat detail master pasien: {$patient->name} (No. RM {$patient->medical_record_number})",
            $patient
        );

        if ($request->wantsJson()) {
            return response()->json([
                'id' => $patient->id,
                'medical_record_number' => $patient->medical_record_number,
                'nik' => $patient->nik,
                'masked_nik' => $patient->masked_nik,
                'ihs_number' => $patient->ihs_number,
                'name' => $patient->name,
                'birth_place' => $patient->birth_place,
                'birth_date' => $patient->birth_date?->format('Y-m-d'),
                'age_text' => $patient->age_text,
                'gender' => $patient->gender,
                'blood_type' => $patient->blood_type,
                'marital_status' => $patient->marital_status,
                'phone' => $patient->phone,
                'insurance_type' => $patient->insurance_type,
                'insurance_number' => $patient->insurance_number,
                'occupation' => $patient->occupation,
                'address' => $patient->address,
                'regency_name' => $patient->regency_name,
                'province_name' => $patient->province_name,
                'emergency_contact_name' => $patient->emergency_contact_name,
                'emergency_contact_phone' => $patient->emergency_contact_phone,
                'allergy_notes' => $patient->allergy_notes,
            ]);
        }

        return redirect()->route('master.patients.index', ['search' => $patient->medical_record_number]);
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q'));
        if ($q === '') {
            return response()->json([]);
        }

        $nikHash = HasEncryptedNik::hashNik($q);

        $results = Patient::query()
            ->where('is_active', true)
            ->where(function ($sub) use ($q, $nikHash) {
                $sub->where('medical_record_number', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");

                if ($nikHash !== null) {
                    $sub->orWhere('nik_hash', $nikHash);
                }
            })
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(fn (Patient $patient) => [
                'id' => $patient->id,
                'medical_record_number' => $patient->medical_record_number,
                'name' => $patient->name,
                'masked_nik' => $patient->masked_nik,
                'birth_date' => $patient->birth_date?->format('d/m/Y'),
                'age_text' => $patient->age_text,
                'gender' => $patient->gender,
                'insurance_type' => $patient->insurance_type,
                'phone' => $patient->phone,
            ]);

        return response()->json($results);
    }

    public function store(PatientRequest $request): RedirectResponse
    {
        $patient = $this->masterService->createPatient($request->validated());

        return redirect()->route('master.patients.index')
            ->with('success', "Pasien {$patient->name} berhasil didaftarkan dengan No. RM {$patient->medical_record_number}.");
    }

    public function update(PatientRequest $request, Patient $patient): RedirectResponse
    {
        $this->masterService->updatePatient($patient, $request->validated());

        return redirect()->route('master.patients.index')
            ->with('success', "Data pasien {$patient->name} (No. RM {$patient->medical_record_number}) berhasil diperbarui.");
    }

    public function destroy(Patient $patient): RedirectResponse
    {
        $name = $patient->name;
        $rm = $patient->medical_record_number;
        $this->masterService->deleteRecord(
            $patient,
            'master_patients',
            "Menghapus (arsip) data pasien: {$name} (No. RM {$rm})"
        );

        return redirect()->route('master.patients.index')
            ->with('success', "Data pasien {$name} (No. RM {$rm}) berhasil diarsipkan.");
    }
}
