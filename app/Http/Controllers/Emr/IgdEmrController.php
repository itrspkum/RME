<?php

namespace App\Http\Controllers\Emr;

use App\Enums\AuditAction;
use App\Enums\EncounterType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Emr\SaveIgdAssessmentRequest;
use App\Http\Requests\Emr\SaveIgdDispositionRequest;
use App\Http\Requests\Emr\SaveIgdTriageRequest;
use App\Http\Requests\Emr\StoreIgdObservationRequest;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Room;
use App\Services\AuditService;
use App\Services\IgdEmrService;
use App\Traits\HasEncryptedNik;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IgdEmrController extends Controller
{
    public function __construct(private readonly IgdEmrService $igdService)
    {
    }

    public function index(Request $request): View
    {
        $date = $request->input('date', Carbon::today()->toDateString());
        $search = trim((string) $request->input('search'));
        $triageLevel = $request->input('triage_level');
        $status = $request->input('status');

        $encounters = Encounter::query()
            ->where('encounter_type', EncounterType::IGD->value)
            ->with([
                'patient:id,medical_record_number,name,gender,birth_date,allergy_notes',
                'registration:id,registration_number,registration_date,payment_type,chief_complaint_initial',
                'doctor:id,name',
                'room:id,name',
                'igdTriage',
                'medicalRecord:id,encounter_id,record_number,status,is_signed',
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
            ->when(filled($triageLevel), fn ($q) => $q->whereHas('igdTriage', fn ($t) => $t->where('triage_level', $triageLevel)))
            ->when(filled($status), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $summary = $this->igdService->getTodaySummary(Carbon::parse($date ?: Carbon::today()));

        return view('emr.igd.index', compact('encounters', 'summary', 'date', 'search', 'triageLevel', 'status'));
    }

    public function show(Encounter $encounter): View
    {
        $encounter->load([
            'patient',
            'registration',
            'doctor',
            'room',
            'igdTriage.triagedBy:id,name',
            'igdObservations.observedBy:id,name',
            'medicalRecord.anamnesis',
            'medicalRecord.latestVitalSign',
            'medicalRecord.physicalExamination',
            'medicalRecord.signedBy:id,name',
        ]);

        $triage = $encounter->igdTriage;
        $record = $encounter->medicalRecord;
        $anamnesis = $record?->anamnesis;
        $vital = $record?->latestVitalSign;
        $physical = $record?->physicalExamination;

        $inpatientRooms = Room::query()
            ->where('is_active', true)
            ->whereIn('room_type', ['rawat_inap', 'icu'])
            ->orderBy('class_name')
            ->orderBy('name')
            ->get();
        $doctors = Doctor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'specialization']);

        AuditService::log(
            AuditAction::VIEW,
            'emr_igd',
            "Membuka workspace EMR IGD {$encounter->encounter_number} ({$encounter->patient?->name})",
            $record ?? $encounter
        );

        return view('emr.igd.workspace', compact(
            'encounter',
            'triage',
            'record',
            'anamnesis',
            'vital',
            'physical',
            'inpatientRooms',
            'doctors'
        ));
    }

    public function saveTriage(SaveIgdTriageRequest $request, Encounter $encounter): RedirectResponse
    {
        $triage = $this->igdService->saveTriage($encounter, $request->validated(), $request->user());

        return redirect()->route('emr.igd.show', $encounter)
            ->with('success', "Triase IGD ({$triage->triage_level->shortLabel()}) berhasil disimpan.");
    }

    public function saveAssessment(SaveIgdAssessmentRequest $request, Encounter $encounter): RedirectResponse
    {
        $record = $this->igdService->saveClinicalAssessment($encounter, $request->validated(), $request->user());

        return redirect()->route('emr.igd.show', $encounter)
            ->with('success', "Penilaian awal & SOAP IGD ({$record->record_number}) berhasil disimpan.");
    }

    public function storeObservation(StoreIgdObservationRequest $request, Encounter $encounter): RedirectResponse
    {
        $this->igdService->addObservation($encounter, $request->validated(), $request->user());

        return redirect()->route('emr.igd.show', $encounter)
            ->with('success', 'Catatan observasi & tindakan darurat IGD berhasil ditambahkan.');
    }

    public function saveDisposition(SaveIgdDispositionRequest $request, Encounter $encounter): RedirectResponse
    {
        $result = $this->igdService->saveDisposition($encounter, $request->validated(), $request->user());

        $message = "Tindak lanjut IGD ({$result['triage']->disposition->label()}) berhasil disimpan.";
        if ($result['inpatient_encounter']) {
            $message .= " Pasien dialihkan ke Rawat Inap ({$result['inpatient_encounter']->encounter_number}).";
        }

        return redirect()->route('emr.igd.show', $encounter)->with('success', $message);
    }

    public function sign(Request $request, Encounter $encounter): RedirectResponse
    {
        $record = $this->igdService->signIgdRecord($encounter, $request->user());

        return redirect()->route('emr.igd.show', $encounter)
            ->with('success', "Rekam medis IGD {$record->record_number} telah ditandatangani secara elektronik (TTE).");
    }
}
