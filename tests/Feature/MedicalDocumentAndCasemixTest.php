<?php

namespace Tests\Feature;

use App\Enums\EncounterType;
use App\Models\Encounter;
use App\Models\LaboratoryOrder;
use App\Models\MedicalDocument;
use App\Models\MedicalSummary;
use App\Models\RadiologyOrder;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicalDocumentAndCasemixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_doctor_can_generate_update_and_finalize_medical_summary_and_casemix_can_verify(): void
    {
        $doctor = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $casemix = User::query()->where('username', 'casemix.nadia')->firstOrFail();
        $igdEnc = Encounter::query()->where('encounter_type', EncounterType::IGD->value)->firstOrFail();

        $response = $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->get("/documents/encounter/{$igdEnc->id}/summary");

        $summary = MedicalSummary::query()->where('encounter_id', $igdEnc->id)->firstOrFail();
        $response->assertRedirect(route('documents.summaries.show', $summary));
        $this->assertStringStartsWith('RES-' . today()->format('Ymd') . '-', $summary->summary_number);
        $this->assertStringContainsString('K30', (string) $summary->final_diagnoses_text);

        // Doctor cannot verify casemix
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->patch("/documents/summaries/{$summary->id}/casemix", ['ina_cbg_code' => 'TEST'])
            ->assertForbidden();

        // Casemix verifies coding & INA-CBG
        $this->actingAs($casemix)->withSession(['last_activity_ts' => time()])
            ->patch("/documents/summaries/{$summary->id}/casemix", [
                'ina_cbg_code' => 'K-4-17-I',
                'casemix_notes' => 'Koding terverifikasi lengkap',
            ])->assertRedirect(route('documents.summaries.show', $summary));

        $this->assertTrue($summary->fresh()->casemix_verified);
        $this->assertSame('K-4-17-I', $summary->fresh()->ina_cbg_code);

        // Doctor finalizes summary
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/documents/summaries/{$summary->id}/finalize")
            ->assertRedirect(route('documents.summaries.show', $summary));

        $this->assertTrue($summary->fresh()->is_finalized);
        $this->assertNotEmpty($summary->fresh()->signature_hash);

        // Editing finalized summary must fail
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->put("/documents/summaries/{$summary->id}", [
                'admission_reason' => 'Ubah setelah final',
                'final_diagnoses_text' => 'K30',
                'discharge_condition' => 'Membaik',
            ])->assertSessionHasErrors('summary');
    }

    public function test_pdf_exports_and_medical_certificates_work_and_rbac_enforced(): void
    {
        $doctor = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $pharmacy = User::query()->where('username', 'apt.budi')->firstOrFail();

        $summary = MedicalSummary::query()->firstOrFail();
        $doc = MedicalDocument::query()->firstOrFail();
        $labOrder = LaboratoryOrder::query()->firstOrFail();
        $radOrder = RadiologyOrder::query()->firstOrFail();

        // Issue new sick certificate
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/documents/encounter/{$summary->encounter_id}/issue", [
                'document_type' => 'surat_sakit',
                'title' => 'Surat Keterangan Istirahat',
                'notes' => 'Perlu istirahat di rumah.',
                'payload' => ['rest_days' => 3],
            ])->assertRedirect();

        // Stream real PDFs
        foreach ([
            "/documents/summaries/{$summary->id}/pdf",
            "/documents/{$doc->id}/pdf",
            "/documents/lab/{$labOrder->id}/pdf",
            "/documents/radiology/{$radOrder->id}/pdf",
        ] as $pdfUrl) {
            $res = $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])->get($pdfUrl);
            $res->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $res->headers->get('content-type'));
            $this->assertStringStartsWith('%PDF-', $res->getContent());
        }

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->get('/documents')->assertOk()->assertSee('Dokumen Rekam Medis');

        $this->actingAs($pharmacy)->withSession(['last_activity_ts' => time()])
            ->get('/documents')->assertForbidden();
    }
}
