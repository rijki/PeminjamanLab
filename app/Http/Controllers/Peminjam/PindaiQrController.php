<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\UnitBarang;
use Illuminate\Http\RedirectResponse;

/**
 * Tujuan QR yang dipindai peminjam dengan kamera HP: langsung ke form ajuan dengan alat terpilih.
 * - /u/{kode_unit}  : label per unit (alat ber-QR)
 * - /a/{kode_barang}: label per jenis alat, ditempel di rak/wadah (terutama alat stok jumlah)
 * Ketersediaan tetap dicek di form ajuan.
 */
class PindaiQrController extends Controller
{
    public function unit(string $kode): RedirectResponse
    {
        $unit = UnitBarang::where('kode_unit', strtoupper($kode))->first();

        return $unit ? $this->keAjuan($unit->barang_id) : $this->tidakDikenal($kode);
    }

    public function jenis(string $kode): RedirectResponse
    {
        $barang = Barang::where('kode', strtoupper($kode))->first();

        return $barang ? $this->keAjuan($barang->id) : $this->tidakDikenal($kode);
    }

    private function keAjuan(string $barangId): RedirectResponse
    {
        return redirect()->route('peminjam.ajuan.create', ['barang_id' => $barangId]);
    }

    private function tidakDikenal(string $kode): RedirectResponse
    {
        return redirect()->route('peminjam.katalog.index')
            ->with('error', "Kode alat {$kode} tidak dikenal. Silakan pilih alat dari katalog.");
    }
}
