<?php

namespace App\Services;

use App\Enums\KategoriPemakaian;
use App\Enums\KondisiUnit;
use App\Enums\MetodePencatatan;
use App\Enums\StatusPeminjaman;
use App\Enums\StatusUnit;
use App\Exceptions\PeminjamanException;
use App\Exceptions\StokTidakCukupException;
use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\PeminjamanUnit;
use App\Models\Pengaturan;
use App\Models\UnitBarang;
use App\Models\User;
use App\Notifications\AjuanBaru;
use App\Notifications\AjuanDisetujui;
use App\Notifications\AjuanDitolak;
use App\Notifications\AjuanKedaluwarsa;
use App\Notifications\AjuanTerkirim;
use App\Notifications\PengembalianDicatat;
use App\Notifications\PengingatJatuhTempo;
use App\Notifications\PengingatPengembalian;
use App\Notifications\PengingatTerlambat;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Semua perubahan status peminjaman lewat service ini, masing-masing di dalam DB::transaction.
 * Notifikasi dikirim SETELAH transaksi selesai, jadi tidak terkirim bila transaksi gagal.
 */
class PeminjamanService
{
    public function __construct(
        private KetersediaanService $ketersediaan,
        private KeterlambatanService $keterlambatan,
        private KodePeminjamanService $kode,
        private KondisiUnitService $kondisiUnit,
    ) {}

    // ------------------------------------------------------------------
    // 1. Ajuan oleh peminjam
    // ------------------------------------------------------------------

    /**
     * @param  array{tujuan:string, kategori_pemakaian?:string, tanggal_pinjam:string, jam_pinjam?:string, tanggal_rencana_kembali:string, items:array<int, array{barang_id:int, jumlah:int}>}  $data
     */
    public function ajukan(User $peminjam, array $data): Peminjaman
    {
        // Aturan dicek lagi di sini (selain di Form Request) agar service aman dipanggil dari mana pun
        if ($this->punyaPinjamanTerlambat($peminjam)) {
            throw new PeminjamanException('Anda masih memiliki pinjaman yang terlambat. Kembalikan dulu sebelum mengajukan lagi.');
        }
        // Penangguhan setelah mengembalikan terlambat
        if ($pesan = $this->keterlambatan->pesanPenangguhan($peminjam)) {
            throw new PeminjamanException($pesan);
        }

        $peminjaman = DB::transaction(function () use ($peminjam, $data) {
            $peminjaman = Peminjaman::create([
                'kode_peminjaman' => $this->kode->berikutnya(),
                'user_id' => $peminjam->id,
                'tujuan' => $data['tujuan'],
                'kategori_pemakaian' => $data['kategori_pemakaian'] ?? KategoriPemakaian::Laboratorium,
                'surat_peminjaman' => $data['surat_peminjaman'] ?? null,
                'tanggal_pinjam' => $data['tanggal_pinjam'],
                'jam_pinjam' => $data['jam_pinjam'] ?? null,
                'tanggal_rencana_kembali' => $data['tanggal_rencana_kembali'],
                'jam_rencana_kembali' => $data['jam_rencana_kembali'] ?? null,
                'status' => StatusPeminjaman::Menunggu,
            ]);

            foreach ($data['items'] as $item) {
                $peminjaman->detail()->create([
                    'barang_id' => $item['barang_id'],
                    'jumlah' => $item['jumlah'],
                ]);
            }

            return $peminjaman;
        });

        $this->beriTahu(User::admin()->aktif()->get(), new AjuanBaru($peminjaman));
        // Peminjam tidak login → bukti ajuan & kode dikirim ke email
        $this->beriTahu($peminjam, new AjuanTerkirim($peminjaman));

        return $peminjaman;
    }

    public function punyaPinjamanTerlambat(User $peminjam): bool
    {
        return $peminjam->peminjaman()->terlambat()->exists();
    }

    /** "Beaker Glass (diminta 2, sisa 0), …" untuk barang yang kurang. */
    public function rincianKurang(Peminjaman $peminjaman, array $kurang): string
    {
        $diminta = $peminjaman->detail->pluck('jumlah', 'barang_id');
        $nama = Barang::whereIn('id', array_keys($kurang))->pluck('nama', 'id');

        return collect($kurang)->map(fn ($sisa, $id) => "{$nama[$id]} (diminta {$diminta[$id]}, sisa {$sisa})")->join(', ');
    }

