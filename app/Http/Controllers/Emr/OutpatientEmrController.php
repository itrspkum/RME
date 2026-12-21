<?php

namespace App\Http\Controllers\Emr;

use App\Enums\AuditAction;
use App\Enums\EncounterType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Emr\SaveOutpatientEmrRequest;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Services\AuditService;
use App\Services\OutpatientEmrService;
use App\Traits\HasEncryptedNik;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OutpatientEmrController extends Controller
{
    public function __construct(private readonly OutpatientEmrService $emrService)
    {
    }

    public function index(Request $request): View
    {
        $date = $request->input('date', Carbon::today()->toDateString());
        $search = trim((string) $request->input('search'));
        $polyclinicId = $request->input('polyclinic_id');
        $doctorId = $request->input('doctor_id');
        $status = $request->input('status');

        $encounters = Encounter::query()
            ->where('encounter_type', EncounterType::RAWAT_JALAN->value)
            ->with([
                'patient:id,medical_record_number,name,gender,birth_date,allergy_notes',
                'registration:id,registration_number,registration_date,queue_code,payment_type,chief_complaint_initial',
                'polyclinic:id,code,name',
                'doctor:id,name,specialization',
                'medicalRecord:id,encounter_id,record_number,status,is_signed,signed_at',
            ])
            ->when(filled($date), fn ($q) => $q->whereHas('registration', fn ($r) => $r->whereDate('registration_date', $date)))
            ->when($search !== '', function ($query) use ($search) {
                $nikHash = HasEncryptedNik::hashNik($search);
                $query->where(function ($sub) use ($search, $nikHash) {
                    $sub->where('encounter_number', 'like', "%{$search}%")
                        ->orWhereHas('patient', function ($p) use ($search, $nikHash) {
                            $p->where('medical_record_number', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                            if ($nikHash !== null) {
                                $p->orWhere('nik_hash', $nikHash);
                            }
                        });
                });
            })
            ->when(filled($polyclinicId), fn ($q) => $q->where('polyclinic_id', $polyclinicId))
            ->when(filled($doctorId), fn ($q) => $q->where('doctor_id', $doctorId))
            ->when(filled($status), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $summary = $this->emrService->getTodaySummary(Carbon::parse($date ?: Carbon::today()));
        $polyclinics = Polyclinic::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $doctors = Doctor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('emr.outpatient.index', compact(
            'encounters',
            'summary',
            'polyclinics',
            'doctors',
            'date',
            'search',
            'polyclinicId',
            'doctorId',
            'status'
        ));
    }

    public function show(Encounter $encounter): View
    {
        $encounter->load([
            'patient',
            'registration.registeredBy:id,name',
            'polyclinic',
            'doctor',
            'medicalRecord.anamnesis',
            'medicalRecord.latestVitalSign',
            'medicalRecord.physicalExamination',
            'medicalRecord.signedBy:id,name',
            'medicalRecord.recordedBy:id,name',
        ]);

        $record = $encounter->medicalRecord;
        $anamnesis = $record?->anamnesis;
        $vital = $record?->latestVitalSign;
        $physical = $record?->physicalExamination;

        $pastRecords = MedicalRecord::query()
            ->with(['polyclinic:id,name', 'doctor:id,name', 'anamnesis:id,medical_record_id,chief_complaint', 'latestVitalSign'])
            ->where('patient_id', $encounter->patient_id)
            ->where('encounter_id', '!=', $encounter->id)
            ->latest('created_at')
            ->limit(10)
            ->get();

        AuditService::log(
            AuditAction::VIEW,
            'emr_outpatient',
            "Membuka workspace EMR Rawat Jalan {$encounter->encounter_number} ({$encounter->patient?->name})",
            $record ?? $encounter
        );

        return view('emr.outpatient.workspace', compact(
            'encounter',
            'record',
            'anamnesis',
            'vital',
            'physical',
            'pastRecords'
        ));
    }

    public function save(SaveOutpatientEmrRequest $request, Encounter $encounter): RedirectResponse
    {
        $record = $this->emrService->saveClinicalData($encounter, $request->validated(), $request->user());

        return redirect()->route('emr.outpatient.show', $encounter)
            ->with('success', "Rekam medis {$record->record_number} berhasil disimpan.");
    }

    public function sign(Request $request, Encounter $encounter): RedirectResponse
    {
        $record = $this->emrService->signRecord($encounter, $request->user());

        return redirect()->route('emr.outpatient.show', $encounter)
            ->with('success', "Rekam medis {$record->record_number} telah ditandatangani secara elektronik (TTE) dan kunjungan selesai.");
    }

    public function history(Patient $patient): View
    {
        $records = MedicalRecord::query()
            ->with([
                'encounter:id,encounter_number,encounter_type,arrived_at,discharged_at',
                'polyclinic:id,name',
                'doctor:id,name,specialization',
                'anamnesis',
                'latestVitalSign',
                'physicalExamination',
                'signedBy:id,name',
            ])
            ->where('patient_id', $patient->id)
            ->latest('created_at')
            ->paginate(10);

        AuditService::log(
            AuditAction::VIEW,
            'emr_outpatient',
            "Melihat riwayat rekam medis pasien {$patient->name} (No. RM {$patient->medical_record_number})",
            $patient
        );

        return view('emr.outpatient.history', compact('patient', 'records'));
    }
}
