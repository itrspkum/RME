<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            HospitalSettingSeeder::class,
            UserSeeder::class,
            MasterFacilityAndRoomSeeder::class,
            MasterStaffAndPatientSeeder::class,
            MasterClinicalCatalogSeeder::class,
            RegistrationSeeder::class,
            OutpatientEmrSeeder::class,
            IgdAndInpatientEmrSeeder::class,
            ClinicalOrdersAndSupportSeeder::class,
            MedicalDocumentSeeder::class,
            CasemixParserProfileSeeder::class,
            SatusehatSeeder::class,
            ExecutiveManagementSeeder::class,
        ]);
    }
}