    /** Saran alasan penolakan saat stok tidak cukup; admin masih bisa mengubahnya. */
    public function saranAlasanStokKurang(Peminjaman $peminjaman, array $kurang): string
    {
        return 'Stok alat untuk tanggal '.$peminjaman->tanggal_pinjam->translatedFormat('d M Y')
            .' s/d '.$peminjaman->tanggal_rencana_kembali->translatedFormat('d M Y')
            .' sudah tidak mencukupi: '.$this->rincianKurang($peminjaman, $kurang)
            .'. Silakan ajukan ulang dengan tanggal lain atau jumlah yang lebih sedikit.';
    }

    // ------------------------------------------------------------------
    // 2. Verifikasi admin
    // ------------------------------------------------------------------

    public function setujui(Peminjaman $peminjaman, User $admin): Peminjaman
    {
        DB::transaction(function () use ($peminjaman, $admin) {
            $p = $this->kunci($peminjaman, [StatusPeminjaman::Menunggu]);

            // Rentang tanggal sudah lewat seluruhnya: bila disetujui & diserahkan, pinjaman langsung "terlambat"
            if ($p->tanggal_rencana_kembali->lt(today())) {
                throw new PeminjamanException('Rentang tanggal ajuan ini sudah lewat ('.$p->tanggal_pinjam->translatedFormat('d M Y').' s/d '
                    .$p->tanggal_rencana_kembali->translatedFormat('d M Y').'). Tolak ajuan dan minta peminjam mengajukan ulang dengan tanggal baru.');
            }

            $permintaan = $p->detail->pluck('jumlah', 'barang_id')->all();

            // Kunci baris barang: dua admin yang menyetujui barang sama harus antre
            Barang::whereIn('id', array_keys($permintaan))->lockForUpdate()->get();

            // Cek ULANG ketersediaan di dalam transaksi (bukan hanya stok hari ini)
            $kurang = $this->ketersediaan->kekurangan($permintaan, $p->tanggal_pinjam, $p->tanggal_rencana_kembali);
            if ($kurang !== []) {
                throw new StokTidakCukupException(
                    'Stok tidak cukup pada rentang tanggal tersebut: '.$this->rincianKurang($p, $kurang).'. Ajuan tidak dapat disetujui; form penolakan sudah diisi alasan yang disarankan.',
                    $this->saranAlasanStokKurang($p, $kurang),
                );
            }

            $p->update([
                'status' => StatusPeminjaman::Disetujui,
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => now(),
                'alasan_penolakan' => null,
            ]);
        });

        $peminjaman->refresh();
        $this->beriTahu($peminjaman->peminjam, new AjuanDisetujui($peminjaman));

        return $peminjaman;
    }

    public function tolak(Peminjaman $peminjaman, User $admin, string $alasan): Peminjaman
    {
        if (trim($alasan) === '') {
            throw new PeminjamanException('Alasan penolakan wajib diisi.');
        }

        DB::transaction(function () use ($peminjaman, $admin, $alasan) {
            $this->kunci($peminjaman, [StatusPeminjaman::Menunggu])->update([
                'status' => StatusPeminjaman::Ditolak,
                'alasan_penolakan' => trim($alasan),
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => now(),
            ]);
        });

        $peminjaman->refresh();
        $this->beriTahu($peminjaman->peminjam, new AjuanDitolak($peminjaman));

        return $peminjaman;
    }

    // ------------------------------------------------------------------
    // 3. Pembatalan oleh peminjam (sebelum barang diambil)
    // ------------------------------------------------------------------

    public function batalkan(Peminjaman $peminjaman, User $peminjam): Peminjaman
    {
        if ($peminjaman->user_id !== $peminjam->id) {
            throw new PeminjamanException('Anda hanya bisa membatalkan ajuan milik sendiri.');
        }

        DB::transaction(function () use ($peminjaman) {
            $this->kunci($peminjaman, [StatusPeminjaman::Menunggu, StatusPeminjaman::Disetujui])
                ->update(['status' => StatusPeminjaman::Dibatalkan]);
        });

        return $peminjaman->refresh();
    }

