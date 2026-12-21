<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Dashboard & Eksekutif
            ['code' => 'dashboard.view', 'name' => 'Lihat Dashboard', 'module' => 'dashboard'],
            ['code' => 'executive.dashboard.view', 'name' => 'Lihat Dashboard Direksi & KPI RS', 'module' => 'management'],
            ['code' => 'ai.analytics.view', 'name' => 'Akses AI Analytics Eksekutif', 'module' => 'management'],
            ['code' => 'notifications.view', 'name' => 'Lihat Pusat Notifikasi & Warning', 'module' => 'management'],
            ['code' => 'notifications.manage', 'name' => 'Tindak Lanjut Notifikasi RS', 'module' => 'management'],

            // Laporan & Export
            ['code' => 'reports.patients.view', 'name' => 'Lihat Laporan Kunjungan Pasien', 'module' => 'reports'],
            ['code' => 'reports.export', 'name' => 'Export Laporan Excel, CSV & PDF', 'module' => 'reports'],

            // Master Data
            ['code' => 'master.view', 'name' => 'Lihat Master Data', 'module' => 'master_data'],
            ['code' => 'master.manage', 'name' => 'Kelola Master Data', 'module' => 'master_data'],

            // Pendaftaran
            ['code' => 'registration.view', 'name' => 'Lihat Pendaftaran', 'module' => 'registration'],
            ['code' => 'registration.manage', 'name' => 'Kelola Pendaftaran & Antrean', 'module' => 'registration'],

            // Rekam Medis
            ['code' => 'emr.outpatient.view', 'name' => 'Lihat EMR Rawat Jalan', 'module' => 'emr'],
            ['code' => 'emr.outpatient.write', 'name' => 'Isi EMR Rawat Jalan', 'module' => 'emr'],
            ['code' => 'emr.inpatient.view', 'name' => 'Lihat EMR Rawat Inap', 'module' => 'emr'],
            ['code' => 'emr.inpatient.write', 'name' => 'Isi EMR Rawat Inap & CPPT', 'module' => 'emr'],
            ['code' => 'emr.igd.view', 'name' => 'Lihat EMR IGD', 'module' => 'emr'],
            ['code' => 'emr.igd.write', 'name' => 'Isi EMR IGD & Triase', 'module' => 'emr'],
            ['code' => 'emr.sign', 'name' => 'Tanda Tangan Elektronik Medis', 'module' => 'emr'],

            // Rawat Inap & Tempat Tidur
            ['code' => 'inpatient.monitor.view', 'name' => 'Monitoring Rawat Inap & Tempat Tidur', 'module' => 'inpatient'],
            ['code' => 'inpatient.bed.manage', 'name' => 'Kelola Tempat Tidur & Mutasi Ruangan', 'module' => 'inpatient'],

            // Penunjang Medis & Farmasi
            ['code' => 'support.lab.manage', 'name' => 'Kelola Laboratorium', 'module' => 'support'],
            ['code' => 'support.radiology.manage', 'name' => 'Kelola Radiologi', 'module' => 'support'],
            ['code' => 'support.pharmacy.manage', 'name' => 'Kelola Farmasi & Dispensing', 'module' => 'support'],
            ['code' => 'pharmacy.analytics.view', 'name' => 'Dashboard Farmasi, Batch & ED', 'module' => 'pharmacy'],
            ['code' => 'pharmacy.inventory.manage', 'name' => 'Kelola Depo, Batch & Pembelian Obat', 'module' => 'pharmacy'],
            ['code' => 'lab.analytics.view', 'name' => 'Dashboard Analitik Laboratorium', 'module' => 'support'],
            ['code' => 'radiology.analytics.view', 'name' => 'Dashboard Analitik Radiologi & RIS/PACS', 'module' => 'support'],

            // Keuangan & Akuntansi
            ['code' => 'finance.view', 'name' => 'Lihat Keuangan, Pendapatan & Piutang RS', 'module' => 'finance'],
            ['code' => 'finance.manage', 'name' => 'Kelola Transaksi Keuangan, Kas & Anggaran', 'module' => 'finance'],

            // Dokumen, Casemix & Klaim BPJS
            ['code' => 'documents.view', 'name' => 'Lihat & Cetak Dokumen Medis', 'module' => 'documents'],
            ['code' => 'casemix.verify', 'name' => 'Verifikasi Koding & Casemix', 'module' => 'documents'],
            ['code' => 'casemix.claims.view', 'name' => 'Dashboard Casemix & Klaim BPJS', 'module' => 'casemix'],
            ['code' => 'casemix.claims.manage', 'name' => 'Kelola Klaim BPJS & INA-CBG', 'module' => 'casemix'],

            // SDM, Aset & Logistik, Rujukan, Indikator Mutu
            ['code' => 'hr.view', 'name' => 'Monitoring SDM, Shift & Kehadiran', 'module' => 'hr'],
            ['code' => 'hr.manage', 'name' => 'Kelola SDM, Jadwal Shift & Pelatihan', 'module' => 'hr'],
            ['code' => 'assets.view', 'name' => 'Monitoring Logistik, Aset & Kalibrasi', 'module' => 'assets'],
            ['code' => 'assets.manage', 'name' => 'Kelola Aset, Maintenance & Pengadaan', 'module' => 'assets'],
            ['code' => 'referrals.view', 'name' => 'Monitoring Rujukan Masuk & Keluar', 'module' => 'referrals'],
            ['code' => 'referrals.manage', 'name' => 'Kelola Data Rujukan RS', 'module' => 'referrals'],
            ['code' => 'quality.view', 'name' => 'Monitoring Indikator Mutu RS', 'module' => 'quality'],
            ['code' => 'quality.manage', 'name' => 'Kelola Target & Capaian Indikator Mutu', 'module' => 'quality'],

            // SATUSEHAT & Integrasi Eksternal
            ['code' => 'satusehat.view', 'name' => 'Monitoring Pengiriman SATUSEHAT', 'module' => 'satusehat'],
            ['code' => 'satusehat.manage', 'name' => 'Konfigurasi & Kirim SATUSEHAT', 'module' => 'satusehat'],
            ['code' => 'integrations.view', 'name' => 'Monitoring Integrasi SATUSEHAT, BPJS & RS Online', 'module' => 'integrations'],
            ['code' => 'integrations.manage', 'name' => 'Kelola & Retry Integrasi Eksternal', 'module' => 'integrations'],

            // Administrasi Sistem
            ['code' => 'users.view', 'name' => 'Lihat Daftar Pengguna', 'module' => 'admin'],
            ['code' => 'users.manage', 'name' => 'Kelola Pengguna', 'module' => 'admin'],
            ['code' => 'roles.manage', 'name' => 'Kelola Role & Hak Akses', 'module' => 'admin'],
            ['code' => 'audit.view', 'name' => 'Lihat Audit Trail Aktivitas', 'module' => 'admin'],
            ['code' => 'system.backup', 'name' => 'Backup Database & Token API SIMRS', 'module' => 'admin'],
        ];

        $permissionIdsByCode = [];
        foreach ($permissions as $item) {
            $permission = Permission::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'module' => $item['module'],
                ]
            );
            $permissionIdsByCode[$item['code']] = $permission->id;
        }

        $allPermissionCodes = array_keys($permissionIdsByCode);

        $rolesDefinition = [
            RoleCode::ADMINISTRATOR->value => [
                'name' => RoleCode::ADMINISTRATOR->label(),
                'description' => 'Akses penuh administrasi sistem, pengguna, RBAC, keuangan, audit trail, dan seluruh dashboard manajemen.',
                'permissions' => $allPermissionCodes,
            ],
            RoleCode::SUPER_ADMIN->value => [
                'name' => RoleCode::SUPER_ADMIN->label(),
                'description' => 'Super Administrator Sistem SIMRS Rumah Sakit dengan akses penuh seluruh modul operasional, eksekutif, dan sistem.',
                'permissions' => $allPermissionCodes,
            ],
            RoleCode::DIREKSI->value => [
                'name' => RoleCode::DIREKSI->label(),
                'description' => 'Direksi Rumah Sakit: akses penuh Dashboard Eksekutif, keuangan, laporan unit, SDM, aset, mutu, Casemix, integrasi, dan AI Analytics.',
                'permissions' => [
                    'dashboard.view', 'executive.dashboard.view', 'ai.analytics.view',
                    'notifications.view', 'notifications.manage',
                    'reports.patients.view', 'reports.export',
                    'master.view', 'registration.view',
                    'inpatient.monitor.view', 'pharmacy.analytics.view',
                    'lab.analytics.view', 'radiology.analytics.view',
                    'finance.view', 'casemix.claims.view', 'casemix.verify',
                    'hr.view', 'assets.view', 'referrals.view',
                    'quality.view', 'quality.manage',
                    'satusehat.view', 'integrations.view',
                    'documents.view', 'audit.view',
                ],
            ],
            RoleCode::WAKIL_DIREKTUR->value => [
                'name' => RoleCode::WAKIL_DIREKTUR->label(),
                'description' => 'Wakil Direktur: pemantauan kinerja pelayanan, keuangan, penunjang, SDM, aset, mutu, dan AI Analytics.',
                'permissions' => [
                    'dashboard.view', 'executive.dashboard.view', 'ai.analytics.view',
                    'notifications.view', 'notifications.manage',
                    'reports.patients.view', 'reports.export',
                    'master.view', 'registration.view',
                    'inpatient.monitor.view', 'pharmacy.analytics.view',
                    'lab.analytics.view', 'radiology.analytics.view',
                    'finance.view', 'casemix.claims.view',
                    'hr.view', 'assets.view', 'referrals.view',
                    'quality.view', 'satusehat.view', 'integrations.view', 'documents.view',
                ],
            ],
            RoleCode::MANAJER_PELAYANAN->value => [
                'name' => RoleCode::MANAJER_PELAYANAN->label(),
                'description' => 'Manajer Pelayanan Medis: monitoring kunjungan, rawat inap, IGD, penunjang, rujukan, SDM pelayanan, dan indikator mutu.',
                'permissions' => [
                    'dashboard.view', 'executive.dashboard.view', 'ai.analytics.view',
                    'notifications.view', 'notifications.manage',
                    'reports.patients.view', 'reports.export',
                    'master.view', 'registration.view',
                    'emr.outpatient.view', 'emr.inpatient.view', 'emr.igd.view',
                    'inpatient.monitor.view', 'inpatient.bed.manage',
                    'pharmacy.analytics.view', 'lab.analytics.view', 'radiology.analytics.view',
                    'hr.view', 'referrals.view', 'referrals.manage',
                    'quality.view', 'quality.manage', 'documents.view',
                ],
            ],
            RoleCode::MANAJER_KEUANGAN->value => [
                'name' => RoleCode::MANAJER_KEUANGAN->label(),
                'description' => 'Manajer Keuangan & Akuntansi: akses penuh modul keuangan, piutang, kas masuk/keluar, anggaran, serta analisis klaim BPJS.',
                'permissions' => [
                    'dashboard.view', 'executive.dashboard.view', 'ai.analytics.view',
                    'notifications.view', 'notifications.manage',
                    'reports.export',
                    'finance.view', 'finance.manage',
                    'casemix.claims.view', 'pharmacy.analytics.view',
                    'assets.view',
                ],
            ],
            RoleCode::KEPALA_FARMASI->value => [
                'name' => RoleCode::KEPALA_FARMASI->label(),
                'description' => 'Kepala Instalasi Farmasi: monitoring stok obat per depo, batch, ED 30/60/90 hari, slow/fast moving, dan mutasi obat.',
                'permissions' => [
                    'dashboard.view', 'master.view', 'master.manage',
                    'support.pharmacy.manage', 'pharmacy.analytics.view', 'pharmacy.inventory.manage',
                    'notifications.view', 'notifications.manage',
                    'reports.export', 'ai.analytics.view',
                ],
            ],
            RoleCode::KEPALA_REKAM_MEDIS->value => [
                'name' => RoleCode::KEPALA_REKAM_MEDIS->label(),
                'description' => 'Kepala Rekam Medis: laporan kunjungan pasien, rujukan, kelengkapan dokumen RM, mutu rekam medis, dan SATUSEHAT.',
                'permissions' => [
                    'dashboard.view', 'master.view', 'registration.view',
                    'reports.patients.view', 'reports.export',
                    'emr.outpatient.view', 'emr.inpatient.view', 'emr.igd.view',
                    'documents.view', 'referrals.view', 'referrals.manage',
                    'quality.view', 'satusehat.view', 'integrations.view',
                    'notifications.view', 'notifications.manage',
                ],
            ],
            RoleCode::TIM_CASEMIX->value => [
                'name' => RoleCode::TIM_CASEMIX->label(),
                'description' => 'Tim Casemix & Klaim BPJS: verifikasi koding, analyzer TXT INA-CBG, kelengkapan berkas, dan manajemen klaim pending/dispute.',
                'permissions' => [
                    'dashboard.view', 'master.view',
                    'emr.outpatient.view', 'emr.inpatient.view', 'emr.igd.view',
                    'documents.view', 'casemix.verify',
                    'casemix.claims.view', 'casemix.claims.manage',
                    'reports.export', 'ai.analytics.view',
                    'satusehat.view', 'integrations.view',
                    'notifications.view', 'notifications.manage',
                ],
            ],
            RoleCode::KEPALA_RAWAT_INAP->value => [
                'name' => RoleCode::KEPALA_RAWAT_INAP->label(),
                'description' => 'Kepala Instalasi Rawat Inap: monitoring tempat tidur, BOR/ALOS/TOI/BTO, mutasi ruangan, warning LOS tinggi, dan mutu unit.',
                'permissions' => [
                    'dashboard.view', 'master.view', 'registration.view',
                    'emr.inpatient.view', 'inpatient.monitor.view', 'inpatient.bed.manage',
                    'reports.patients.view', 'reports.export',
                    'quality.view', 'notifications.view', 'notifications.manage', 'documents.view',
                ],
            ],
            RoleCode::KEPALA_RAWAT_JALAN->value => [
                'name' => RoleCode::KEPALA_RAWAT_JALAN->label(),
                'description' => 'Kepala Instalasi Rawat Jalan: monitoring kunjungan poli, waktu tunggu, rujukan masuk/keluar, dan kinerja poli.',
                'permissions' => [
                    'dashboard.view', 'master.view', 'registration.view',
                    'emr.outpatient.view', 'reports.patients.view', 'reports.export',
                    'referrals.view', 'quality.view', 'notifications.view', 'documents.view',
                ],
            ],
            RoleCode::KEPALA_IGD->value => [
                'name' => RoleCode::KEPALA_IGD->label(),
                'description' => 'Kepala IGD: monitoring kunjungan gawat darurat, triase, waktu tanggap IGD, rujukan, dan tempat tidur IGD.',
                'permissions' => [
                    'dashboard.view', 'master.view', 'registration.view',
                    'emr.igd.view', 'inpatient.monitor.view',
                    'reports.patients.view', 'reports.export',
                    'referrals.view', 'quality.view', 'notifications.view', 'documents.view',
                ],
            ],
            RoleCode::KEPALA_LABORATORIUM->value => [
                'name' => RoleCode::KEPALA_LABORATORIUM->label(),
                'description' => 'Kepala Instalasi Laboratorium: manajemen pemeriksaan lab, validasi hasil, hasil kritis, dan logistik reagen.',
                'permissions' => [
                    'dashboard.view', 'master.view',
                    'support.lab.manage', 'lab.analytics.view',
                    'assets.view', 'quality.view', 'reports.export',
                    'notifications.view', 'notifications.manage',
                ],
            ],
            RoleCode::KEPALA_RADIOLOGI->value => [
                'name' => RoleCode::KEPALA_RADIOLOGI->label(),
                'description' => 'Kepala Instalasi Radiologi: manajemen pemeriksaan radiologi, pembacaan hasil, monitoring RIS/PACS, dan kalibrasi modalitas.',
                'permissions' => [
                    'dashboard.view', 'master.view',
                    'support.radiology.manage', 'radiology.analytics.view',
                    'assets.view', 'quality.view', 'reports.export',
                    'notifications.view', 'notifications.manage',
                ],
            ],
            RoleCode::TIM_IT->value => [
                'name' => RoleCode::TIM_IT->label(),
                'description' => 'Tim IT SIMRS: monitoring server, integrasi SATUSEHAT & BPJS, audit trail, manajemen user/role, aset IT, API, dan backup database.',
                'permissions' => [
                    'dashboard.view', 'master.view',
                    'satusehat.view', 'satusehat.manage',
                    'integrations.view', 'integrations.manage',
                    'assets.view', 'assets.manage',
                    'users.view', 'users.manage', 'roles.manage',
                    'audit.view', 'system.backup', 'notifications.view', 'notifications.manage',
                ],
            ],
            RoleCode::DOKTER->value => [
                'name' => RoleCode::DOKTER->label(),
                'description' => 'Akses pengisian rekam medis rawat jalan, rawat inap, IGD, diagnosis ICD-10, resep, dan tanda tangan elektronik.',
                'permissions' => [
                    'dashboard.view', 'master.view', 'registration.view',
                    'emr.outpatient.view', 'emr.outpatient.write',
                    'emr.inpatient.view', 'emr.inpatient.write',
                    'emr.igd.view', 'emr.igd.write',
                    'emr.sign', 'documents.view', 'satusehat.view',
                ],
            ],
            RoleCode::PERAWAT->value => [
                'name' => RoleCode::PERAWAT->label(),
                'description' => 'Akses asesmen keperawatan, tanda vital, triase IGD, CPPT keperawatan, dan catatan pemberian obat.',
                'permissions' => [
                    'dashboard.view', 'master.view', 'registration.view',
                    'emr.outpatient.view', 'emr.outpatient.write',
                    'emr.inpatient.view', 'emr.inpatient.write',
                    'emr.igd.view', 'emr.igd.write',
                    'inpatient.monitor.view', 'documents.view',
                ],
            ],
            RoleCode::PENDAFTARAN->value => [
                'name' => RoleCode::PENDAFTARAN->label(),
                'description' => 'Akses pendaftaran pasien baru/lama, registrasi kunjungan, antrean poli, dan data demografi pasien.',
                'permissions' => [
                    'dashboard.view', 'master.view',
                    'registration.view', 'registration.manage',
                    'referrals.view', 'documents.view',
                ],
            ],
            RoleCode::FARMASI->value => [
                'name' => RoleCode::FARMASI->label(),
                'description' => 'Akses verifikasi resep, dispensing obat, master obat, dan integrasi MedicationDispense.',
                'permissions' => [
                    'dashboard.view', 'master.view',
                    'emr.outpatient.view', 'emr.inpatient.view', 'emr.igd.view',
                    'support.pharmacy.manage', 'pharmacy.analytics.view',
                ],
            ],
            RoleCode::LABORATORIUM->value => [
                'name' => RoleCode::LABORATORIUM->label(),
                'description' => 'Akses permintaan dan hasil pemeriksaan laboratorium.',
                'permissions' => [
                    'dashboard.view', 'master.view',
                    'emr.outpatient.view', 'emr.inpatient.view', 'emr.igd.view',
                    'support.lab.manage', 'lab.analytics.view',
                ],
            ],
            RoleCode::RADIOLOGI->value => [
                'name' => RoleCode::RADIOLOGI->label(),
                'description' => 'Akses permintaan dan expertise pemeriksaan radiologi.',
                'permissions' => [
                    'dashboard.view', 'master.view',
                    'emr.outpatient.view', 'emr.inpatient.view', 'emr.igd.view',
                    'support.radiology.manage', 'radiology.analytics.view',
                ],
            ],
            RoleCode::CASEMIX->value => [
                'name' => RoleCode::CASEMIX->label(),
                'description' => 'Akses verifikasi koding ICD-10/ICD-9-CM, resume medis, dokumen klaim, dan monitoring SATUSEHAT.',
                'permissions' => [
                    'dashboard.view', 'master.view',
                    'emr.outpatient.view', 'emr.inpatient.view', 'emr.igd.view',
                    'documents.view', 'casemix.verify',
                    'casemix.claims.view', 'casemix.claims.manage',
                    'satusehat.view', 'integrations.view',
                ],
            ],
        ];

        foreach ($rolesDefinition as $code => $definition) {
            $role = Role::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'is_system' => true,
                ]
            );

            $syncIds = array_map(
                fn (string $permCode) => $permissionIdsByCode[$permCode],
                $definition['permissions']
            );

            $role->permissions()->sync($syncIds);
        }
    }
}
