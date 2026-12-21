<?php

namespace Database\Seeders;

use App\Models\HealthcareFacility;
use App\Models\Polyclinic;
use App\Models\Room;
use Illuminate\Database\Seeder;

class MasterFacilityAndRoomSeeder extends Seeder
{
    public function run(): void
    {
        HealthcareFacility::query()->updateOrCreate(
            ['code' => '3171001'],
            [
                'name' => 'RS PKU Muhammadiyah Pamotan',
                'facility_type' => 'Rumah Sakit Umum',
                'hospital_class' => 'Kelas B',
                'satusehat_organization_id' => null,
                'phone' => '(021) 555-0199',
                'email' => 'info@rsud-harapan.local',
                'website' => 'https://rsud-harapan.local',
                'address' => 'Jl. Kesehatan Raya No. 100, Kemayoran',
                'city' => 'Jakarta Pusat',
                'province' => 'DKI Jakarta',
                'postal_code' => '10610',
                'is_main' => true,
                'is_active' => true,
            ]
        );

        HealthcareFacility::query()->updateOrCreate(
            ['code' => '3171002'],
            [
                'name' => 'Klinik Satelit Harapan Nusantara',
                'facility_type' => 'Klinik Utama',
                'hospital_class' => 'Non-Kelas',
                'phone' => '(021) 555-0244',
                'email' => 'klinik@rsud-harapan.local',
                'address' => 'Jl. Cempaka Putih Tengah No. 25',
                'city' => 'Jakarta Pusat',
                'province' => 'DKI Jakarta',
                'postal_code' => '10510',
                'is_main' => false,
                'is_active' => true,
            ]
        );

        $polyclinicsData = [
            ['code' => 'POL-UMU', 'name' => 'Poliklinik Umum', 'department' => 'Rawat Jalan', 'floor' => 'Lantai 1', 'phone_ext' => '101', 'daily_quota' => 80, 'description' => 'Pelayanan kesehatan primer dan konsultasi umum'],
            ['code' => 'POL-INT', 'name' => 'Poliklinik Penyakit Dalam', 'department' => 'Rawat Jalan', 'floor' => 'Lantai 2', 'phone_ext' => '201', 'daily_quota' => 50, 'description' => 'Spesialis penyakit dalam, metabolik, dan hipertensi'],
            ['code' => 'POL-ANA', 'name' => 'Poliklinik Anak', 'department' => 'Rawat Jalan', 'floor' => 'Lantai 1', 'phone_ext' => '102', 'daily_quota' => 50, 'description' => 'Kesehatan anak, imunisasi, dan tumbuh kembang'],
            ['code' => 'POL-BED', 'name' => 'Poliklinik Bedah Umum', 'department' => 'Rawat Jalan', 'floor' => 'Lantai 2', 'phone_ext' => '202', 'daily_quota' => 35, 'description' => 'Konsultasi dan perawatan luka pasca operasi'],
            ['code' => 'POL-OBG', 'name' => 'Poliklinik Kebidanan & Kandungan', 'department' => 'Rawat Jalan', 'floor' => 'Lantai 2', 'phone_ext' => '203', 'daily_quota' => 45, 'description' => 'ANC, USG kehamilan, dan kesehatan reproduksi'],
            ['code' => 'POL-JAN', 'name' => 'Poliklinik Jantung & Pembuluh Darah', 'department' => 'Rawat Jalan', 'floor' => 'Lantai 3', 'phone_ext' => '301', 'daily_quota' => 30, 'description' => 'Kardiologi klinis dan pemeriksaan EKG'],
            ['code' => 'POL-GIG', 'name' => 'Poliklinik Gigi & Mulut', 'department' => 'Rawat Jalan', 'floor' => 'Lantai 1', 'phone_ext' => '103', 'daily_quota' => 30, 'description' => 'Perawatan gigi umum dan konservasi'],
            ['code' => 'IGD', 'name' => 'Instalasi Gawat Darurat (IGD)', 'department' => 'Gawat Darurat', 'floor' => 'Lantai 1', 'phone_ext' => '119', 'daily_quota' => 200, 'description' => 'Pelayanan kegawatdaruratan 24 jam'],
        ];

        $polyclinicMap = [];
        foreach ($polyclinicsData as $item) {
            $poly = Polyclinic::query()->updateOrCreate(
                ['code' => $item['code']],
                array_merge($item, ['is_active' => true])
            );
            $polyclinicMap[$item['code']] = $poly->id;
        }

        $rooms = [
            ['room_code' => 'R-POL-01', 'name' => 'Ruang Periksa Poli Umum 1', 'room_type' => 'poli', 'polyclinic_id' => $polyclinicMap['POL-UMU'], 'ward_name' => 'Rawat Jalan', 'class_name' => null, 'floor' => 'Lantai 1', 'bed_capacity' => 1, 'occupied_beds' => 0, 'daily_tariff' => 0],
            ['room_code' => 'R-POL-02', 'name' => 'Ruang Periksa Penyakit Dalam', 'room_type' => 'poli', 'polyclinic_id' => $polyclinicMap['POL-INT'], 'ward_name' => 'Rawat Jalan', 'class_name' => null, 'floor' => 'Lantai 2', 'bed_capacity' => 1, 'occupied_beds' => 0, 'daily_tariff' => 0],
            ['room_code' => 'R-IGD-01', 'name' => 'IGD Zona Merah (Resusitasi)', 'room_type' => 'igd', 'polyclinic_id' => $polyclinicMap['IGD'], 'ward_name' => 'IGD', 'class_name' => null, 'floor' => 'Lantai 1', 'bed_capacity' => 4, 'occupied_beds' => 0, 'daily_tariff' => 150000],
            ['room_code' => 'R-IGD-02', 'name' => 'IGD Zona Kuning & Observasi', 'room_type' => 'igd', 'polyclinic_id' => $polyclinicMap['IGD'], 'ward_name' => 'IGD', 'class_name' => null, 'floor' => 'Lantai 1', 'bed_capacity' => 8, 'occupied_beds' => 0, 'daily_tariff' => 100000],
            ['room_code' => 'R-VIP-01', 'name' => 'Anggrek VIP 101', 'room_type' => 'rawat_inap', 'polyclinic_id' => null, 'ward_name' => 'Paviliun Anggrek', 'class_name' => 'VIP', 'floor' => 'Lantai 4', 'bed_capacity' => 1, 'occupied_beds' => 0, 'daily_tariff' => 850000],
            ['room_code' => 'R-K1-01', 'name' => 'Mawar Kelas 1 - 201', 'room_type' => 'rawat_inap', 'polyclinic_id' => null, 'ward_name' => 'Bangsal Mawar', 'class_name' => 'Kelas 1', 'floor' => 'Lantai 2', 'bed_capacity' => 2, 'occupied_beds' => 0, 'daily_tariff' => 450000],
            ['room_code' => 'R-K2-01', 'name' => 'Melati Kelas 2 - 301', 'room_type' => 'rawat_inap', 'polyclinic_id' => null, 'ward_name' => 'Bangsal Melati', 'class_name' => 'Kelas 2', 'floor' => 'Lantai 3', 'bed_capacity' => 4, 'occupied_beds' => 0, 'daily_tariff' => 300000],
            ['room_code' => 'R-K3-01', 'name' => 'Dahlia Kelas 3 - 302', 'room_type' => 'rawat_inap', 'polyclinic_id' => null, 'ward_name' => 'Bangsal Dahlia', 'class_name' => 'Kelas 3', 'floor' => 'Lantai 3', 'bed_capacity' => 6, 'occupied_beds' => 0, 'daily_tariff' => 175000],
            ['room_code' => 'R-ICU-01', 'name' => 'Intensive Care Unit (ICU)', 'room_type' => 'icu', 'polyclinic_id' => null, 'ward_name' => 'Instalasi Rawat Intensif', 'class_name' => 'ICU', 'floor' => 'Lantai 2', 'bed_capacity' => 6, 'occupied_beds' => 0, 'daily_tariff' => 1250000],
            ['room_code' => 'R-OK-01', 'name' => 'Kamar Operasi Sentral 1', 'room_type' => 'operasi', 'polyclinic_id' => $polyclinicMap['POL-BED'], 'ward_name' => 'Instalasi Bedah Sentral', 'class_name' => null, 'floor' => 'Lantai 2', 'bed_capacity' => 1, 'occupied_beds' => 0, 'daily_tariff' => 0],
        ];

        foreach ($rooms as $room) {
            Room::query()->updateOrCreate(
                ['room_code' => $room['room_code']],
                array_merge($room, ['is_active' => true])
            );
        }
    }
}
