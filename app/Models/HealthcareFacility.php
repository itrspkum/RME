<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HealthcareFacility extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'facility_type',
        'hospital_class',
        'satusehat_organization_id',
        'phone',
        'email',
        'website',
        'address',
        'city',
        'province',
        'postal_code',
        'is_main',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
