<?php

namespace App\Http\Controllers\Emr;

use App\Enums\AuditAction;
use App\Enums\EncounterType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Emr\DischargeInpatientRequest;
use App\Http\Requests\Emr\SaveInpatientAssessmentRequest;
use App\Http\Requests\Emr\StoreCpptRequest;
use App\Http\Requests\Emr\StoreInpatientInstructionRequest;
use App\Http\Requests\Emr\StoreMedicationAdministrationRequest;
use App\Http\Requests\Emr\StoreVitalMonitoringRequest;
use App\Models\CpptRecord;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\InpatientInstruction;
use App\Models\Medication;
use App\Models\Room;
use App\Services\AuditService;
use App\Services\InpatientEmrService;
use App\Traits\HasEncryptedNik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InpatientEmrController extends Controller
{
    public function __construct(private readonly InpatientEmrService $inpatientService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $status = $request->input('status', 'active');
        $roomId = $request->input('room_id');

        $encounters = Encounter::query()
            ->where('encounter_type', EncounterType::RAWAT_INAP->value)
            ->with([
                'patient:id,medical_record_number,name,gender,birth_date,allergy_notes',
                'registration:id,registration_number,registration_date,payment_type',
                'doctor:id,name',
                'room:id,room_code,name,ward_name,class_name',
                'inpatientRecord.attendingDoctor:id,name',
                'inpatientRecord.room:id,name,ward_name,class_name',
                'medicalRecord:id,encounter_id,record_number,is_signed',
            ])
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
            ->when($status === 'active', fn ($q) => $q->whereNull('discharged_at'))
            ->when($status === 'discharged', fn ($q) => $q->whereNotNull('discharged_at'))
            ->when(filled($roomId), fn ($q) => $q->where('room_id', $roomId))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $summary = $this->inpatientService->getSummary();
        $rooms = Room::query()->whereIn('room_type', ['rawat_inap', 'icu'])->orderBy('name')->get(['id', 'name', 'class_name']);

        return view('emr.inpatient.index', compact('encounters', 'summary', 'rooms', 'search', 'status', 'roomId'));
    }

    public function show(Request $request, Encounter $encounter): View
    {
        $inpatient = $this->inpatientService->ensureInpatientRecord($encounter, $request->user());

        $encounter->load([
            'patient',
            'registration',
            'doctor',
            'room',
            'medicalRecord.anamnesis',
            'medicalRecord.latestVitalSign',
            'medicalRecord.physicalExamination',
            'medicalRecord.signedBy:id,name',
            'vitalSigns.recordedBy:id,name',
        ]);

        $inpatient->load([
            'room',
            'attendingDoctor',
            'dischargedBy:id,name',
            'cpptRecords.recordedBy:id,name',
            'cpptRecords.verifiedBy:id,name',
            'instructions.instructedBy:id,name',
            'medicationAdministrations.administeredBy:id,name',
        ]);

        $record = $encounter->medicalRecord;
        $anamnesis = $record?->anamnesis;
        $vital = $record?->latestVitalSign;
        $physical = $record?->physicalExamination;

        $rooms = Room::query()->where('is_active', true)->whereIn('room_type', ['rawat_inap', 'icu'])->orderBy('name')->get();
        $doctors = Doctor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'specialization']);
        $medications = Medication::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'dosage_form', 'strength']);

        AuditService::log(
            AuditAction::VIEW,
            'emr_inpatient',
            "Membuka workspace EMR Rawat Inap {$inpatient->admission_number} ({$encounter->patient?->name})",
            $inpatient
        );

        return view('emr.inpatient.workspace', compact(
            'encounter',
            'inpatient',
            'record',
            'anamnesis',
            'vital',
            'physical',
            'rooms',
            'doctors',
            'medications'
        ));
    }

    public function saveAssessment(SaveInpatientAssessmentRequest $request, Encounter $encounter): RedirectResponse
    {
        $inpatient = $this->inpatientService->saveInitialAssessment($encounter, $request->validated(), $request->user());

        return redirect()->route('emr.inpatient.show', $encounter)
            ->with('success', "Asesmen awal rawat inap ({$inpatient->admission_number}) berhasil disimpan.");
    }

    public function storeCppt(StoreCpptRequest $request, Encounter $encounter): RedirectResponse
    {
        $this->inpatientService->addCppt($encounter, $request->validated(), $request->user());

        return redirect()->route('emr.inpatient.show', $encounter)
            ->with('success', 'Catatan CPPT berhasil ditambahkan.');
    }

    public function verifyCppt(Request $request, CpptRecord $cppt): RedirectResponse
    {
        $this->inpatientService->verifyCppt($cppt, $request->user());

        return redirect()->route('emr.inpatient.show', $cppt->encounter_id)
            ->with('success', 'CPPT berhasil diverifikasi DPJP.');
    }

    public function storeInstruction(StoreInpatientInstructionRequest $request, Encounter $encounter): RedirectResponse
    {
        $this->inpatientService->addInstruction($encounter, $request->validated(), $request->user());

        return redirect()->route('emr.inpatient.show', $encounter)
            ->with('success', 'Instruksi dokter berhasil ditambahkan.');
    }

    public function toggleInstruction(InpatientInstruction $instruction): RedirectResponse
    {
        $nextStatus = $instruction->status === 'active' ? 'completed' : 'active';
        $instruction->update(['status' => $nextStatus]);

        return redirect()->route('emr.inpatient.show', $instruction->encounter_id)
            ->with('success', "Status instruksi diperbarui menjadi {$nextStatus}.");
    }

    public function storeVital(StoreVitalMonitoringRequest $request, Encounter $encounter): RedirectResponse
    {
        $this->inpatientService->addVitalMonitoring($encounter, $request->validated(), $request->user());

        return redirect()->route('emr.inpatient.show', $encounter)
            ->with('success', 'Monitoring tanda-tanda vital berkala berhasil dicatat.');
    }

    public function storeMedication(StoreMedicationAdministrationRequest $request, Encounter $encounter): RedirectResponse
    {
        $this->inpatientService->addMedicationAdministration($encounter, $request->validated(), $request->user());

        return redirect()->route('emr.inpatient.show', $encounter)
            ->with('success', 'Catatan pemberian obat berhasil disimpan.');
    }

    public function discharge(DischargeInpatientRequest $request, Encounter $encounter): RedirectResponse
    {
        $inpatient = $this->inpatientService->dischargePatient($encounter, $request->validated(), $request->user());

        return redirect()->route('emr.inpatient.show', $encounter)
            ->with('success', "Pasien {$inpatient->admission_number} telah dipulangkan ({$inpatient->discharge_condition}) dan tempat tidur telah dikosongkan.");
    }
}
