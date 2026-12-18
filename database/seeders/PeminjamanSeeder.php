<?php

namespace Database\Seeders;

use App\Enums\KategoriPemakaian;
use App\Enums\KondisiUnit;
use App\Enums\StatusPeminjaman;
use App\Enums\StatusUnit;
use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\PeminjamanUnit;
use App\Models\UnitBarang;
use App\Models\User;
use App\Services\KondisiUnitService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/** Contoh transaksi untuk inventaris QR dan stok jumlah. */
class PeminjamanSeeder extends Seeder
{
    private int $urut = 0;

    public function run(): void
    {
        $admin = User::admin()->firstOrFail();
        [$andi, $budi, $citra, $dewi, $eko] = collect(['andi', 'budi', 'citra', 'dewi', 'eko'])
            ->map(fn ($nama) => User::where('email', "{$nama}@peminjaman.test")->firstOrFail())
            ->all();
        $hariIni = today();

        $this->buat($andi, 'Persiapan media kultur untuk praktikum', $hariIni->copy()->addDays(2), $hariIni->copy()->addDays(4),
            StatusPeminjaman::Menunggu, ['Beaker Glass — 50 ml' => 1]);

        $this->buat($budi, 'Pembuatan media MS praktikum Kultur Jaringan Tanaman', $hariIni, $hariIni->copy()->addDays(2),
            StatusPeminjaman::Disetujui, ['Timbangan' => 1, 'Spatula — Besi' => 1], [
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => now()->subHours(3),
            ]);

        $this->buat($citra, 'Keperluan di luar kegiatan laboratorium', $hariIni->copy()->addDay(), $hariIni->copy()->addDays(3),
            StatusPeminjaman::Ditolak, ['Autoclave' => 1], [
                'alasan_penolakan' => 'Ajuan tidak sesuai dengan ketentuan penggunaan alat laboratorium.',
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => now()->subDay(),
            ]);

        $p = $this->buat($dewi, 'Pemotongan eksplan untuk praktikum subkultur', $hariIni->copy()->subDay(), $hariIni->copy()->addDays(2),
            StatusPeminjaman::Dipinjam, ['Mikro Pipet — 0,5–10 µl' => 1, 'Spatula — Kaca' => 1], [
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => $hariIni->copy()->subDays(2)->setTime(10, 0),
                'diserahkan_pada' => $hariIni->copy()->subDay()->setTime(8, 30),
            ]);
        $this->serahkan($p, ['MP010-001'], ['Spatula — Kaca' => 1]);

        $p = $this->buat($eko, 'Pengukuran bahan praktikum kultur jaringan', $hariIni->copy()->subDays(6), $hariIni->copy()->subDays(2),
            StatusPeminjaman::Dipinjam, ['Timbangan' => 1], [
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => $hariIni->copy()->subDays(7)->setTime(9, 0),
                'diserahkan_pada' => $hariIni->copy()->subDays(6)->setTime(9, 15),
            ]);
        $this->serahkan($p, ['TMB-002']);

        $mulai = $hariIni->copy()->subDays(6);
        $rencana = $hariIni->copy()->subDays(4);
        $p = $this->buat($andi, 'Persiapan dan penimbangan bahan media', $mulai, $rencana,
            StatusPeminjaman::Selesai, ['Spatula — Besi' => 2, 'Mikro Pipet — 2–20 µl' => 1], [
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => $mulai->copy()->subDay()->setTime(13, 0),
                'diserahkan_pada' => $mulai->copy()->setTime(8, 0),
            ]);
        $unitSelesai = $this->serahkan($p, ['MP020-004'], ['Spatula — Besi' => 2]);
        $unitSpatula = $unitSelesai->where('barang_id', Barang::where('nama', 'Spatula — Besi')->value('id'))->values();
        $this->kembalikan($p, $unitSpatula[0], $rencana->copy()->addDays(2)->setTime(10, 0), KondisiUnit::Baik, 2);
        // Kembali baik supaya stok tetap sama dengan dokumen inventarisasi 2025 (Spatula — Besi 23 baik)
        $this->kembalikan($p, $unitSpatula[1], $rencana->copy()->setTime(15, 0), KondisiUnit::Baik, 0);
        $this->kembalikan($p, $unitSelesai->firstWhere('kode_unit', 'MP020-004'), $rencana->copy()->setTime(15, 0), KondisiUnit::Baik, 0);

        $this->buat($budi, 'Persiapan praktikum aklimatisasi', $hariIni->copy()->addDays(3), $hariIni->copy()->addDays(4),
            StatusPeminjaman::Dibatalkan, ['Gelas Ukur — 10 ml' => 1]);
    }

