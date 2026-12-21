<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BpjsClaimDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'bpjs_claim_id',
        'item_type',
        'item_code',
        'item_name',
        'quantity',
        'unit_tariff',
        'total_tariff',
        'is_verified',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_tariff' => 'decimal:2',
            'total_tariff' => 'decimal:2',
            'is_verified' => 'boolean',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(BpjsClaim::class, 'bpjs_claim_id');
    }
}
