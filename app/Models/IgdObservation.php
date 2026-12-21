<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IgdObservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'encounter_id',
        'medical_record_id',
        'observed_by',
        'observed_at',
        'consciousness',
        'systolic_bp',
        'diastolic_bp',
        'heart_rate',
        'respiratory_rate',
        'temperature',
        'spo2',
        'emergency_action',
        'response_notes',
    ];

    protected function casts(): array
    {
        return [
            'observed_at' => 'datetime',
            'systolic_bp' => 'integer',
            'diastolic_bp' => 'integer',
            'heart_rate' => 'integer',
            'respiratory_rate' => 'integer',
            'temperature' => 'decimal:1',
            'spo2' => 'integer',
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function observedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'observed_by');
    }

    public function getBloodPressureTextAttribute(): string
    {
        if (! $this->systolic_bp && ! $this->diastolic_bp) {
            return '-';
        }

        return ($this->systolic_bp ?? '-') . '/' . ($this->diastolic_bp ?? '-') . ' mmHg';
    }
}
