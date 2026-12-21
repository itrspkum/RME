<?php

namespace Tests\Feature;

use App\Enums\EncounterType;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\SatusehatConfiguration;
use App\Models\SatusehatLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SatusehatIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_config_encrypts_credentials_and_live_http_bundle_sync_succeeds(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->put('/satusehat/config', [
                'environment' => 'sandbox',
                'organization_id' => '10008899',
                'client_id' => 'cid-live-test',
                'client_secret' => 'sec-live-test',
                'auth_url' => 'https://api-satusehat-stg.dto.kemkes.go.id/oauth2/v1',
                'fhir_base_url' => 'https://api-satusehat-stg.dto.kemkes.go.id/fhir-r4/v1',
                'simulation_mode' => 0,
            ])->assertRedirect(route('satusehat.config'));

        $cfg = SatusehatConfiguration::query()->where('environment', 'sandbox')->firstOrFail();
        $this->assertFalse($cfg->simulation_mode);
        $this->assertSame('cid-live-test', $cfg->client_id);

        $rawSecret = DB::table('satusehat_configurations')->where('id', $cfg->id)->value('client_secret');
        $this->assertNotSame('sec-live-test', $rawSecret);

        Http::fake([
            '*/oauth2/v1/accesstoken*' => Http::response(['access_token' => 'fake-jwt-token', 'expires_in' => 3600], 200),
            '*/fhir-r4/v1/Patient*' => Http::response(['entry' => [['resource' => ['id' => 'P999000111']]]], 200),
            '*/fhir-r4/v1/Practitioner*' => Http::response(['entry' => [['resource' => ['id' => 'N888000111']]]], 200),
            '*/fhir-r4/v1/Encounter' => Http::response(['resourceType' => 'Encounter', 'id' => 'enc-fhir-123'], 201),
            '*/fhir-r4/v1/Condition' => Http::response(['resourceType' => 'Condition', 'id' => 'cond-fhir-123'], 201),
            '*/fhir-r4/v1/Observation' => Http::response(['resourceType' => 'Observation', 'id' => 'obs-fhir-123'], 201),
            '*/fhir-r4/v1/Procedure' => Http::response(['resourceType' => 'Procedure', 'id' => 'proc-fhir-123'], 201),
            '*/fhir-r4/v1/MedicationRequest' => Http::response(['resourceType' => 'MedicationRequest', 'id' => 'mr-fhir-123'], 201),
            '*/fhir-r4/v1/MedicationDispense' => Http::response(['resourceType' => 'MedicationDispense', 'id' => 'md-fhir-123'], 201),
            '*/fhir-r4/v1/ServiceRequest' => Http::response(['resourceType' => 'ServiceRequest', 'id' => 'sr-fhir-123'], 201),
            '*/fhir-r4/v1/DiagnosticReport' => Http::response(['resourceType' => 'DiagnosticReport', 'id' => 'dr-fhir-123'], 201),
        ]);

        // Test connection
        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post('/satusehat/test-connection')
            ->assertRedirect(route('satusehat.config'))
            ->assertSessionHas('success');

        // Lookup IHS Patient & Doctor
        $patient = Patient::query()->where('medical_record_number', '000002')->firstOrFail();
        $doctor = Doctor::query()->where('code', 'DOK-002')->firstOrFail();

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post("/satusehat/patients/{$patient->id}/lookup-ihs")
            ->assertRedirect();
        $this->assertSame('P999000111', $patient->fresh()->ihs_number);

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post("/satusehat/doctors/{$doctor->id}/lookup-ihs")
            ->assertRedirect();
        $this->assertSame('N888000111', $doctor->fresh()->ihs_number);

        // Sync IGD encounter bundle (has Condition, Observation, MedicationRequest, ServiceRequest, DiagnosticReport)
        $igdEnc = Encounter::query()->where('encounter_type', EncounterType::IGD->value)->firstOrFail();

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post("/satusehat/encounters/{$igdEnc->id}/sync")
            ->assertRedirect();

        $this->assertSame('enc-fhir-123', $igdEnc->fresh()->satusehat_encounter_id);
        $this->assertSame('synced', $igdEnc->fresh()->satusehat_status);
        $this->assertDatabaseHas('satusehat_logs', [
            'encounter_id' => $igdEnc->id,
            'resource_type' => 'DiagnosticReport',
            'satusehat_id' => 'dr-fhir-123',
            'status' => 'success',
        ]);
    }

    public function test_failed_dispatch_is_logged_and_retry_recovers(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $cfg = SatusehatConfiguration::query()->where('environment', 'sandbox')->firstOrFail();
        $cfg->update([
            'client_id' => 'cid',
            'client_secret' => 'sec',
            'access_token' => 'tok',
            'token_expires_at' => now()->addHour(),
            'simulation_mode' => false,
        ]);

        Http::fake([
            '*/fhir-r4/v1/Encounter' => Http::sequence()
                ->push(['issue' => [['diagnostics' => 'Temporary gateway error']]], 500)
                ->push(['resourceType' => 'Encounter', 'id' => 'enc-retried-999'], 201),
        ]);

        $ranapEnc = Encounter::query()->where('encounter_type', EncounterType::RAWAT_INAP->value)->firstOrFail();

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post("/satusehat/encounters/{$ranapEnc->id}/sync")
            ->assertRedirect();

        $this->assertSame('failed', $ranapEnc->fresh()->satusehat_status);
        $failedLog = SatusehatLog::query()
            ->where('encounter_id', $ranapEnc->id)
            ->where('status', 'failed')
            ->firstOrFail();

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post("/satusehat/logs/{$failedLog->id}/retry")
            ->assertRedirect();

        $this->assertSame('success', $failedLog->fresh()->status);
        $this->assertSame(1, $failedLog->fresh()->retry_count);
        $this->assertSame('enc-retried-999', $failedLog->fresh()->satusehat_id);
    }

    public function test_satusehat_monitoring_dashboard_and_rbac(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $doctor = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->get('/satusehat')->assertOk()->assertSee('Dashboard Monitoring SATUSEHAT');
        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->get('/satusehat/config')->assertOk()->assertSee('Konfigurasi');

        // Doctor has satusehat.view but not satusehat.manage
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->get('/satusehat')->assertOk();
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->get('/satusehat/config')->assertForbidden();

        // Admission has neither
        $this->actingAs($admisi)->withSession(['last_activity_ts' => time()])
            ->get('/satusehat')->assertForbidden();
    }
}