    /**
     * Admin menandai ajuan disetujui yang tidak diambil → kedaluwarsa, supaya stok tidak terblokir.
     * Hanya bisa sejak tanggal pinjam (sebelum itu peminjam memang belum waktunya mengambil).
     */
    public function tandaiTidakDiambil(Peminjaman $peminjaman, ?CarbonInterface $hariIni = null): Peminjaman
    {
        $hariIni = Carbon::parse($hariIni ?? today())->startOfDay();

        DB::transaction(function () use ($peminjaman, $hariIni) {
            $p = $this->kunci($peminjaman, [StatusPeminjaman::Disetujui]);
            if ($hariIni->lt($p->tanggal_pinjam)) {
                throw new PeminjamanException('Ajuan baru bisa ditandai tidak diambil mulai tanggal pinjam ('.$p->tanggal_pinjam->translatedFormat('d F Y').').');
            }
            $p->update(['status' => StatusPeminjaman::Kedaluwarsa]);
        });

        $peminjaman->refresh();
        $this->beriTahu($peminjaman->peminjam, new AjuanKedaluwarsa($peminjaman));

        return $peminjaman;
    }

    /**
     * Kedaluwarsa otomatis (scheduler 00:05): ajuan disetujui yang tidak diambil lebih dari N hari
     * setelah tanggal pinjam. N = pengaturan kedaluwarsa_otomatis_hari; 0 = fitur mati.
     * Mengembalikan jumlah ajuan yang diproses.
     */
    public function prosesKedaluwarsa(?CarbonInterface $hariIni = null): int
    {
        $hari = Pengaturan::angka(Pengaturan::KEDALUWARSA_OTOMATIS_HARI);
        if ($hari <= 0) {
            return 0;
        }

        $hariIni = Carbon::parse($hariIni ?? today())->startOfDay();
        // tanggal_pinjam + N < hari ini  ⇔  tanggal_pinjam < hari ini − N
        $batas = $hariIni->copy()->subDays($hari);
        $jumlah = 0;

        Peminjaman::where('status', StatusPeminjaman::Disetujui)
            ->whereDate('tanggal_pinjam', '<', $batas->toDateString())
            ->orderBy('id')
            ->get()
            ->each(function (Peminjaman $p) use ($hariIni, &$jumlah) {
                try {
                    $this->tandaiTidakDiambil($p, $hariIni);
                    $jumlah++;
                } catch (PeminjamanException) {
                    // Sudah diambil/dibatalkan di sela proses: lewati
                }
            });

        return $jumlah;
    }

    // ------------------------------------------------------------------
    // 4. Serah-terima (Sprint 3: form; Sprint 4: hasil scan QR memakai fungsi yang sama)
    // ------------------------------------------------------------------

    /**
     * Cek satu unit untuk diserahkan pada peminjaman ini.
     * Dipakai juga oleh scan QR (Sprint 4) untuk memvalidasi tiap scan.
     *
     * @param  array<string>  $unitSudahDipilih  id unit yang sudah dipilih/discan sebelumnya
     */
    public function cekUnitUntukSerah(Peminjaman $peminjaman, UnitBarang $unit, array $unitSudahDipilih = []): void
    {
        if (! $unit->barang->menggunakanQr()) {
            throw new PeminjamanException("{$unit->barang->nama} dicatat berdasarkan jumlah, bukan kode QR.");
        }

        if (in_array($unit->id, $unitSudahDipilih, true)) {
            throw new PeminjamanException("Unit {$unit->kode_unit} sudah dipilih.");
        }

        $detail = $peminjaman->detail->firstWhere('barang_id', $unit->barang_id);
        if (! $detail) {
            throw new PeminjamanException("Unit {$unit->kode_unit} ({$unit->barang->nama}) tidak termasuk dalam ajuan ini.");
        }

        if (! $unit->bisaDipinjam()) {
            throw new PeminjamanException("Unit {$unit->kode_unit} tidak bisa dipinjam (kondisi {$unit->kondisi->value}, status {$unit->status->value}).");
        }

        $sudahJenisIni = UnitBarang::whereIn('id', $unitSudahDipilih)->where('barang_id', $unit->barang_id)->count();
        if ($sudahJenisIni >= $detail->jumlah) {
            throw new PeminjamanException("Jumlah {$unit->barang->nama} sudah cukup ({$detail->jumlah} unit).");
        }
    }

