<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CasemixClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'casemix_import_id',
        'casemix_import_record_id',
        'validation_status',
        'nomor_sep',
        'nomor_kartu',
        'nama_pasien',
        'tanggal_lahir',
        'jenis_kelamin',
        'jenis_pelayanan',
        'tanggal_masuk',
        'tanggal_keluar',
        'kelas_rawat',
        'kode_rs',
        'diagnosis_utama',
        'diagnosis_sekunder',
        'kode_icd10',
        'deskripsi_diagnosis',
        'kode_icd9cm',
        'deskripsi_prosedur',
        'kode_inacbg',
        'deskripsi_inacbg',
        'severity_level',
        'tarif_inacbg',
        'tarif_rs',
        'total_tarif',
        'status_klaim',
        'tanggal_pengajuan',
        'tanggal_verifikasi',
        'nilai_disetujui',
        'nilai_pending',
        'present_fields',
        'raw_values',
        'extra_attributes',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'tanggal_keluar' => 'date',
            'tanggal_pengajuan' => 'date',
            'tanggal_verifikasi' => 'date',
            'diagnosis_sekunder' => 'array',
            'kode_icd10' => 'array',
            'kode_icd9cm' => 'array',
            'tarif_inacbg' => 'decimal:2',
            'tarif_rs' => 'decimal:2',
            'total_tarif' => 'decimal:2',
            'nilai_disetujui' => 'decimal:2',
            'nilai_pending' => 'decimal:2',
            'present_fields' => 'array',
            'raw_values' => 'array',
            'extra_attributes' => 'array',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(CasemixImport::class, 'casemix_import_id');
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(CasemixImportRecord::class, 'casemix_import_record_id');
    }

    public function analysis(): HasOne
    {
        return $this->hasOne(CasemixClaimAnalysis::class, 'casemix_claim_id');
    }

    public function hasSourceField(string $field): bool
    {
        return in_array($field, $this->present_fields ?? [], true);
    }
}
