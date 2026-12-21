<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Procedure extends Model
{
    use HasFactory;

    protected $fillable = [
        'encounter_id',
        'medical_record_id',
        'patient_id',
        'medical_action_id',
        'icd9cm_id',
        'icd9cm_code',
        'procedure_name',
        'quantity',
        'tariff',
        'total_tariff',
        'performed_by',
        'performed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'tariff' => 'decimal:2',
            'total_tariff' => 'decimal:2',
            'performed_at' => 'datetime',
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function medicalAction(): BelongsTo
    {
        return $this->belongsTo(MedicalAction::class);
    }

    public function icd9cm(): BelongsTo
    {
        return $this->belongsTo(Icd9cmCode::class, 'icd9cm_id');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
