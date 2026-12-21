<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CasemixClaimAnalysis extends Model
{
    use HasFactory;

    protected $fillable = [
        'casemix_import_id',
        'casemix_claim_id',
        'casemix_import_record_id',
        'nomor_sep',
        'pending_risk_score',
        'pending_risk_level',
        'pending_risk_factors',
        'revenue_status',
        'selisih_tarif',
        'financial_summary',
        'icd_validation',
        'grouper_validation',
        'ai_recommendations',
        'traceability',
        'analyzed_at',
    ];

    protected function casts(): array
    {
        return [
            'pending_risk_score' => 'integer',
            'pending_risk_factors' => 'array',
            'selisih_tarif' => 'decimal:2',
            'financial_summary' => 'array',
            'icd_validation' => 'array',
            'grouper_validation' => 'array',
            'ai_recommendations' => 'array',
            'traceability' => 'array',
            'analyzed_at' => 'datetime',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(CasemixImport::class, 'casemix_import_id');
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(CasemixClaim::class, 'casemix_claim_id');
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(CasemixImportRecord::class, 'casemix_import_record_id');
    }
}
