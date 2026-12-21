<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'polyclinic_id',
        'room_code',
        'name',
        'room_type',
        'ward_name',
        'class_name',
        'floor',
        'bed_capacity',
        'occupied_beds',
        'daily_tariff',
        'satusehat_location_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'bed_capacity' => 'integer',
            'occupied_beds' => 'integer',
            'daily_tariff' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }

    public function beds(): HasMany
    {
        return $this->hasMany(Bed::class);
    }

    public function getAvailableBedsAttribute(): int
    {
        return max(0, $this->bed_capacity - $this->occupied_beds);
    }
}
