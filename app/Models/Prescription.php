<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prescription extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'prescription_number',
        'encounter_id',
        'medical_record_id',
        'patient_id',
        'doctor_id',
        'prescribed_by',
        'prescribed_at',
        'status',
        'notes',
        'verified_by',
        'verified_at',
        'dispensed_by',
        'dispensed_at',
    ];

    protected function casts(): array
    {
        return [
            'prescribed_at' => 'datetime',
            'verified_at' => 'datetime',
            'dispensed_at' => 'datetime',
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

    public function prescribedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prescribed_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function dispensedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispensed_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PrescriptionDetail::class);
    }

    public function statusBadgeColor(): string
    {
        return match ($this->status) {
            'verified' => 'info',
            'dispensed' => 'success',
            'cancelled' => 'secondary',
            default => 'warning',
        };
    }
}
