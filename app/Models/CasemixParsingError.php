<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CasemixParsingError extends Model
{
    use HasFactory;

    protected $fillable = [
        'casemix_import_id',
        'casemix_import_record_id',
        'row_number',
        'severity',
        'error_code',
        'field_name',
        'source_value',
        'message',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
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
