<?php

namespace App\Models;

use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Encounter extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'encounter_number',
        'registration_id',
        'patient_id',
        'polyclinic_id',
        'doctor_id',
        'room_id',
        'encounter_type',
        'status',
        'visit_outcome',
        'cancel_reason',
        'arrived_at',
        'started_at',
        'discharged_at',
        'satusehat_encounter_id',
        'satusehat_status',
    ];

    protected function casts(): array
    {
        return [
            'encounter_type' => EncounterType::class,
            'status' => EncounterStatus::class,
            'arrived_at' => 'datetime',
            'started_at' => 'datetime',
            'discharged_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class);
    }

    public function igdTriage(): HasOne
    {
        return $this->hasOne(IgdTriage::class);
    }

    public function igdObservations(): HasMany
    {
        return $this->hasMany(IgdObservation::class)->latest('observed_at');
    }

    public function inpatientRecord(): HasOne
    {
        return $this->hasOne(InpatientRecord::class);
    }

    public function vitalSigns(): HasMany
    {
        return $this->hasMany(VitalSign::class)->latest('measured_at');
    }

    public function diagnosis(): HasOne
    {
        return $this->hasOne(Diagnosis::class);
    }

    public function diagnosisDetails(): HasMany
    {
        return $this->hasMany(DiagnosisDetail::class);
    }

    public function procedures(): HasMany
    {
        return $this->hasMany(Procedure::class)->latest('performed_at');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class)->latest('prescribed_at');
    }

    public function laboratoryOrders(): HasMany
    {
        return $this->hasMany(LaboratoryOrder::class)->latest('ordered_at');
    }

    public function radiologyOrders(): HasMany
    {
        return $this->hasMany(RadiologyOrder::class)->latest('ordered_at');
    }

    public function medicalSummary(): HasOne
    {
        return $this->hasOne(MedicalSummary::class);
    }

    public function medicalDocuments(): HasMany
    {
        return $this->hasMany(MedicalDocument::class)->latest('issued_at');
    }
}
