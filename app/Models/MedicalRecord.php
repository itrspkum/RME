<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicalRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'record_number',
        'encounter_id',
        'registration_id',
        'patient_id',
        'doctor_id',
        'polyclinic_id',
        'nurse_id',
        'recorded_by',
        'record_type',
        'soap_subjective',
        'soap_objective',
        'soap_assessment',
        'soap_planning',
        'therapy_plan',
        'patient_education',
        'follow_up_instruction',
        'follow_up_date',
        'status',
        'is_signed',
        'signed_by',
        'signed_at',
        'signature_hash',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_date' => 'date',
            'is_signed' => 'boolean',
            'signed_at' => 'datetime',
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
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

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function anamnesis(): HasOne
    {
        return $this->hasOne(Anamnesis::class);
    }

    public function vitalSigns(): HasMany
    {
        return $this->hasMany(VitalSign::class)->latest('measured_at');
    }

    public function latestVitalSign(): HasOne
    {
        return $this->hasOne(VitalSign::class)->latestOfMany('id');
    }

    public function physicalExamination(): HasOne
    {
        return $this->hasOne(PhysicalExamination::class);
    }
}
