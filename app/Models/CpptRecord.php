<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CpptRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'inpatient_record_id',
        'encounter_id',
        'recorded_by',
        'profession',
        'recorded_at',
        'subjective',
        'objective',
        'assessment',
        'planning',
        'instruction',
        'is_verified',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function inpatientRecord(): BelongsTo
    {
        return $this->belongsTo(InpatientRecord::class);
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
