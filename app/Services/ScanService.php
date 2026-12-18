<?php

namespace App\Services;

use App\Enums\StatusPeminjaman;
use App\Exceptions\PeminjamanException;
use App\Models\Peminjaman;
use App\Models\PeminjamanUnit;
use App\Models\UnitBarang;
use Illuminate\Support\Collection;

/**
 * Logika halaman Scan QR.
 *  - cari()   : mengenali kode pertama (PJM-… atau kode unit) → transaksi
 *  - cekUnit(): memvalidasi setiap unit yang di-scan terhadap transaksi yang sedang dibuka
 * Penyimpanan akhir tetap lewat PeminjamanService::serahkan()/kembalikan().
 */
class ScanService
{
    public const MODE_SERAH = 'serah';

    public const MODE_KEMBALI = 'kembali';

    public const MAKS_PANJANG_KODE = 100;

    public function __construct(
        private PeminjamanService $peminjaman,
    ) {}

    /** Status transaksi yang bisa diproses pada tiap mode. */
    private function statusUntuk(string $mode): StatusPeminjaman
    {
        return $mode === self::MODE_SERAH ? StatusPeminjaman::Disetujui : StatusPeminjaman::Dipinjam;
    }

    public function normalisasi(string $kode): string
    {
        // Scanner USB kadang ikut mengirim CR/LF/Tab, karakter kontrol, atau prefix simbologi AIM (mis. "]Q1")
        $kode = preg_replace('/[\x00-\x1F\x7F]/u', '', $kode) ?? '';
        $kode = preg_replace('/^\][A-Za-z]\d/', '', trim($kode)) ?? '';
        // QR label baru berisi alamat …/u/{kode}: ambil kodenya saja (label lama berisi kode langsung)
        if (preg_match('~^https?://\S*/u/([A-Za-z0-9-]+)/?(?:[?#].*)?$~i', $kode, $m)) {
            $kode = $m[1];
        }

        return strtoupper(trim($kode));
    }

    /** Normalisasi + tolak kode kosong / terlalu panjang dengan pesan yang jelas. */
    private function kodeBersih(string $kode): string
    {
        $kode = $this->normalisasi($kode);

        if ($kode === '') {
            throw new PeminjamanException('Kode kosong. Scan QR atau ketik kodenya.');
        }
        // QR jenis alat (…/a/{kode}) di rak/wadah ditujukan untuk peminjam, bukan untuk serah-terima
        if (preg_match('~^HTTPS?://\S*/A/[A-Z0-9]+/?$~', $kode)) {
            throw new PeminjamanException('Ini QR jenis alat (label rak/wadah untuk peminjam). Scan QR kode peminjaman atau QR unit; alat berdasarkan jumlah diisi jumlahnya di form.');
        }
        if (mb_strlen($kode) > self::MAKS_PANJANG_KODE) {
            throw new PeminjamanException('Kode terlalu panjang ('.mb_strlen($kode).' karakter). Pastikan yang di-scan adalah QR dari aplikasi ini.');
        }

        return $kode;
    }

    /**
     * @return Collection<int, Peminjaman> minimal satu transaksi
     *
     * @throws PeminjamanException
     */
    public function cari(string $kode, string $mode): Collection
    {
        $kode = $this->kodeBersih($kode);
        $status = $this->statusUntuk($mode);

        // 1) Kode peminjaman
        if (str_starts_with($kode, 'PJM-')) {
            $p = Peminjaman::where('kode_peminjaman', $kode)->first();
            if (! $p) {
                throw new PeminjamanException("Kode peminjaman {$kode} tidak ditemukan.");
            }
            if ($p->status !== $status) {
                throw new PeminjamanException("Peminjaman {$kode} berstatus \"{$p->status->value}\", bukan \"{$status->value}\".");
            }

            return collect([$p]);
        }

        // 2) Kode unit
        $unit = UnitBarang::where('kode_unit', $kode)->first();
        if (! $unit) {
            throw new PeminjamanException("QR tidak dikenal: {$kode}.");
        }

        if ($mode === self::MODE_SERAH) {
            throw new PeminjamanException("{$kode} adalah kode unit. Scan QR kode peminjaman terlebih dahulu.");
        }

        // Mode pengembalian: cari pinjaman yang sedang memegang unit ini
        $baris = PeminjamanUnit::with('peminjaman')
            ->where('unit_barang_id', $unit->id)
            ->whereNull('dikembalikan_pada')
            ->whereHas('peminjaman', fn ($q) => $q->where('status', StatusPeminjaman::Dipinjam))
            ->first();
        if (! $baris) {
            throw new PeminjamanException("Unit {$kode} tidak sedang dipinjam.");
        }

        return collect([$baris->peminjaman]);
    }

