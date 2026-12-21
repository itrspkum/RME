<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicalSummary extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'summary_number',
        'encounter_id',
        'medical_record_id',
        'patient_id',
        'doctor_id',
        'admission_reason',
        'clinical_summary',
        'physical_summary',
        'supporting_exam_summary',
        'final_diagnoses_text',
        'procedures_text',
        'medications_text',
        'discharge_condition',
        'follow_up_instruction',
        'follow_up_date',
        'casemix_verified',
        'ina_cbg_code',
        'casemix_notes',
        'casemix_verified_by',
        'casemix_verified_at',
        'is_finalized',
        'finalized_by',
        'finalized_at',
        'signature_hash',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_date' => 'date',
            'casemix_verified' => 'boolean',
            'casemix_verified_at' => 'datetime',
            'is_finalized' => 'boolean',
            'finalized_at' => 'datetime',
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function casemixVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'casemix_verified_by');
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
