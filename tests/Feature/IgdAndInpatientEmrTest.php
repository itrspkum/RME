<?php

namespace Tests\Feature;

use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Enums\IgdDisposition;
use App\Enums\TriageLevel;
use App\Models\CpptRecord;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\InpatientRecord;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Room;
use App\Models\User;
use App\Services\RegistrationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IgdAndInpatientEmrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createIgdEncounter(): Encounter
    {
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();
        $patient = Patient::query()->where('medical_record_number', '000007')->firstOrFail();
        $igdPoli = Polyclinic::query()->where('code', 'IGD')->firstOrFail();
        $doctor = Doctor::query()->where('code', 'DOK-002')->firstOrFail();

        $reg = app(RegistrationService::class)->register([
            'patient_mode' => 'existing',
            'patient_id' => $patient->id,
            'registration_date' => today()->toDateString(),
            'service_type' => EncounterType::IGD->value,
            'polyclinic_id' => $igdPoli->id,
            'doctor_id' => $doctor->id,
            'payment_type' => 'Umum',
            'chief_complaint_initial' => 'Sesak napas akut',
        ], $admisi->id);

        return $reg->encounter()->firstOrFail();
    }

    public function test_igd_triage_assessment_observation_disposition_to_inpatient_and_tte(): void
    {
        $encounter = $this->createIgdEncounter();
        $nurse = User::query()->where('username', 'ns.siti')->firstOrFail();
        $doctor = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $vipRoom = Room::query()->where('room_code', 'R-VIP-01')->firstOrFail();
        $initialOccupied = $vipRoom->occupied_beds;

        // 1. Nurse saves Merah triage
        $this->actingAs($nurse)->withSession(['last_activity_ts' => time()])
            ->put("/emr/igd/{$encounter->id}/triage", [
                'triage_level' => TriageLevel::MERAH->value,
                'arrival_mode' => 'Ambulans',
                'trauma_case' => 0,
                'airway_status' => 'Patensi Terjaga',
                'breathing_status' => 'Takipnea',
                'circulation_status' => 'Takikardia',
                'chief_complaint' => 'Sesak napas berat sejak 1 jam',
                'systolic_bp' => 95,
                'diastolic_bp' => 60,
                'heart_rate' => 118,
                'respiratory_rate' => 30,
                'spo2' => 88,
            ])->assertRedirect(route('emr.igd.show', $encounter));

        $this->assertSame(TriageLevel::MERAH, $encounter->igdTriage()->firstOrFail()->triage_level);
        $this->assertSame(EncounterStatus::IN_PROGRESS, $encounter->fresh()->status);

        // 2. Doctor saves primary assessment & observation
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->put("/emr/igd/{$encounter->id}/assessment", [
                'chief_complaint' => 'Sesak napas berat',
                'soap_assessment' => 'Asma Bronkial Eksaserbasi Akut (J45.9)',
                'soap_planning' => 'Oksigen NRM, nebulisasi bronkodilator, rawat inap.',
            ])->assertRedirect(route('emr.igd.show', $encounter));

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/igd/{$encounter->id}/observations", [
                'systolic_bp' => 105,
                'diastolic_bp' => 68,
                'heart_rate' => 102,
                'spo2' => 95,
                'emergency_action' => 'Nebulisasi Salbutamol + O2 6 Lpm',
                'response_notes' => 'SpO2 membaik menjadi 95%',
            ])->assertRedirect(route('emr.igd.show', $encounter));

        $this->assertDatabaseHas('igd_observations', [
            'encounter_id' => $encounter->id,
            'emergency_action' => 'Nebulisasi Salbutamol + O2 6 Lpm',
        ]);

        // 3. Nurse cannot TTE
        $this->actingAs($nurse)->withSession(['last_activity_ts' => time()])
            ->post("/emr/igd/{$encounter->id}/sign")
            ->assertForbidden();

        // 4. Doctor sets disposition -> Alih Rawat Inap
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->put("/emr/igd/{$encounter->id}/disposition", [
                'disposition' => IgdDisposition::RAWAT_INAP->value,
                'inpatient_room_id' => $vipRoom->id,
                'disposition_notes' => 'Perlu pemantauan intensif rawat inap',
            ])->assertRedirect(route('emr.igd.show', $encounter));

        $this->assertSame(EncounterStatus::FINISHED, $encounter->fresh()->status);
        $this->assertSame($initialOccupied + 1, $vipRoom->fresh()->occupied_beds);
        $this->assertDatabaseHas('inpatient_records', [
            'patient_id' => $encounter->patient_id,
            'room_id' => $vipRoom->id,
            'status' => 'active',
        ]);

        // 5. Doctor signs IGD record
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/igd/{$encounter->id}/sign")
            ->assertRedirect(route('emr.igd.show', $encounter));

        $this->assertTrue($encounter->medicalRecord->fresh()->is_signed);
    }

    public function test_inpatient_workflow_cppt_vitals_medications_and_discharge_releases_bed(): void
    {
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();
        $nurse = User::query()->where('username', 'ns.siti')->firstOrFail();
        $doctor = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $patient = Patient::query()->where('medical_record_number', '000008')->firstOrFail();
        $room = Room::query()->where('room_code', 'R-K2-01')->firstOrFail();
        $initialOccupied = $room->occupied_beds;

        $reg = app(RegistrationService::class)->register([
            'patient_mode' => 'existing',
            'patient_id' => $patient->id,
            'registration_date' => today()->toDateString(),
            'service_type' => EncounterType::RAWAT_INAP->value,
            'room_id' => $room->id,
            'payment_type' => 'BPJS',
        ], $admisi->id);

        $encounter = $reg->encounter()->firstOrFail();
        $this->assertSame($initialOccupied + 1, $room->fresh()->occupied_beds);

        // Save initial inpatient assessment
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->put("/emr/inpatient/{$encounter->id}/assessment", [
                'chief_complaint' => 'Demam dengue hari ke-4',
                'admission_diagnosis' => 'DBD Grade I (A91)',
                'fall_risk_level' => 'Rendah',
                'diet_plan' => 'Diet Biasa TKTP',
                'systolic_bp' => 110,
                'diastolic_bp' => 70,
                'heart_rate' => 88,
                'temperature' => 38.0,
                'spo2' => 99,
            ])->assertRedirect(route('emr.inpatient.show', $encounter));

        // Nurse adds CPPT & Doctor verifies
        $this->actingAs($nurse)->withSession(['last_activity_ts' => time()])
            ->post("/emr/inpatient/{$encounter->id}/cppt", [
                'profession' => 'Perawat',
                'subjective' => 'Mual berkurang',
                'objective' => 'TTV stabil',
                'assessment' => 'Risiko defisit cairan membaik',
                'planning' => 'Lanjut hidrasi adekuat',
            ])->assertRedirect(route('emr.inpatient.show', $encounter));

        $cppt = CpptRecord::query()->where('encounter_id', $encounter->id)->firstOrFail();
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->patch("/emr/inpatient/cppt/{$cppt->id}/verify")
            ->assertRedirect(route('emr.inpatient.show', $encounter));
        $this->assertTrue($cppt->fresh()->is_verified);

        // Add doctor instruction, vital monitoring, and medication administration
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/inpatient/{$encounter->id}/instructions", [
                'category' => 'Observasi',
                'instruction' => 'Cek trombosit ulang tiap 24 jam',
                'frequency' => 'Tiap 24 jam',
            ])->assertRedirect(route('emr.inpatient.show', $encounter));

        $this->actingAs($nurse)->withSession(['last_activity_ts' => time()])
            ->post("/emr/inpatient/{$encounter->id}/vitals", [
                'systolic_bp' => 116,
                'diastolic_bp' => 74,
                'heart_rate' => 82,
                'temperature' => 36.8,
                'spo2' => 99,
            ])->assertRedirect(route('emr.inpatient.show', $encounter));

        $this->assertGreaterThanOrEqual(2, $encounter->vitalSigns()->count());

        $this->actingAs($nurse)->withSession(['last_activity_ts' => time()])
            ->post("/emr/inpatient/{$encounter->id}/medications", [
                'medication_name' => 'Paracetamol 500 mg Tablet',
                'dose' => '500 mg',
                'route' => 'Oral',
                'status' => 'given',
            ])->assertRedirect(route('emr.inpatient.show', $encounter));

        // Discharge patient -> releases bed & finishes encounter
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/inpatient/{$encounter->id}/discharge", [
                'discharge_condition' => 'Membaik',
                'discharge_diagnosis' => 'DBD Grade I membaik',
                'discharge_summary' => 'Trombosit naik ke 160.000, bebas demam 48 jam.',
                'discharge_instructions' => 'Kontrol poli penyakit dalam 5 hari.',
            ])->assertRedirect(route('emr.inpatient.show', $encounter));

        $inpatient = InpatientRecord::query()->where('encounter_id', $encounter->id)->firstOrFail();
        $this->assertSame('discharged', $inpatient->status);
        $this->assertSame(EncounterStatus::FINISHED, $encounter->fresh()->status);
        $this->assertSame($initialOccupied, $room->fresh()->occupied_beds);
    }

    public function test_igd_and_inpatient_views_and_rbac(): void
    {
        $doctor = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();

        $igdEnc = Encounter::query()->where('encounter_type', EncounterType::IGD->value)->firstOrFail();
        $ranapEnc = Encounter::query()->where('encounter_type', EncounterType::RAWAT_INAP->value)->firstOrFail();

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->get('/emr/igd')->assertOk();
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->get("/emr/igd/{$igdEnc->id}")->assertOk();
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->get('/emr/inpatient')->assertOk();
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->get("/emr/inpatient/{$ranapEnc->id}")->assertOk();

        $this->actingAs($admisi)->withSession(['last_activity_ts' => time()])
            ->get('/emr/igd')->assertForbidden();
        $this->actingAs($admisi)->withSession(['last_activity_ts' => time()])
            ->get('/emr/inpatient')->assertForbidden();
    }
}
