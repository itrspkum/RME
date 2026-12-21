<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimrsNotification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    protected $fillable = [
        'notification_code',
        'category',
        'priority',
        'title',
        'message',
        'responsible_unit',
        'department_id',
        'reference_type',
        'reference_id',
        'action_url',
        'status',
        'resolved_by',
        'resolved_at',
        'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
