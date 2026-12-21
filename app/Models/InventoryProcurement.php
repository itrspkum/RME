<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryProcurement extends Model
{
    use HasFactory;

    protected $fillable = [
        'procurement_number',
        'inventory_item_id',
        'supplier_name',
        'procurement_date',
        'quantity',
        'unit_cost',
        'total_cost',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'procurement_date' => 'date',
            'quantity' => 'integer',
            'unit_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
