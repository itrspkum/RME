<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhysicalExamination extends Model
{
    use HasFactory;

    protected $fillable = [
        'medical_record_id',
        'general_appearance',
        'gcs_eye',
        'gcs_verbal',
        'gcs_motor',
        'head_neck',
        'thorax_cardio_pulmo',
        'abdomen',
        'extremities',
        'neurological',
        'skin_integument',
        'other_findings',
        'examined_by',
    ];

    protected function casts(): array
    {
        return [
            'gcs_eye' => 'integer',
            'gcs_verbal' => 'integer',
            'gcs_motor' => 'integer',
        ];
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function examinedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examined_by');
    }

    public function getGcsTotalAttribute(): int
    {
        return ($this->gcs_eye ?? 4) + ($this->gcs_verbal ?? 5) + ($this->gcs_motor ?? 6);
    }
}
