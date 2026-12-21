# Panduan Instalasi & Pengujian — Smart TXT Parser INA-CBG / E-Klaim & AI Casemix Analyzer

## 1. Prasyarat Lingkungan
- PHP `^8.2` (di lingkungan lokal Windows ini: `C:\xampp\php83\php.exe`, PHP 8.3.37)
- Laravel `12.x` (`emr-simrs`)
- MySQL / MariaDB (`emr_simrs` dan `emr_simrs_test`)
- Ekstensi PHP: `mbstring`, `iconv`, `pdo_mysql`, `json`
- Paket `barryvdh/laravel-dompdf` (sudah terpasang di `composer.json`)

## 2. Langkah Instalasi & Aktivasi Modul
1. Jalankan migrasi tabel Casemix:
   ```powershell
   C:\xampp\php83\php.exe artisan migrate
   ```
2. Jalankan seeder profil bawaan E-Klaim (aman dijalankan ulang karena idempotent):
   ```powershell
   C:\xampp\php83\php.exe artisan db:seed --class=CasemixParserProfileSeeder
   ```
   Atau seeder lengkap:
   ```powershell
   C:\xampp\php83\php.exe artisan db:seed
   ```
3. Untuk pemrosesan file berukuran besar secara asinkron menggunakan Laravel Queue (`QUEUE_CONNECTION=database` di `.env`):
   ```powershell
   C:\xampp\php83\php.exe artisan queue:work --tries=2 --timeout=600
   ```
4. Jalankan server pengembangan:
   ```powershell
   .\start-emr.bat
   ```
   Akses melalui `http://127.0.0.1:8000` lalu login menggunakan akun role **Casemix** (`casemix.nadia`) atau **Administrator**.

## 3. Alur Penggunaan
1. Buka menu **AI Casemix Analyzer -> Smart TXT Parser**.
2. Unggah file TXT hasil ekspor E-Klaim / Casemix (`.txt`, `.csv`, `.tsv`, `.dat`, maksimal 50 MB).
3. Sistem secara otomatis:
   - Memvalidasi MIME type, ekstensi, ukuran, dan menyimpan di private storage (`storage/app/private/casemix_imports`).
   - Menghitung checksum SHA-256 untuk mencegah impor duplikat tidak disengaja.
   - Mendeteksi encoding (`UTF-8`, `UTF-8-BOM`, `Windows-1252`, `ISO-8859-1`, `UTF-16`), delimiter (`\t`, `;`, `|`, `,`, `^`), header, versi E-Klaim, dan struktur record.
4. Pada halaman **Preview**, periksa metadata file, 50 baris pertama, dan sampel hasil normalisasi sebelum menyimpan permanen.
   - Jika format tidak dikenali atau file tanpa header, gunakan **Mapping Kolom Manual** dan centang opsi simpan **Profil Format** agar dapat dipakai ulang.
   - Jika file merupakan ekspor terenkripsi E-Klaim (`----BEGIN ENCRYPTED DATA----`), sistem menolak memaksa parsing dan menampilkan pesan yang jelas.
5. Klik **Proses & Simpan Permanen ke MySQL** (atau **Proses via Laravel Queue** untuk file besar).
6. Lihat hasil pada tab **Valid (Hijau)**, **Warning (Kuning)**, **Error (Merah)**, unduh laporan **CSV/PDF**, atau buka **Dashboard AI Casemix Analyzer** untuk melihat Pending Risk Score, Revenue Analyzer, Validasi ICD & Grouper, serta rekomendasi per Nomor SEP.

## 4. Menjalankan Pengujian Otomatis
```powershell
C:\xampp\php83\php.exe artisan test tests/Unit/CasemixTxtParserUnitTest.php tests/Feature/CasemixTxtParserFeatureTest.php
```
Untuk memverifikasi seluruh test suite aplikasi agar modul sebelumnya tetap aman:
```powershell
C:\xampp\php83\php.exe artisan test
```
