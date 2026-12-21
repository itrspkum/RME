# Arsitektur & Analisis Kebutuhan SIMRS EMR (Laravel 12 + MySQL/MariaDB + SATUSEHAT FHIR R4)

## 1. Analisis Kebutuhan Sistem

Sistem ini adalah aplikasi **Electronic Medical Record (EMR / RME)** mandiri untuk rumah sakit di Indonesia yang berjalan di server lokal rumah sakit, terintegrasi dengan **SATUSEHAT Kementerian Kesehatan RI (FHIR R4)**.

### Aktor & Hak Akses (RBAC)
1. **Administrator (`administrator`)**: Manajemen pengguna, role & permission, konfigurasi Faskes & SATUSEHAT, audit trail, backup & pemulihan.
2. **Dokter (`dokter`)**: Akses EMR Rawat Jalan, Rawat Inap (CPPT, SOAP, Instruksi, Resume Pulang), IGD, Diagnosis ICD-10, Prosedur ICD-9-CM, Resep, Permintaan Penunjang, Tanda Tangan Elektronik.
3. **Perawat (`perawat`)**: Asesmen awal keperawatan, Tanda-Tanda Vital (TTV), Triase IGD, CPPT keperawatan, Catatan pemberian obat & monitoring vital.
4. **Petugas Pendaftaran (`pendaftaran`)**: Pendaftaran pasien baru/lama, verifikasi NIK, penjadwalan poli/dokter, nomor antrean, cetak kartu & ringkasan kunjungan.
5. **Farmasi (`farmasi`)**: Master obat, verifikasi & dispensing resep (`MedicationRequest` -> `MedicationDispense`), stok & penyerahan obat.
6. **Laboratorium (`laboratorium`)**: Master pemeriksaan lab, penerimaan order (`ServiceRequest`), input hasil lab (`DiagnosticReport` & `Observation`).
7. **Radiologi (`radiologi`)**: Master pemeriksaan radiologi, penerimaan order (`ServiceRequest`), input expertise/hasil radiologi (`DiagnosticReport`).
8. **Casemix (`casemix`)**: Verifikasi koding ICD-10 & ICD-9-CM, review resume medis, kelengkapan klaim & monitoring integrasi SATUSEHAT.

## 2. Arsitektur Modular

```text
app/
├── Enums/                  # Enum RoleCode, AuditAction, EncounterType, SatusehatStatus (bertahap)
├── Http/
│   ├── Controllers/
│   │   ├── Auth/           # AuthenticatedSessionController
│   │   ├── Admin/          # UserController, RoleController, AuditLogController
│   │   ├── DashboardController.php
│   │   └── ProfileController.php
│   ├── Middleware/         # EnsureUserIsActive, RoleMiddleware, PermissionMiddleware, CheckSessionTimeout
│   └── Requests/           # FormRequest terpisah per fitur (validasi ketat)
├── Models/                 # Eloquent models dengan relasi, casts, dan enkripsi field sensitif
├── Policies/               # Pembatasan akses rekam medis berbasis kewenangan
└── Services/
    ├── AuditService.php            # Pencatatan audit trail aktivitas & perubahan data
    ├── DashboardService.php        # Agregasi statistik dashboard & kesiapan modul
    ├── UserManagementService.php   # Logika transaksi CRUD pengguna & RBAC
    └── Satusehat/                  # (Tahap 8-9) OAuth2, FHIR Mappers, Dispatcher, Retry Service
```

## 3. Rancangan Tabel Database (Tahap 1 - 10)

- **Tahap 1 (Fondasi & Keamanan)**: `users`, `roles`, `permissions`, `permission_role`, `role_user`, `audit_logs`, `hospital_settings`, `sessions`, `cache`, `jobs`
- **Tahap 2 (Master Data)**: `patients`, `doctors`, `practitioners`, `polyclinics`, `rooms`, `medications`, `medical_actions`, `icd10_codes`, `icd9cm_codes`, `lab_tests`, `radiology_tests`
- **Tahap 3 (Pendaftaran)**: `registrations`, `encounters`
- **Tahap 4–6 (EMR & Penunjang)**: `medical_records`, `anamneses`, `physical_examinations`, `vital_signs`, `diagnoses`, `diagnosis_details`, `procedures`, `prescriptions`, `prescription_details`, `laboratory_orders`, `laboratory_results`, `radiology_orders`, `radiology_results`, `inpatient_records`, `cppt_records`
- **Tahap 7 (Dokumen)**: `medical_summaries`, `medical_documents`
- **Tahap 8–9 (SATUSEHAT FHIR R4)**: `satusehat_configurations`, `satusehat_mappings`, `satusehat_logs`, `satusehat_resource_references`

## 4. Strategi Keamanan & Kepatuhan RME (Permenkes No. 24 Tahun 2022)
- Autentikasi berbasis session dengan timeout otomatis (`SESSION_LIFETIME=30` menit) & proteksi CSRF.
- Enkripsi atribut sensitif (NIK/credential) menggunakan Laravel `encrypted` cast (`APP_KEY` AES-256-CBC).
- Audit trail immutable untuk login, logout, akses baca/ubah rekam medis, dan perubahan hak akses.
- Query parameter binding via Eloquent / Query Builder untuk pencegahan SQL Injection.
- RBAC berlapis (`role` + `permission` middleware & Laravel Policy).
