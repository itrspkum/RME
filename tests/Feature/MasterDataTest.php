<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_patient_creation_generates_six_digit_rm_and_encrypts_nik(): void
    {
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();
        $expectedNextRm = str_pad((string) (((int) Patient::max('medical_record_number')) + 1), 6, '0', STR_PAD_LEFT);

        $response = $this->actingAs($admisi)
            ->withSession(['last_activity_ts' => time()])
            ->post('/master/patients', [
                'name' => 'Budi Santoso Uji',
                'nik' => '3171099988776655',
                'birth_date' => '1990-01-15',
                'gender' => 'L',
                'insurance_type' => 'BPJS',
                'insurance_number' => '0009998887776',
                'phone' => '081234567890',
            ]);

        $response->assertRedirect(route('master.patients.index'));

        $patient = Patient::query()->where('name', 'Budi Santoso Uji')->firstOrFail();
        $this->assertSame($expectedNextRm, $patient->medical_record_number);
        $this->assertSame('3171099988776655', $patient->nik);

        $rawNik = DB::table('patients')->where('id', $patient->id)->value('nik');
        $this->assertNotSame('3171099988776655', $rawNik);

        // Duplicate NIK must be rejected
        $dupResponse = $this->actingAs($admisi)
            ->withSession(['last_activity_ts' => time()])
            ->post('/master/patients', [
                'name' => 'Duplikat NIK',
                'nik' => '3171099988776655',
                'birth_date' => '1990-01-15',
                'gender' => 'L',
                'insurance_type' => 'Umum',
            ]);

        $dupResponse->assertSessionHasErrors('nik');
    }

    public function test_patient_ajax_search_works_by_rm_name_and_nik(): void
    {
        $admisi = User::query()->where('username', 'admisi.rina')->firstOrFail();

        $this->actingAs($admisi)
            ->withSession(['last_activity_ts' => time()])
            ->getJson('/master/patients/search?q=000001')
            ->assertOk()
            ->assertJsonFragment(['medical_record_number' => '000001', 'name' => 'Ahmad Fauzi']);

        $firstPatient = Patient::query()->where('medical_record_number', '000001')->firstOrFail();

        $this->actingAs($admisi)
            ->withSession(['last_activity_ts' => time()])
            ->getJson('/master/patients/search?q=' . $firstPatient->nik)
            ->assertOk()
            ->assertJsonFragment(['medical_record_number' => '000001']);
    }

    public function test_admin_can_crud_polyclinic_room_doctor_and_clinical_catalogs(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post('/master/polyclinics', [
                'code' => 'POL-GIGI',
                'name' => 'Poliklinik Gigi & Mulut',
                'department' => 'Rawat Jalan',
                'daily_quota' => 30,
            ])->assertRedirect(route('master.polyclinics.index'));

        $poli = Polyclinic::query()->where('code', 'POL-GIGI')->firstOrFail();

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post('/master/doctors', [
                'polyclinic_id' => $poli->id,
                'code' => 'DR-0099',
                'name' => 'drg. Sari Indah',
                'specialization' => 'Dokter Gigi',
                'consultation_fee' => 125000,
            ])->assertRedirect(route('master.doctors.index'));

        $this->assertDatabaseHas('doctors', ['code' => 'DR-0099']);

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post('/master/rooms', [
                'polyclinic_id' => $poli->id,
                'room_code' => 'R-GIGI-1',
                'name' => 'Ruang Poli Gigi 1',
                'room_type' => 'poli',
                'bed_capacity' => 1,
                'occupied_beds' => 0,
                'daily_tariff' => 0,
            ])->assertRedirect(route('master.rooms.index'));

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post('/master/medications', [
                'code' => 'OBT-9999',
                'kfa_code' => '92009999',
                'name' => 'Ibuprofen 400 mg',
                'dosage_form' => 'Tablet',
                'unit' => 'Tablet',
                'stock' => 100,
                'min_stock' => 10,
                'price' => 1000,
            ])->assertRedirect(route('master.medications.index'));

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post('/master/lab-tests', [
                'code' => 'LAB-999',
                'loinc_code' => '2093-3',
                'name' => 'Kolesterol Total',
                'category' => 'Kimia Klinik',
                'specimen_type' => 'Serum',
                'tariff' => 45000,
            ])->assertRedirect(route('master.lab-tests.index'));

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post('/master/radiology-tests', [
                'code' => 'RAD-999',
                'name' => 'Panoramic Gigi',
                'modality' => 'X-Ray',
                'tariff' => 190000,
            ])->assertRedirect(route('master.radiology-tests.index'));
    }

    public function test_admin_can_import_icd10_csv(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $csvContent = "code,name_en,name_id,chapter\nB20,HIV disease,Penyakit HIV,I\nK35.8,Acute appendicitis,Apendisitis akut,XI\n";
        $file = UploadedFile::fake()->createWithContent('icd10.csv', $csvContent);

        $this->actingAs($admin)->withSession(['last_activity_ts' => time()])
            ->post('/master/icd/import', [
                'type' => 'icd10',
                'csv_file' => $file,
            ])->assertRedirect(route('master.icd.index', ['tab' => 'icd10']));

        $this->assertDatabaseHas('icd10_codes', ['code' => 'B20']);
        $this->assertDatabaseHas('icd10_codes', ['code' => 'K35.8']);
    }

    public function test_rbac_prevents_doctor_from_modifying_master_data_while_allowing_view(): void
    {
        $dokter = User::query()->where('username', 'dr.hendra')->firstOrFail();

        $this->actingAs($dokter)->withSession(['last_activity_ts' => time()])
            ->get('/master/patients')
            ->assertOk();

        $this->actingAs($dokter)->withSession(['last_activity_ts' => time()])
            ->get('/master/icd')
            ->assertOk();

        $this->actingAs($dokter)->withSession(['last_activity_ts' => time()])
            ->post('/master/polyclinics', [
                'code' => 'POL-ERR',
                'name' => 'Tidak Boleh',
                'daily_quota' => 10,
            ])->assertForbidden();
    }

    public function test_all_master_data_index_pages_render_without_error(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $urls = [
            '/master',
            '/master/patients',
            '/master/doctors',
            '/master/practitioners',
            '/master/polyclinics',
            '/master/rooms',
            '/master/facilities',
            '/master/medications',
            '/master/actions',
            '/master/icd?tab=icd10',
            '/master/icd?tab=icd9cm',
            '/master/lab-tests',
            '/master/radiology-tests',
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)
                ->withSession(['last_activity_ts' => time()])
                ->get($url)
                ->assertOk();
        }
    }
}
