<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatusehatLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'encounter_id',
        'resource_type',
        'local_type',
        'local_id',
        'environment',
        'endpoint',
        'http_method',
        'request_payload',
        'response_status',
        'response_body',
        'satusehat_id',
        'status',
        'error_message',
        'retry_count',
        'sent_at',
        'triggered_by',
    ];

    protected function casts(): array
    {
        return [
            'local_id' => 'integer',
            'response_status' => 'integer',
            'retry_count' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(Encounter::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    public function statusBadgeColor(): string
    {
        return match ($this->status) {
            'success' => 'success',
            'failed' => 'danger',
            default => 'warning',
        };
    }
}
