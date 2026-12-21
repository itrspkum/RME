<?php

namespace App\Enums;

enum EncounterType: string
{
    case RAWAT_JALAN = 'rawat_jalan';
    case IGD = 'igd';
    case RAWAT_INAP = 'rawat_inap';

    public function label(): string
    {
        return match ($this) {
            self::RAWAT_JALAN => 'Rawat Jalan',
            self::IGD => 'IGD',
            self::RAWAT_INAP => 'Rawat Inap',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::RAWAT_JALAN => 'info',
            self::IGD => 'danger',
            self::RAWAT_INAP => 'success',
        };
    }
}
