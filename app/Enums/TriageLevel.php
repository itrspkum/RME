<?php

namespace App\Enums;

enum TriageLevel: string
{
    case MERAH = 'merah';
    case KUNING = 'kuning';
    case HIJAU = 'hijau';
    case HITAM = 'hitam';

    public function label(): string
    {
        return match ($this) {
            self::MERAH => 'Merah — Resusitasi (Prioritas 1)',
            self::KUNING => 'Kuning — Urgent (Prioritas 2)',
            self::HIJAU => 'Hijau — Non-Urgent (Prioritas 3)',
            self::HITAM => 'Hitam — DOA / Meninggal',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::MERAH => 'Merah (P1)',
            self::KUNING => 'Kuning (P2)',
            self::HIJAU => 'Hijau (P3)',
            self::HITAM => 'Hitam (DOA)',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::MERAH => 'danger',
            self::KUNING => 'warning',
            self::HIJAU => 'success',
            self::HITAM => 'dark',
        };
    }
}
