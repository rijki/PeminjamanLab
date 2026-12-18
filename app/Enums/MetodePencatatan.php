<?php

namespace App\Enums;

enum MetodePencatatan: string
{
    case Qr = 'qr';
    case Jumlah = 'jumlah';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'Per unit dengan QR',
            self::Jumlah => 'Berdasarkan jumlah',
        };
    }
}