    /**
     * Validasi satu unit hasil scan.
     *
     * @param  array<string>  $sudah  id unit yang sudah di-scan untuk transaksi ini
     *
     * @throws PeminjamanException
     */
    public function cekUnit(Peminjaman $p, string $kode, string $mode, array $sudah = []): UnitBarang
    {
        $kode = $this->kodeBersih($kode);
        $p->loadMissing('detail.barang');

        if ($p->status !== $this->statusUntuk($mode)) {
            throw new PeminjamanException("Peminjaman {$p->kode_peminjaman} berstatus \"{$p->status->value}\".");
        }

        if (str_starts_with($kode, 'PJM-')) {
            throw new PeminjamanException('Yang di-scan bukan QR unit barang. Selesaikan transaksi ini dulu atau klik "Ganti transaksi".');
        }

        $unit = UnitBarang::with('barang')->where('kode_unit', $kode)->first();
        if (! $unit) {
            throw new PeminjamanException("QR tidak dikenal: {$kode}.");
        }

        if ($mode === self::MODE_SERAH) {
            // Jenis sesuai ajuan, unit tersedia, tidak dobel, tidak melebihi jumlah ajuan
            $this->peminjaman->cekUnitUntukSerah($p, $unit, $sudah);

            return $unit;
        }

        if (in_array($unit->id, $sudah, true)) {
            throw new PeminjamanException("Unit {$unit->kode_unit} sudah di-scan.");
        }

        $baris = PeminjamanUnit::where('peminjaman_id', $p->id)->where('unit_barang_id', $unit->id)->first();
        if (! $baris) {
            throw new PeminjamanException("Unit {$unit->kode_unit} ({$unit->barang->nama}) bukan bagian dari peminjaman {$p->kode_peminjaman}.");
        }
        if ($baris->dikembalikan_pada) {
            throw new PeminjamanException("Unit {$unit->kode_unit} sudah dikembalikan pada ".$baris->dikembalikan_pada->translatedFormat('d M Y H:i').'.');
        }

        return $unit;
    }

    /** Data transaksi untuk ditampilkan di halaman scan (JSON). */
    public function ringkasan(Peminjaman $p, string $mode): array
    {
        $p->loadMissing(['peminjam', 'detail.barang', 'peminjamanUnit.unitBarang.barang']);

        $jendela = null;
        if ($mode === self::MODE_SERAH) {
            try {
                $this->peminjaman->cekJendelaSerah($p);
            } catch (PeminjamanException $e) {
                $jendela = $e->getMessage();
            }
        }

        return [
            'id' => $p->id,
            'kode' => $p->kode_peminjaman,
            'status' => $p->status,
            'peminjam' => $p->peminjam->name,
            'nomor_identitas' => $p->peminjam->nomor_identitas,
            'tanggal' => $p->tanggal_pinjam->translatedFormat('d M Y').' s/d '.$p->tanggal_rencana_kembali->translatedFormat('d M Y'),
            'terlambat' => $p->isTerlambat() ? $p->hariTerlambatBerjalan() : 0,
            'peringatan' => $jendela,
            'detail' => $p->detail->map(fn ($d) => [
                'barang_id' => $d->barang_id,
                'nama' => $d->barang->nama,
                'jumlah' => $d->jumlah,
                'metode' => $d->barang->metode_pencatatan->value,
            ])->values(),
            // Untuk mode pengembalian: unit yang masih di tangan peminjam
            'belum_kembali' => $p->peminjamanUnit->whereNull('dikembalikan_pada')->map(fn ($u) => [
                'unit_id' => $u->unit_barang_id,
                'kode_unit' => $u->unitBarang->kode_unit,
                'nama' => $u->unitBarang->barang->nama,
            ])->values(),
            'url_detail' => route('admin.peminjaman.show', $p),
        ];
    }
}
