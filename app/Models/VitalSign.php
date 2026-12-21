<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VitalSign extends Model
{
    use HasFactory;

    protected $fillable = [
        'medical_record_id',
        'encounter_id',
        'systolic_bp',
        'diastolic_bp',
        'heart_rate',
        'respiratory_rate',
        'temperature',
        'spo2',
        'weight_kg',
        'height_cm',
        'bmi',
        'pain_scale',
        'consciousness',
        'notes',
        'recorded_by',
        'measured_at',
    ];

    protected function casts(): array
    {
        return [
            'systolic_bp' => 'integer',
            'diastolic_bp' => 'integer',
            'heart_rate' => 'integer',
            'respiratory_rate' => 'integer',
            'temperature' => 'decimal:1',
            'spo2' => 'integer',
            'weight_kg' => 'decimal:2',
            'height_cm' => 'decimal:2',
            'bmi' => 'decimal:2',
            'pain_scale' => 'integer',
            'measured_at' => 'datetime',
        ];
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getBloodPressureTextAttribute(): string
    {
        if (! $this->systolic_bp && ! $this->diastolic_bp) {
            return '-';
        }

        return ($this->systolic_bp ?? '-') . '/' . ($this->diastolic_bp ?? '-') . ' mmHg';
    }
}
