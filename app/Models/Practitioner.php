<?php

namespace App\Models;

use App\Traits\HasEncryptedNik;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Practitioner extends Model
{
    use HasEncryptedNik, HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'polyclinic_id',
        'code',
        'name',
        'profession',
        'nik',
        'nik_hash',
        'nip',
        'sip',
        'str_number',
        'ihs_number',
        'phone',
        'unit_name',
        'is_active',
    ];

    protected $hidden = [
        'nik_hash',
    ];

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }
}
