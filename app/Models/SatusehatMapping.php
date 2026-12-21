<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SatusehatMapping extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_type',
        'entity_id',
        'local_code',
        'satusehat_code',
        'coding_system',
        'display_name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'entity_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
