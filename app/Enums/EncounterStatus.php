<?php

namespace App\Enums;

enum EncounterStatus: string
{
    case ARRIVED = 'arrived';
    case IN_PROGRESS = 'in_progress';
    case FINISHED = 'finished';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::ARRIVED => 'Menunggu',
            self::IN_PROGRESS => 'Sedang Dilayani',
            self::FINISHED => 'Selesai',
            self::CANCELLED => 'Dibatalkan',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::ARRIVED => 'warning',
            self::IN_PROGRESS => 'primary',
            self::FINISHED => 'success',
            self::CANCELLED => 'secondary',
        };
    }
}
