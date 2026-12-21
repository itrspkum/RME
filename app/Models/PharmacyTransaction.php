<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PharmacyTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_number',
        'transaction_type',
        'pharmacy_depot_id',
        'destination_depot_id',
        'medication_id',
        'medicine_batch_id',
        'prescription_id',
        'encounter_id',
        'patient_id',
        'payment_type',
        'quantity',
        'unit_price',
        'total_amount',
        'transaction_date',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'transaction_date' => 'datetime',
        ];
    }

    public function depot(): BelongsTo
    {
        return $this->belongsTo(PharmacyDepot::class, 'pharmacy_depot_id');
    }

    public function destinationDepot(): BelongsTo
    {
        return $this->belongsTo(PharmacyDepot::class, 'destination_depot_id');
    }

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'medicine_batch_id');
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
