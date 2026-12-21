<?php

namespace App\Services\Satusehat;

use App\Enums\AuditAction;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\SatusehatLog;
use App\Models\SatusehatResourceReference;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SatusehatDispatcherService
{
    public function __construct(
        private readonly SatusehatAuthService $authService,
        private readonly SatusehatFhirMapper $mapper,
    ) {
    }

    public function lookupPatientIhs(Patient $patient, ?User $actor = null): string
    {
        if (! $patient->nik) {
            throw ValidationException::withMessages([
                'nik' => "Pasien {$patient->name} belum memiliki NIK untuk pencarian IHS SATUSEHAT.",
            ]);
        }

        $config = $this->authService->getActiveConfig();
        $endpoint = rtrim($config->fhir_base_url, '/') . '/Patient?identifier=' . urlencode('https://fhir.kemkes.go.id/id/nik|' . $patient->nik);

        if ($config->simulation_mode) {
            $ihs = 'P' . str_pad((string) $patient->id, 10, '0', STR_PAD_LEFT);
            $patient->update(['ihs_number' => $ihs]);
            $this->recordSuccess($config->environment, 'Patient', 'patient', $patient->id, null, $endpoint, 'GET', [], 200, ['total' => 1, 'entry' => [['resource' => ['id' => $ihs]]]], $ihs, $actor);

            return $ihs;
        }

        $token = $this->authService->getAccessToken();
        $response = Http::withToken($token)->acceptJson()->timeout(20)->get($endpoint);
        $body = $response->json() ?? [];
        $ihs = $body['entry'][0]['resource']['id'] ?? null;

        if (! $response->successful() || ! $ihs) {
            $this->recordFailure($config->environment, 'Patient', 'patient', $patient->id, null, $endpoint, 'GET', [], $response->status(), $body, 'Patient IHS tidak ditemukan pada SATUSEHAT.', $actor);
            throw ValidationException::withMessages([
                'ihs' => 'Patient IHS tidak ditemukan pada SATUSEHAT (HTTP ' . $response->status() . ').',
            ]);
        }

        $patient->update(['ihs_number' => $ihs]);
        $this->recordSuccess($config->environment, 'Patient', 'patient', $patient->id, null, $endpoint, 'GET', [], $response->status(), $body, $ihs, $actor);

        return $ihs;
    }

    public function lookupDoctorIhs(Doctor $doctor, ?User $actor = null): string
    {
        if (! $doctor->nik) {
            throw ValidationException::withMessages([
                'nik' => "Dokter {$doctor->name} belum memiliki NIK untuk pencarian IHS Practitioner.",
            ]);
        }

        $config = $this->authService->getActiveConfig();
        $endpoint = rtrim($config->fhir_base_url, '/') . '/Practitioner?identifier=' . urlencode('https://fhir.kemkes.go.id/id/nik|' . $doctor->nik);

        if ($config->simulation_mode) {
            $ihs = 'N' . str_pad((string) $doctor->id, 10, '0', STR_PAD_LEFT);
            $doctor->update(['ihs_number' => $ihs]);
            $this->recordSuccess($config->environment, 'Practitioner', 'doctor', $doctor->id, null, $endpoint, 'GET', [], 200, ['total' => 1, 'entry' => [['resource' => ['id' => $ihs]]]], $ihs, $actor);

            return $ihs;
        }

        $token = $this->authService->getAccessToken();
        $response = Http::withToken($token)->acceptJson()->timeout(20)->get($endpoint);
        $body = $response->json() ?? [];
        $ihs = $body['entry'][0]['resource']['id'] ?? null;

        if (! $response->successful() || ! $ihs) {
            $this->recordFailure($config->environment, 'Practitioner', 'doctor', $doctor->id, null, $endpoint, 'GET', [], $response->status(), $body, 'Practitioner IHS tidak ditemukan.', $actor);
            throw ValidationException::withMessages([
                'ihs' => 'Practitioner IHS tidak ditemukan pada SATUSEHAT.',
            ]);
        }

        $doctor->update(['ihs_number' => $ihs]);
        $this->recordSuccess($config->environment, 'Practitioner', 'doctor', $doctor->id, null, $endpoint, 'GET', [], $response->status(), $body, $ihs, $actor);

        return $ihs;
    }

    /**
     * Dispatch full Encounter + Clinical FHIR R4 resources for an Encounter.
     *
     * @return array{success: int, failed: int, encounter_satusehat_id: ?string}
     */
    public function syncEncounterBundle(Encounter $encounter, ?User $actor = null): array
    {
        $encounter->load([
            'patient',
            'doctor',
            'polyclinic',
            'medicalRecord.latestVitalSign',
            'diagnosisDetails',
            'procedures',
            'prescriptions.details.medication',
            'laboratoryOrders.results',
            'radiologyOrders.results',
        ]);

        $config = $this->authService->getActiveConfig();
        $orgId = $config->organization_id ?: '10000001';
        $successCount = 0;
        $failedCount = 0;

        // 1. Dispatch Encounter
        $encPayload = $this->mapper->mapEncounter($encounter, $orgId);
        $encResult = $this->sendResource($config, 'Encounter', 'encounter', $encounter->id, $encounter->id, '/Encounter', $encPayload, $actor);

        if (! $encResult['ok']) {
            $encounter->update(['satusehat_status' => 'failed']);

            return ['success' => 0, 'failed' => 1, 'encounter_satusehat_id' => null];
        }

        $successCount++;
        $encounterSatusehatId = $encResult['satusehat_id'];
        $encounter->update([
            'satusehat_encounter_id' => $encounterSatusehatId,
            'satusehat_status' => 'synced',
        ]);

        // 2. Conditions (ICD-10)
        foreach ($encounter->diagnosisDetails as $detail) {
            $res = $this->sendResource(
                $config,
                'Condition',
                'diagnosis_detail',
                $detail->id,
                $encounter->id,
                '/Condition',
                $this->mapper->mapCondition($detail, $encounter, $encounterSatusehatId),
                $actor
            );
            $res['ok'] ? $successCount++ : $failedCount++;
        }

        // 3. Vital Sign Observations (LOINC)
        if ($vital = $encounter->medicalRecord?->latestVitalSign) {
            foreach ($this->mapper->mapVitalObservations($vital, $encounter, $encounterSatusehatId) as $idx => $obsPayload) {
                $res = $this->sendResource($config, 'Observation', 'vital_sign_' . $idx, $vital->id, $encounter->id, '/Observation', $obsPayload, $actor);
                $res['ok'] ? $successCount++ : $failedCount++;
            }
        }

        // 4. Procedures (ICD-9-CM)
        foreach ($encounter->procedures as $proc) {
            $res = $this->sendResource(
                $config,
                'Procedure',
                'procedure',
                $proc->id,
                $encounter->id,
                '/Procedure',
                $this->mapper->mapProcedure($proc, $encounter, $encounterSatusehatId),
                $actor
            );
            $res['ok'] ? $successCount++ : $failedCount++;
        }

        // 5. Prescriptions (MedicationRequest & MedicationDispense)
        foreach ($encounter->prescriptions as $rx) {
            foreach ($rx->details as $det) {
                $mrRes = $this->sendResource(
                    $config,
                    'MedicationRequest',
                    'prescription_detail',
                    $det->id,
                    $encounter->id,
                    '/MedicationRequest',
                    $this->mapper->mapMedicationRequest($rx, $det, $encounter, $encounterSatusehatId, $orgId),
                    $actor
                );
                $mrRes['ok'] ? $successCount++ : $failedCount++;

                if ($rx->status === 'dispensed') {
                    $mdRes = $this->sendResource(
                        $config,
                        'MedicationDispense',
                        'prescription_dispense',
                        $det->id,
                        $encounter->id,
                        '/MedicationDispense',
                        $this->mapper->mapMedicationDispense($rx, $det, $encounter, $encounterSatusehatId, $orgId, $mrRes['satusehat_id'] ?? null),
                        $actor
                    );
                    $mdRes['ok'] ? $successCount++ : $failedCount++;
                }
            }
        }

        // 6. Laboratory ServiceRequest & DiagnosticReport
        foreach ($encounter->laboratoryOrders as $labOrder) {
            $srRes = $this->sendResource(
                $config,
                'ServiceRequest',
                'lab_order',
                $labOrder->id,
                $encounter->id,
                '/ServiceRequest',
                $this->mapper->mapServiceRequest('LAB', $labOrder, $encounter, $encounterSatusehatId, $orgId),
                $actor
            );
            $srRes['ok'] ? $successCount++ : $failedCount++;

            if ($labOrder->status === 'completed') {
                $drRes = $this->sendResource(
                    $config,
                    'DiagnosticReport',
                    'lab_report',
                    $labOrder->id,
                    $encounter->id,
                    '/DiagnosticReport',
                    $this->mapper->mapDiagnosticReport('LAB', $labOrder, $encounter, $encounterSatusehatId, $orgId, $srRes['satusehat_id'] ?? null),
                    $actor
                );
                $drRes['ok'] ? $successCount++ : $failedCount++;
            }
        }

        // 7. Radiology ServiceRequest & DiagnosticReport
        foreach ($encounter->radiologyOrders as $radOrder) {
            $srRes = $this->sendResource(
                $config,
                'ServiceRequest',
                'rad_order',
                $radOrder->id,
                $encounter->id,
                '/ServiceRequest',
                $this->mapper->mapServiceRequest('RAD', $radOrder, $encounter, $encounterSatusehatId, $orgId),
                $actor
            );
            $srRes['ok'] ? $successCount++ : $failedCount++;

            if ($radOrder->status === 'completed') {
                $drRes = $this->sendResource(
                    $config,
                    'DiagnosticReport',
                    'rad_report',
                    $radOrder->id,
                    $encounter->id,
                    '/DiagnosticReport',
                    $this->mapper->mapDiagnosticReport('RAD', $radOrder, $encounter, $encounterSatusehatId, $orgId, $srRes['satusehat_id'] ?? null),
                    $actor
                );
                $drRes['ok'] ? $successCount++ : $failedCount++;
            }
        }

        $encounter->update([
            'satusehat_status' => $failedCount === 0 ? 'synced' : 'partial',
        ]);

        AuditService::log(
            AuditAction::UPDATE,
            'satusehat',
            "Sinkronisasi bundle SATUSEHAT {$encounter->encounter_number} ({$successCount} sukses, {$failedCount} gagal)",
            $encounter
        );

        return [
            'success' => $successCount,
            'failed' => $failedCount,
            'encounter_satusehat_id' => $encounterSatusehatId,
        ];
    }

    public function retryLog(SatusehatLog $log, ?User $actor = null): SatusehatLog
    {
        $config = $this->authService->getActiveConfig();
        $payload = json_decode((string) $log->request_payload, true) ?: [];

        if ($config->simulation_mode) {
            $ssId = $log->satusehat_id ?: (string) Str::uuid();
            $log->update([
                'status' => 'success',
                'response_status' => 201,
                'response_body' => json_encode(['resourceType' => $log->resource_type, 'id' => $ssId, 'simulated' => true]),
                'satusehat_id' => $ssId,
                'error_message' => null,
                'retry_count' => $log->retry_count + 1,
                'sent_at' => now(),
                'triggered_by' => $actor?->id,
            ]);

            return $log->fresh();
        }

        try {
            $token = $this->authService->getAccessToken();
            $response = Http::withToken($token)->acceptJson()->timeout(20)->post($log->endpoint, $payload);
            $body = $response->json() ?? ['raw' => $response->body()];
            $ssId = $body['id'] ?? null;

            if ($response->successful() && $ssId) {
                $log->update([
                    'status' => 'success',
                    'response_status' => $response->status(),
                    'response_body' => json_encode($body),
                    'satusehat_id' => $ssId,
                    'error_message' => null,
                    'retry_count' => $log->retry_count + 1,
                    'sent_at' => now(),
                    'triggered_by' => $actor?->id,
                ]);
            } else {
                $log->update([
                    'status' => 'failed',
                    'response_status' => $response->status(),
                    'response_body' => json_encode($body),
                    'error_message' => 'HTTP ' . $response->status(),
                    'retry_count' => $log->retry_count + 1,
                    'sent_at' => now(),
                    'triggered_by' => $actor?->id,
                ]);
            }
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'retry_count' => $log->retry_count + 1,
                'sent_at' => now(),
            ]);
        }

        return $log->fresh();
    }

    /**
     * @return array{ok: bool, satusehat_id: ?string}
     */
    private function sendResource(
        $config,
        string $resourceType,
        string $localType,
        int $localId,
        ?int $encounterId,
        string $path,
        array $payload,
        ?User $actor
    ): array {
        $endpoint = rtrim($config->fhir_base_url, '/') . $path;

        if ($config->simulation_mode) {
            $ssId = (string) Str::uuid();
            $this->recordSuccess(
                $config->environment,
                $resourceType,
                $localType,
                $localId,
                $encounterId,
                $endpoint,
                'POST',
                $payload,
                201,
                ['resourceType' => $resourceType, 'id' => $ssId, 'simulated' => true],
                $ssId,
                $actor
            );

            return ['ok' => true, 'satusehat_id' => $ssId];
        }

        try {
            $token = $this->authService->getAccessToken();
            $response = Http::withToken($token)->acceptJson()->timeout(20)->post($endpoint, $payload);
            $body = $response->json() ?? ['raw' => $response->body()];
            $ssId = $body['id'] ?? null;

            if ($response->successful() && $ssId) {
                $this->recordSuccess($config->environment, $resourceType, $localType, $localId, $encounterId, $endpoint, 'POST', $payload, $response->status(), $body, $ssId, $actor);

                return ['ok' => true, 'satusehat_id' => $ssId];
            }

            $this->recordFailure($config->environment, $resourceType, $localType, $localId, $encounterId, $endpoint, 'POST', $payload, $response->status(), $body, 'HTTP ' . $response->status(), $actor);

            return ['ok' => false, 'satusehat_id' => null];
        } catch (\Throwable $e) {
            $this->recordFailure($config->environment, $resourceType, $localType, $localId, $encounterId, $endpoint, 'POST', $payload, null, [], $e->getMessage(), $actor);

            return ['ok' => false, 'satusehat_id' => null];
        }
    }

    private function recordSuccess(
        string $env,
        string $resourceType,
        string $localType,
        int $localId,
        ?int $encounterId,
        string $endpoint,
        string $method,
        array $payload,
        int $status,
        array $responseBody,
        string $satusehatId,
        ?User $actor
    ): void {
        SatusehatLog::query()->create([
            'encounter_id' => $encounterId,
            'resource_type' => $resourceType,
            'local_type' => $localType,
            'local_id' => $localId,
            'environment' => $env,
            'endpoint' => $endpoint,
            'http_method' => $method,
            'request_payload' => json_encode($payload, JSON_PRETTY_PRINT),
            'response_status' => $status,
            'response_body' => json_encode($responseBody, JSON_PRETTY_PRINT),
            'satusehat_id' => $satusehatId,
            'status' => 'success',
            'sent_at' => now(),
            'triggered_by' => $actor?->id,
        ]);

        SatusehatResourceReference::query()->updateOrCreate(
            [
                'local_type' => $localType,
                'local_id' => $localId,
                'resource_type' => $resourceType,
                'environment' => $env,
            ],
            [
                'satusehat_id' => $satusehatId,
                'last_synced_at' => now(),
            ]
        );
    }

    private function recordFailure(
        string $env,
        string $resourceType,
        string $localType,
        int $localId,
        ?int $encounterId,
        string $endpoint,
        string $method,
        array $payload,
        ?int $status,
        array $responseBody,
        string $errorMessage,
        ?User $actor
    ): void {
        SatusehatLog::query()->create([
            'encounter_id' => $encounterId,
            'resource_type' => $resourceType,
            'local_type' => $localType,
            'local_id' => $localId,
            'environment' => $env,
            'endpoint' => $endpoint,
            'http_method' => $method,
            'request_payload' => json_encode($payload, JSON_PRETTY_PRINT),
            'response_status' => $status,
            'response_body' => json_encode($responseBody, JSON_PRETTY_PRINT),
            'status' => 'failed',
            'error_message' => $errorMessage,
            'sent_at' => now(),
            'triggered_by' => $actor?->id,
        ]);
    }
}
