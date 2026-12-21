<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Role::query()->pluck('id', 'code');

        $accounts = [
            [
                'username' => 'admin',
                'name' => 'Administrator SIMRS',
                'email' => 'admin@simrs.local',
                'role_code' => RoleCode::ADMINISTRATOR->value,
                'nip' => '199001012020011001',
                'sip' => null,
                'phone' => '081100000001',
                'unit_name' => 'Instalasi SIMRS & IT',
            ],
            [
                'username' => 'dr.hendra',
                'name' => 'dr. Hendra Wijaya, Sp.PD',
                'email' => 'dokter@simrs.local',
                'role_code' => RoleCode::DOKTER->value,
                'nip' => '198405122015031002',
                'sip' => '503/SIP-DR/2025/00142',
                'phone' => '081100000002',
                'unit_name' => 'Poliklinik Penyakit Dalam',
            ],
            [
                'username' => 'ns.siti',
                'name' => 'Ns. Siti Aminah, S.Kep',
                'email' => 'perawat@simrs.local',
                'role_code' => RoleCode::PERAWAT->value,
                'nip' => '199208172018042003',
                'sip' => '503/SIPP/2025/00811',
                'phone' => '081100000003',
                'unit_name' => 'Instalasi Rawat Jalan',
            ],
            [
                'username' => 'admisi.rina',
                'name' => 'Rina Kartika',
                'email' => 'pendaftaran@simrs.local',
                'role_code' => RoleCode::PENDAFTARAN->value,
                'nip' => '199504102021012004',
                'sip' => null,
                'phone' => '081100000004',
                'unit_name' => 'Loket Pendaftaran & Rekam Medis',
            ],
            [
                'username' => 'apt.budi',
                'name' => 'apt. Budi Santoso, S.Farm',
                'email' => 'farmasi@simrs.local',
                'role_code' => RoleCode::FARMASI->value,
                'nip' => '198911222017021005',
                'sip' => '503/SIPA/2025/00309',
                'phone' => '081100000005',
                'unit_name' => 'Instalasi Farmasi',
            ],
            [
                'username' => 'lab.dewi',
                'name' => 'Dewi Lestari, A.Md.AK',
                'email' => 'lab@simrs.local',
                'role_code' => RoleCode::LABORATORIUM->value,
                'nip' => '199303152019032006',
                'sip' => '503/SIP-ATLM/2025/00451',
                'phone' => '081100000006',
                'unit_name' => 'Instalasi Laboratorium Klinik',
            ],
            [
                'username' => 'rad.agus',
                'name' => 'Agus Pratama, A.Md.Rad',
                'email' => 'radiologi@simrs.local',
                'role_code' => RoleCode::RADIOLOGI->value,
                'nip' => '199107082018021007',
                'sip' => '503/SIKR/2025/00218',
                'phone' => '081100000007',
                'unit_name' => 'Instalasi Radiologi',
            ],
            [
                'username' => 'casemix.nadia',
                'name' => 'Nadia Kusuma, A.Md.RMIK',
                'email' => 'casemix@simrs.local',
                'role_code' => RoleCode::CASEMIX->value,
                'nip' => '199409192020032008',
                'sip' => '503/SIK-PMIK/2025/00112',
                'phone' => '081100000008',
                'unit_name' => 'Unit Casemix & Rekam Medis',
            ],
            [
                'username' => 'direktur',
                'name' => 'dr. Suharto Wibowo, MARS',
                'email' => 'direktur@simrs.local',
                'role_code' => RoleCode::DIREKSI->value,
                'nip' => '197503112005011009',
                'sip' => null,
                'phone' => '081100000009',
                'unit_name' => 'Direksi Rumah Sakit',
            ],
            [
                'username' => 'wadir',
                'name' => 'dr. Ratna Sari, M.Kes',
                'email' => 'wadir@simrs.local',
                'role_code' => RoleCode::WAKIL_DIREKTUR->value,
                'nip' => '197908202008012010',
                'sip' => null,
                'phone' => '081100000010',
                'unit_name' => 'Wakil Direktur Pelayanan',
            ],
            [
                'username' => 'manajer.keuangan',
                'name' => 'Andi Prasetyo, SE, Ak',
                'email' => 'keuangan@simrs.local',
                'role_code' => RoleCode::MANAJER_KEUANGAN->value,
                'nip' => '198602142014021011',
                'sip' => null,
                'phone' => '081100000011',
                'unit_name' => 'Bagian Keuangan & Akuntansi',
            ],
            [
                'username' => 'manajer.pelayanan',
                'name' => 'dr. Maya Kusumawati, MPH',
                'email' => 'pelayanan@simrs.local',
                'role_code' => RoleCode::MANAJER_PELAYANAN->value,
                'nip' => '198311052012032012',
                'sip' => null,
                'phone' => '081100000012',
                'unit_name' => 'Bidang Pelayanan Medis',
            ],
            [
                'username' => 'ka.farmasi',
                'name' => 'apt. Rahmat Hidayat, M.Farm',
                'email' => 'kafarmasi@simrs.local',
                'role_code' => RoleCode::KEPALA_FARMASI->value,
                'nip' => '198506182013011013',
                'sip' => '503/SIPA/2025/00911',
                'phone' => '081100000013',
                'unit_name' => 'Instalasi Farmasi',
            ],
            [
                'username' => 'tim.it',
                'name' => 'Fajar Nugroho, S.Kom',
                'email' => 'it@simrs.local',
                'role_code' => RoleCode::TIM_IT->value,
                'nip' => '199104252019011014',
                'sip' => null,
                'phone' => '081100000014',
                'unit_name' => 'Instalasi SIMRS & IT',
            ],
        ];

        $defaultPassword = Hash::make('Password123!');

        foreach ($accounts as $account) {
            $roleId = $roles[$account['role_code']] ?? null;

            $user = User::query()->updateOrCreate(
                ['username' => $account['username']],
                [
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'password' => $defaultPassword,
                    'role_id' => $roleId,
                    'nip' => $account['nip'],
                    'sip' => $account['sip'],
                    'phone' => $account['phone'],
                    'unit_name' => $account['unit_name'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            if ($roleId) {
                $user->roles()->syncWithoutDetaching([$roleId]);
            }
        }
    }
}
