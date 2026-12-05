<?php

namespace App\Services;

use App\Enums\KondisiUnit;
use App\Enums\StatusPeminjaman;
use App\Enums\StatusUnit;
use App\Enums\TipeBarang;
use App\Models\Barang;
use App\Models\PeminjamanDetail;
use App\Models\PeminjamanUnit;
use App\Models\UnitBarang;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Menghitung sisa unit per jenis barang pada suatu rentang tanggal.
 *
 * sisa = kapasitas − terpakai
 *  - kapasitas: 
 *    * tipe unit: unit kondisi baik yang statusnya tersedia/dipinjam
 *      (unit perbaikan/hilang tidak bisa dipinjam)
 *    * tipe jumlah: nilai stok di barang
 *  - terpakai : ajuan "menunggu|disetujui|dipinjam" yang rentangnya bertabrakan (pakai jumlah ajuan)
 *             + pinjaman "dipinjam" yang bertabrakan (pakai unit yang BELUM kembali untuk tipe unit);
 *               pinjaman yang sudah terlambat dianggap bertabrakan dengan semua tanggal ke depan
 *
 * Tabrakan rentang: mulai_A <= selesai_B DAN selesai_A >= mulai_B.
 */
class KetersediaanService
{
    /**
     * @param  array<string>  $barangIds
     * @param  bool  $termasukMenunggu  hitung ajuan menunggu sebagai terpakai (form ajuan: true; persetujuan: false)
     * @return array<int, array{kapasitas:int, terpakai:int, sisa:int}> dikunci barang_id
     */
    public function hitung(array $barangIds, $mulai, $selesai, ?string $kecualiPeminjamanId = null, bool $termasukMenunggu = true): array
    {
        $barangIds = array_values(array_unique(array_map('strval', $barangIds)));
        if ($barangIds === []) {
            return [];
        }

        $mulai = Carbon::parse($mulai)->toDateString();
        $selesai = Carbon::parse($selesai)->toDateString();

        // Ambil tipe setiap barang untuk menentukan kapasitas
        $barangMap = Barang::whereIn('id', $barangIds)
            ->get(['id', 'tipe', 'stok'])
            ->keyBy('id');

        // Kapasitas per tipe
        $kapasitas = collect();
        foreach ($barangIds as $id) {
            $b = $barangMap->get($id);
            if (!$b) {
                $kapasitas[$id] = 0;
                continue;
            }
            
            if ($b->tipe === TipeBarang::Jumlah) {
                $kapasitas[$id] = $b->stok;
            } else {
                // Tipe unit: hitung unit fisik kondisi baik
                $kapasitas[$id] = UnitBarang::where('barang_id', $id)
                    ->where('kondisi', KondisiUnit::Baik)
                    ->whereIn('status', [StatusUnit::Tersedia, StatusUnit::Dipinjam])
                    ->count();
            }
        }

        // Ajuan yang sudah disetujui atau masih menunggu (memblokir unit karena belum diverifikasi)
        $dipesan = PeminjamanDetail::query()
            ->join('peminjaman', 'peminjaman.id', '=', 'peminjaman_detail.peminjaman_id')
            ->whereIn('peminjaman_detail.barang_id', $barangIds)
            ->whereIn('peminjaman.status', $termasukMenunggu
                ? [StatusPeminjaman::Menunggu, StatusPeminjaman::Disetujui]
                : [StatusPeminjaman::Disetujui])
            ->when($kecualiPeminjamanId, fn ($q) => $q->where('peminjaman.id', '!=', $kecualiPeminjamanId))
            ->whereDate('peminjaman.tanggal_pinjam', '<=', $selesai)
            ->whereDate('peminjaman.tanggal_rencana_kembali', '>=', $mulai)
            ->selectRaw('peminjaman_detail.barang_id, SUM(peminjaman_detail.jumlah) as total')
            ->groupBy('peminjaman_detail.barang_id')
            ->pluck('total', 'barang_id');

        // Pinjaman berjalan (tipe unit): hitung unit fisik yang belum kembali.
        // Pinjaman TERLAMBAT (rencana kembali < hari ini) memblokir semua tanggal ke depan
        // sampai unitnya benar-benar kembali, karena kapan kembalinya tidak bisa dipastikan.
        $hariIni = today()->toDateString();
        $dipinjam = PeminjamanUnit::query()
            ->join('peminjaman', 'peminjaman.id', '=', 'peminjaman_unit.peminjaman_id')
            ->join('unit_barang', 'unit_barang.id', '=', 'peminjaman_unit.unit_barang_id')
            ->whereIn('unit_barang.barang_id', $barangIds)
            ->where('peminjaman.status', StatusPeminjaman::Dipinjam)
            ->whereNull('peminjaman_unit.dikembalikan_pada')
            ->when($kecualiPeminjamanId, fn ($q) => $q->where('peminjaman.id', '!=', $kecualiPeminjamanId))
            ->whereDate('peminjaman.tanggal_pinjam', '<=', $selesai)
            ->where(fn ($q) => $q->whereDate('peminjaman.tanggal_rencana_kembali', '>=', $mulai)
                ->orWhereDate('peminjaman.tanggal_rencana_kembali', '<', $hariIni))
            ->selectRaw('unit_barang.barang_id, COUNT(*) as total')
            ->groupBy('unit_barang.barang_id')
            ->pluck('total', 'barang_id');

        $hasil = [];
        foreach ($barangIds as $id) {
            $kap = (int) $kapasitas[$id];
            $pakai = (int) ($dipesan[$id] ?? 0) + (int) ($dipinjam[$id] ?? 0);
            $hasil[$id] = ['kapasitas' => $kap, 'terpakai' => $pakai, 'sisa' => max(0, $kap - $pakai)];
        }

        return $hasil;
    }

    /** Sisa unit satu jenis barang pada rentang tanggal. */
    public function sisa(string $barangId, $mulai, $selesai, ?string $kecualiPeminjamanId = null): int
    {
        return $this->hitung([$barangId], $mulai, $selesai, $kecualiPeminjamanId)[$barangId]['sisa'];
    }

    /**
     * Cek apakah seluruh detail ajuan bisa dipenuhi.
     *
     * @param  array<string, int>  $permintaan  barang_id => jumlah
     * @return array<string, int> barang_id => sisa, hanya untuk barang yang KURANG
     */
    public function kekurangan(array $permintaan, CarbonInterface|string $mulai, CarbonInterface|string $selesai, ?string $kecualiPeminjamanId = null, bool $termasukMenunggu = true): array
    {
        $stok = $this->hitung(array_keys($permintaan), $mulai, $selesai, $kecualiPeminjamanId, $termasukMenunggu);

        return collect($permintaan)
            ->filter(fn ($jumlah, $barangId) => $jumlah > $stok[$barangId]['sisa'])
            ->map(fn ($jumlah, $barangId) => $stok[$barangId]['sisa'])
            ->all();
    }
}