    /** Buat header peminjaman dan detail jenis barang. */
    private function buat(User $user, string $tujuan, Carbon $mulai, Carbon $selesai, StatusPeminjaman $status, array $barang, array $extra = []): Peminjaman
    {
        $dibuat = $mulai->copy()->subDays(2)->setTime(9, 0);
        $this->urut++;
        $kode = sprintf('PJM-%s-%04d', $dibuat->format('Ymd'), $this->urut);
        $surat = "surat/{$kode}.pdf";
        Storage::disk('local')->put($surat, file_get_contents(database_path('seeders/surat/contoh-surat.pdf')));

        $peminjaman = Peminjaman::create(array_merge([
            'kode_peminjaman' => $kode,
            'surat_peminjaman' => $surat,
            'user_id' => $user->id,
            'tujuan' => $tujuan,
            'kategori_pemakaian' => KategoriPemakaian::Laboratorium,
            'tanggal_pinjam' => $mulai->toDateString(),
            'jam_pinjam' => '08:00',
            'tanggal_rencana_kembali' => $selesai->toDateString(),
            'jam_rencana_kembali' => '15:00',
            'status' => $status,
        ], $extra));

        foreach ($barang as $nama => $jumlah) {
            $peminjaman->detail()->create([
                'barang_id' => Barang::where('nama', $nama)->firstOrFail()->id,
                'jumlah' => $jumlah,
            ]);
        }

        return $peminjaman;
    }

    /** Serahkan unit QR berdasarkan kode dan stok jumlah berdasarkan kuantitas. */
    private function serahkan(Peminjaman $peminjaman, array $kodeQr, array $jumlahBarang = []): Collection
    {
        $unit = UnitBarang::whereIn('kode_unit', $kodeQr)->get();
        foreach ($jumlahBarang as $nama => $jumlah) {
            $barangId = Barang::where('nama', $nama)->value('id');
            $unit = $unit->concat(UnitBarang::where('barang_id', $barangId)
                ->whereNull('kode_unit')
                ->where('kondisi', KondisiUnit::Baik)
                ->where('status', StatusUnit::Tersedia)
                ->orderBy('id')
                ->limit($jumlah)
                ->get());
        }

        foreach ($unit as $u) {
            PeminjamanUnit::create([
                'peminjaman_id' => $peminjaman->id,
                'unit_barang_id' => $u->id,
            ]);
            $u->update(['status' => StatusUnit::Dipinjam]);
        }

        return $unit;
    }

    /** Catat satu bagian pengembalian, termasuk untuk stok tanpa kode QR. */
    private function kembalikan(Peminjaman $peminjaman, UnitBarang $unit, Carbon $waktu, KondisiUnit $kondisi, int $hariTerlambat, ?string $catatan = null): void
    {
        PeminjamanUnit::where('peminjaman_id', $peminjaman->id)->where('unit_barang_id', $unit->id)->update([
            'dikembalikan_pada' => $waktu,
            'kondisi_kembali' => $kondisi,
            'hari_terlambat' => $hariTerlambat,
            'catatan' => $catatan,
        ]);

        $riwayat = app(KondisiUnitService::class)->catat(
            $unit,
            $kondisi,
            $kondisi->statusUnit(),
            'pengembalian',
            User::admin()->first(),
            $catatan,
            $peminjaman,
        );
        $riwayat?->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();
    }
}
