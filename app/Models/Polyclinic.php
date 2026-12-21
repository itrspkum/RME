<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Polyclinic extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'department',
        'floor',
        'phone_ext',
        'daily_quota',
        'satusehat_location_id',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'daily_quota' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function medicalActions(): HasMany
    {
        return $this->hasMany(MedicalAction::class);
    }
}
