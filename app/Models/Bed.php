<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bed extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_id',
        'bed_code',
        'bed_number',
        'class_name',
        'status',
        'current_inpatient_record_id',
        'current_patient_id',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function currentInpatientRecord(): BelongsTo
    {
        return $this->belongsTo(InpatientRecord::class, 'current_inpatient_record_id');
    }

    public function currentPatient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'current_patient_id');
    }
}
