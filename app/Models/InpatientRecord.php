<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InpatientRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'admission_number',
        'encounter_id',
        'medical_record_id',
        'patient_id',
        'room_id',
        'bed_id',
        'attending_doctor_id',
        'admitted_by',
        'admitted_at',
        'admission_diagnosis',
        'initial_assessment_notes',
        'fall_risk_level',
        'functional_status',
        'diet_plan',
        'expected_discharge_date',
        'discharge_readiness',
        'status',
        'discharged_at',
        'discharge_condition',
        'discharge_diagnosis',
        'discharge_summary',
        'discharge_instructions',
        'follow_up_date',
        'discharged_by',
    ];

    protected function casts(): array
    {
        return [
            'admitted_at' => 'datetime',
            'discharged_at' => 'datetime',
            'follow_up_date' => 'date',
            'expected_discharge_date' => 'date',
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

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function attendingDoctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'attending_doctor_id');
    }

    public function admittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admitted_by');
    }

    public function dischargedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discharged_by');
    }

    public function cpptRecords(): HasMany
    {
        return $this->hasMany(CpptRecord::class)->latest('recorded_at');
    }

    public function instructions(): HasMany
    {
        return $this->hasMany(InpatientInstruction::class)->latest('instructed_at');
    }

    public function medicationAdministrations(): HasMany
    {
        return $this->hasMany(MedicationAdministration::class)->latest('administered_at');
    }
}
