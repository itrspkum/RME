<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicalAction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'icd9cm_code',
        'name',
        'category',
        'polyclinic_id',
        'tariff',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tariff' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }
}
