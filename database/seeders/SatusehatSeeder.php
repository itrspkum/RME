<?php

namespace Database\Seeders;

use App\Enums\EncounterType;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\SatusehatConfiguration;
use App\Models\SatusehatLog;
use App\Models\User;
use App\Services\Satusehat\SatusehatAuthService;
use App\Services\Satusehat\SatusehatDispatcherService;
use Illuminate\Database\Seeder;

class SatusehatSeeder extends Seeder
{
    public function run(): void
    {
        SatusehatConfiguration::query()->firstOrCreate(
            ['environment' => 'sandbox'],
            [
                'organization_id' => '10000001',
                'auth_url' => SatusehatAuthService::SANDBOX_AUTH_URL,
                'fhir_base_url' => SatusehatAuthService::SANDBOX_FHIR_URL,
                'simulation_mode' => true,
                'is_active' => true,
            ]
        );

        SatusehatConfiguration::query()->firstOrCreate(
            ['environment' => 'production'],
            [
                'organization_id' => '',
                'auth_url' => SatusehatAuthService::PROD_AUTH_URL,
                'fhir_base_url' => SatusehatAuthService::PROD_FHIR_URL,
                'simulation_mode' => false,
                'is_active' => false,
            ]
        );

        if (SatusehatLog::query()->exists()) {
            return;
        }

        $admin = User::query()->where('username', 'admin')->first();
        $dispatcher = app(SatusehatDispatcherService::class);

        $patient = Patient::query()->where('medical_record_number', '000001')->first();
        $doctor = Doctor::query()->where('code', 'DOK-001')->first();
        $outpatientEnc = Encounter::query()->where('encounter_type', EncounterType::RAWAT_JALAN->value)->first();

        if ($patient && $patient->nik && ! $patient->ihs_number) {
            $dispatcher->lookupPatientIhs($patient, $admin);
        }

        if ($doctor && $doctor->nik && ! $doctor->ihs_number) {
            $dispatcher->lookupDoctorIhs($doctor, $admin);
        }

        if ($outpatientEnc) {
            $dispatcher->syncEncounterBundle($outpatientEnc, $admin);
        }
    }
}
