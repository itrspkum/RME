<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\HospitalSetting;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardService
{
    public function getOverviewData(): array
    {
        $today = Carbon::today();
        $hasEncounters = Schema::hasTable('encounters');
        $hasMedicalRecords = Schema::hasTable('medical_records');
        $hasDiagnoses = Schema::hasTable('diagnosis_details');
        $hasDoctors = Schema::hasTable('doctors');
        $hasSatusehatLogs = Schema::hasTable('satusehat_logs');

        $kpis = [
            'today_visits' => $hasEncounters
                ? DB::table('encounters')->whereDate('created_at', $today)->count()
                : 0,
            'outpatient_count' => $hasEncounters
                ? DB::table('encounters')->where('encounter_type', 'rawat_jalan')->whereDate('created_at', $today)->count()
                : 0,
            'inpatient_count' => $hasEncounters
                ? DB::table('encounters')->where('encounter_type', 'rawat_inap')->whereNull('discharged_at')->count()
                : 0,
            'igd_count' => $hasEncounters
                ? DB::table('encounters')->where('encounter_type', 'igd')->whereDate('created_at', $today)->count()
                : 0,
            'medical_records_count' => $hasMedicalRecords
                ? DB::table('medical_records')->count()
                : 0,
            'satusehat_success' => $hasSatusehatLogs
                ? DB::table('satusehat_logs')->where('status', 'success')->count()
                : 0,
            'satusehat_pending' => $hasSatusehatLogs
                ? DB::table('satusehat_logs')->where('status', 'pending')->count()
                : 0,
            'satusehat_failed' => $hasSatusehatLogs
                ? DB::table('satusehat_logs')->where('status', 'failed')->count()
                : 0,
        ];

        $satusehatTotal = $kpis['satusehat_success'] + $kpis['satusehat_pending'] + $kpis['satusehat_failed'];
        $kpis['satusehat_success_rate'] = $satusehatTotal > 0
            ? round(($kpis['satusehat_success'] / $satusehatTotal) * 100, 1)
            : 0;

        $systemStats = [
            'active_users' => User::query()->where('is_active', true)->count(),
            'total_users' => User::query()->count(),
            'total_roles' => Role::query()->count(),
            'audit_today' => AuditLog::query()->whereDate('created_at', $today)->count(),
            'hospital_name' => HospitalSetting::getValue('hospital_name', config('app.name')),
            'hospital_code' => HospitalSetting::getValue('hospital_code', '-'),
            'satusehat_env' => strtoupper((string) HospitalSetting::getValue('satusehat_env', 'sandbox')),
        ];

        $visitTrend = $this->buildVisitTrend($hasEncounters);
        $topDiagnoses = $this->buildTopDiagnoses($hasDiagnoses);
        $doctorStats = $this->buildDoctorStats($hasEncounters && $hasDoctors);
        $recentAudits = AuditLog::query()
            ->with('user:id,name,username')
            ->latest('created_at')
            ->limit(8)
            ->get();

        $moduleStatuses = [
            ['name' => 'Autentikasi, RBAC & Audit Trail', 'stage' => 'Tahap 1', 'ready' => true],
            ['name' => 'Master Data RS & ICD', 'stage' => 'Tahap 2', 'ready' => Schema::hasTable('patients')],
            ['name' => 'Pendaftaran & Kunjungan', 'stage' => 'Tahap 3', 'ready' => $hasEncounters],
            ['name' => 'EMR Rawat Jalan', 'stage' => 'Tahap 4', 'ready' => $hasMedicalRecords],
            ['name' => 'EMR IGD & Rawat Inap', 'stage' => 'Tahap 5', 'ready' => Schema::hasTable('inpatient_records')],
            ['name' => 'Penunjang & Resep', 'stage' => 'Tahap 6', 'ready' => Schema::hasTable('prescriptions')],
            ['name' => 'Resume & Dokumen PDF', 'stage' => 'Tahap 7', 'ready' => Schema::hasTable('medical_summaries')],
            ['name' => 'Integrasi SATUSEHAT FHIR R4', 'stage' => 'Tahap 8-9', 'ready' => $hasSatusehatLogs],
        ];

        return [
            'kpis' => $kpis,
            'systemStats' => $systemStats,
            'visitTrend' => $visitTrend,
            'topDiagnoses' => $topDiagnoses,
            'doctorStats' => $doctorStats,
            'recentAudits' => $recentAudits,
            'moduleStatuses' => $moduleStatuses,
            'clinicalModulesReady' => $hasEncounters,
        ];
    }

    private function buildVisitTrend(bool $hasEncounters): array
    {
        $labels = [];
        $outpatient = [];
        $inpatient = [];
        $igd = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $labels[] = $date->translatedFormat('d M');

            if ($hasEncounters) {
                $outpatient[] = DB::table('encounters')->where('encounter_type', 'rawat_jalan')->whereDate('created_at', $date)->count();
                $inpatient[] = DB::table('encounters')->where('encounter_type', 'rawat_inap')->whereDate('created_at', $date)->count();
                $igd[] = DB::table('encounters')->where('encounter_type', 'igd')->whereDate('created_at', $date)->count();
            } else {
                $outpatient[] = 0;
                $inpatient[] = 0;
                $igd[] = 0;
            }
        }

        return compact('labels', 'outpatient', 'inpatient', 'igd');
    }

    private function buildTopDiagnoses(bool $hasDiagnoses): array
    {
        if (! $hasDiagnoses) {
            return [
                'labels' => ['Belum ada data diagnosis (Tahap 6)'],
                'values' => [0],
            ];
        }

        $rows = DB::table('diagnosis_details')
            ->select('icd10_code', DB::raw('COUNT(*) as total'))
            ->groupBy('icd10_code')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        if ($rows->isEmpty()) {
            return [
                'labels' => ['Belum ada transaksi diagnosis'],
                'values' => [0],
            ];
        }

        return [
            'labels' => $rows->pluck('icd10_code')->all(),
            'values' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }

    private function buildDoctorStats(bool $hasData): array
    {
        if (! $hasData) {
            return [
                'labels' => ['Menunggu data kunjungan dokter (Tahap 2-3)'],
                'values' => [0],
            ];
        }

        $rows = DB::table('encounters')
            ->join('doctors', 'doctors.id', '=', 'encounters.doctor_id')
            ->select('doctors.name', DB::raw('COUNT(*) as total'))
            ->groupBy('doctors.id', 'doctors.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        if ($rows->isEmpty()) {
            return [
                'labels' => ['Belum ada kunjungan dokter'],
                'values' => [0],
            ];
        }

        return [
            'labels' => $rows->pluck('name')->all(),
            'values' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }
}
