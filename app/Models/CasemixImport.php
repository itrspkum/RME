<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CasemixImport extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'import_code',
        'original_filename',
        'stored_path',
        'storage_disk',
        'mime_type',
        'file_extension',
        'file_size',
        'checksum',
        'encoding',
        'delimiter',
        'detected_format',
        'detected_version',
        'has_header',
        'header_columns',
        'detection_meta',
        'profile_id',
        'status',
        'total_lines',
        'total_records',
        'processed_records',
        'identified_claims_count',
        'valid_count',
        'warning_count',
        'error_count',
        'error_message',
        'summary_report',
        'uploaded_by',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'has_header' => 'boolean',
            'header_columns' => 'array',
            'detection_meta' => 'array',
            'summary_report' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(CasemixParserProfile::class, 'profile_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function records(): HasMany
    {
        return $this->hasMany(CasemixImportRecord::class, 'casemix_import_id');
    }

    public function rawData(): HasMany
    {
        return $this->hasMany(CasemixClaimRawData::class, 'casemix_import_id');
    }

    public function parsingErrors(): HasMany
    {
        return $this->hasMany(CasemixParsingError::class, 'casemix_import_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(CasemixClaim::class, 'casemix_import_id');
    }

    public function analyses(): HasMany
    {
        return $this->hasMany(CasemixClaimAnalysis::class, 'casemix_import_id');
    }
}