    /**
     * Barang hanya bisa diserahkan dari tanggal pinjam sampai tanggal rencana kembali.
     * Setelah tanggal rencana kembali lewat, serah-terima akan langsung tercatat "terlambat"
     * (peminjam terblokir & kena penangguhan), jadi ditolak: admin menandai "tidak diambil".
     */
    public function cekJendelaSerah(Peminjaman $peminjaman, ?CarbonInterface $hariIni = null): void
    {
        $hariIni = Carbon::parse($hariIni ?? today())->startOfDay();

        if ($hariIni->lt($peminjaman->tanggal_pinjam)) {
            throw new PeminjamanException('Barang belum bisa diambil sebelum tanggal pinjam ('.$peminjaman->tanggal_pinjam->translatedFormat('d F Y').').');
        }

        if ($hariIni->gt($peminjaman->tanggal_rencana_kembali)) {
            throw new PeminjamanException('Tanggal rencana kembali ('.$peminjaman->tanggal_rencana_kembali->translatedFormat('d F Y')
                .') sudah lewat, jadi barang tidak bisa diserahkan lagi. Klik "Tandai tidak diambil" lalu minta peminjam mengajukan ulang.');
        }
    }

    /**
     * Serahkan unit QR terpilih dan alokasikan stok jumlah. Kuantitas per jenis harus pas dengan ajuan.
     *
     * @param  array<string>  $kodeUnit
     * @param  array<string, int>  $jumlahBarang
     */
    public function serahkan(Peminjaman $peminjaman, User $admin, array $kodeUnit, array $jumlahBarang = []): Peminjaman
    {
        DB::transaction(function () use ($peminjaman, $kodeUnit, $jumlahBarang) {
            $p = $this->kunci($peminjaman, [StatusPeminjaman::Disetujui]);
            $this->cekJendelaSerah($p);

            $kodeUnit = array_values(array_unique(array_map(fn ($k) => strtoupper(trim($k)), $kodeUnit)));
            $unitQr = UnitBarang::with('barang')->whereIn('kode_unit', $kodeUnit)->lockForUpdate()->get()->keyBy('kode_unit');

            $tidakDikenal = array_diff($kodeUnit, $unitQr->keys()->all());
            if ($tidakDikenal !== []) {
                throw new PeminjamanException('Kode unit tidak dikenal: '.implode(', ', $tidakDikenal).'.');
            }

            foreach ($jumlahBarang as $barangId => $jumlah) {
                $detail = $p->detail->firstWhere('barang_id', $barangId);
                if (! $detail || $detail->barang->metode_pencatatan !== MetodePencatatan::Jumlah) {
                    throw new PeminjamanException('Jumlah yang diserahkan memuat jenis barang yang tidak sesuai dengan ajuan.');
                }
            }

            // Validasi tiap unit: jenis sesuai ajuan, tersedia, tidak melebihi jumlah
            $dipilih = [];
            foreach ($kodeUnit as $kode) {
                $this->cekUnitUntukSerah($p, $unitQr[$kode], $dipilih);
                $dipilih[] = $unitQr[$kode]->id;
            }

            $unitTerpilih = $unitQr->values();
            $perJenis = $unitQr->countBy('barang_id');
            foreach ($p->detail as $d) {
                $ada = $perJenis[$d->barang_id] ?? 0;
                if ($d->barang->metode_pencatatan === MetodePencatatan::Qr) {
                    if ($ada !== $d->jumlah) {
                        throw new PeminjamanException("Unit {$d->barang->nama} belum lengkap: {$ada} dari {$d->jumlah}.");
                    }

                    continue;
                }

                $jumlah = (int) ($jumlahBarang[$d->barang_id] ?? 0);
                if ($jumlah !== $d->jumlah) {
                    throw new PeminjamanException("Jumlah {$d->barang->nama} belum lengkap: {$jumlah} dari {$d->jumlah}.");
                }

                $stok = UnitBarang::where('barang_id', $d->barang_id)
                    ->whereNull('kode_unit')
                    ->where('kondisi', KondisiUnit::Baik)
                    ->where('status', StatusUnit::Tersedia)
                    ->orderBy('id')
                    ->limit($d->jumlah)
                    ->lockForUpdate()
                    ->get();
                if ($stok->count() !== $d->jumlah) {
                    throw new PeminjamanException("Stok {$d->barang->nama} tidak cukup untuk diserahkan.");
                }
                $unitTerpilih = $unitTerpilih->concat($stok);
            }

            $waktu = now();
            foreach ($unitTerpilih as $u) {
                PeminjamanUnit::create([
                    'peminjaman_id' => $p->id,
                    'unit_barang_id' => $u->id,
                ]);
                $u->update(['status' => StatusUnit::Dipinjam]);
            }

            $p->update(['status' => StatusPeminjaman::Dipinjam, 'diserahkan_pada' => $waktu]);
        });

        return $peminjaman->refresh();
    }

