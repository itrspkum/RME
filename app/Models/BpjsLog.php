<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BpjsLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_name',
        'endpoint',
        'http_method',
        'reference_number',
        'request_payload',
        'response_status',
        'response_body',
        'status',
        'error_message',
        'retry_count',
        'sent_at',
        'triggered_by',
    ];

    protected function casts(): array
    {
        return [
            'response_status' => 'integer',
            'retry_count' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function triggerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
