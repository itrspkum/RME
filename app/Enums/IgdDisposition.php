<?php

namespace App\Enums;

enum IgdDisposition: string
{
    case OBSERVASI = 'observasi';
    case PULANG = 'pulang';
    case RAWAT_INAP = 'rawat_inap';
    case RUJUK = 'rujuk';
    case MENINGGAL = 'meninggal';

    public function label(): string
    {
        return match ($this) {
            self::OBSERVASI => 'Masih Observasi IGD',
            self::PULANG => 'Dipulangkan (Rawat Jalan)',
            self::RAWAT_INAP => 'Alih Rawat Inap',
            self::RUJUK => 'Dirujuk ke RS Lain',
            self::MENINGGAL => 'Meninggal Dunia',
        };
    }
}
