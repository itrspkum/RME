<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'asset_code',
        'name',
        'category',
        'department_id',
        'location',
        'acquisition_date',
        'acquisition_cost',
        'current_value',
        'condition_status',
        'is_inventoried',
        'is_medical_device',
        'last_calibration_date',
        'next_calibration_date',
        'last_maintenance_date',
        'next_maintenance_date',
        'serial_number',
        'vendor_name',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'acquisition_date' => 'date',
            'acquisition_cost' => 'decimal:2',
            'current_value' => 'decimal:2',
            'is_inventoried' => 'boolean',
            'is_medical_device' => 'boolean',
            'last_calibration_date' => 'date',
            'next_calibration_date' => 'date',
            'last_maintenance_date' => 'date',
            'next_maintenance_date' => 'date',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(AssetMaintenance::class);
    }
}
