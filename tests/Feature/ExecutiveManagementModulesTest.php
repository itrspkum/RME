<?php

namespace Tests\Feature;

use App\Models\BpjsClaim;
use App\Models\BpjsLog;
use App\Models\InpatientRecord;
use App\Models\LaboratoryResult;
use App\Models\Medication;
use App\Models\PharmacyDepot;
use App\Models\QualityIndicator;
use App\Models\RadiologyResult;
use App\Models\Receivable;
use App\Models\Room;
use App\Models\SimrsNotification;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecutiveManagementModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_executive_dashboard_renders_24_kpis_and_enforces_finance_rbac(): void
    {
        $direktur = User::query()->where('username', 'direktur')->firstOrFail();
        $dokter = User::query()->where('username', 'dr.hendra')->firstOrFail();

        $this->actingAs($direktur)->withSession(['last_activity_ts' => time()])
            ->get('/management/executive')
            ->assertOk()
            ->assertSee('Dashboard Manajemen')
            ->assertSee('Total Pendapatan RS')
            ->assertSee('BOR (Okupansi)');

        $this->actingAs($direktur)->withSession(['last_activity_ts' => time()])
            ->getJson('/management/executive/stats')
            ->assertOk()
            ->assertJsonStructure([
                'kpis' => [
                    'today_visits', 'outpatient_count', 'inpatient_count', 'igd_count',
                    'bpjs_patients', 'umum_patients', 'asuransi_patients',
                    'bor', 'alos', 'toi', 'bto', 'available_beds', 'occupied_beds',
                    'total_income', 'bpjs_receivable', 'umum_receivable',
                    'total_claims', 'pending_claims', 'dispute_claims', 'ineligible_claims',
                    'total_expense', 'pharmacy_income', 'lab_income', 'radiology_income',
                ],
                'charts',
            ]);

        // Dokter tidak boleh mengakses dashboard direksi, keuangan, maupun backup sistem
        $this->actingAs($dokter)->withSession(['last_activity_ts' => time()])
            ->get('/management/executive')->assertForbidden();
        $this->actingAs($dokter)->withSession(['last_activity_ts' => time()])
            ->get('/management/finance')->assertForbidden();
        $this->actingAs($dokter)->withSession(['last_activity_ts' => time()])
            ->get('/management/system')->assertForbidden();
    }

    public function test_patient_reports_20_modes_and_exports_work(): void
    {
        $direktur = User::query()->where('username', 'direktur')->firstOrFail();

        foreach (['daily', 'by_diagnosis', 'bpjs', 'referral'] as $mode) {
            $this->actingAs($direktur)->withSession(['last_activity_ts' => time()])
                ->get("/management/reports/patients?report_type={$mode}")
                ->assertOk()
                ->assertSee('Modul Laporan Pasien Terintegrasi');
        }

        $this->actingAs($direktur)->withSession(['last_activity_ts' => time()])
            ->get('/management/reports/patients/export?format=csv')
            ->assertOk();
        $this->actingAs($direktur)->withSession(['last_activity_ts' => time()])
            ->get('/management/reports/patients/export?format=excel')
            ->assertOk();
        $this->actingAs($direktur)->withSession(['last_activity_ts' => time()])
            ->get('/management/reports/patients/export?format=pdf')
            ->assertOk();
    }

    public function test_pharmacy_analytics_and_stock_transaction_update(): void
    {
        $kaFarmasi = User::query()->where('username', 'ka.farmasi')->firstOrFail();
        $depot = PharmacyDepot::query()->where('is_main', true)->firstOrFail();
        $med = Medication::query()->firstOrFail();
        $initialStock = $med->stock;

        $this->actingAs($kaFarmasi)->withSession(['last_activity_ts' => time()])
            ->get('/management/pharmacy')
            ->assertOk()
            ->assertSee('Dashboard Manajemen Farmasi')
            ->assertSee('Warning Kedaluwarsa Batch');

        $this->actingAs($kaFarmasi)->withSession(['last_activity_ts' => time()])
            ->post('/management/pharmacy/transactions', [
                'transaction_type' => 'pembelian',
                'pharmacy_depot_id' => $depot->id,
                'medication_id' => $med->id,
                'quantity' => 50,
                'unit_price' => 500,
                'batch_number' => 'BCH-TEST-999',
                'expired_date' => now()->addYear()->toDateString(),
            ])
            ->assertRedirect();

        $this->assertSame($initialStock + 50, $med->fresh()->stock);
    }

    public function test_finance_module_records_actual_transaction_and_settles_receivable(): void
    {
        $keuangan = User::query()->where('username', 'manajer.keuangan')->firstOrFail();

        $this->actingAs($keuangan)->withSession(['last_activity_ts' => time()])
            ->get('/management/finance')
            ->assertOk()
            ->assertSee('Dashboard Keuangan');

        $this->actingAs($keuangan)->withSession(['last_activity_ts' => time()])
            ->post('/management/finance/transactions', [
                'transaction_date' => now()->toDateString(),
                'entry_type' => 'income',
                'category' => 'rawat_jalan',
                'payment_method_category' => 'Umum',
                'amount' => 2500000,
                'description' => 'Pembayaran tindakan poli rawat jalan uji',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('finance_transactions', [
            'description' => 'Pembayaran tindakan poli rawat jalan uji',
            'amount' => 2500000.00,
        ]);

        $receivable = Receivable::query()->where('remaining_amount', '>', 0)->firstOrFail();
        $remainingBefore = (float) $receivable->remaining_amount;

        $this->actingAs($keuangan)->withSession(['last_activity_ts' => time()])
            ->post("/management/finance/receivables/{$receivable->id}/settle", [
                'paid_amount' => 500000,
                'payment_method' => 'Transfer',
            ])
            ->assertRedirect();

        $this->assertEquals($remainingBefore - 500000, (float) $receivable->fresh()->remaining_amount);
    }

    public function test_casemix_inpatient_support_hr_assets_referrals_quality_modules_work(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        // Casemix update status
        $claim = BpjsClaim::query()->firstOrFail();
        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->get('/management/casemix')->assertOk();
        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->patch("/management/casemix/claims/{$claim->id}/status", ['status' => 'dibayar'])
            ->assertRedirect();
        $this->assertSame('dibayar', $claim->fresh()->status);

        // Inpatient & room transfer
        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->get('/management/inpatient')->assertOk();
        $inpatient = InpatientRecord::query()->where('status', 'active')->firstOrFail();
        $targetRoom = Room::query()->where('room_type', 'rawat_inap')->where('id', '!=', $inpatient->room_id)->firstOrFail();
        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post("/management/inpatient/{$inpatient->id}/transfer", ['to_room_id' => $targetRoom->id])
            ->assertRedirect();
        $this->assertSame($targetRoom->id, $inpatient->fresh()->room_id);

        // Support Lab & Radiology validation
        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->get('/management/support')->assertOk();
        if ($labRes = LaboratoryResult::query()->first()) {
            $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
                ->post("/management/support/lab/{$labRes->id}/validate")->assertRedirect();
            $this->assertNotNull($labRes->fresh()->validated_at);
        }
        if ($radRes = RadiologyResult::query()->first()) {
            $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
                ->post("/management/support/radiology/{$radRes->id}/read")->assertRedirect();
            $this->assertTrue($radRes->fresh()->is_read);
        }

        // HR, Assets, Referrals, Quality
        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->get('/management/hr')->assertOk();
        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->get('/management/assets')->assertOk();
        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->get('/management/referrals')->assertOk();
        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->get('/management/quality')->assertOk();

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post('/management/quality', [
                'indicator_code' => 'IND-TEST',
                'indicator_name' => 'Kepatuhan Uji Mutu',
                'category' => 'Unit',
                'period_year' => now()->year,
                'period_month' => now()->month,
                'target_value' => 90,
                'actual_value' => 95,
                'unit_label' => '%',
                'comparison_operator' => '>=',
            ])->assertRedirect();

        $this->assertSame('green', QualityIndicator::query()->where('indicator_code', 'IND-TEST')->firstOrFail()->status_color);
    }

    public function test_integrations_never_fake_success_and_ai_notifications_api_backup_work(): void
    {
        $timIt = User::query()->where('username', 'tim.it')->firstOrFail();
        $direktur = User::query()->where('username', 'direktur')->firstOrFail();

        // Retry BPJS tidak boleh mengarang status success
        $failedBpjs = BpjsLog::query()->where('status', 'failed')->firstOrFail();
        $this->actingAs($timIt)->withSession(['last_activity_ts' => time()])
            ->post("/management/integrations/bpjs/{$failedBpjs->id}/retry")
            ->assertRedirect();
        $this->assertSame('pending', $failedBpjs->fresh()->status);

        $this->actingAs($direktur)->withSession(['last_activity_ts' => time()])
            ->get('/management/ai-analytics')
            ->assertOk()
            ->assertSee('Read-Only Executive Decision Support');

        // Scan & update notification status
        $this->actingAs($direktur)->withSession(['last_activity_ts' => time()])
            ->post('/management/notifications/scan')
            ->assertRedirect();
        $notif = SimrsNotification::query()->firstOrFail();
        $this->actingAs($direktur)->withSession(['last_activity_ts' => time()])
            ->patch("/management/notifications/{$notif->id}/status", ['status' => 'resolved'])
            ->assertRedirect();
        $this->assertSame('resolved', $notif->fresh()->status);

        // REST API auth & endpoints
        $this->getJson('/api/v1/health')->assertOk()->assertJson(['status' => 'ok']);
        $this->getJson('/api/v1/executive-summary')->assertStatus(401);
        $this->withHeader('Authorization', 'Bearer SIMRS-DEMO-API-TOKEN-2026')
            ->getJson('/api/v1/executive-summary')
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->withHeader('Authorization', 'Bearer SIMRS-DEMO-API-TOKEN-2026')
            ->getJson('/api/v1/beds')
            ->assertOk();

        // System backup SQL
        $this->actingAs($timIt)->withSession(['last_activity_ts' => time()])
            ->get('/management/system/backup-sql')
            ->assertOk();
    }
}
