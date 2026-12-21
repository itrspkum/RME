<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RadiologyResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'radiology_order_id',
        'radiology_test_id',
        'test_code',
        'loinc_code',
        'test_name',
        'modality',
        'findings',
        'impression',
        'is_critical',
        'is_read',
        'recommendation',
        'radiologist_name',
        'reported_by',
        'reported_at',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_critical' => 'boolean',
            'is_read' => 'boolean',
            'reported_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(RadiologyOrder::class, 'radiology_order_id');
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(RadiologyTest::class, 'radiology_test_id');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
