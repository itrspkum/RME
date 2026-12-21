<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\User;
use App\Services\RegistrationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutpatientEmrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createOutpatientEncounter(): Encounter
    {
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();
        $patient = Patient::query()->where('medical_record_number', '000004')->firstOrFail();
        $poli = Polyclinic::query()->where('code', 'POL-INT')->firstOrFail();
        $doctor = Doctor::query()->where('code', 'DOK-001')->firstOrFail();

        $registration = app(RegistrationService::class)->register([
            'patient_mode' => 'existing',
            'patient_id' => $patient->id,
            'registration_date' => today()->toDateString(),
            'service_type' => EncounterType::RAWAT_JALAN->value,
            'polyclinic_id' => $poli->id,
            'doctor_id' => $doctor->id,
            'payment_type' => 'Umum',
            'chief_complaint_initial' => 'Nyeri ulu hati 3 hari',
        ], $admisi->id);

        return $registration->encounter()->firstOrFail();
    }

    public function test_nurse_can_save_anamnesis_and_vitals_with_auto_bmi_but_cannot_sign(): void
    {
        $encounter = $this->createOutpatientEncounter();
        $nurse = User::query()->where('username', 'ns.siti')->firstOrFail();

        $response = $this->actingAs($nurse)
            ->withSession(['last_activity_ts' => time()])
            ->put("/emr/outpatient/{$encounter->id}", [
                'chief_complaint' => 'Nyeri ulu hati dan mual sejak 3 hari',
                'history_of_present_illness' => 'Memberat setelah makan makanan pedas.',
                'allergy_history' => 'Alergi Udang',
                'systolic_bp' => 120,
                'diastolic_bp' => 80,
                'heart_rate' => 84,
                'respiratory_rate' => 20,
                'temperature' => 36.8,
                'spo2' => 99,
                'weight_kg' => 70,
                'height_cm' => 175,
                'pain_scale' => 4,
                'consciousness' => 'Compos Mentis',
                'soap_subjective' => 'Pasien mengeluh nyeri ulu hati dan mual.',
            ]);

        $response->assertRedirect(route('emr.outpatient.show', $encounter));

        $record = MedicalRecord::query()->where('encounter_id', $encounter->id)->firstOrFail();
        $this->assertStringStartsWith('RME-' . today()->format('Ymd') . '-', $record->record_number);
        $this->assertSame('draft', $record->status);
        $this->assertFalse($record->is_signed);
        $this->assertSame(22.86, (float) $record->latestVitalSign->bmi);
        $this->assertSame('Alergi Udang', $encounter->patient->fresh()->allergy_notes);
        $this->assertSame(EncounterStatus::IN_PROGRESS, $encounter->fresh()->status);

        // Nurse lacks emr.sign permission
        $this->actingAs($nurse)
            ->withSession(['last_activity_ts' => time()])
            ->post("/emr/outpatient/{$encounter->id}/sign")
            ->assertForbidden();
    }

    public function test_doctor_can_update_soap_sign_electronically_and_lock_record(): void
    {
        $encounter = $this->createOutpatientEncounter();
        $doctor = User::query()->where('username', 'dr.hendra')->firstOrFail();

        $this->actingAs($doctor)
            ->withSession(['last_activity_ts' => time()])
            ->put("/emr/outpatient/{$encounter->id}", [
                'chief_complaint' => 'Nyeri ulu hati 3 hari',
                'systolic_bp' => 118,
                'diastolic_bp' => 78,
                'heart_rate' => 80,
                'respiratory_rate' => 18,
                'temperature' => 36.5,
                'spo2' => 99,
                'general_appearance' => 'Tampak Sakit Ringan',
                'gcs_eye' => 4,
                'gcs_verbal' => 5,
                'gcs_motor' => 6,
                'abdomen' => 'Nyeri tekan epigastrium (+)',
                'soap_subjective' => 'Nyeri ulu hati sejak 3 hari.',
                'soap_objective' => 'Nyeri tekan epigastrium (+), TTV stabil.',
                'soap_assessment' => 'Dispepsia Fungsional (K30)',
                'soap_planning' => 'Omeprazole 20 mg 1x1 ac, edukasi pola makan.',
                'therapy_plan' => 'Omeprazole 20 mg cap 1x1',
                'patient_education' => 'Hindari makanan pedas, asam, dan kopi.',
            ])
            ->assertRedirect(route('emr.outpatient.show', $encounter));

        $this->actingAs($doctor)
            ->withSession(['last_activity_ts' => time()])
            ->post("/emr/outpatient/{$encounter->id}/sign")
            ->assertRedirect(route('emr.outpatient.show', $encounter));

        $record = MedicalRecord::query()->where('encounter_id', $encounter->id)->firstOrFail();
        $this->assertTrue($record->is_signed);
        $this->assertSame('signed', $record->status);
        $this->assertSame($doctor->id, $record->signed_by);
        $this->assertNotEmpty($record->signature_hash);
        $this->assertSame(EncounterStatus::FINISHED, $encounter->fresh()->status);
        $this->assertNotNull($encounter->fresh()->discharged_at);

        // Editing a signed record must be blocked
        $this->actingAs($doctor)
            ->withSession(['last_activity_ts' => time()])
            ->put("/emr/outpatient/{$encounter->id}", [
                'chief_complaint' => 'Coba ubah setelah TTE',
            ])
            ->assertSessionHasErrors('medical_record');

        $this->assertDatabaseHas('audit_logs', [
            'action' => AuditAction::UPDATE->value,
            'module' => 'emr_outpatient',
            'auditable_id' => $record->id,
        ]);
    }

    public function test_outpatient_emr_views_history_and_rbac(): void
    {
        $doctor = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();
        $patient = Patient::query()->where('medical_record_number', '000001')->firstOrFail();
        $encounter = Encounter::query()->where('patient_id', $patient->id)->firstOrFail();

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->get('/emr/outpatient')->assertOk()->assertSee('EMR Rawat Jalan');

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->get("/emr/outpatient/{$encounter->id}")->assertOk()->assertSee($patient->name);

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->get("/emr/outpatient/patient/{$patient->id}/history")->assertOk()->assertSee('Riwayat Rekam Medis Pasien');

        $this->actingAs($admisi)->withSession(['last_activity_ts' => time()])
            ->get('/emr/outpatient')->assertForbidden();

        $stats = $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->getJson('/dashboard/stats')->assertOk()->json();
        $this->assertGreaterThanOrEqual(1, $stats['kpis']['medical_records_count']);
    }
}
