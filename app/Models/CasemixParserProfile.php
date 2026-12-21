<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CasemixParserProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'format_type',
        'file_version',
        'encoding',
        'delimiter',
        'has_header',
        'enclosure',
        'header_signature',
        'fixed_width_specs',
        'multi_record_specs',
        'options',
        'is_system',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'has_header' => 'boolean',
            'header_signature' => 'array',
            'fixed_width_specs' => 'array',
            'multi_record_specs' => 'array',
            'options' => 'array',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function columnMappings(): HasMany
    {
        return $this->hasMany(CasemixColumnMapping::class, 'profile_id')->orderBy('sort_order');
    }

    public function imports(): HasMany
    {
        return $this->hasMany(CasemixImport::class, 'profile_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
