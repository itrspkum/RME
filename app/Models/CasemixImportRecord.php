<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CasemixImportRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'casemix_import_id',
        'row_number',
        'record_type',
        'claim_key',
        'validation_status',
        'raw_columns',
        'normalized_data',
        'present_fields',
        'validation_messages',
    ];

    protected function casts(): array
    {
        return [
            'raw_columns' => 'array',
            'normalized_data' => 'array',
            'present_fields' => 'array',
            'validation_messages' => 'array',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(CasemixImport::class, 'casemix_import_id');
    }

    public function rawData(): HasOne
    {
        return $this->hasOne(CasemixClaimRawData::class, 'casemix_import_record_id');
    }

    public function claim(): HasOne
    {
        return $this->hasOne(CasemixClaim::class, 'casemix_import_record_id');
    }

    public function parsingErrors(): HasMany
    {
        return $this->hasMany(CasemixParsingError::class, 'casemix_import_record_id');
    }
}
