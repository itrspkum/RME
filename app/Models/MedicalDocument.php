<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicalDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'document_number',
        'encounter_id',
        'patient_id',
        'document_type',
        'title',
        'payload',
        'notes',
        'issued_by',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'issued_at' => 'datetime',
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

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function typeLabel(): string
    {
        return match ($this->document_type) {
            'surat_rujukan' => 'Surat Rujukan Medis',
            'surat_sakit' => 'Surat Keterangan Sakit',
            'surat_sehat' => 'Surat Keterangan Sehat',
            default => 'Resume Medis',
        };
    }
}
