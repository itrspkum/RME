<?php

namespace App\Models;

use App\Enums\EncounterStatus;
use App\Enums\EncounterType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Registration extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'registration_number',
        'patient_id',
        'polyclinic_id',
        'doctor_id',
        'room_id',
        'registered_by',
        'registration_date',
        'service_type',
        'visit_type',
        'payment_type',
        'insurance_number',
        'sep_number',
        'referral_source',
        'is_referred',
        'is_control',
        'district_name',
        'chief_complaint_initial',
        'queue_number',
        'queue_code',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'registration_date' => 'date',
            'insurance_number' => 'encrypted',
            'is_referred' => 'boolean',
            'is_control' => 'boolean',
            'queue_number' => 'integer',
            'service_type' => EncounterType::class,
            'status' => EncounterStatus::class,
        ];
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

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function encounter(): HasOne
    {
        return $this->hasOne(Encounter::class);
    }
}
