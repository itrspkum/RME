<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Icd9cmCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name_en',
        'name_id',
        'chapter',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
