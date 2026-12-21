<?php

namespace Database\Seeders;

use App\Models\Icd10Code;
use App\Models\Icd9cmCode;
use App\Models\LaboratoryTest;
use App\Models\MedicalAction;
use App\Models\Medication;
use App\Models\Polyclinic;
use App\Models\RadiologyTest;
use Illuminate\Database\Seeder;

class MasterClinicalCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $polyclinics = Polyclinic::query()->pluck('id', 'code');

        $medications = [
            ['code' => 'OBT-001', 'kfa_code' => '93000101', 'name' => 'Paracetamol 500 mg Tablet', 'generic_name' => 'Paracetamol', 'dosage_form' => 'Tablet', 'strength' => '500 mg', 'unit' => 'Tablet', 'category' => 'Analgesik & Antipiretik', 'stock' => 1200, 'min_stock' => 200, 'price' => 500, 'is_formulary' => true],
            ['code' => 'OBT-002', 'kfa_code' => '93000102', 'name' => 'Amoxicillin 500 mg Kapsul', 'generic_name' => 'Amoxicillin', 'dosage_form' => 'Kapsul', 'strength' => '500 mg', 'unit' => 'Kapsul', 'category' => 'Antibiotik', 'stock' => 850, 'min_stock' => 150, 'price' => 1200, 'is_formulary' => true],
            ['code' => 'OBT-003', 'kfa_code' => '93000103', 'name' => 'Amlodipine 5 mg Tablet', 'generic_name' => 'Amlodipine Besylate', 'dosage_form' => 'Tablet', 'strength' => '5 mg', 'unit' => 'Tablet', 'category' => 'Antihipertensi', 'stock' => 950, 'min_stock' => 150, 'price' => 900, 'is_formulary' => true],
            ['code' => 'OBT-004', 'kfa_code' => '93000104', 'name' => 'Metformin 500 mg Tablet', 'generic_name' => 'Metformin HCl', 'dosage_form' => 'Tablet', 'strength' => '500 mg', 'unit' => 'Tablet', 'category' => 'Antidiabetik', 'stock' => 1100, 'min_stock' => 200, 'price' => 700, 'is_formulary' => true],
            ['code' => 'OBT-005', 'kfa_code' => '93000105', 'name' => 'Omeprazole 20 mg Kapsul', 'generic_name' => 'Omeprazole', 'dosage_form' => 'Kapsul', 'strength' => '20 mg', 'unit' => 'Kapsul', 'category' => 'Gastrointestinal', 'stock' => 740, 'min_stock' => 120, 'price' => 1500, 'is_formulary' => true],
            ['code' => 'OBT-006', 'kfa_code' => '93000106', 'name' => 'Cetirizine 10 mg Tablet', 'generic_name' => 'Cetirizine HCl', 'dosage_form' => 'Tablet', 'strength' => '10 mg', 'unit' => 'Tablet', 'category' => 'Antihistamin', 'stock' => 600, 'min_stock' => 100, 'price' => 800, 'is_formulary' => true],
            ['code' => 'OBT-007', 'kfa_code' => '93000107', 'name' => 'Salbutamol 2 mg Tablet', 'generic_name' => 'Salbutamol Sulfate', 'dosage_form' => 'Tablet', 'strength' => '2 mg', 'unit' => 'Tablet', 'category' => 'Bronkodilator', 'stock' => 45, 'min_stock' => 60, 'price' => 650, 'is_formulary' => true],
            ['code' => 'OBT-008', 'kfa_code' => '93000108', 'name' => 'Ibuprofen 400 mg Tablet', 'generic_name' => 'Ibuprofen', 'dosage_form' => 'Tablet', 'strength' => '400 mg', 'unit' => 'Tablet', 'category' => 'NSAID', 'stock' => 520, 'min_stock' => 100, 'price' => 750, 'is_formulary' => true],
            ['code' => 'OBT-009', 'kfa_code' => '93000109', 'name' => 'Paracetamol Sirup 120 mg/5 mL', 'generic_name' => 'Paracetamol', 'dosage_form' => 'Sirup', 'strength' => '120 mg/5 mL', 'unit' => 'Botol', 'category' => 'Analgesik & Antipiretik', 'stock' => 180, 'min_stock' => 40, 'price' => 12500, 'is_formulary' => true],
            ['code' => 'OBT-010', 'kfa_code' => '93000110', 'name' => 'Ceftriaxone 1 g Injeksi', 'generic_name' => 'Ceftriaxone Sodium', 'dosage_form' => 'Injeksi', 'strength' => '1 g', 'unit' => 'Vial', 'category' => 'Antibiotik', 'stock' => 25, 'min_stock' => 40, 'price' => 22000, 'is_formulary' => true],
            ['code' => 'OBT-011', 'kfa_code' => '93000111', 'name' => 'NaCl 0.9% 500 mL Infus', 'generic_name' => 'Sodium Chloride 0.9%', 'dosage_form' => 'Infus', 'strength' => '0.9%', 'unit' => 'Kolf', 'category' => 'Cairan Infus', 'stock' => 320, 'min_stock' => 80, 'price' => 15000, 'is_formulary' => true],
            ['code' => 'OBT-012', 'kfa_code' => '93000112', 'name' => 'Simvastatin 10 mg Tablet', 'generic_name' => 'Simvastatin', 'dosage_form' => 'Tablet', 'strength' => '10 mg', 'unit' => 'Tablet', 'category' => 'Dislipidemia', 'stock' => 540, 'min_stock' => 100, 'price' => 1100, 'is_formulary' => true],
        ];

        foreach ($medications as $med) {
            Medication::query()->updateOrCreate(
                ['code' => $med['code']],
                array_merge($med, ['is_active' => true])
            );
        }

        $actions = [
            ['code' => 'TND-001', 'icd9cm_code' => '89.03', 'name' => 'Konsultasi & Pemeriksaan Dokter Umum', 'category' => 'Konsultasi', 'polyclinic_id' => $polyclinics['POL-UMU'] ?? null, 'tariff' => 75000],
            ['code' => 'TND-002', 'icd9cm_code' => '89.03', 'name' => 'Konsultasi Dokter Spesialis', 'category' => 'Konsultasi', 'polyclinic_id' => $polyclinics['POL-INT'] ?? null, 'tariff' => 150000],
            ['code' => 'TND-003', 'icd9cm_code' => '99.18', 'name' => 'Pemasangan Infus Intravena (IV Line)', 'category' => 'Tindakan Keperawatan', 'polyclinic_id' => $polyclinics['IGD'] ?? null, 'tariff' => 85000],
            ['code' => 'TND-004', 'icd9cm_code' => '86.59', 'name' => 'Perawatan Luka Sederhana / Ganti Verban', 'category' => 'Tindakan Bedah Minor', 'polyclinic_id' => $polyclinics['POL-BED'] ?? null, 'tariff' => 95000],
            ['code' => 'TND-005', 'icd9cm_code' => '86.59', 'name' => 'Hecting / Jahit Luka (1–5 Jahitan)', 'category' => 'Tindakan IGD', 'polyclinic_id' => $polyclinics['IGD'] ?? null, 'tariff' => 180000],
            ['code' => 'TND-006', 'icd9cm_code' => '93.94', 'name' => 'Terapi Nebulisasi', 'category' => 'Tindakan Respirasi', 'polyclinic_id' => $polyclinics['IGD'] ?? null, 'tariff' => 90000],
            ['code' => 'TND-007', 'icd9cm_code' => '89.52', 'name' => 'Pemeriksaan Elektrokardiografi (EKG)', 'category' => 'Diagnostik Jantung', 'polyclinic_id' => $polyclinics['POL-JAN'] ?? null, 'tariff' => 110000],
            ['code' => 'TND-008', 'icd9cm_code' => '88.78', 'name' => 'USG Obstetri / Kehamilan', 'category' => 'Tindakan Kebidanan', 'polyclinic_id' => $polyclinics['POL-OBG'] ?? null, 'tariff' => 220000],
        ];

        foreach ($actions as $action) {
            MedicalAction::query()->updateOrCreate(
                ['code' => $action['code']],
                array_merge($action, ['is_active' => true])
            );
        }

        $icd10Codes = [
            ['code' => 'A01.0', 'name_en' => 'Typhoid fever', 'name_id' => 'Demam tifoid', 'chapter' => 'Bab I: Penyakit Infeksi & Parasit'],
            ['code' => 'A09', 'name_en' => 'Infectious gastroenteritis and colitis, unspecified', 'name_id' => 'Gastroenteritis dan kolitis infeksius (diare akut)', 'chapter' => 'Bab I: Penyakit Infeksi & Parasit'],
            ['code' => 'A90', 'name_en' => 'Dengue fever [classical dengue]', 'name_id' => 'Demam dengue', 'chapter' => 'Bab I: Penyakit Infeksi & Parasit'],
            ['code' => 'A91', 'name_en' => 'Dengue haemorrhagic fever', 'name_id' => 'Demam berdarah dengue (DBD)', 'chapter' => 'Bab I: Penyakit Infeksi & Parasit'],
            ['code' => 'E11.9', 'name_en' => 'Type 2 diabetes mellitus without complications', 'name_id' => 'Diabetes melitus tipe 2 tanpa komplikasi', 'chapter' => 'Bab IV: Endokrin, Nutrisi & Metabolik'],
            ['code' => 'E78.0', 'name_en' => 'Pure hypercholesterolaemia', 'name_id' => 'Hiperkolesterolemia murni', 'chapter' => 'Bab IV: Endokrin, Nutrisi & Metabolik'],
            ['code' => 'I10', 'name_en' => 'Essential (primary) hypertension', 'name_id' => 'Hipertensi esensial (primer)', 'chapter' => 'Bab IX: Sistem Sirkulasi'],
            ['code' => 'I20.9', 'name_en' => 'Angina pectoris, unspecified', 'name_id' => 'Angina pektoris', 'chapter' => 'Bab IX: Sistem Sirkulasi'],
            ['code' => 'I50.9', 'name_en' => 'Heart failure, unspecified', 'name_id' => 'Gagal jantung', 'chapter' => 'Bab IX: Sistem Sirkulasi'],
            ['code' => 'I63.9', 'name_en' => 'Cerebral infarction, unspecified', 'name_id' => 'Stroke iskemik / infark serebral', 'chapter' => 'Bab IX: Sistem Sirkulasi'],
            ['code' => 'J00', 'name_en' => 'Acute nasopharyngitis [common cold]', 'name_id' => 'Nasofaringitis akut (pilek biasa)', 'chapter' => 'Bab X: Sistem Pernapasan'],
            ['code' => 'J06.9', 'name_en' => 'Acute upper respiratory infection, unspecified', 'name_id' => 'Infeksi saluran pernapasan akut (ISPA)', 'chapter' => 'Bab X: Sistem Pernapasan'],
            ['code' => 'J18.9', 'name_en' => 'Pneumonia, unspecified', 'name_id' => 'Pneumonia tidak spesifik', 'chapter' => 'Bab X: Sistem Pernapasan'],
            ['code' => 'J45.9', 'name_en' => 'Asthma, unspecified', 'name_id' => 'Asma bronkial', 'chapter' => 'Bab X: Sistem Pernapasan'],
            ['code' => 'K21.9', 'name_en' => 'Gastro-oesophageal reflux disease without oesophagitis', 'name_id' => 'GERD tanpa esofagitis', 'chapter' => 'Bab XI: Sistem Pencernaan'],
            ['code' => 'K29.7', 'name_en' => 'Gastritis, unspecified', 'name_id' => 'Gastritis', 'chapter' => 'Bab XI: Sistem Pencernaan'],
            ['code' => 'K30', 'name_en' => 'Functional dyspepsia', 'name_id' => 'Dispepsia fungsional', 'chapter' => 'Bab XI: Sistem Pencernaan'],
            ['code' => 'N39.0', 'name_en' => 'Urinary tract infection, site not specified', 'name_id' => 'Infeksi saluran kemih (ISK)', 'chapter' => 'Bab XIV: Sistem Genitourinari'],
            ['code' => 'O80', 'name_en' => 'Single spontaneous delivery', 'name_id' => 'Persalinan normal spontan tunggal', 'chapter' => 'Bab XV: Kehamilan & Persalinan'],
            ['code' => 'R50.9', 'name_en' => 'Fever, unspecified', 'name_id' => 'Demam tidak spesifik', 'chapter' => 'Bab XVIII: Gejala & Tanda Klinis'],
            ['code' => 'R51', 'name_en' => 'Headache', 'name_id' => 'Nyeri kepala / sefalgia', 'chapter' => 'Bab XVIII: Gejala & Tanda Klinis'],
            ['code' => 'S06.0', 'name_en' => 'Concussion', 'name_id' => 'Cedera kepala ringan / komosio serebri', 'chapter' => 'Bab XIX: Cedera & Keracunan'],
            ['code' => 'Z34.9', 'name_en' => 'Supervision of normal pregnancy, unspecified', 'name_id' => 'Kontrol kehamilan normal (ANC)', 'chapter' => 'Bab XXI: Faktor Status Kesehatan'],
        ];

        foreach ($icd10Codes as $icd) {
            Icd10Code::query()->updateOrCreate(
                ['code' => $icd['code']],
                array_merge($icd, ['is_active' => true])
            );
        }

        $icd9cmCodes = [
            ['code' => '87.44', 'name_en' => 'Routine chest x-ray, so described', 'name_id' => 'Foto rontgen dada rutin (Thorax)', 'chapter' => 'Prosedur Diagnostik Radiologi'],
            ['code' => '88.78', 'name_en' => 'Diagnostic ultrasound of gravid uterus', 'name_id' => 'USG kehamilan / uterus gravid', 'chapter' => 'Prosedur Diagnostik USG'],
            ['code' => '89.03', 'name_en' => 'Interview and evaluation, described as comprehensive', 'name_id' => 'Konsultasi dan evaluasi medis komprehensif', 'chapter' => 'Evaluasi & Konsultasi Medis'],
            ['code' => '89.52', 'name_en' => 'Electrocardiogram', 'name_id' => 'Elektrokardiogram (EKG)', 'chapter' => 'Diagnostik Kardiologi'],
            ['code' => '90.59', 'name_en' => 'Other microscopic examination of blood', 'name_id' => 'Pemeriksaan laboratorium darah lengkap', 'chapter' => 'Pemeriksaan Laboratorium'],
            ['code' => '93.94', 'name_en' => 'Respiratory medication administered by nebulizer', 'name_id' => 'Terapi inhalasi nebulizer', 'chapter' => 'Terapi Respirasi'],
            ['code' => '96.04', 'name_en' => 'Insertion of endotracheal tube', 'name_id' => 'Intubasi endotrakeal', 'chapter' => 'Prosedur Resusitasi'],
            ['code' => '99.18', 'name_en' => 'Injection or infusion of electrolytes', 'name_id' => 'Pemasangan infus / cairan elektrolit', 'chapter' => 'Terapi Infus & Injeksi'],
            ['code' => '99.21', 'name_en' => 'Injection of antibiotic', 'name_id' => 'Injeksi antibiotik', 'chapter' => 'Terapi Infus & Injeksi'],
            ['code' => '86.59', 'name_en' => 'Closure of skin and subcutaneous tissue of other sites', 'name_id' => 'Penjahitan luka kulit / perawatan luka', 'chapter' => 'Bedah Minor & Integumen'],
        ];

        foreach ($icd9cmCodes as $icd) {
            Icd9cmCode::query()->updateOrCreate(
                ['code' => $icd['code']],
                array_merge($icd, ['is_active' => true])
            );
        }

        $labTests = [
            ['code' => 'LAB-001', 'loinc_code' => '718-7', 'name' => 'Hemoglobin (Hb)', 'category' => 'Hematologi', 'specimen_type' => 'Darah EDTA', 'unit' => 'g/dL', 'normal_range' => '12.0 - 16.0', 'tariff' => 35000],
            ['code' => 'LAB-002', 'loinc_code' => '6690-2', 'name' => 'Hitung Leukosit (WBC)', 'category' => 'Hematologi', 'specimen_type' => 'Darah EDTA', 'unit' => '10^3/uL', 'normal_range' => '4.0 - 10.0', 'tariff' => 35000],
            ['code' => 'LAB-003', 'loinc_code' => '777-3', 'name' => 'Hitung Trombosit (PLT)', 'category' => 'Hematologi', 'specimen_type' => 'Darah EDTA', 'unit' => '10^3/uL', 'normal_range' => '150 - 400', 'tariff' => 35000],
            ['code' => 'LAB-004', 'loinc_code' => '58410-2', 'name' => 'Darah Lengkap (CBC)', 'category' => 'Hematologi', 'specimen_type' => 'Darah EDTA', 'unit' => 'Panel', 'normal_range' => 'Sesuai parameter', 'tariff' => 95000],
            ['code' => 'LAB-005', 'loinc_code' => '2345-7', 'name' => 'Glukosa Darah Sewaktu (GDS)', 'category' => 'Kimia Klinik', 'specimen_type' => 'Serum / Plasma', 'unit' => 'mg/dL', 'normal_range' => '< 200', 'tariff' => 30000],
            ['code' => 'LAB-006', 'loinc_code' => '1558-6', 'name' => 'Glukosa Darah Puasa (GDP)', 'category' => 'Kimia Klinik', 'specimen_type' => 'Serum / Plasma', 'unit' => 'mg/dL', 'normal_range' => '70 - 99', 'tariff' => 35000],
            ['code' => 'LAB-007', 'loinc_code' => '2093-3', 'name' => 'Kolesterol Total', 'category' => 'Kimia Klinik', 'specimen_type' => 'Serum', 'unit' => 'mg/dL', 'normal_range' => '< 200', 'tariff' => 45000],
            ['code' => 'LAB-008', 'loinc_code' => '2160-0', 'name' => 'Kreatinin Darah', 'category' => 'Fungsi Ginjal', 'specimen_type' => 'Serum', 'unit' => 'mg/dL', 'normal_range' => '0.6 - 1.3', 'tariff' => 45000],
            ['code' => 'LAB-009', 'loinc_code' => '1742-6', 'name' => 'SGOT (AST)', 'category' => 'Fungsi Hati', 'specimen_type' => 'Serum', 'unit' => 'U/L', 'normal_range' => '< 35', 'tariff' => 45000],
            ['code' => 'LAB-010', 'loinc_code' => '5767-9', 'name' => 'Urinalisis Lengkap', 'category' => 'Urinalisis', 'specimen_type' => 'Urin Sewaktu', 'unit' => 'Panel', 'normal_range' => 'Negatif / Normal', 'tariff' => 55000],
        ];

        foreach ($labTests as $test) {
            LaboratoryTest::query()->updateOrCreate(
                ['code' => $test['code']],
                array_merge($test, ['is_active' => true])
            );
        }

        $radTests = [
            ['code' => 'RAD-001', 'loinc_code' => '30746-2', 'name' => 'Foto Thorax PA / AP', 'modality' => 'X-Ray', 'tariff' => 140000],
            ['code' => 'RAD-002', 'loinc_code' => '30704-1', 'name' => 'Foto Polos Abdomen (BNO)', 'modality' => 'X-Ray', 'tariff' => 165000],
            ['code' => 'RAD-003', 'loinc_code' => '36643-5', 'name' => 'Foto Ekstremitas (AP / Lateral)', 'modality' => 'X-Ray', 'tariff' => 150000],
            ['code' => 'RAD-004', 'loinc_code' => '24648-8', 'name' => 'USG Abdomen Lengkap', 'modality' => 'USG', 'tariff' => 320000],
            ['code' => 'RAD-005', 'loinc_code' => '24627-2', 'name' => 'CT-Scan Kepala Non-Kontras', 'modality' => 'CT-Scan', 'tariff' => 950000],
            ['code' => 'RAD-006', 'loinc_code' => '11524-6', 'name' => 'EKG 12 Lead Diagnostik', 'modality' => 'EKG', 'tariff' => 110000],
        ];

        foreach ($radTests as $test) {
            RadiologyTest::query()->updateOrCreate(
                ['code' => $test['code']],
                array_merge($test, ['is_active' => true])
            );
        }
    }
}
