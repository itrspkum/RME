<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Practitioner;
use App\Models\User;
use App\Traits\HasEncryptedNik;
use Illuminate\Database\Seeder;

class MasterStaffAndPatientSeeder extends Seeder
{
    public function run(): void
    {
        $polyclinics = Polyclinic::query()->pluck('id', 'code');
        $users = User::query()->pluck('id', 'username');

        $doctors = [
            [
                'code' => 'DOK-001',
                'user_id' => $users['dr.hendra'] ?? null,
                'polyclinic_id' => $polyclinics['POL-INT'] ?? null,
                'name' => 'dr. Hendra Wijaya, Sp.PD',
                'specialization' => 'Spesialis Penyakit Dalam',
                'nik' => '3171011205840001',
                'nip' => '198405122015031002',
                'sip' => '503/SIP-DR/2025/00142',
                'str_number' => '3111401325140012',
                'phone' => '081100000002',
                'email' => 'hendra.wijaya@simrs.local',
                'consultation_fee' => 150000,
            ],
            [
                'code' => 'DOK-002',
                'user_id' => null,
                'polyclinic_id' => $polyclinics['POL-UMU'] ?? null,
                'name' => 'dr. Dimas Pratama',
                'specialization' => 'Dokter Umum',
                'nik' => '3171021807910002',
                'nip' => '199107182019031004',
                'sip' => '503/SIP-DR/2025/00201',
                'str_number' => '3111100225190201',
                'phone' => '081280001002',
                'email' => 'dimas.pratama@simrs.local',
                'consultation_fee' => 75000,
            ],
            [
                'code' => 'DOK-003',
                'user_id' => null,
                'polyclinic_id' => $polyclinics['POL-ANA'] ?? null,
                'name' => 'dr. Ratna Sari, Sp.A',
                'specialization' => 'Spesialis Anak',
                'nik' => '3171035504860003',
                'nip' => '198604152016042001',
                'sip' => '503/SIP-DR/2025/00178',
                'str_number' => '3121201325160178',
                'phone' => '081280001003',
                'email' => 'ratna.sari@simrs.local',
                'consultation_fee' => 150000,
            ],
            [
                'code' => 'DOK-004',
                'user_id' => null,
                'polyclinic_id' => $polyclinics['POL-BED'] ?? null,
                'name' => 'dr. Andi Kusuma, Sp.B',
                'specialization' => 'Spesialis Bedah Umum',
                'nik' => '3171042109820004',
                'nip' => '198209212014021001',
                'sip' => '503/SIP-DR/2025/00119',
                'str_number' => '3111301325140119',
                'phone' => '081280001004',
                'email' => 'andi.kusuma@simrs.local',
                'consultation_fee' => 175000,
            ],
            [
                'code' => 'DOK-005',
                'user_id' => null,
                'polyclinic_id' => $polyclinics['POL-OBG'] ?? null,
                'name' => 'dr. Maya Puspita, Sp.OG',
                'specialization' => 'Spesialis Obstetri & Ginekologi',
                'nik' => '3171056402870005',
                'nip' => '198702242016032002',
                'sip' => '503/SIP-DR/2025/00189',
                'str_number' => '3121302325160189',
                'phone' => '081280001005',
                'email' => 'maya.puspita@simrs.local',
                'consultation_fee' => 175000,
            ],
            [
                'code' => 'DOK-006',
                'user_id' => null,
                'polyclinic_id' => $polyclinics['POL-JAN'] ?? null,
                'name' => 'dr. Rizky Ramadhan, Sp.JP',
                'specialization' => 'Spesialis Jantung & Pembuluh Darah',
                'nik' => '3171061006850006',
                'nip' => '198506102015051003',
                'sip' => '503/SIP-DR/2025/00155',
                'str_number' => '3111402325150155',
                'phone' => '081280001006',
                'email' => 'rizky.ramadhan@simrs.local',
                'consultation_fee' => 185000,
            ],
        ];

        foreach ($doctors as $doc) {
            Doctor::query()->updateOrCreate(
                ['code' => $doc['code']],
                array_merge($doc, ['is_active' => true])
            );
        }

        $practitioners = [
            [
                'code' => 'NAKES-001',
                'user_id' => $users['ns.siti'] ?? null,
                'polyclinic_id' => $polyclinics['POL-UMU'] ?? null,
                'name' => 'Ns. Siti Aminah, S.Kep',
                'profession' => 'Perawat',
                'nik' => '3171075708920001',
                'nip' => '199208172018042003',
                'sip' => '503/SIPP/2025/00811',
                'str_number' => '1201521251800811',
                'phone' => '081100000003',
                'unit_name' => 'Instalasi Rawat Jalan',
            ],
            [
                'code' => 'NAKES-002',
                'user_id' => $users['apt.budi'] ?? null,
                'polyclinic_id' => null,
                'name' => 'apt. Budi Santoso, S.Farm',
                'profession' => 'Apoteker',
                'nik' => '3171082211890002',
                'nip' => '198911222017021005',
                'sip' => '503/SIPA/2025/00309',
                'str_number' => '19891122/STRA-UI/2017/23009',
                'phone' => '081100000005',
                'unit_name' => 'Instalasi Farmasi',
            ],
            [
                'code' => 'NAKES-003',
                'user_id' => $users['lab.dewi'] ?? null,
                'polyclinic_id' => null,
                'name' => 'Dewi Lestari, A.Md.AK',
                'profession' => 'Analis Laboratorium',
                'nik' => '3171095503930003',
                'nip' => '199303152019032006',
                'sip' => '503/SIP-ATLM/2025/00451',
                'str_number' => '1314521251900451',
                'phone' => '081100000006',
                'unit_name' => 'Instalasi Laboratorium Klinik',
            ],
            [
                'code' => 'NAKES-004',
                'user_id' => $users['rad.agus'] ?? null,
                'polyclinic_id' => null,
                'name' => 'Agus Pratama, A.Md.Rad',
                'profession' => 'Radiografer',
                'nik' => '3171100807910004',
                'nip' => '199107082018021007',
                'sip' => '503/SIKR/2025/00218',
                'str_number' => '1401511251800218',
                'phone' => '081100000007',
                'unit_name' => 'Instalasi Radiologi',
            ],
            [
                'code' => 'NAKES-005',
                'user_id' => $users['casemix.nadia'] ?? null,
                'polyclinic_id' => null,
                'name' => 'Nadia Kusuma, A.Md.RMIK',
                'profession' => 'Perekam Medis',
                'nik' => '3171115909940005',
                'nip' => '199409192020032008',
                'sip' => '503/SIK-PMIK/2025/00112',
                'str_number' => '1502521252000112',
                'phone' => '081100000008',
                'unit_name' => 'Unit Casemix & Rekam Medis',
            ],
            [
                'code' => 'NAKES-006',
                'user_id' => null,
                'polyclinic_id' => $polyclinics['POL-OBG'] ?? null,
                'name' => 'Bd. Sari Wulandari, A.Md.Keb',
                'profession' => 'Bidan',
                'nik' => '3171124501950006',
                'nip' => '199501052020042002',
                'sip' => '503/SIPB/2025/00514',
                'str_number' => '1202521252000514',
                'phone' => '081280002006',
                'unit_name' => 'Poliklinik Kebidanan & Kandungan',
            ],
        ];

        foreach ($practitioners as $prac) {
            Practitioner::query()->updateOrCreate(
                ['code' => $prac['code']],
                array_merge($prac, ['is_active' => true])
            );
        }

        $patients = [
            ['medical_record_number' => '000001', 'nik' => '3171011001800001', 'name' => 'Ahmad Fauzi', 'birth_place' => 'Jakarta', 'birth_date' => '1980-01-10', 'gender' => 'L', 'blood_type' => 'O', 'marital_status' => 'Kawin', 'religion' => 'Islam', 'occupation' => 'Karyawan Swasta', 'phone' => '081290000001', 'address' => 'Jl. Cempaka Putih Barat No. 12', 'regency_name' => 'Jakarta Pusat', 'province_name' => 'DKI Jakarta', 'insurance_type' => 'BPJS', 'insurance_number' => '0001234500001', 'emergency_contact_name' => 'Siti Rahma', 'emergency_contact_phone' => '081290009001', 'emergency_contact_relation' => 'Istri', 'allergy_notes' => 'Tidak ada alergi diketahui'],
            ['medical_record_number' => '000002', 'nik' => '3171025405880002', 'name' => 'Dewi Anggraini', 'birth_place' => 'Bandung', 'birth_date' => '1988-05-14', 'gender' => 'P', 'blood_type' => 'A', 'marital_status' => 'Kawin', 'religion' => 'Islam', 'occupation' => 'Guru', 'phone' => '081290000002', 'address' => 'Jl. Letjen Suprapto No. 45', 'regency_name' => 'Jakarta Pusat', 'province_name' => 'DKI Jakarta', 'insurance_type' => 'BPJS', 'insurance_number' => '0001234500002', 'emergency_contact_name' => 'Hendra Gunawan', 'emergency_contact_phone' => '081290009002', 'emergency_contact_relation' => 'Suami', 'allergy_notes' => 'Alergi Amoxicillin'],
            ['medical_record_number' => '000003', 'nik' => '3171030811750003', 'name' => 'Bambang Suryanto', 'birth_place' => 'Semarang', 'birth_date' => '1975-11-08', 'gender' => 'L', 'blood_type' => 'B', 'marital_status' => 'Kawin', 'religion' => 'Kristen', 'occupation' => 'Wiraswasta', 'phone' => '081290000003', 'address' => 'Jl. Garuda Raya No. 88', 'regency_name' => 'Jakarta Pusat', 'province_name' => 'DKI Jakarta', 'insurance_type' => 'Umum', 'insurance_number' => null, 'emergency_contact_name' => 'Maria Suryanto', 'emergency_contact_phone' => '081290009003', 'emergency_contact_relation' => 'Istri', 'allergy_notes' => null],
            ['medical_record_number' => '000004', 'nik' => '3171046203960004', 'name' => 'Putri Melati', 'birth_place' => 'Surabaya', 'birth_date' => '1996-03-22', 'gender' => 'P', 'blood_type' => 'AB', 'marital_status' => 'Belum Kawin', 'religion' => 'Islam', 'occupation' => 'Desainer', 'phone' => '081290000004', 'address' => 'Jl. Percetakan Negara No. 19', 'regency_name' => 'Jakarta Pusat', 'province_name' => 'DKI Jakarta', 'insurance_type' => 'Asuransi Lain', 'insurance_number' => 'PRU-8812004', 'emergency_contact_name' => 'Hartono', 'emergency_contact_phone' => '081290009004', 'emergency_contact_relation' => 'Ayah', 'allergy_notes' => 'Alergi debu / rinitis alergi'],
            ['medical_record_number' => '000005', 'nik' => '3171051509210005', 'name' => 'Rafandra Putra Pratama', 'birth_place' => 'Jakarta', 'birth_date' => '2021-09-15', 'gender' => 'L', 'blood_type' => 'O', 'marital_status' => 'Belum Kawin', 'religion' => 'Islam', 'occupation' => 'Balita', 'phone' => '081290000005', 'address' => 'Jl. Salemba Tengah No. 7', 'regency_name' => 'Jakarta Pusat', 'province_name' => 'DKI Jakarta', 'insurance_type' => 'BPJS', 'insurance_number' => '0001234500005', 'emergency_contact_name' => 'Rina Pratama', 'emergency_contact_phone' => '081290000005', 'emergency_contact_relation' => 'Ibu', 'allergy_notes' => null],
            ['medical_record_number' => '000006', 'nik' => '3171064207620006', 'name' => 'Sri Wahyuni', 'birth_place' => 'Yogyakarta', 'birth_date' => '1962-07-02', 'gender' => 'P', 'blood_type' => 'A', 'marital_status' => 'Cerai Mati', 'religion' => 'Islam', 'occupation' => 'Pensiunan', 'phone' => '081290000006', 'address' => 'Jl. Kramat Sentiong No. 31', 'regency_name' => 'Jakarta Pusat', 'province_name' => 'DKI Jakarta', 'insurance_type' => 'BPJS', 'insurance_number' => '0001234500006', 'emergency_contact_name' => 'Agus Wahyudi', 'emergency_contact_phone' => '081290009006', 'emergency_contact_relation' => 'Anak', 'allergy_notes' => 'Alergi Sulfa'],
            ['medical_record_number' => '000007', 'nik' => '3171071904900007', 'name' => 'Daniel Halim', 'birth_place' => 'Medan', 'birth_date' => '1990-04-19', 'gender' => 'L', 'blood_type' => 'B', 'marital_status' => 'Kawin', 'religion' => 'Katolik', 'occupation' => 'Akuntan', 'phone' => '081290000007', 'address' => 'Jl. Gunung Sahari No. 52', 'regency_name' => 'Jakarta Pusat', 'province_name' => 'DKI Jakarta', 'insurance_type' => 'Umum', 'insurance_number' => null, 'emergency_contact_name' => 'Jessica Halim', 'emergency_contact_phone' => '081290009007', 'emergency_contact_relation' => 'Istri', 'allergy_notes' => null],
            ['medical_record_number' => '000008', 'nik' => '3171085812930008', 'name' => 'Nadia Permatasari', 'birth_place' => 'Bogor', 'birth_date' => '1993-12-18', 'gender' => 'P', 'blood_type' => 'O', 'marital_status' => 'Kawin', 'religion' => 'Islam', 'occupation' => 'Ibu Rumah Tangga', 'phone' => '081290000008', 'address' => 'Jl. Johar Baru V No. 14', 'regency_name' => 'Jakarta Pusat', 'province_name' => 'DKI Jakarta', 'insurance_type' => 'BPJS', 'insurance_number' => '0001234500008', 'emergency_contact_name' => 'Fajar Nugroho', 'emergency_contact_phone' => '081290009008', 'emergency_contact_relation' => 'Suami', 'allergy_notes' => null],
        ];

        foreach ($patients as $patient) {
            $existing = Patient::withTrashed()
                ->where('medical_record_number', $patient['medical_record_number'])
                ->orWhere('nik_hash', HasEncryptedNik::hashNik($patient['nik']))
                ->first();

            if ($existing) {
                continue;
            }

            Patient::query()->create(array_merge($patient, ['is_active' => true]));
        }
    }
}
