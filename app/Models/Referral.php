<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    use HasFactory;

    protected $fillable = [
        'referral_number',
        'direction',
        'referral_date',
        'patient_id',
        'encounter_id',
        'polyclinic_id',
        'doctor_id',
        'origin_facility_name',
        'origin_facility_type',
        'destination_facility_name',
        'district_name',
        'icd10_code',
        'diagnosis_name',
        'reason',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'referral_date' => 'date',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
