<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\Asset;
use App\Models\BpjsClaim;
use App\Models\BpjsLog;
use App\Models\HospitalBudget;
use App\Models\InpatientRecord;
use App\Models\InventoryItem;
use App\Models\MedicalSummary;
use App\Models\Medication;
use App\Models\MedicineBatch;
use App\Models\Receivable;
use App\Models\Room;
use App\Models\SatusehatLog;
use App\Models\SimrsNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NotificationCenterService
{
    public function scanAndSyncAlerts(): int
    {
        $today = Carbon::today();
        $now = Carbon::now();
        $alerts = [];

        // 1. Obat hampir habis / stok kosong
        $lowMeds = Medication::query()->where('is_active', true)->whereColumn('stock', '<=', 'min_stock')->count();
        $emptyMeds = Medication::query()->where('is_active', true)->where('stock', '<=', 0)->count();
        if ($lowMeds > 0) {
            $alerts[] = [
                'code' => 'ALERT-MED-LOW',
                'category' => 'farmasi',
                'priority' => $emptyMeds > 0 ? 'critical' : 'high',
                'title' => "Stok Obat Hampir Habis ({$lowMeds} item, {$emptyMeds} kosong)",
                'message' => "Terdapat {$lowMeds} jenis obat dengan stok di bawah/sama dengan stok minimum dan {$emptyMeds} jenis obat stok 0.",
                'unit' => 'Instalasi Farmasi',
                'url' => route('management.pharmacy.index'),
            ];
        }

        // 2. Obat mendekati ED (<= 90 hari) atau sudah ED
        $expiringBatches = MedicineBatch::query()->where('is_active', true)->where('remaining_qty', '>', 0)
            ->whereDate('expired_date', '<=', $today->copy()->addDays(90))->count();
        if ($expiringBatches > 0) {
            $alerts[] = [
                'code' => 'ALERT-MED-ED',
                'category' => 'farmasi',
                'priority' => 'critical',
                'title' => "Batch Obat Mendekati / Lewat Kedaluwarsa ({$expiringBatches} batch)",
                'message' => "Terdeteksi {$expiringBatches} batch obat yang sudah ED atau akan ED dalam <= 90 hari.",
                'unit' => 'Instalasi Farmasi',
                'url' => route('management.pharmacy.index', ['tab' => 'expiry']),
            ];
        }

        // 3. Stok logistik kosong
        $emptyInv = InventoryItem::query()->where('is_active', true)->where('stock', '<=', 0)->count();
        if ($emptyInv > 0) {
            $alerts[] = [
                'code' => 'ALERT-LOG-EMPTY',
                'category' => 'aset',
                'priority' => 'critical',
                'title' => "Stok Barang Logistik Kosong ({$emptyInv} item)",
                'message' => "Terdapat {$emptyInv} barang logistik/BHP dengan stok 0. Segera proses pengadaan.",
                'unit' => 'Logistik & Pengadaan',
                'url' => route('management.assets.index', ['tab' => 'inventory']),
            ];
        }

        // 4. Klaim BPJS pending / belum terkirim
        $pendingClaims = BpjsClaim::query()->whereIn('status', ['pending', 'dispute'])->count();
        $unsentClaims = BpjsClaim::query()->whereIn('status', ['draft', 'diajukan'])->count();
        if ($pendingClaims > 0 || $unsentClaims > 0) {
            $alerts[] = [
                'code' => 'ALERT-BPJS-CLAIMS',
                'category' => 'casemix',
                'priority' => $pendingClaims > 0 ? 'high' : 'medium',
                'title' => "Klaim BPJS Pending/Dispute ({$pendingClaims}) & Belum Terkirim ({$unsentClaims})",
                'message' => "Perlu tindak lanjut kelengkapan berkas atau verifikasi ulang oleh Tim Casemix.",
                'unit' => 'Unit Casemix',
                'url' => route('management.casemix.index'),
            ];
        }

        // 5. Pasien rawat inap LOS > 7 hari
        $highLos = InpatientRecord::query()->where('status', 'active')
            ->where('admitted_at', '<=', $now->copy()->subDays(7))->count();
        if ($highLos > 0) {
            $alerts[] = [
                'code' => 'ALERT-RI-LOS',
                'category' => 'rawat_inap',
                'priority' => 'high',
                'title' => "Pasien Rawat Inap dengan LOS Tinggi ({$highLos} pasien > 7 hari)",
                'message' => "Terdapat {$highLos} pasien aktif dengan lama rawat melebihi 7 hari. Evaluasi DPJP & rencana pulang diperlukan.",
                'unit' => 'Instalasi Rawat Inap',
                'url' => route('management.inpatient.index'),
            ];
        }

        // 6. Tempat tidur penuh (kamar rawat inap >= 95% penuh)
        $fullRooms = Room::query()->where('room_type', 'rawat_inap')->where('is_active', true)
            ->whereColumn('occupied_beds', '>=', 'bed_capacity')->count();
        if ($fullRooms > 0) {
            $alerts[] = [
                'code' => 'ALERT-BED-FULL',
                'category' => 'rawat_inap',
                'priority' => 'high',
                'title' => "Kapasitas Ruangan Rawat Inap Penuh ({$fullRooms} ruang)",
                'message' => "Sebanyak {$fullRooms} ruang rawat inap terisi penuh (100%). Koordinasikan manajemen tempat tidur.",
                'unit' => 'Instalasi Rawat Inap',
                'url' => route('management.inpatient.index'),
            ];
        }

        // 7. Data SATUSEHAT / BPJS gagal dikirim
        $failedSs = SatusehatLog::query()->where('status', 'failed')->count();
        $failedBpjs = BpjsLog::query()->where('status', 'failed')->count();
        if ($failedSs > 0 || $failedBpjs > 0) {
            $alerts[] = [
                'code' => 'ALERT-INT-FAIL',
                'category' => 'satusehat',
                'priority' => 'high',
                'title' => "Kegagalan Pengiriman Integrasi (SATUSEHAT: {$failedSs}, BPJS: {$failedBpjs})",
                'message' => "Terdapat log pengiriman API eksternal berstatus gagal. Gunakan fitur retry pengiriman.",
                'unit' => 'Instalasi SIMRS & IT',
                'url' => route('management.integrations.index'),
            ];
        }

        // 8. Maintenance / Kalibrasi alat kesehatan jatuh tempo
        $maintDue = Asset::query()->whereNotNull('next_maintenance_date')->whereDate('next_maintenance_date', '<=', $today->copy()->addDays(14))->count();
        $calDue = Asset::query()->where('is_medical_device', true)->whereNotNull('next_calibration_date')->whereDate('next_calibration_date', '<=', $today->copy()->addDays(30))->count();
        if ($maintDue > 0 || $calDue > 0) {
            $alerts[] = [
                'code' => 'ALERT-ASSET-DUE',
                'category' => 'aset',
                'priority' => 'high',
                'title' => "Maintenance ({$maintDue}) & Kalibrasi Alkes ({$calDue}) Jatuh Tempo",
                'message' => "Segera jadwalkan pemeliharaan dan kalibrasi alat kesehatan agar mutu & keselamatan pasien terjaga.",
                'unit' => 'IPSRS & Logistik',
                'url' => route('management.assets.index'),
            ];
        }

        // 9. Piutang BPJS & Target pendapatan
        $unpaidBpjs = Receivable::query()->where('receivable_type', 'BPJS')->whereIn('status', ['unpaid', 'partial', 'dispute', 'overdue'])->sum('remaining_amount');
        if ($unpaidBpjs > 0) {
            $alerts[] = [
                'code' => 'ALERT-FIN-BPJS-AR',
                'category' => 'keuangan',
                'priority' => 'medium',
                'title' => 'Piutang BPJS Belum Dibayar: Rp '.number_format((float) $unpaidBpjs, 0, ',', '.'),
                'message' => 'Total tagihan klaim BPJS yang masih outstanding dan menunggu pencairan.',
                'unit' => 'Bagian Keuangan',
                'url' => route('management.finance.index'),
            ];
        }

        // 10. Dokumen rekam medis belum lengkap / belum final
        $incompleteRm = MedicalSummary::query()->where('is_finalized', false)->count();
        if ($incompleteRm > 0) {
            $alerts[] = [
                'code' => 'ALERT-RM-INCOMPLETE',
                'category' => 'rekam_medis',
                'priority' => 'medium',
                'title' => "Dokumen Resume Medis Belum Final ({$incompleteRm} berkas)",
                'message' => "Terdapat {$incompleteRm} resume medis masih berstatus draft yang berisiko menghambat penagihan Casemix.",
                'unit' => 'Kepala Rekam Medis',
                'url' => route('documents.index'),
            ];
        }

        // 11. Target pendapatan bulan berjalan
        $yr = (int) $today->format('Y');
        $mo = (int) $today->format('m');
        $targetRev = (float) HospitalBudget::query()->where('fiscal_year', $yr)->where('fiscal_month', $mo)->where('budget_type', 'revenue_target')->sum('target_amount');
        $actualRev = (float) DB::table('finance_transactions')->where('entry_type', 'income')->where('status', 'posted')->whereYear('transaction_date', $yr)->whereMonth('transaction_date', $mo)->sum('amount');
        if ($targetRev > 0 && $actualRev < $targetRev) {
            $pct = round(($actualRev / $targetRev) * 100, 1);
            $alerts[] = [
                'code' => 'ALERT-FIN-TARGET',
                'category' => 'keuangan',
                'priority' => $pct < 50 ? 'high' : 'low',
                'title' => "Realisasi Target Pendapatan Bulan Ini {$pct}%",
                'message' => 'Realisasi Rp '.number_format($actualRev, 0, ',', '.').' dari target RKAP Rp '.number_format($targetRev, 0, ',', '.').'.',
                'unit' => 'Direksi & Keuangan',
                'url' => route('management.finance.index'),
            ];
        }

        foreach ($alerts as $a) {
            $existing = SimrsNotification::query()->where('notification_code', $a['code'])->first();
            if ($existing && $existing->status === 'resolved' && $existing->updated_at?->isToday()) {
                continue;
            }
            SimrsNotification::query()->updateOrCreate(
                ['notification_code' => $a['code']],
                [
                    'category' => $a['category'],
                    'priority' => $a['priority'],
                    'title' => $a['title'],
                    'message' => $a['message'],
                    'responsible_unit' => $a['unit'],
                    'action_url' => $a['url'],
                    'status' => $existing && $existing->status === 'in_progress' ? 'in_progress' : 'unread',
                    'notified_at' => $existing?->notified_at ?? $now,
                ]
            );
        }

        return count($alerts);
    }

    public function getHeaderSummary(): array
    {
        $unreadCount = SimrsNotification::query()->whereIn('status', ['unread', 'in_progress'])->count();
        $criticalCount = SimrsNotification::query()->whereIn('status', ['unread', 'in_progress'])->whereIn('priority', ['critical', 'high'])->count();
        $items = SimrsNotification::query()
            ->whereIn('status', ['unread', 'in_progress'])
            ->orderByRaw("FIELD(priority, 'critical', 'high', 'medium', 'low')")
            ->latest('notified_at')
            ->limit(6)
            ->get();

        return [
            'unread_count' => $unreadCount,
            'critical_count' => $criticalCount,
            'items' => $items,
        ];
    }

    public function updateStatus(SimrsNotification $notification, string $status, User $actor): SimrsNotification
    {
        $notification->update([
            'status' => $status,
            'resolved_by' => $status === 'resolved' ? $actor->id : $notification->resolved_by,
            'resolved_at' => $status === 'resolved' ? now() : null,
        ]);

        AuditService::log(
            AuditAction::UPDATE,
            'NotificationCenter',
            "Status notifikasi {$notification->notification_code} diubah menjadi {$status}",
            $notification
        );

        return $notification;
    }
}
