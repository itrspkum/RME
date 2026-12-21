<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeTraining extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'training_title',
        'provider',
        'training_date',
        'hours',
        'certificate_valid_until',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'training_date' => 'date',
            'certificate_valid_until' => 'date',
            'hours' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
