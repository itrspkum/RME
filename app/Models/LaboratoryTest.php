<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LaboratoryTest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'loinc_code',
        'name',
        'category',
        'specimen_type',
        'unit',
        'normal_range',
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
}
