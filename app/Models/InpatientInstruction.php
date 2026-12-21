<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InpatientInstruction extends Model
{
    use HasFactory;

    protected $fillable = [
        'inpatient_record_id',
        'encounter_id',
        'instructed_by',
        'category',
        'instruction',
        'frequency',
        'status',
        'instructed_at',
    ];

    protected function casts(): array
    {
        return [
            'instructed_at' => 'datetime',
        ];
    }

    public function inpatientRecord(): BelongsTo
    {
        return $this->belongsTo(InpatientRecord::class);
    }

    public function instructedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructed_by');
    }
}
