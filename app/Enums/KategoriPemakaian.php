<?php

namespace App\Enums;

/** Tempat alat dipakai: di dalam laboratorium atau dibawa pulang. */
enum KategoriPemakaian: string
{
    case Laboratorium = 'laboratorium';
    case DibawaPulang = 'dibawa_pulang';

    public function label(): string
    {
        return match ($this) {
            self::Laboratorium => 'Laboratorium (dipakai di dalam ruangan)',
            self::DibawaPulang => 'Dibawa Pulang',
        };
    }

    public function labelSingkat(): string
    {
        return match ($this) {
            self::Laboratorium => 'Laboratorium',
            self::DibawaPulang => 'Dibawa Pulang',
        };
    }
}
