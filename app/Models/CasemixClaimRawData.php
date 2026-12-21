<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CasemixClaimRawData extends Model
{
    use HasFactory;

    protected $table = 'casemix_claim_raw_data';

    protected $fillable = [
        'casemix_import_id',
        'casemix_import_record_id',
        'row_number',
        'raw_line',
        'raw_payload',
        'line_checksum',
    ];

    protected function casts(): array
    {
        return [
            'raw_payload' => 'array',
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
}
