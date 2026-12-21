<?php

namespace App\Services;

use App\Models\Patient;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MedicalRecordNumberService
{
    public function peekNext(): string
    {
        return $this->previewNextPatientNumber();
    }

    public function previewNextPatientNumber(): string
    {
        $latestRm = Patient::withTrashed()
            ->whereNotNull('medical_record_number')
            ->selectRaw('MAX(CAST(medical_record_number AS UNSIGNED)) as max_rm')
            ->value('max_rm');

        $nextNumber = $latestRm ? ((int) $latestRm) + 1 : 1;

        return $this->format(min($nextNumber, 999999));
    }

    /**
     * Generate nomor rekam medis 6 digit berurutan (000001, 000002, ...).
     * Harus dipanggil di dalam DB::transaction().
     */
    public function nextPatientNumber(): string
    {
        $latestRm = Patient::withTrashed()
            ->whereNotNull('medical_record_number')
            ->lockForUpdate()
            ->selectRaw('MAX(CAST(medical_record_number AS UNSIGNED)) as max_rm')
            ->value('max_rm');

        $nextNumber = $latestRm ? ((int) $latestRm) + 1 : 1;

        if ($nextNumber > 999999) {
            throw new RuntimeException('Kapasitas nomor rekam medis 6 digit (999999) telah tercapai.');
        }

        return $this->format($nextNumber);
    }

    public function generateNext(): string
    {
        return DB::transaction(fn (): string => $this->nextPatientNumber());
    }

    public function format(int $sequence): string
    {
        return str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}
