<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BpjsClaim extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_number',
        'sep_number',
        'encounter_id',
        'patient_id',
        'doctor_id',
        'polyclinic_id',
        'service_type',
        'primary_icd10_code',
        'inacbg_code',
        'inacbg_description',
        'claim_date',
        'submission_date',
        'submitted_amount',
        'approved_amount',
        'pending_amount',
        'paid_amount',
        'status',
        'pending_reason',
        'document_completeness_score',
        'missing_documents',
        'casemix_claim_id',
        'verified_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'claim_date' => 'date',
            'submission_date' => 'date',
            'submitted_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'pending_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'document_completeness_score' => 'integer',
            'missing_documents' => 'array',
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }

    public function casemixClaim(): BelongsTo
    {
        return $this->belongsTo(CasemixClaim::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(BpjsClaimDetail::class);
    }
}
