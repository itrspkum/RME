<?php

namespace Tests\Feature;

use App\Enums\EncounterType;
use App\Models\Encounter;
use App\Models\Icd10Code;
use App\Models\Icd9cmCode;
use App\Models\LaboratoryOrder;
use App\Models\LaboratoryTest;
use App\Models\MedicalAction;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Prescription;
use App\Models\RadiologyOrder;
use App\Models\RadiologyTest;
use App\Models\User;
use App\Services\RegistrationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicalOrdersAndSupportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createEncounter(): Encounter
    {
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();
        $patient = Patient::query()->where('medical_record_number', '000004')->firstOrFail();
        $poli = Polyclinic::query()->where('code', 'POL-UMU')->firstOrFail();

        $reg = app(RegistrationService::class)->register([
            'patient_mode' => 'existing',
            'patient_id' => $patient->id,
            'registration_date' => today()->toDateString(),
            'service_type' => EncounterType::RAWAT_JALAN->value,
            'polyclinic_id' => $poli->id,
            'payment_type' => 'Umum',
        ], $admisi->id);

        return $reg->encounter()->firstOrFail();
    }

    public function test_doctor_can_record_diagnosis_procedure_prescription_lab_and_radiology_orders(): void
    {
        $encounter = $this->createEncounter();
        $doctor = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $icd10 = Icd10Code::query()->where('code', 'J06.9')->firstOrFail();
        $action = MedicalAction::query()->where('code', 'TND-001')->firstOrFail();
        $icd9 = Icd9cmCode::query()->where('code', '89.03')->firstOrFail();
        $med = Medication::query()->where('code', 'OBT-001')->firstOrFail();
        $labTest = LaboratoryTest::query()->where('code', 'LAB-005')->firstOrFail();
        $radTest = RadiologyTest::query()->where('code', 'RAD-001')->firstOrFail();

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/orders/{$encounter->id}/diagnoses", [
                'icd10_id' => $icd10->id,
                'diagnosis_type' => 'primary',
                'clinical_notes' => 'ISPA akut',
            ])->assertRedirect();

        $this->assertDatabaseHas('diagnosis_details', [
            'encounter_id' => $encounter->id,
            'icd10_code' => 'J06.9',
            'diagnosis_type' => 'primary',
        ]);

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/orders/{$encounter->id}/procedures", [
                'medical_action_id' => $action->id,
                'icd9cm_id' => $icd9->id,
                'quantity' => 1,
            ])->assertRedirect();

        $this->assertDatabaseHas('procedures', [
            'encounter_id' => $encounter->id,
            'icd9cm_code' => '89.03',
        ]);

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/orders/{$encounter->id}/prescriptions", [
                'notes' => 'Obat rawat jalan',
                'items' => [[
                    'medication_id' => $med->id,
                    'frequency' => '3x1 sesudah makan',
                    'route' => 'Oral',
                    'quantity' => 12,
                ]],
            ])->assertRedirect();

        $this->assertDatabaseHas('prescriptions', [
            'encounter_id' => $encounter->id,
            'status' => 'pending',
        ]);

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/orders/{$encounter->id}/lab", [
                'test_ids' => [$labTest->id],
                'priority' => 'routine',
                'clinical_notes' => 'Cek GDS',
            ])->assertRedirect();

        $this->assertDatabaseHas('laboratory_orders', [
            'encounter_id' => $encounter->id,
            'status' => 'ordered',
        ]);

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/orders/{$encounter->id}/radiology", [
                'test_ids' => [$radTest->id],
                'priority' => 'cito',
                'clinical_indication' => 'Batuk persisten',
            ])->assertRedirect();

        $this->assertDatabaseHas('radiology_orders', [
            'encounter_id' => $encounter->id,
            'priority' => 'cito',
            'status' => 'ordered',
        ]);
    }

    public function test_pharmacy_verify_and_dispense_updates_stock_and_guards_insufficient_stock(): void
    {
        $encounter = $this->createEncounter();
        $doctor = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $pharmacy = User::query()->where('username', 'apt.budi')->firstOrFail();
        $med = Medication::query()->where('code', 'OBT-007')->firstOrFail(); // stock 45
        $initialStock = $med->stock;

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/orders/{$encounter->id}/prescriptions", [
                'items' => [[
                    'medication_id' => $med->id,
                    'frequency' => '3x1',
                    'quantity' => 10,
                ]],
            ])->assertRedirect();

        $rx = Prescription::query()->where('encounter_id', $encounter->id)->firstOrFail();
        $detail = $rx->details()->firstOrFail();

        $this->actingAs($pharmacy)->withSession(['last_activity_ts' => time()])
            ->patch("/support/pharmacy/{$rx->id}/verify")
            ->assertRedirect();
        $this->assertSame('verified', $rx->fresh()->status);

        // Attempting to dispense more than stock (e.g. 999) must fail
        $this->actingAs($pharmacy)->withSession(['last_activity_ts' => time()])
            ->post("/support/pharmacy/{$rx->id}/dispense", [
                'quantities' => [$detail->id => 999],
            ])->assertSessionHasErrors('stock');
        $this->assertSame($initialStock, $med->fresh()->stock);

        // Valid dispense
        $this->actingAs($pharmacy)->withSession(['last_activity_ts' => time()])
            ->post("/support/pharmacy/{$rx->id}/dispense", [
                'quantities' => [$detail->id => 10],
            ])->assertRedirect();

        $this->assertSame('dispensed', $rx->fresh()->status);
        $this->assertSame($initialStock - 10, $med->fresh()->stock);
        $this->assertSame(10, $detail->fresh()->dispensed_quantity);
    }

    public function test_lab_and_radiology_fulfillment_and_rbac(): void
    {
        $encounter = $this->createEncounter();
        $doctor = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $labUser = User::query()->where('username', 'lab.dewi')->firstOrFail();
        $radUser = User::query()->where('username', 'rad.agus')->firstOrFail();
        $pharmacy = User::query()->where('username', 'apt.budi')->firstOrFail();

        $labTest = LaboratoryTest::query()->where('code', 'LAB-005')->firstOrFail();
        $radTest = RadiologyTest::query()->where('code', 'RAD-001')->firstOrFail();

        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/orders/{$encounter->id}/lab", ['test_ids' => [$labTest->id], 'priority' => 'routine']);
        $this->actingAs($doctor)->withSession(['last_activity_ts' => time()])
            ->post("/emr/orders/{$encounter->id}/radiology", ['test_ids' => [$radTest->id], 'priority' => 'routine']);

        $labOrder = LaboratoryOrder::query()->where('encounter_id', $encounter->id)->firstOrFail();
        $labRes = $labOrder->results()->firstOrFail();

        $this->actingAs($labUser)->withSession(['last_activity_ts' => time()])
            ->patch("/support/lab/{$labOrder->id}/take-sample")->assertRedirect();
        $this->actingAs($labUser)->withSession(['last_activity_ts' => time()])
            ->put("/support/lab/{$labOrder->id}/results", [
                'results' => [
                    $labRes->id => [
                        'result_value' => '245',
                        'is_abnormal' => 1,
                        'interpretation' => 'Hiperglikemia',
                    ],
                ],
            ])->assertRedirect();

        $this->assertSame('completed', $labOrder->fresh()->status);
        $this->assertTrue($labRes->fresh()->is_abnormal);

        $radOrder = RadiologyOrder::query()->where('encounter_id', $encounter->id)->firstOrFail();
        $radRes = $radOrder->results()->firstOrFail();

        $this->actingAs($radUser)->withSession(['last_activity_ts' => time()])
            ->patch("/support/radiology/{$radOrder->id}/start")->assertRedirect();
        $this->actingAs($radUser)->withSession(['last_activity_ts' => time()])
            ->put("/support/radiology/{$radOrder->id}/results", [
                'results' => [
                    $radRes->id => [
                        'findings' => 'Cor dan pulmo dalam batas normal.',
                        'impression' => 'Foto thorax normal.',
                    ],
                ],
            ])->assertRedirect();

        $this->assertSame('completed', $radOrder->fresh()->status);
        $this->assertSame('Foto thorax normal.', $radRes->fresh()->impression);

        // RBAC checks
        $this->actingAs($pharmacy)->withSession(['last_activity_ts' => time()])
            ->get('/support/pharmacy')->assertOk();
        $this->actingAs($pharmacy)->withSession(['last_activity_ts' => time()])
            ->get('/support/lab')->assertForbidden();
        $this->actingAs($labUser)->withSession(['last_activity_ts' => time()])
            ->get('/support/radiology')->assertForbidden();
    }
}
