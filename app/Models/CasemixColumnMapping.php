<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CasemixColumnMapping extends Model
{
    use HasFactory;

    protected $fillable = [
        'profile_id',
        'source_column',
        'source_index',
        'record_type',
        'target_field',
        'transform_rule',
        'is_required',
        'default_value',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'source_index' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(CasemixParserProfile::class, 'profile_id');
    }
}
