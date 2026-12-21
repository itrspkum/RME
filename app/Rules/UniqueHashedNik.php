<?php

namespace App\Rules;

use App\Traits\HasEncryptedNik;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class UniqueHashedNik implements ValidationRule
{
    public function __construct(
        private readonly string $table,
        private readonly ?int $ignoreId = null,
        private readonly string $label = 'NIK'
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $hash = HasEncryptedNik::hashNik((string) $value);

        if (! $hash) {
            return;
        }

        $exists = DB::table($this->table)
            ->where('nik_hash', $hash)
            ->when($this->ignoreId !== null, fn ($q) => $q->where('id', '!=', $this->ignoreId))
            ->exists();

        if ($exists) {
            $fail("{$this->label} sudah terdaftar pada data lain.");
        }
    }
}
