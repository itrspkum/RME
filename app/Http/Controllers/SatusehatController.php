<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Http\Requests\Satusehat\UpdateSatusehatConfigRequest;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\HospitalSetting;
use App\Models\Patient;
use App\Models\SatusehatConfiguration;
use App\Models\SatusehatLog;
use App\Services\AuditService;
use App\Services\Satusehat\SatusehatAuthService;
use App\Services\Satusehat\SatusehatDispatcherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SatusehatController extends Controller
{
    public function __construct(
        private readonly SatusehatAuthService $authService,
        private readonly SatusehatDispatcherService $dispatcher,
    ) {
    }

    public function index(Request $request): View
    {
        $status = $request->input('status');
        $resourceType = $request->input('resource_type');
        $search = trim((string) $request->input('search'));

        $logs = SatusehatLog::query()
            ->with(['encounter:id,encounter_number', 'triggeredBy:id,name'])
            ->when(filled($status), fn ($q) => $q->where('status', $status))
            ->when(filled($resourceType), fn ($q) => $q->where('resource_type', $resourceType))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('satusehat_id', 'like', "%{$search}%")
                        ->orWhere('resource_type', 'like', "%{$search}%")
                        ->orWhere('error_message', 'like', "%{$search}%")
                        ->orWhereHas('encounter', fn ($e) => $e->where('encounter_number', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $total = SatusehatLog::query()->count();
        $success = SatusehatLog::query()->where('status', 'success')->count();
        $failed = SatusehatLog::query()->where('status', 'failed')->count();
        $pending = SatusehatLog::query()->where('status', 'pending')->count();

        $kpis = [
            'total' => $total,
            'success' => $success,
            'failed' => $failed,
            'pending' => $pending,
            'success_rate' => $total > 0 ? round(($success / $total) * 100, 1) : 0,
        ];

        $resourceStats = SatusehatLog::query()
            ->select('resource_type', DB::raw('COUNT(*) as total'))
            ->groupBy('resource_type')
            ->orderByDesc('total')
            ->get();

        $pendingEncounters = Encounter::query()
            ->with(['patient:id,medical_record_number,name,ihs_number', 'polyclinic:id,name', 'doctor:id,name'])
            ->whereIn('satusehat_status', ['pending', 'failed', 'partial'])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $config = $this->authService->getActiveConfig();

        return view('satusehat.index', compact(
            'logs',
            'kpis',
            'resourceStats',
            'pendingEncounters',
            'config',
            'status',
            'resourceType',
            'search'
        ));
    }

    public function configuration(): View
    {
        $activeEnv = strtolower((string) HospitalSetting::getValue('satusehat_env', 'sandbox'));
        $sandbox = SatusehatConfiguration::query()->firstOrCreate(
            ['environment' => 'sandbox'],
            [
                'organization_id' => '10000001',
                'auth_url' => SatusehatAuthService::SANDBOX_AUTH_URL,
                'fhir_base_url' => SatusehatAuthService::SANDBOX_FHIR_URL,
                'simulation_mode' => true,
            ]
        );
        $production = SatusehatConfiguration::query()->firstOrCreate(
            ['environment' => 'production'],
            [
                'organization_id' => '',
                'auth_url' => SatusehatAuthService::PROD_AUTH_URL,
                'fhir_base_url' => SatusehatAuthService::PROD_FHIR_URL,
                'simulation_mode' => false,
            ]
        );

        $patients = Patient::query()->orderBy('medical_record_number')->limit(15)->get();
        $doctors = Doctor::query()->orderBy('name')->get();

        return view('satusehat.config', compact('activeEnv', 'sandbox', 'production', 'patients', 'doctors'));
    }

    public function updateConfiguration(UpdateSatusehatConfigRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $env = $data['environment'];

        $config = SatusehatConfiguration::query()->where('environment', $env)->first();

        $payload = [
            'organization_id' => $data['organization_id'],
            'auth_url' => $data['auth_url'],
            'fhir_base_url' => $data['fhir_base_url'],
            'simulation_mode' => (bool) $data['simulation_mode'],
            'is_active' => true,
            'updated_by' => $request->user()->id,
        ];

        if (! empty($data['client_id'])) {
            $payload['client_id'] = $data['client_id'];
        }
        if (! empty($data['client_secret'])) {
            $payload['client_secret'] = $data['client_secret'];
        }

        if ($config) {
            $config->update($payload);
        } else {
            $config = SatusehatConfiguration::query()->create(array_merge($payload, ['environment' => $env]));
        }

        HospitalSetting::setValue('satusehat_env', $env, 'satusehat', false, 'Environment aktif integrasi SATUSEHAT');

        AuditService::log(
            AuditAction::UPDATE,
            'satusehat',
            "Memperbarui konfigurasi SATUSEHAT environment {$env}",
            $config
        );

        return redirect()->route('satusehat.config')
            ->with('success', 'Konfigurasi SATUSEHAT (' . strtoupper($env) . ') berhasil disimpan.');
    }

    public function testConnection(): RedirectResponse
    {
        $result = $this->authService->testConnection();

        return redirect()->route('satusehat.config')
            ->with($result['ok'] ? 'success' : 'error', "[{$result['environment']} - {$result['mode']}] {$result['message']}");
    }

    public function syncEncounter(Request $request, Encounter $encounter): RedirectResponse
    {
        $summary = $this->dispatcher->syncEncounterBundle($encounter, $request->user());

        $type = $summary['failed'] === 0 ? 'success' : 'warning';

        return back()->with($type, "Sinkronisasi {$encounter->encounter_number} selesai: {$summary['success']} resource sukses, {$summary['failed']} gagal.");
    }

    public function lookupPatientIhs(Request $request, Patient $patient): RedirectResponse
    {
        $ihs = $this->dispatcher->lookupPatientIhs($patient, $request->user());

        return back()->with('success', "IHS Number pasien {$patient->name} berhasil disinkronkan: {$ihs}.");
    }

    public function lookupDoctorIhs(Request $request, Doctor $doctor): RedirectResponse
    {
        $ihs = $this->dispatcher->lookupDoctorIhs($doctor, $request->user());

        return back()->with('success', "IHS Number dokter {$doctor->name} berhasil disinkronkan: {$ihs}.");
    }

    public function retryLog(Request $request, SatusehatLog $log): RedirectResponse
    {
        $updated = $this->dispatcher->retryLog($log, $request->user());

        return back()->with(
            $updated->status === 'success' ? 'success' : 'error',
            $updated->status === 'success'
                ? "Pengiriman ulang {$updated->resource_type} berhasil (ID: {$updated->satusehat_id})."
                : "Pengiriman ulang {$updated->resource_type} masih gagal: {$updated->error_message}"
        );
    }

    public function retryAllFailed(Request $request): RedirectResponse
    {
        $failedLogs = SatusehatLog::query()->where('status', 'failed')->limit(50)->get();
        $ok = 0;
        $stillFailed = 0;

        foreach ($failedLogs as $log) {
            $res = $this->dispatcher->retryLog($log, $request->user());
            $res->status === 'success' ? $ok++ : $stillFailed++;
        }

        return back()->with('success', "Retry massal selesai: {$ok} berhasil, {$stillFailed} masih gagal.");
    }
}
