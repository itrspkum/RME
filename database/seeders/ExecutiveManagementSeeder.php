<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetMaintenance;
use App\Models\Bed;
use App\Models\BpjsClaim;
use App\Models\BpjsClaimDetail;
use App\Models\BpjsLog;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeShift;
use App\Models\EmployeeTraining;
use App\Models\Encounter;
use App\Models\FinanceTransaction;
use App\Models\HospitalBudget;
use App\Models\InpatientRecord;
use App\Models\InventoryItem;
use App\Models\InventoryProcurement;
use App\Models\LaboratoryOrder;
use App\Models\LaboratoryResult;
use App\Models\Medication;
use App\Models\MedicineBatch;
use App\Models\MedicineStock;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\PharmacyDepot;
use App\Models\PharmacyTransaction;
use App\Models\Polyclinic;
use App\Models\Practitioner;
use App\Models\QualityIndicator;
use App\Models\RadiologyOrder;
use App\Models\RadiologyResult;
use App\Models\Receivable;
use App\Models\Referral;
use App\Models\Room;
use App\Models\RoomTransfer;
use App\Models\SimrsApiToken;
use App\Models\SimrsNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ExecutiveManagementSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('username', 'admin')->first();
        $today = Carbon::today();
        $now = Carbon::now();

        // 1. Departments (Unit RS terhubung dengan Poliklinik)
        $polyclinics = Polyclinic::query()->get()->keyBy('code');
        $departmentsData = [
            ['code' => 'DEPT-RJ', 'name' => 'Instalasi Rawat Jalan', 'category' => 'pelayanan', 'polyclinic_id' => $polyclinics['POL-UMU']->id ?? null, 'head_name' => 'dr. Hendra Wijaya, Sp.PD'],
            ['code' => 'DEPT-RI', 'name' => 'Instalasi Rawat Inap', 'category' => 'pelayanan', 'polyclinic_id' => null, 'head_name' => 'Ns. Siti Aminah, S.Kep'],
            ['code' => 'DEPT-IGD', 'name' => 'Instalasi Gawat Darurat (IGD)', 'category' => 'pelayanan', 'polyclinic_id' => $polyclinics['IGD']->id ?? null, 'head_name' => 'dr. Reza Pratama'],
            ['code' => 'DEPT-FAR', 'name' => 'Instalasi Farmasi', 'category' => 'penunjang', 'polyclinic_id' => null, 'head_name' => 'apt. Rahmat Hidayat, M.Farm'],
            ['code' => 'DEPT-LAB', 'name' => 'Instalasi Laboratorium Klinik', 'category' => 'penunjang', 'polyclinic_id' => null, 'head_name' => 'Dewi Lestari, A.Md.AK'],
            ['code' => 'DEPT-RAD', 'name' => 'Instalasi Radiologi', 'category' => 'penunjang', 'polyclinic_id' => null, 'head_name' => 'Agus Pratama, A.Md.Rad'],
            ['code' => 'DEPT-OK', 'name' => 'Instalasi Bedah Sentral (OK)', 'category' => 'pelayanan', 'polyclinic_id' => $polyclinics['POL-BED']->id ?? null, 'head_name' => 'dr. Bagus, Sp.B'],
            ['code' => 'DEPT-KEU', 'name' => 'Bagian Keuangan & Akuntansi', 'category' => 'manajemen', 'polyclinic_id' => null, 'head_name' => 'Andi Prasetyo, SE, Ak'],
            ['code' => 'DEPT-CAS', 'name' => 'Unit Casemix & Rekam Medis', 'category' => 'manajemen', 'polyclinic_id' => null, 'head_name' => 'Nadia Kusuma, A.Md.RMIK'],
            ['code' => 'DEPT-IT', 'name' => 'Instalasi SIMRS & IT', 'category' => 'administrasi', 'polyclinic_id' => null, 'head_name' => 'Fajar Nugroho, S.Kom'],
        ];

        $departments = [];
        foreach ($departmentsData as $dept) {
            $model = Department::query()->updateOrCreate(['code' => $dept['code']], array_merge($dept, ['is_active' => true]));
            $departments[$dept['code']] = $model;
        }

        // 2. Beds per Room (dari Rooms existing, sinkron dengan InpatientRecord aktif)
        $activeInpatients = InpatientRecord::query()->where('status', 'active')->get()->keyBy('room_id');
        foreach (Room::query()->whereIn('room_type', ['rawat_inap', 'icu', 'igd'])->get() as $room) {
            $capacity = max(1, (int) $room->bed_capacity);
            $activeInpatient = $activeInpatients->get($room->id);
            for ($i = 1; $i <= $capacity; $i++) {
                $bedCode = $room->room_code.'-B'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $isOccupiedFirst = $i === 1 && $activeInpatient;
                $isDemoOccupied = ! $isOccupiedFirst && $room->room_type === 'rawat_inap' && $i <= min(2, $capacity - 1);
                $status = ($isOccupiedFirst || $isDemoOccupied) ? 'occupied' : 'available';
                if ($room->room_code === 'R-K3-01' && $i === $capacity) {
                    $status = 'maintenance';
                }
                $bed = Bed::query()->updateOrCreate(
                    ['bed_code' => $bedCode],
                    [
                        'room_id' => $room->id,
                        'bed_number' => 'Bed '.$i,
                        'class_name' => $room->class_name ?? strtoupper($room->room_type),
                        'status' => $status,
                        'current_inpatient_record_id' => $isOccupiedFirst ? $activeInpatient->id : null,
                        'current_patient_id' => $isOccupiedFirst ? $activeInpatient->patient_id : null,
                        'notes' => $status === 'maintenance' ? '[DEMO] Kalibrasi bed & perbaikan rel' : null,
                        'is_active' => true,
                    ]
                );
                if ($isOccupiedFirst && ! $activeInpatient->bed_id) {
                    $activeInpatient->update([
                        'bed_id' => $bed->id,
                        'expected_discharge_date' => $today->copy()->addDays(2),
                        'discharge_readiness' => 'potensi_pulang',
                    ]);
                }
            }
            $occupiedCount = Bed::query()->where('room_id', $room->id)->where('status', 'occupied')->count();
            $room->update(['occupied_beds' => $occupiedCount]);
        }

        // Seed 1 demo room transfer
        if (! RoomTransfer::query()->exists() && ($firstInpatient = InpatientRecord::query()->first())) {
            $icuRoom = Room::query()->where('room_code', 'R-ICU-01')->first();
            $k1Room = Room::query()->where('room_code', 'R-K1-01')->first();
            RoomTransfer::query()->create([
                'inpatient_record_id' => $firstInpatient->id,
                'encounter_id' => $firstInpatient->encounter_id,
                'patient_id' => $firstInpatient->patient_id,
                'from_room_id' => $icuRoom?->id ?? $firstInpatient->room_id,
                'to_room_id' => $k1Room?->id ?? $firstInpatient->room_id,
                'transferred_at' => $now->copy()->subDays(1),
                'transferred_by' => $admin?->id,
                'reason' => '[DEMO] Kondisi klinis stabil, pindah ruang dari observasi intensif ke bangsal perawatan',
            ]);
        }

        // 3. Pharmacy Depots, Batches, Stocks & Transactions
        $depotsData = [
            ['code' => 'DEP-UTAMA', 'name' => 'Gudang Farmasi Utama', 'location' => 'Gedung Penunjang Lt. 1', 'is_main' => true],
            ['code' => 'DEP-RJ', 'name' => 'Depo Farmasi Rawat Jalan', 'location' => 'Lantai 1 Poliklinik', 'is_main' => false],
            ['code' => 'DEP-RI', 'name' => 'Depo Farmasi Rawat Inap', 'location' => 'Lantai 2 Bangsal', 'is_main' => false],
            ['code' => 'DEP-IGD', 'name' => 'Depo Farmasi IGD 24 Jam', 'location' => 'Instalasi Gawat Darurat', 'is_main' => false],
        ];
        $depots = [];
        foreach ($depotsData as $d) {
            $depots[$d['code']] = PharmacyDepot::query()->updateOrCreate(['code' => $d['code']], array_merge($d, ['is_active' => true]));
        }

        $medications = Medication::query()->orderBy('id')->get();
        $patients = Patient::query()->orderBy('id')->get();
        $doctors = Doctor::query()->orderBy('id')->get();
        $encounters = Encounter::query()->orderBy('id')->get();

        foreach ($medications as $idx => $med) {
            $edDate = match (true) {
                $idx === 0 => $today->copy()->addDays(22),   // ED < 30 hari
                $idx === 1 => $today->copy()->addDays(50),   // ED < 60 hari
                $idx === 2 => $today->copy()->addDays(80),   // ED < 90 hari
                $idx === 11 => $today->copy()->subDays(10),  // Sudah ED
                default => $today->copy()->addMonths(10 + $idx),
            };
            $batch = MedicineBatch::query()->updateOrCreate(
                ['medication_id' => $med->id, 'batch_number' => 'BCH-'.date('Y').'-'.str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'supplier_name' => $idx % 2 === 0 ? 'PT Kimia Farma Trading (DEMO)' : 'PT Enseval Putera Megatrading (DEMO)',
                    'manufactured_date' => $today->copy()->subMonths(8),
                    'expired_date' => $edDate,
                    'purchase_price' => max(200, (float) $med->price * 0.72),
                    'initial_qty' => max(50, $med->stock + 100),
                    'remaining_qty' => $med->stock,
                    'received_at' => $now->copy()->subDays(45),
                    'is_active' => true,
                ]
            );

            $lastMove = match (true) {
                $idx >= 10 => $now->copy()->subDays(95), // Tidak bergerak > 90 hari
                $idx >= 7 => $now->copy()->subDays(35),  // Slow moving
                default => $now->copy()->subDays($idx + 1), // Fast moving
            };

            MedicineStock::query()->updateOrCreate(
                ['pharmacy_depot_id' => $depots['DEP-UTAMA']->id, 'medication_id' => $med->id, 'medicine_batch_id' => $batch->id],
                [
                    'quantity' => (int) ceil($med->stock * 0.6),
                    'min_stock' => $med->min_stock,
                    'last_movement_at' => $lastMove,
                ]
            );
            MedicineStock::query()->updateOrCreate(
                ['pharmacy_depot_id' => $depots['DEP-RJ']->id, 'medication_id' => $med->id, 'medicine_batch_id' => $batch->id],
                [
                    'quantity' => (int) floor($med->stock * 0.4),
                    'min_stock' => max(10, (int) floor($med->min_stock * 0.4)),
                    'last_movement_at' => $lastMove,
                ]
            );
        }

        if (! PharmacyTransaction::query()->exists() && $medications->isNotEmpty()) {
            foreach ($medications->take(8) as $idx => $med) {
                $batch = MedicineBatch::query()->where('medication_id', $med->id)->first();
                $qtyIn = 200;
                $buyPrice = $batch ? (float) $batch->purchase_price : ((float) $med->price * 0.7);
                PharmacyTransaction::query()->create([
                    'transaction_number' => 'PHM-IN-'.str_pad((string) ($idx + 1), 5, '0', STR_PAD_LEFT),
                    'transaction_type' => 'pembelian',
                    'pharmacy_depot_id' => $depots['DEP-UTAMA']->id,
                    'medication_id' => $med->id,
                    'medicine_batch_id' => $batch?->id,
                    'payment_type' => 'Internal',
                    'quantity' => $qtyIn,
                    'unit_price' => $buyPrice,
                    'total_amount' => $qtyIn * $buyPrice,
                    'transaction_date' => $now->copy()->subDays(18 - $idx),
                    'notes' => '[DEMO] Pembelian pengadaan stok farmasi bulanan',
                    'created_by' => $admin?->id,
                ]);

                $qtyOut = $idx < 4 ? 120 - ($idx * 15) : 18;
                $patient = $patients->get($idx % max(1, $patients->count()));
                $enc = $encounters->get($idx % max(1, $encounters->count()));
                PharmacyTransaction::query()->create([
                    'transaction_number' => 'PHM-OUT-'.str_pad((string) ($idx + 1), 5, '0', STR_PAD_LEFT),
                    'transaction_type' => 'pemakaian_pasien',
                    'pharmacy_depot_id' => $depots['DEP-RJ']->id,
                    'medication_id' => $med->id,
                    'medicine_batch_id' => $batch?->id,
                    'encounter_id' => $enc?->id,
                    'patient_id' => $patient?->id,
                    'payment_type' => $idx % 3 === 0 ? 'Umum' : 'BPJS',
                    'quantity' => $qtyOut,
                    'unit_price' => (float) $med->price,
                    'total_amount' => $qtyOut * (float) $med->price,
                    'transaction_date' => $now->copy()->subDays($idx % 7),
                    'notes' => '[DEMO] Pemakaian & dispensing resep pasien',
                    'created_by' => $admin?->id,
                ]);
            }

            // 1 distribusi antar depo
            $firstMed = $medications->first();
            $firstBatch = MedicineBatch::query()->where('medication_id', $firstMed->id)->first();
            PharmacyTransaction::query()->create([
                'transaction_number' => 'PHM-DST-00001',
                'transaction_type' => 'distribusi',
                'pharmacy_depot_id' => $depots['DEP-UTAMA']->id,
                'destination_depot_id' => $depots['DEP-IGD']->id,
                'medication_id' => $firstMed->id,
                'medicine_batch_id' => $firstBatch?->id,
                'payment_type' => 'Internal',
                'quantity' => 100,
                'unit_price' => (float) $firstMed->price,
                'total_amount' => 100 * (float) $firstMed->price,
                'transaction_date' => $now->copy()->subDays(2),
                'notes' => '[DEMO] Distribusi dari Gudang Utama ke Depo IGD',
                'created_by' => $admin?->id,
            ]);
        }

        // 4. Finance Transactions, Budgets, Payments, BPJS Claims & Receivables (DEMO terikat ke encounter/pasien/dokter)
        if (! HospitalBudget::query()->exists()) {
            $budgetTargets = [
                ['DEPT-RJ', 'rawat_jalan', 'revenue_target', 450000000],
                ['DEPT-RI', 'rawat_inap', 'revenue_target', 850000000],
                ['DEPT-IGD', 'igd', 'revenue_target', 280000000],
                ['DEPT-FAR', 'farmasi', 'revenue_target', 520000000],
                ['DEPT-LAB', 'laboratorium', 'revenue_target', 210000000],
                ['DEPT-RAD', 'radiologi', 'revenue_target', 190000000],
                ['DEPT-OK', 'operasi', 'revenue_target', 400000000],
                ['DEPT-KEU', 'operasional', 'expense_budget', 1650000000],
            ];
            foreach ($budgetTargets as [$deptCode, $cat, $type, $target]) {
                HospitalBudget::query()->create([
                    'fiscal_year' => (int) $today->format('Y'),
                    'fiscal_month' => (int) $today->format('m'),
                    'department_id' => $departments[$deptCode]->id ?? null,
                    'category' => $cat,
                    'budget_type' => $type,
                    'target_amount' => $target,
                    'notes' => '[DEMO] Target RKAP Rumah Sakit bulan berjalan',
                ]);
            }
        }

        if (! FinanceTransaction::query()->exists()) {
            $financeSeeds = [
                ['income', 'rawat_jalan', 'DEPT-RJ', 'BPJS', 142500000, 'Pendapatan pelayanan Rawat Jalan BPJS [DEMO]', 0],
                ['income', 'rawat_jalan', 'DEPT-RJ', 'Umum', 48500000, 'Pendapatan pelayanan Rawat Jalan Umum & Asuransi [DEMO]', 1],
                ['income', 'rawat_inap', 'DEPT-RI', 'BPJS', 385000000, 'Pendapatan kamar & perawatan Rawat Inap BPJS [DEMO]', 2],
                ['income', 'rawat_inap', 'DEPT-RI', 'Asuransi Lain', 96000000, 'Pendapatan perawatan Rawat Inap Asuransi Swasta [DEMO]', 3],
                ['income', 'igd', 'DEPT-IGD', 'BPJS', 92000000, 'Pendapatan kegawatdaruratan IGD [DEMO]', 4],
                ['income', 'farmasi', 'DEPT-FAR', 'BPJS', 184000000, 'Pendapatan penjualan obat resep & depo [DEMO]', 1],
                ['income', 'farmasi', 'DEPT-FAR', 'Umum', 64500000, 'Pendapatan farmasi pasien umum [DEMO]', 0],
                ['income', 'laboratorium', 'DEPT-LAB', 'BPJS', 88400000, 'Pendapatan pemeriksaan laboratorium klinik [DEMO]', 2],
                ['income', 'radiologi', 'DEPT-RAD', 'BPJS', 76200000, 'Pendapatan pemeriksaan radiologi X-Ray/USG/CT [DEMO]', 3],
                ['income', 'operasi', 'DEPT-OK', 'BPJS', 195000000, 'Pendapatan tindakan bedah & kamar operasi [DEMO]', 5],
                ['expense', 'pembelian_obat', 'DEPT-FAR', 'Internal', 162000000, 'Pengeluaran pembelian obat & BHP farmasi [DEMO]', 4],
                ['expense', 'biaya_sdm', 'DEPT-KEU', 'Internal', 415000000, 'Pengeluaran gaji, jasa medis & lembur SDM [DEMO]', 6],
                ['expense', 'operasional', 'DEPT-KEU', 'Internal', 148000000, 'Biaya listrik, air, oksigen medis & operasional RS [DEMO]', 8],
                ['expense', 'pemeliharaan_aset', 'DEPT-IT', 'Internal', 36500000, 'Biaya kalibrasi alkes & pemeliharaan sarana RS [DEMO]', 10],
            ];

            foreach ($financeSeeds as $i => [$entryType, $cat, $deptCode, $payCat, $amount, $desc, $daysAgo]) {
                $enc = $encounters->get($i % max(1, $encounters->count()));
                $doc = $doctors->get($i % max(1, $doctors->count()));
                FinanceTransaction::query()->create([
                    'transaction_number' => 'FIN-'.$today->format('Ym').'-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                    'transaction_date' => $today->copy()->subDays($daysAgo),
                    'entry_type' => $entryType,
                    'category' => $cat,
                    'department_id' => $departments[$deptCode]->id ?? null,
                    'encounter_id' => $entryType === 'income' ? $enc?->id : null,
                    'patient_id' => $entryType === 'income' ? $enc?->patient_id : null,
                    'doctor_id' => $entryType === 'income' ? ($enc?->doctor_id ?? $doc?->id) : null,
                    'payment_method_category' => $payCat,
                    'amount' => $amount,
                    'description' => $desc,
                    'status' => 'posted',
                    'created_by' => $admin?->id,
                ]);
            }

            // Tambahkan data bulan lalu untuk perbandingan tren bulanan & MoM
            for ($m = 1; $m <= 5; $m++) {
                $pastDate = $today->copy()->subMonths($m)->startOfMonth()->addDays(10);
                FinanceTransaction::query()->create([
                    'transaction_number' => 'FIN-HIST-INC-'.$m,
                    'transaction_date' => $pastDate,
                    'entry_type' => 'income',
                    'category' => 'rawat_inap',
                    'department_id' => $departments['DEPT-RI']->id ?? null,
                    'payment_method_category' => 'BPJS',
                    'amount' => 1180000000 + ($m * 25000000),
                    'description' => '[DEMO] Akumulasi pendapatan RS bulan ke-'.$m.' sebelumnya',
                    'status' => 'posted',
                    'created_by' => $admin?->id,
                ]);
                FinanceTransaction::query()->create([
                    'transaction_number' => 'FIN-HIST-EXP-'.$m,
                    'transaction_date' => $pastDate,
                    'entry_type' => 'expense',
                    'category' => 'operasional',
                    'department_id' => $departments['DEPT-KEU']->id ?? null,
                    'payment_method_category' => 'Internal',
                    'amount' => 745000000 + ($m * 12000000),
                    'description' => '[DEMO] Akumulasi pengeluaran RS bulan ke-'.$m.' sebelumnya',
                    'status' => 'posted',
                    'created_by' => $admin?->id,
                ]);
            }
        }

        if (! Payment::query()->exists() && $patients->isNotEmpty()) {
            foreach ($encounters->take(5) as $idx => $enc) {
                $payer = $enc->registration?->payment_type ?? ($idx % 2 === 0 ? 'BPJS' : 'Umum');
                Payment::query()->create([
                    'payment_number' => 'PAY-'.str_pad((string) ($idx + 1), 6, '0', STR_PAD_LEFT),
                    'payment_date' => $now->copy()->subDays($idx),
                    'encounter_id' => $enc->id,
                    'patient_id' => $enc->patient_id,
                    'payer_type' => $payer,
                    'payment_method' => $payer === 'BPJS' ? 'Klaim BPJS' : ($idx % 2 === 0 ? 'QRIS' : 'Transfer'),
                    'amount' => 350000 + ($idx * 175000),
                    'status' => 'paid',
                    'received_by' => $admin?->id,
                    'notes' => '[DEMO] Pembayaran tagihan pasien terverifikasi',
                ]);
            }
        }

        // 5. BPJS Claims & Receivables
        if (! BpjsClaim::query()->exists()) {
            $claimSeeds = [
                ['SEP-0301R001-001', 'rawat_jalan', 'I10', 'I-4-10-I', 'Hipertensi esensial ringan', 'dibayar', 485000, 485000, 0, 485000, null, 100, []],
                ['SEP-0301R001-002', 'rawat_inap', 'A01.0', 'A-4-10-II', 'Demam tifoid sedang', 'pending', 4250000, 0, 4250000, 0, 'Resume medis belum ditandatangani DPJP dan hasil kultur belum terlampir', 75, ['Tanda tangan DPJP', 'Hasil Lab Kultur']],
                ['SEP-0301R001-003', 'rawat_inap', 'I63.9', 'G-4-15-III', 'Stroke iskemik berat', 'dispute', 12450000, 8900000, 3550000, 0, 'Verifikator BPJS mempertanyakan kode severity level III & CT Scan ulang', 85, ['Expertise CT-Scan Kepala']],
                ['SEP-0301R001-004', 'igd', 'S06.0', 'Q-5-22-I', 'Cedera kepala ringan IGD', 'terkirim', 1850000, 1850000, 0, 0, null, 95, []],
                ['SEP-0301R001-005', 'rawat_jalan', 'E11.9', 'E-4-10-I', 'Diabetes melitus tipe 2', 'diajukan', 540000, 0, 0, 0, null, 90, ['Salinan Resep Obat Kronis']],
                ['SEP-0301R001-006', 'rawat_inap', 'J18.9', 'J-4-16-II', 'Pneumonia komunitas', 'tidak_layak', 3900000, 0, 3900000, 0, 'Tanggal masuk & pulang bertumpuk dengan klaim episode sebelumnya', 60, ['Verifikasi SEP Ganda', 'Foto Thorax PA']],
            ];

            foreach ($claimSeeds as $idx => [$sep, $svc, $icd, $cbg, $desc, $status, $sub, $app, $pend, $paid, $reason, $score, $missing]) {
                $enc = $encounters->get($idx % max(1, $encounters->count()));
                $doc = $doctors->get($idx % max(1, $doctors->count()));
                $claim = BpjsClaim::query()->create([
                    'claim_number' => 'CLM-'.$today->format('Ym').'-'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                    'sep_number' => $sep,
                    'encounter_id' => $enc?->id,
                    'patient_id' => $enc?->patient_id ?? $patients->first()?->id,
                    'doctor_id' => $enc?->doctor_id ?? $doc?->id,
                    'polyclinic_id' => $enc?->polyclinic_id ?? $polyclinics->first()?->id,
                    'service_type' => $svc,
                    'primary_icd10_code' => $icd,
                    'inacbg_code' => $cbg,
                    'inacbg_description' => $desc.' [DEMO]',
                    'claim_date' => $today->copy()->subDays($idx * 3),
                    'submission_date' => in_array($status, ['terkirim', 'pending', 'dispute', 'tidak_layak', 'dibayar']) ? $today->copy()->subDays(max(0, ($idx * 3) - 1)) : null,
                    'submitted_amount' => $sub,
                    'approved_amount' => $app,
                    'pending_amount' => $pend,
                    'paid_amount' => $paid,
                    'status' => $status,
                    'pending_reason' => $reason,
                    'document_completeness_score' => $score,
                    'missing_documents' => $missing,
                    'verified_by' => $admin?->id,
                    'notes' => '[DEMO] Data klaim INA-CBG SIMRS',
                ]);

                BpjsClaimDetail::query()->create([
                    'bpjs_claim_id' => $claim->id,
                    'item_type' => 'tindakan',
                    'item_code' => 'CBG-'.$cbg,
                    'item_name' => 'Paket Layanan '.$desc,
                    'quantity' => 1,
                    'unit_tariff' => $sub * 0.7,
                    'total_tariff' => $sub * 0.7,
                    'is_verified' => true,
                ]);
                BpjsClaimDetail::query()->create([
                    'bpjs_claim_id' => $claim->id,
                    'item_type' => 'obat',
                    'item_code' => 'OBT-PKT',
                    'item_name' => 'Farmasi & BHP Terkait Episode',
                    'quantity' => 1,
                    'unit_tariff' => $sub * 0.3,
                    'total_tariff' => $sub * 0.3,
                    'is_verified' => $status !== 'pending',
                ]);

                if (in_array($status, ['terkirim', 'pending', 'dispute'])) {
                    Receivable::query()->create([
                        'receivable_number' => 'AR-BPJS-'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                        'receivable_type' => 'BPJS',
                        'payer_name' => 'BPJS Kesehatan Cabang Jakarta Pusat',
                        'encounter_id' => $claim->encounter_id,
                        'patient_id' => $claim->patient_id,
                        'bpjs_claim_id' => $claim->id,
                        'invoice_date' => $claim->claim_date,
                        'due_date' => $claim->claim_date->copy()->addDays(30),
                        'total_amount' => $sub,
                        'paid_amount' => 0,
                        'remaining_amount' => $sub,
                        'status' => $status === 'dispute' ? 'dispute' : 'unpaid',
                        'notes' => '[DEMO] Piutang klaim BPJS SEP '.$sep,
                    ]);
                }
            }

            // Piutang pasien umum
            if ($patients->isNotEmpty()) {
                Receivable::query()->create([
                    'receivable_number' => 'AR-UMUM-0001',
                    'receivable_type' => 'Umum',
                    'payer_name' => $patients->first()->name,
                    'patient_id' => $patients->first()->id,
                    'encounter_id' => $encounters->first()?->id,
                    'invoice_date' => $today->copy()->subDays(12),
                    'due_date' => $today->copy()->subDays(2),
                    'total_amount' => 2750000,
                    'paid_amount' => 1000000,
                    'remaining_amount' => 1750000,
                    'status' => 'overdue',
                    'notes' => '[DEMO] Cicilan biaya rawat inap pasien umum',
                ]);
            }
        }

        // 6. Enrich existing Lab & Radiology for analytical tracking (kritis, RIS/PACS)
        if ($labOrder = LaboratoryOrder::query()->first()) {
            $labOrder->update(['total_tariff' => 385000, 'result_delivery_status' => 'validated']);
            if ($firstLabResult = LaboratoryResult::query()->where('laboratory_order_id', $labOrder->id)->first()) {
                $firstLabResult->update(['is_critical' => true, 'validated_by' => $admin?->id, 'validated_at' => $now]);
            }
        }
        if ($radOrder = RadiologyOrder::query()->first()) {
            $radOrder->update(['total_tariff' => 450000, 'ris_pacs_status' => 'synced', 'delivery_status' => 'read']);
            if ($firstRadRes = RadiologyResult::query()->where('radiology_order_id', $radOrder->id)->first()) {
                $firstRadRes->update(['is_read' => true, 'read_at' => $now]);
            }
        }

        // 7. Referrals
        if (! Referral::query()->exists() && $patients->isNotEmpty()) {
            $refSeeds = [
                ['masuk', 'Puskesmas Pamotan', 'Puskesmas', 'RS PKU Muhammadiyah Pamotan', 'Pamotan', 'I10', 'Hipertensi esensial', 'POL-INT'],
                ['masuk', 'Klinik Pratama PKU', 'Klinik', 'RS PKU Muhammadiyah Pamotan', 'Lasem', 'E11.9', 'Diabetes melitus tipe 2', 'POL-INT'],
                ['masuk', 'Puskesmas Pancur', 'Puskesmas', 'RS PKU Muhammadiyah Pamotan', 'Pancur', 'J45.9', 'Asma bronkial', 'POL-UMU'],
                ['keluar', 'RS PKU Muhammadiyah Pamotan', 'RS Lain', 'RSUD dr. R. Soetrasno Rembang', 'Rembang', 'I63.9', 'Stroke iskemik butuh trombektomi', 'IGD'],
            ];
            foreach ($refSeeds as $idx => [$dir, $orig, $origType, $dest, $dist, $icd, $diag, $polyCode]) {
                $p = $patients->get($idx % $patients->count());
                Referral::query()->create([
                    'referral_number' => 'RJK-'.$today->format('Ym').'-'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                    'direction' => $dir,
                    'referral_date' => $today->copy()->subDays($idx * 2),
                    'patient_id' => $p->id,
                    'polyclinic_id' => $polyclinics[$polyCode]->id ?? null,
                    'doctor_id' => $doctors->first()?->id,
                    'origin_facility_name' => $orig.' [DEMO]',
                    'origin_facility_type' => $origType,
                    'destination_facility_name' => $dest,
                    'district_name' => $dist,
                    'icd10_code' => $icd,
                    'diagnosis_name' => $diag,
                    'reason' => '[DEMO] Rujukan berjenjang JKN / spesialistik',
                    'status' => 'processed',
                ]);
            }
        }

        // 8. Employees, Shifts, Attendances & Trainings (SDM)
        if (! Employee::query()->exists()) {
            $doctorList = Doctor::query()->get();
            foreach ($doctorList as $i => $doc) {
                Employee::query()->create([
                    'employee_code' => 'EMP-DR-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'name' => $doc->name,
                    'user_id' => $doc->user_id,
                    'doctor_id' => $doc->id,
                    'department_id' => $departments['DEPT-RJ']->id ?? null,
                    'category' => 'dokter',
                    'position' => $doc->specialization,
                    'employment_status' => 'aktif',
                    'join_date' => $today->copy()->subYears(4),
                    'phone' => $doc->phone,
                    'email' => $doc->email,
                    'competency_status' => 'valid',
                    'license_expiry_date' => $today->copy()->addYears(2),
                    'performance_score' => 92.5,
                    'base_salary' => 18500000,
                    'is_active' => true,
                ]);
            }

            foreach (Practitioner::query()->get() as $i => $prac) {
                $cat = str_contains(strtolower($prac->profession), 'perawat') || str_contains(strtolower($prac->profession), 'bidan')
                    ? 'perawat'
                    : 'nakes_lain';
                Employee::query()->create([
                    'employee_code' => 'EMP-NK-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'name' => $prac->name,
                    'user_id' => $prac->user_id,
                    'practitioner_id' => $prac->id,
                    'department_id' => $cat === 'perawat' ? ($departments['DEPT-RI']->id ?? null) : ($departments['DEPT-LAB']->id ?? null),
                    'category' => $cat,
                    'position' => $prac->profession,
                    'employment_status' => $i === 2 ? 'cuti' : 'aktif',
                    'join_date' => $today->copy()->subYears(3),
                    'phone' => $prac->phone,
                    'competency_status' => $i === 1 ? 'expiring' : 'valid',
                    'license_expiry_date' => $i === 1 ? $today->copy()->addDays(40) : $today->copy()->addYears(2),
                    'performance_score' => 88.0,
                    'base_salary' => 7500000,
                    'is_active' => true,
                ]);
            }

            $nonMedis = [
                ['EMP-NM-001', 'Andi Prasetyo, SE, Ak', 'DEPT-KEU', 'Manajer Keuangan', 'aktif', 91.0, 12500000],
                ['EMP-NM-002', 'Fajar Nugroho, S.Kom', 'DEPT-IT', 'Administrator SIMRS & Jaringan', 'aktif', 93.0, 9500000],
                ['EMP-NM-003', 'Nadia Kusuma, A.Md.RMIK', 'DEPT-CAS', 'Koordinator Casemix', 'aktif', 90.0, 8200000],
                ['EMP-NM-004', 'Rina Kartika', 'DEPT-RJ', 'Staf Admisi & Loket', 'aktif', 87.5, 5800000],
            ];
            foreach ($nonMedis as [$code, $name, $deptCode, $pos, $status, $score, $sal]) {
                Employee::query()->create([
                    'employee_code' => $code,
                    'name' => $name,
                    'department_id' => $departments[$deptCode]->id ?? null,
                    'category' => 'non_medis',
                    'position' => $pos,
                    'employment_status' => $status,
                    'join_date' => $today->copy()->subYears(2),
                    'competency_status' => 'valid',
                    'license_expiry_date' => $today->copy()->addYears(3),
                    'performance_score' => $score,
                    'base_salary' => $sal,
                    'is_active' => true,
                ]);
            }

            foreach (Employee::query()->get() as $idx => $emp) {
                $shiftName = ['Pagi', 'Siang', 'Malam', 'Non-Shift'][$idx % 4];
                EmployeeShift::query()->create([
                    'employee_id' => $emp->id,
                    'department_id' => $emp->department_id,
                    'shift_date' => $today,
                    'shift_name' => $shiftName,
                    'start_time' => $shiftName === 'Siang' ? '14:00:00' : ($shiftName === 'Malam' ? '21:00:00' : '07:30:00'),
                    'end_time' => $shiftName === 'Siang' ? '21:00:00' : ($shiftName === 'Malam' ? '07:30:00' : '14:30:00'),
                    'overtime_hours' => $idx % 3 === 0 ? 2.5 : 0,
                    'status' => $emp->employment_status === 'cuti' ? 'leave' : 'scheduled',
                ]);

                EmployeeAttendance::query()->create([
                    'employee_id' => $emp->id,
                    'attendance_date' => $today,
                    'check_in' => $emp->employment_status === 'cuti' ? null : '07:25:00',
                    'check_out' => $emp->employment_status === 'cuti' ? null : '14:35:00',
                    'status' => $emp->employment_status === 'cuti' ? 'cuti' : ($idx === 4 ? 'alpha' : 'hadir'),
                    'overtime_minutes' => $idx % 3 === 0 ? 150 : 0,
                ]);

                EmployeeTraining::query()->create([
                    'employee_id' => $emp->id,
                    'training_title' => $emp->category === 'non_medis' ? 'Keamanan Data Kesehatan & PDP' : 'Bantuan Hidup Dasar (BHD) & Patient Safety',
                    'provider' => 'Diklat RS PKU Muhammadiyah Pamotan [DEMO]',
                    'training_date' => $today->copy()->subMonths(2),
                    'hours' => 16,
                    'certificate_valid_until' => $today->copy()->addYear(),
                    'status' => 'completed',
                ]);
            }
        }

        // 9. Assets, Maintenances, Inventory Items & Procurements
        if (! Asset::query()->exists()) {
            $assetSeeds = [
                ['AST-ALK-001', 'Patient Monitor Mindray ICU 01 [DEMO]', 'Alat Kesehatan', 'DEPT-RI', 'Ruang ICU', 85000000, 72000000, 'baik', true, true, -350, 10, -180, 15],
                ['AST-ALK-002', 'Mesin X-Ray Digital Radiography [DEMO]', 'Alat Kesehatan', 'DEPT-RAD', 'Instalasi Radiologi', 1250000000, 980000000, 'baik', true, true, -380, -15, -90, 20],
                ['AST-ALK-003', 'Hematology Analyzer Sysmex 5-Diff [DEMO]', 'Alat Kesehatan', 'DEPT-LAB', 'Lab Patologi Klinik', 420000000, 350000000, 'dalam_pemeliharaan', true, true, -200, 165, -20, -2],
                ['AST-ALK-004', 'Ventilator Transport IGD [DEMO]', 'Alat Kesehatan', 'DEPT-IGD', 'IGD Zona Merah', 310000000, 260000000, 'rusak_ringan', true, true, -300, 65, -120, 5],
                ['AST-IT-001', 'Server Utama SIMRS & Database Rack [DEMO]', 'IT & Server', 'DEPT-IT', 'Ruang Data Center', 240000000, 200000000, 'baik', true, false, null, null, -60, 30],
                ['AST-SAR-001', 'Ambulans Gawat Darurat Type-1 [DEMO]', 'Kendaraan', 'DEPT-IGD', 'Parkir IGD', 680000000, 540000000, 'baik', false, false, null, null, -45, 45],
            ];
            foreach ($assetSeeds as [$code, $name, $cat, $deptCode, $loc, $acq, $curr, $cond, $inv, $medDev, $lastCal, $nextCal, $lastMaint, $nextMaint]) {
                $asset = Asset::query()->create([
                    'asset_code' => $code,
                    'name' => $name,
                    'category' => $cat,
                    'department_id' => $departments[$deptCode]->id ?? null,
                    'location' => $loc,
                    'acquisition_date' => $today->copy()->subYears(2),
                    'acquisition_cost' => $acq,
                    'current_value' => $curr,
                    'condition_status' => $cond,
                    'is_inventoried' => $inv,
                    'is_medical_device' => $medDev,
                    'last_calibration_date' => $lastCal !== null ? $today->copy()->addDays($lastCal) : null,
                    'next_calibration_date' => $nextCal !== null ? $today->copy()->addDays($nextCal) : null,
                    'last_maintenance_date' => $today->copy()->addDays($lastMaint),
                    'next_maintenance_date' => $today->copy()->addDays($nextMaint),
                    'serial_number' => 'SN-'.str_replace('-', '', $code),
                    'vendor_name' => 'PT Medika Teknindo [DEMO]',
                ]);

                AssetMaintenance::query()->create([
                    'asset_id' => $asset->id,
                    'maintenance_type' => $medDev ? 'kalibrasi' : 'pemeliharaan',
                    'scheduled_date' => $asset->next_maintenance_date ?? $today->copy()->addDays(14),
                    'cost' => 2500000,
                    'vendor_name' => 'BPFKA / PT Medika Teknindo',
                    'result_status' => ($nextMaint < 0 || ($nextCal !== null && $nextCal < 0)) ? 'pending' : 'pass',
                    'notes' => '[DEMO] Jadwal maintenance / kalibrasi berkala',
                ]);
            }
        }

        if (! InventoryItem::query()->exists()) {
            $invSeeds = [
                ['INV-BHP-001', 'Spuit 3 cc Steril Box 100 [DEMO]', 'BHP Medis', 'DEPT-IGD', 'Box', 12, 20, 95000],
                ['INV-BHP-002', 'Sarung Tangan Nitril M [DEMO]', 'BHP Medis', 'DEPT-RJ', 'Box', 0, 15, 78000],
                ['INV-LAB-001', 'Reagen Hematologi Diluent 20L [DEMO]', 'Reagen Lab', 'DEPT-LAB', 'Galon', 6, 4, 1450000],
                ['INV-ATK-001', 'Kertas Thermal Gelang Pasien [DEMO]', 'ATK', 'DEPT-RJ', 'Roll', 45, 10, 42000],
            ];
            foreach ($invSeeds as [$code, $name, $cat, $deptCode, $unit, $stock, $min, $price]) {
                $item = InventoryItem::query()->create([
                    'item_code' => $code,
                    'name' => $name,
                    'category' => $cat,
                    'department_id' => $departments[$deptCode]->id ?? null,
                    'unit' => $unit,
                    'stock' => $stock,
                    'min_stock' => $min,
                    'unit_price' => $price,
                    'last_restocked_at' => $now->copy()->subDays(14),
                    'is_active' => true,
                ]);
                InventoryProcurement::query()->create([
                    'procurement_number' => 'PO-LOG-'.$code,
                    'inventory_item_id' => $item->id,
                    'supplier_name' => 'PT Logistik Medis Nusantara [DEMO]',
                    'procurement_date' => $today->copy()->subDays(14),
                    'quantity' => 25,
                    'unit_cost' => $price,
                    'total_cost' => 25 * $price,
                    'status' => 'received',
                ]);
            }
        }

        // 10. Quality Indicators (Indikator Mutu RS)
        if (! QualityIndicator::query()->exists()) {
            $yr = (int) $today->format('Y');
            $mo = (int) $today->format('m');
            $indSeeds = [
                ['IND-BOR', 'Bed Occupancy Rate (BOR)', 'Pelayanan', 'DEPT-RI', 75.00, 68.50, '%', '>=', 'yellow'],
                ['IND-ALOS', 'Average Length of Stay (ALOS)', 'Pelayanan', 'DEPT-RI', 6.00, 4.20, 'Hari', '<=', 'green'],
                ['IND-TOI', 'Turn Over Interval (TOI)', 'Pelayanan', 'DEPT-RI', 3.00, 2.10, 'Hari', '<=', 'green'],
                ['IND-BTO', 'Bed Turn Over (BTO)', 'Pelayanan', 'DEPT-RI', 4.00, 3.80, 'Kali/Bln', '>=', 'yellow'],
                ['IND-NDR', 'Net Death Rate (NDR)', 'Mutu Nasional', 'DEPT-RI', 25.00, 12.40, '‰', '<=', 'green'],
                ['IND-GDR', 'Gross Death Rate (GDR)', 'Mutu Nasional', 'DEPT-RI', 45.00, 28.60, '‰', '<=', 'green'],
                ['IND-WTRJ', 'Waktu Tunggu Rawat Jalan', 'Mutu Nasional', 'DEPT-RJ', 60.00, 42.00, 'Menit', '<=', 'green'],
                ['IND-WTIGD', 'Waktu Tanggap Pelayanan IGD', 'Mutu Nasional', 'DEPT-IGD', 5.00, 4.10, 'Menit', '<=', 'green'],
                ['IND-IDP', 'Kepatuhan Identifikasi Pasien', 'Keselamatan Pasien', 'DEPT-RI', 100.00, 96.50, '%', '>=', 'yellow'],
                ['IND-HH', 'Kepatuhan Kebersihan Tangan (Hand Hygiene)', 'Keselamatan Pasien', 'DEPT-RI', 85.00, 88.20, '%', '>=', 'green'],
                ['IND-RM', 'Kelengkapan Pengisian Rekam Medis 1x24 Jam', 'Unit', 'DEPT-CAS', 100.00, 82.00, '%', '>=', 'red'],
            ];
            foreach ($indSeeds as [$code, $name, $cat, $deptCode, $target, $actual, $unit, $op, $color]) {
                QualityIndicator::query()->create([
                    'indicator_code' => $code,
                    'indicator_name' => $name,
                    'category' => $cat,
                    'department_id' => $departments[$deptCode]->id ?? null,
                    'period_year' => $yr,
                    'period_month' => $mo,
                    'target_value' => $target,
                    'actual_value' => $actual,
                    'unit_label' => $unit,
                    'comparison_operator' => $op,
                    'status_color' => $color,
                    'notes' => '[DEMO] Indikator mutu periode berjalan',
                ]);
            }
        }

        // 11. BPJS External Integration Logs (hanya success untuk yang respons 200 aktual)
        if (! BpjsLog::query()->exists()) {
            $bpjsSeeds = [
                ['vclaim', '/VClaim-rest/SEP/2.0/insert', 'POST', 'SEP-0301R001-001', 200, 'success', null],
                ['vclaim', '/VClaim-rest/Rujukan/List/Peserta', 'GET', '0001234567890', 504, 'failed', 'Gateway timeout saat menghubung server VClaim BPJS'],
                ['antrean_online', '/antreanrs/antrean/add', 'POST', 'ANT-RJ-0001', 200, 'success', null],
                ['mobile_jkn', '/antreanrs/antrean/updatewaktu', 'POST', 'MJKN-0002', 200, 'success', null],
                ['rs_online', '/sirs/bed/update', 'PUT', 'RS-3171001', null, 'pending', 'Menunggu sinkronisasi jadwal berkala SIRS RS Online'],
            ];
            foreach ($bpjsSeeds as $idx => [$svc, $ep, $method, $ref, $httpCode, $status, $err]) {
                BpjsLog::query()->create([
                    'service_name' => $svc,
                    'endpoint' => $ep,
                    'http_method' => $method,
                    'reference_number' => $ref,
                    'request_payload' => json_encode(['demo' => true, 'reference' => $ref]),
                    'response_status' => $httpCode,
                    'response_body' => $status === 'success' ? json_encode(['metaData' => ['code' => 200, 'message' => 'OK [DEMO]']]) : null,
                    'status' => $status,
                    'error_message' => $err,
                    'sent_at' => $now->copy()->subHours($idx + 1),
                    'triggered_by' => $admin?->id,
                ]);
            }
        }

        // 12. Initial Default API Token untuk demo SIMRS API
        if (! SimrsApiToken::query()->exists() && $admin) {
            SimrsApiToken::query()->create([
                'name' => 'Integrasi SIMRS Eksternal [DEMO]',
                'token_hash' => hash('sha256', 'SIMRS-DEMO-API-TOKEN-2026'),
                'user_id' => $admin->id,
                'abilities' => ['dashboard:read', 'patients:read', 'beds:read', 'pharmacy:read', 'finance:read'],
                'is_active' => true,
            ]);
        }

        // 13. Notifications & Warning Center (berbasis kondisi nyata dari database!)
        if (! SimrsNotification::query()->exists()) {
            $notifSeeds = [
                ['NOTIF-FAR-LOW', 'farmasi', 'high', 'Stok Obat Mendekati/Di Bawah Minimum', 'Terdapat obat dengan stok <= stok minimum (Salbutamol 2 mg, Ceftriaxone 1 g Injeksi). Segera lakukan pengadaan.', 'Instalasi Farmasi', 'DEPT-FAR', '/management/pharmacy'],
                ['NOTIF-FAR-ED', 'farmasi', 'critical', 'Obat Mendekati / Sudah Kedaluwarsa', 'Batch obat mendekati ED (< 30/60/90 hari) dan terdapat batch kadaluwarsa terdeteksi di Gudang Utama.', 'Instalasi Farmasi', 'DEPT-FAR', '/management/pharmacy'],
                ['NOTIF-LOG-EMPTY', 'aset', 'critical', 'Stok Barang Logistik Kosong', 'Sarung Tangan Nitril M (INV-BHP-002) bersisa 0 unit di gudang logistik.', 'Logistik & Pengadaan', 'DEPT-RJ', '/management/assets'],
                ['NOTIF-CAS-PEND', 'casemix', 'high', 'Klaim BPJS Pending & Dispute Perlu Tindak Lanjut', 'Terdapat klaim SEP-0301R001-002 (Pending) dan SEP-0301R001-003 (Dispute) bernilai Rp 7.800.000 tertahan.', 'Unit Casemix', 'DEPT-CAS', '/management/casemix'],
                ['NOTIF-ASET-CAL', 'aset', 'high', 'Kalibrasi & Maintenance Alat Kesehatan Jatuh Tempo', 'Mesin X-Ray Digital Radiography melewati jadwal kalibrasi dan Hematology Analyzer melewati jadwal maintenance.', 'Instalasi SIMRS & IPSRS', 'DEPT-RAD', '/management/assets'],
                ['NOTIF-KEU-AR', 'keuangan', 'medium', 'Piutang Pasien Umum Melewati Jatuh Tempo', 'Piutang AR-UMUM-0001 sisa Rp 1.750.000 melewati tanggal jatuh tempo.', 'Bagian Keuangan', 'DEPT-KEU', '/management/finance'],
                ['NOTIF-MUTU-RM', 'rekam_medis', 'medium', 'Kelengkapan Rekam Medis 1x24 Jam Belum Mencapai Target', 'Capaian kelengkapan RM 82% (target 100%). Diperlukan monitoring verifikasi resume oleh DPJP.', 'Kepala Rekam Medis', 'DEPT-CAS', '/management/quality'],
            ];
            foreach ($notifSeeds as $idx => [$code, $cat, $prio, $title, $msg, $unit, $deptCode, $url]) {
                SimrsNotification::query()->create([
                    'notification_code' => $code,
                    'category' => $cat,
                    'priority' => $prio,
                    'title' => $title,
                    'message' => $msg,
                    'responsible_unit' => $unit,
                    'department_id' => $departments[$deptCode]->id ?? null,
                    'action_url' => $url,
                    'status' => 'unread',
                    'notified_at' => $now->copy()->subHours($idx + 1),
                ]);
            }
        }
    }
}
