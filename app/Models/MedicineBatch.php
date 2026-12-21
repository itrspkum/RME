<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicineBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'medication_id',
        'batch_number',
        'supplier_name',
        'manufactured_date',
        'expired_date',
        'purchase_price',
        'initial_qty',
        'remaining_qty',
        'received_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'manufactured_date' => 'date',
            'expired_date' => 'date',
            'purchase_price' => 'decimal:2',
            'initial_qty' => 'integer',
            'remaining_qty' => 'integer',
            'received_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(MedicineStock::class);
    }
}
