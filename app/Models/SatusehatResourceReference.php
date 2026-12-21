<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SatusehatResourceReference extends Model
{
    use HasFactory;

    protected $fillable = [
        'local_type',
        'local_id',
        'resource_type',
        'satusehat_id',
        'environment',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'local_id' => 'integer',
            'last_synced_at' => 'datetime',
        ];
    }
}
