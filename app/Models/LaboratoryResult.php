<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaboratoryResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'laboratory_order_id',
        'laboratory_test_id',
        'test_code',
        'loinc_code',
        'test_name',
        'result_value',
        'unit',
        'normal_range',
        'is_abnormal',
        'is_critical',
        'interpretation',
        'notes',
        'verified_by',
        'verified_at',
        'validated_by',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'is_abnormal' => 'boolean',
            'is_critical' => 'boolean',
            'verified_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(LaboratoryOrder::class, 'laboratory_order_id');
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(LaboratoryTest::class, 'laboratory_test_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
