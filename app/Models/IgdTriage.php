<?php

namespace App\Models;

use App\Enums\IgdDisposition;
use App\Enums\TriageLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IgdTriage extends Model
{
    use HasFactory;

    protected $fillable = [
        'encounter_id',
        'patient_id',
        'triaged_by',
        'triage_level',
        'arrival_mode',
        'trauma_case',
        'airway_status',
        'breathing_status',
        'circulation_status',
        'chief_complaint',
        'disposition',
        'disposition_notes',
        'referred_to',
        'triaged_at',
        'disposition_at',
    ];

    protected function casts(): array
    {
        return [
            'triage_level' => TriageLevel::class,
            'disposition' => IgdDisposition::class,
            'trauma_case' => 'boolean',
            'triaged_at' => 'datetime',
            'disposition_at' => 'datetime',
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

    public function triagedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triaged_by');
    }
}
