<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class HospitalSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'is_encrypted',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        if ($setting->is_encrypted && filled($setting->value)) {
            return Crypt::decryptString($setting->value);
        }

        return $setting->value ?? $default;
    }

    public static function setValue(string $key, mixed $value, string $group = 'general', bool $encrypt = false, ?string $description = null): self
    {
        $storedValue = ($encrypt && filled($value))
            ? Crypt::encryptString((string) $value)
            : ($value !== null ? (string) $value : null);

        return static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $storedValue,
                'group' => $group,
                'is_encrypted' => $encrypt,
                'description' => $description,
            ]
        );
    }
}
