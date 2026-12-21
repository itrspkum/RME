<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Http\Requests\Registration\StoreRegistrationRequest;
use App\Http\Requests\Registration\UpdateRegistrationStatusRequest;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\Room;
use App\Services\AuditService;
use App\Services\MedicalRecordNumberService;
use App\Services\RegistrationService;
use App\Traits\HasEncryptedNik;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService,
        private readonly MedicalRecordNumberService $rmService,
    ) {
    }

    public function index(Request $request): View
    {
        $date = $request->input('date', Carbon::today()->toDateString());
        $search = trim((string) $request->input('search'));
        $serviceType = $request->input('service_type');
        $polyclinicId = $request->input('polyclinic_id');
        $status = $request->input('status');

        $registrations = Registration::query()
            ->with([
                'patient:id,medical_record_number,name,gender,birth_date,phone',
                'polyclinic:id,code,name',
                'doctor:id,name,specialization',
                'room:id,room_code,name',
                'encounter:id,registration_id,encounter_number,status',
            ])
            ->when(filled($date), fn ($q) => $q->whereDate('registration_date', $date))
            ->when($search !== '', function ($query) use ($search) {
                $nikHash = HasEncryptedNik::hashNik($search);
                $query->where(function ($sub) use ($search, $nikHash) {
                    $sub->where('registration_number', 'like', "%{$search}%")
                        ->orWhere('queue_code', 'like', "%{$search}%")
                        ->orWhereHas('patient', function ($p) use ($search, $nikHash) {
                            $p->where('medical_record_number', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");

                            if ($nikHash !== null) {
                                $p->orWhere('nik_hash', $nikHash);
                            }
                        });
                });
            })
            ->when(filled($serviceType), fn ($q) => $q->where('service_type', $serviceType))
            ->when(filled($polyclinicId), fn ($q) => $q->where('polyclinic_id', $polyclinicId))
            ->when(filled($status), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $summary = $this->registrationService->getTodaySummary(Carbon::parse($date ?: Carbon::today()));
        $polyclinics = Polyclinic::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']);

        return view('registrations.index', compact(
            'registrations',
            'summary',
            'polyclinics',
            'date',
            'search',
            'serviceType',
            'polyclinicId',
            'status'
        ));
    }

    public function create(Request $request): View
    {
        $polyclinics = Polyclinic::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'department']);
        $doctors = Doctor::query()->where('is_active', true)->orderBy('name')->get(['id', 'polyclinic_id', 'name', 'specialization']);
        $rooms = Room::query()->where('is_active', true)->orderBy('room_type')->orderBy('name')->get(['id', 'polyclinic_id', 'room_code', 'name', 'room_type', 'class_name', 'bed_capacity', 'occupied_beds']);
        $nextRm = $this->rmService->peekNext();

        $preselectedPatient = null;
        if ($request->filled('patient_id')) {
            $preselectedPatient = Patient::query()->find($request->integer('patient_id'));
        }

        return view('registrations.create', compact('polyclinics', 'doctors', 'rooms', 'nextRm', 'preselectedPatient'));
    }

    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        $registration = $this->registrationService->register($request->validated(), $request->user()->id);

        return redirect()->route('registrations.show', $registration)
            ->with('success', "Pendaftaran {$registration->registration_number} berhasil disimpan" . ($registration->queue_code ? " (Antrean: {$registration->queue_code})." : '.'));
    }

    public function show(Registration $registration): View
    {
        $registration->load(['patient', 'polyclinic', 'doctor', 'room', 'registeredBy:id,name', 'encounter']);

        AuditService::log(
            AuditAction::VIEW,
            'registration',
            "Melihat ringkasan kunjungan {$registration->registration_number} ({$registration->patient?->name})",
            $registration
        );

        return view('registrations.show', compact('registration'));
    }

    public function updateStatus(UpdateRegistrationStatusRequest $request, Registration $registration): RedirectResponse|JsonResponse
    {
        $status = EncounterStatus::from($request->validated('status'));
        $updated = $this->registrationService->updateStatus($registration, $status);

        if ($request->wantsJson()) {
            return response()->json([
                'id' => $updated->id,
                'status' => $updated->status->value,
                'label' => $updated->status->label(),
            ]);
        }

        return back()->with('success', "Status kunjungan {$updated->registration_number} diperbarui menjadi {$updated->status->label()}.");
    }

    public function queueBoard(Request $request): View|JsonResponse
    {
        $date = Carbon::parse($request->input('date', Carbon::today()->toDateString()));
        $board = $this->registrationService->getQueueBoard($date);
        $summary = $this->registrationService->getTodaySummary($date);

        if ($request->wantsJson()) {
            return response()->json([
                'date' => $date->toDateString(),
                'summary' => $summary,
                'board' => $board->map(fn ($item) => [
                    'polyclinic' => $item['polyclinic']->only(['id', 'code', 'name']),
                    'serving' => $item['serving']?->only(['id', 'queue_code', 'registration_number']),
                    'next_waiting' => $item['next_waiting']?->only(['id', 'queue_code', 'registration_number']),
                    'waiting_count' => $item['waiting_count'],
                    'finished_count' => $item['finished_count'],
                ])->values(),
            ]);
        }

        return view('registrations.queue', [
            'board' => $board,
            'summary' => $summary,
            'date' => $date->toDateString(),
        ]);
    }
}
