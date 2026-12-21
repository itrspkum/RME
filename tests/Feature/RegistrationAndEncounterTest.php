<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationAndEncounterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admission_staff_can_register_existing_patient_and_generate_queue(): void
    {
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();
        $patient = Patient::query()->where('medical_record_number', '000004')->firstOrFail();
        $poli = Polyclinic::query()->where('code', 'POL-ANA')->firstOrFail();
        $doctor = Doctor::query()->where('code', 'DOK-003')->firstOrFail();

        $response = $this->actingAs($admisi)
            ->withSession(['last_activity_ts' => time()])
            ->post('/registrations', [
                'patient_mode' => 'existing',
                'patient_id' => $patient->id,
                'registration_date' => today()->toDateString(),
                'service_type' => EncounterType::RAWAT_JALAN->value,
                'polyclinic_id' => $poli->id,
                'doctor_id' => $doctor->id,
                'payment_type' => 'Umum',
                'chief_complaint_initial' => 'Batuk dan pilek 2 hari',
            ]);

        $registration = Registration::query()->where('patient_id', $patient->id)->latest('id')->firstOrFail();
        $response->assertRedirect(route('registrations.show', $registration));

        $this->assertStringStartsWith('REG-' . today()->format('Ymd') . '-', $registration->registration_number);
        $this->assertSame('POL-ANA-001', $registration->queue_code);
        $this->assertSame(EncounterStatus::ARRIVED, $registration->status);
        $this->assertNotNull($registration->encounter);
        $this->assertStringStartsWith('ENC-' . today()->format('Ymd') . '-', $registration->encounter->encounter_number);

        $this->assertDatabaseHas('audit_logs', [
            'action' => AuditAction::CREATE->value,
            'module' => 'registration',
            'auditable_id' => $registration->id,
        ]);

        // Second patient on same polyclinic increments queue to 002
        $patient2 = Patient::query()->where('medical_record_number', '000005')->firstOrFail();
        $this->actingAs($admisi)
            ->withSession(['last_activity_ts' => time()])
            ->post('/registrations', [
                'patient_mode' => 'existing',
                'patient_id' => $patient2->id,
                'registration_date' => today()->toDateString(),
                'service_type' => EncounterType::RAWAT_JALAN->value,
                'polyclinic_id' => $poli->id,
                'doctor_id' => $doctor->id,
                'payment_type' => 'BPJS',
            ]);

        $reg2 = Registration::query()->where('patient_id', $patient2->id)->latest('id')->firstOrFail();
        $this->assertSame('POL-ANA-002', $reg2->queue_code);
    }

    public function test_admission_staff_can_register_new_patient_and_visit_atomically(): void
    {
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();
        $poli = Polyclinic::query()->where('code', 'POL-UMU')->firstOrFail();

        $response = $this->actingAs($admisi)
            ->withSession(['last_activity_ts' => time()])
            ->post('/registrations', [
                'patient_mode' => 'new',
                'new_patient' => [
                    'name' => 'Pasien Baru Registrasi',
                    'nik' => '3171098765432109',
                    'birth_date' => '1992-08-10',
                    'gender' => 'P',
                    'phone' => '081233445566',
                    'address' => 'Jl. Merdeka Selatan No. 5',
                ],
                'registration_date' => today()->toDateString(),
                'service_type' => EncounterType::RAWAT_JALAN->value,
                'polyclinic_id' => $poli->id,
                'payment_type' => 'Umum',
                'chief_complaint_initial' => 'Demam mendadak',
            ]);

        $patient = Patient::query()->where('name', 'Pasien Baru Registrasi')->firstOrFail();
        $this->assertSame('000009', $patient->medical_record_number);
        $this->assertSame('3171098765432109', $patient->nik);

        $registration = Registration::query()->where('patient_id', $patient->id)->firstOrFail();
        $response->assertRedirect(route('registrations.show', $registration));
        $this->assertSame('baru', $registration->visit_type);
        $this->assertSame('POL-UMU-001', $registration->queue_code);
    }

    public function test_registration_status_lifecycle_updates_encounter_and_inpatient_room_beds(): void
    {
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();
        $patient = Patient::query()->where('medical_record_number', '000006')->firstOrFail();
        $room = Room::query()->where('room_code', 'R-VIP-01')->firstOrFail();
        $initialOccupied = $room->occupied_beds;

        $this->actingAs($admisi)
            ->withSession(['last_activity_ts' => time()])
            ->post('/registrations', [
                'patient_mode' => 'existing',
                'patient_id' => $patient->id,
                'registration_date' => today()->toDateString(),
                'service_type' => EncounterType::RAWAT_INAP->value,
                'room_id' => $room->id,
                'payment_type' => 'BPJS',
            ]);

        $registration = Registration::query()->where('patient_id', $patient->id)->latest('id')->firstOrFail();
        $this->assertSame($initialOccupied + 1, $room->fresh()->occupied_beds);

        $this->actingAs($admisi)
            ->withSession(['last_activity_ts' => time()])
            ->patch("/registrations/{$registration->id}/status", ['status' => 'in_progress'])
            ->assertRedirect();

        $this->assertSame(EncounterStatus::IN_PROGRESS, $registration->fresh()->status);
        $this->assertNotNull($registration->encounter->fresh()->started_at);

        $this->actingAs($admisi)
            ->withSession(['last_activity_ts' => time()])
            ->patch("/registrations/{$registration->id}/status", ['status' => 'finished'])
            ->assertRedirect();

        $this->assertSame(EncounterStatus::FINISHED, $registration->fresh()->status);
        $this->assertNotNull($registration->encounter->fresh()->discharged_at);
        $this->assertSame($initialOccupied, $room->fresh()->occupied_beds);
    }

    public function test_dashboard_stats_and_registration_pages_render_properly(): void
    {
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();
        $dokter = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $farmasi = User::query()->where('username', 'apt.budi')->firstOrFail();

        $this->actingAs($admisi)->withSession(['last_activity_ts' => time()])
            ->get('/registrations')->assertOk()->assertSee('Pendaftaran');

        $this->actingAs($admisi)->withSession(['last_activity_ts' => time()])
            ->get('/registrations/create')->assertOk();

        $this->actingAs($admisi)->withSession(['last_activity_ts' => time()])
            ->get('/registrations/queue')->assertOk()->assertSee('Papan Antrean');

        $firstReg = Registration::query()->firstOrFail();
        $this->actingAs($admisi)->withSession(['last_activity_ts' => time()])
            ->get("/registrations/{$firstReg->id}")->assertOk()->assertSee($firstReg->registration_number);

        // Doctor can view registrations & queue, cannot store
        $this->actingAs($dokter)->withSession(['last_activity_ts' => time()])
            ->get('/registrations')->assertOk();
        $this->actingAs($dokter)->withSession(['last_activity_ts' => time()])
            ->post('/registrations', [])->assertForbidden();

        // Pharmacy without registration.view gets 403
        $this->actingAs($farmasi)->withSession(['last_activity_ts' => time()])
            ->get('/registrations')->assertForbidden();

        // Dashboard stats reflect seeded encounters
        $stats = $this->actingAs($dokter)->withSession(['last_activity_ts' => time()])
            ->getJson('/dashboard/stats')
            ->assertOk()
            ->json();

        $this->assertGreaterThanOrEqual(3, $stats['kpis']['today_visits']);
    }
}
