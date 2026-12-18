<?php

namespace App\Exceptions;

/**
 * Ajuan tidak bisa disetujui karena stok pada rentang tanggalnya tidak cukup.
 * Membawa saran alasan penolakan yang langsung diisikan ke form Tolak.
 */
class StokTidakCukupException extends PeminjamanException
{
    public function __construct(string $message, public readonly string $saranAlasan)
    {
        parent::__construct($message);
    }
}
