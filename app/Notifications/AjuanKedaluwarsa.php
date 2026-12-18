<?php

namespace App\Notifications;

/** Ajuan disetujui yang tidak diambil (ditandai admin atau kedaluwarsa otomatis). */
class AjuanKedaluwarsa extends NotifikasiPeminjaman
{
    public function judul(): string
    {
        return 'Ajuan kedaluwarsa';
    }

    public function pesan(): string
    {
        return "Ajuan {$this->peminjaman->kode_peminjaman} kedaluwarsa karena alat tidak diambil. Silakan ajukan ulang bila masih perlu.";
    }
}
