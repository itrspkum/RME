<?php

namespace App\Traits;

trait HasEncryptedNik
{
    public static function bootHasEncryptedNik(): void
    {
        static::saving(function ($model): void {
            $plainNik = $model->nik ? trim((string) $model->nik) : null;

            if ($plainNik === '' || $plainNik === null) {
                $model->attributes['nik'] = null;
                $model->attributes['nik_hash'] = null;

                return;
            }

            $model->attributes['nik_hash'] = static::hashNik($plainNik);
        });
    }

    public static function hashNik(?string $nik): ?string
    {
        $clean = trim((string) $nik);

        if ($clean === '') {
            return null;
        }

        return hash_hmac('sha256', $clean, (string) config('app.key'));
    }

    public function getMaskedNikAttribute(): string
    {
        $nik = $this->nik;

        if (! $nik || strlen($nik) < 8) {
            return $nik ?: '-';
        }

        return substr($nik, 0, 4) . str_repeat('*', max(strlen($nik) - 8, 4)) . substr($nik, -4);
    }
}