    // ------------------------------------------------------------------
    // 5. Pengembalian (boleh sebagian)
    // ------------------------------------------------------------------

    /**
     * @param  array<int, array{kondisi:string, catatan?:?string}>  $unit  unit_barang_id => data
     * @param  array<string, array{jumlah:int, kondisi:string, catatan?:?string}>  $jumlahBarang
     * @return Collection<int, PeminjamanUnit> baris yang baru dikembalikan
     */
    public function kembalikan(Peminjaman $peminjaman, User $admin, array $unit, ?CarbonInterface $waktuKembali = null, array $jumlahBarang = []): Collection
    {
        $waktuKembali = $waktuKembali ? Carbon::parse($waktuKembali) : now();

        if ($waktuKembali->isFuture() && ! $waktuKembali->isToday()) {
            throw new PeminjamanException('Tanggal kembali tidak boleh di masa depan.');
        }

        if ($unit === [] && collect($jumlahBarang)->every(fn ($data) => (int) ($data['jumlah'] ?? 0) === 0)) {
            throw new PeminjamanException('Pilih minimal satu unit yang dikembalikan.');
        }

        $dikembalikan = DB::transaction(function () use ($peminjaman, $admin, $unit, $waktuKembali, $jumlahBarang) {
            $p = $this->kunci($peminjaman, [StatusPeminjaman::Dipinjam]);

            if ($waktuKembali->copy()->startOfDay()->lt(Carbon::parse($p->diserahkan_pada)->startOfDay())) {
                throw new PeminjamanException('Tanggal kembali tidak boleh sebelum tanggal serah-terima.');
            }

            $baris = PeminjamanUnit::with('unitBarang.barang')
                ->where('peminjaman_id', $p->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('unit_barang_id');

            foreach ($unit as $unitId => $_data) {
                $row = $baris[$unitId] ?? null;
                if (! $row || $row->unitBarang->barang->metode_pencatatan !== MetodePencatatan::Qr) {
                    throw new PeminjamanException('Stok tanpa QR harus dikembalikan berdasarkan jumlah.');
                }
            }

            $pilihan = $unit;
            foreach ($jumlahBarang as $barangId => $data) {
                $jumlah = (int) ($data['jumlah'] ?? 0);
                $detail = $p->detail->firstWhere('barang_id', $barangId);
                if (! $detail || $detail->barang->metode_pencatatan !== MetodePencatatan::Jumlah) {
                    throw new PeminjamanException('Jenis barang untuk pengembalian jumlah tidak sesuai dengan peminjaman.');
                }
                if ($jumlah === 0) {
                    continue;
                }

                $tersedia = $baris->filter(fn (PeminjamanUnit $row) => $row->unitBarang->barang_id === $barangId && $row->dikembalikan_pada === null)
                    ->take($jumlah);
                if ($tersedia->count() !== $jumlah) {
                    throw new PeminjamanException("Jumlah pengembalian {$detail->barang->nama} melebihi stok yang belum kembali.");
                }

                foreach ($tersedia as $row) {
                    $pilihan[$row->unit_barang_id] = [
                        'kondisi' => $data['kondisi'],
                        'catatan' => $data['catatan'] ?? null,
                    ];
                }
            }

            $hasil = collect();

            foreach ($pilihan as $unitId => $data) {
                $row = $baris[$unitId] ?? null;
                if (! $row) {
                    throw new PeminjamanException('Ada unit yang bukan bagian dari peminjaman ini.');
                }
                if ($row->unitBarang->barang->metode_pencatatan === MetodePencatatan::Jumlah) {
                    $jumlahTerpilih = (int) ($jumlahBarang[$row->unitBarang->barang_id]['jumlah'] ?? 0);
                    if ($jumlahTerpilih < 1) {
                        throw new PeminjamanException('Stok tanpa QR harus dikembalikan berdasarkan jumlah.');
                    }
                }
                if ($row->dikembalikan_pada) {
                    throw new PeminjamanException("Unit {$row->unitBarang->kode_unit} sudah dikembalikan sebelumnya.");
                }

                $row->update([
                    'dikembalikan_pada' => $waktuKembali,
                    'kondisi_kembali' => $data['kondisi'],
                    'hari_terlambat' => $this->keterlambatan->hariTerlambat($p->tanggal_rencana_kembali, $waktuKembali),
                    'catatan' => $data['catatan'] ?? null,
                ]);

                // Kondisi saat kembali menentukan status unit berikutnya (+ dicatat di riwayat kondisi)
                $kondisi = KondisiUnit::from($data['kondisi']);
                $this->kondisiUnit->catat($row->unitBarang, $kondisi, $kondisi->statusUnit(), 'pengembalian', $admin, $data['catatan'] ?? null, $p);

                $hasil->push($row);
            }

            // Semua unit sudah kembali → transaksi selesai
            if (! PeminjamanUnit::where('peminjaman_id', $p->id)->whereNull('dikembalikan_pada')->exists()) {
                $p->update(['status' => StatusPeminjaman::Selesai]);
            }

            return $hasil;
        });

        $peminjaman->refresh();
        $this->beriTahu($peminjaman->peminjam, new PengembalianDicatat($peminjaman, $dikembalikan));

        return $dikembalikan;
    }

    /**
     * Kirim pengingat pengembalian. Aman dijalankan berulang (tidak dobel):
     *  - H-1      : jatuh tempo besok (sekali per peminjaman)
     *  - Hari H   : jatuh tempo hari ini (sekali per peminjaman)
     *  - Terlambat: setiap hari setelah jatuh tempo (sekali per tanggal)
     *
     * @return int jumlah email yang dikirim
     */
    public function kirimPengingat(?CarbonInterface $hariIni = null): int
    {
        $hariIni = Carbon::parse($hariIni ?? today())->startOfDay();
        $jumlah = 0;

        Peminjaman::with('peminjam')
            ->where('status', StatusPeminjaman::Dipinjam)
            ->whereDate('tanggal_rencana_kembali', '<=', $hariIni->copy()->addDay()->toDateString())
            ->whereHas('peminjamanUnit', fn ($q) => $q->whereNull('dikembalikan_pada'))
            ->get()
            ->each(function (Peminjaman $p) use ($hariIni, &$jumlah) {
                $selisih = (int) $hariIni->diffInDays($p->tanggal_rencana_kembali->copy()->startOfDay(), false);
                $riwayat = $p->peminjam->notifications()->where('data->peminjaman_id', $p->id);

                $notifikasi = match (true) {
                    $selisih === 1 => (clone $riwayat)->where('type', PengingatPengembalian::class)->exists() ? null : new PengingatPengembalian($p),
                    $selisih === 0 => (clone $riwayat)->where('type', PengingatJatuhTempo::class)->exists() ? null : new PengingatJatuhTempo($p),
                    default => (clone $riwayat)->where('type', PengingatTerlambat::class)->where('data->tanggal', $hariIni->toDateString())->exists()
                        ? null : new PengingatTerlambat($p, $hariIni, -$selisih),
                };

                if ($notifikasi && $this->beriTahu($p->peminjam, $notifikasi)) {
                    $jumlah++;
                }
            });

        return $jumlah;
    }

    // ------------------------------------------------------------------

    /**
     * Kirim notifikasi tanpa menggagalkan proses: data sudah tersimpan saat fungsi ini dipanggil,
     * jadi kegagalan email (mis. SMTP mati) cukup dicatat di log, bukan menjadi halaman error 500
     * (yang membuat peminjam mengira ajuannya gagal lalu mengirim ulang).
     *
     * @return bool true bila terkirim
     */
    private function beriTahu(mixed $penerima, BaseNotification $notifikasi): bool
    {
        try {
            Notification::send($penerima, $notifikasi);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Kunci baris peminjaman dan pastikan statusnya sesuai sebelum diubah. */
    private function kunci(Peminjaman $peminjaman, array $statusBoleh): Peminjaman
    {
        $p = Peminjaman::with(['detail.barang'])->whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

        if (! in_array($p->status, $statusBoleh, true)) {
            throw new PeminjamanException("Aksi tidak bisa dilakukan: status ajuan sekarang \"{$p->status->value}\".");
        }

        return $p;
    }
}
