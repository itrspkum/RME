<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatusehatConfiguration extends Model
{
    use HasFactory;

    protected $fillable = [
        'environment',
        'organization_id',
        'client_id',
        'client_secret',
        'auth_url',
        'fhir_base_url',
        'access_token',
        'token_expires_at',
        'simulation_mode',
        'is_active',
        'updated_by',
    ];

    protected $hidden = [
        'client_id',
        'client_secret',
        'access_token',
    ];

    protected function casts(): array
    {
        return [
            'client_id' => 'encrypted',
            'client_secret' => 'encrypted',
            'access_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'simulation_mode' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function hasValidToken(): bool
    {
        return ! empty($this->access_token)
            && $this->token_expires_at !== null
            && $this->token_expires_at->isFuture();
    }
}
