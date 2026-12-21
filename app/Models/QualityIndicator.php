<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QualityIndicator extends Model
{
    use HasFactory;

    protected $fillable = [
        'indicator_code',
        'indicator_name',
        'category',
        'department_id',
        'period_year',
        'period_month',
        'target_value',
        'actual_value',
        'unit_label',
        'comparison_operator',
        'status_color',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'period_month' => 'integer',
            'target_value' => 'decimal:2',
            'actual_value' => 'decimal:2',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
