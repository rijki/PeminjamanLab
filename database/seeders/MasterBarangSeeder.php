<?php

namespace Database\Seeders;

use App\Enums\KondisiUnit;
use App\Enums\MetodePencatatan;
use App\Enums\StatusUnit;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\UnitBarang;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Inventarisasi alat Laboratorium Kultur Jaringan 2025. */
class MasterBarangSeeder extends Seeder
{
    private const KATEGORI_KACA = 'Alat Berbahan Kaca';

    private const KATEGORI_KULTUR = 'Alat Kultur Jaringan & Bioteknologi';

    private const KATEGORI_PENDUKUNG = 'Alat Pendukung';

    public function run(): void
    {
        DB::transaction(function () {
            $this->hapusKatalogLamaTanpaRiwayat();

            $kategori = collect([self::KATEGORI_KACA, self::KATEGORI_KULTUR, self::KATEGORI_PENDUKUNG])
                ->mapWithKeys(fn (string $nama) => [$nama => Kategori::firstOrCreate(['nama' => $nama])]);

            foreach ($this->inventaris() as [$namaKategori, $nama, $kode, $jumlah, $baik, $merk, $catatan]) {
                $barangLama = Barang::where('nama', $nama)->first();
                if ($barangLama) {
                    // Data bertransaksi dipertahankan dan tidak digandakan saat seeder dijalankan ulang.
                    continue;
                }

                $metode = $this->memakaiQr($nama) ? MetodePencatatan::Qr : MetodePencatatan::Jumlah;
                $keterangan = 'Inventarisasi 2025.';
                if ($merk) {
                    $keterangan .= ' Merk: '.$merk.'.';
                }
                if ($catatan) {
                    $keterangan .= ' '.$catatan;
                }

                $barang = Barang::create([
                    'kategori_id' => $kategori[$namaKategori]->id,
                    'kode' => $kode,
                    'metode_pencatatan' => $metode,
                    'hanya_di_lab' => $this->hanyaDiLab($nama),
                    'nama' => $nama,
                    'deskripsi' => $keterangan,
                    'foto' => $this->salinFoto($nama, $kode),
                ]);

                $unit = [];
                for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
                    $kondisi = $nomor <= $baik ? KondisiUnit::Baik : KondisiUnit::Rusak;
                    $unit[] = [
                        'id' => strtolower((string) Str::ulid()),
                        'barang_id' => $barang->id,
                        'kode_unit' => $metode === MetodePencatatan::Qr ? sprintf('%s-%03d', $kode, $nomor) : null,
                        'kondisi' => $kondisi->value,
                        'status' => $kondisi === KondisiUnit::Baik ? StatusUnit::Tersedia->value : StatusUnit::Perbaikan->value,
                        'tanggal_perolehan' => null,
                        'keterangan_perolehan' => 'Inventarisasi 2025',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    if (count($unit) === 500) {
                        UnitBarang::insert($unit);
                        $unit = [];
                    }
                }
                if ($unit !== []) {
                    UnitBarang::insert($unit);
                }
            }

            Kategori::query()->whereDoesntHave('barang')->delete();
        });
    }

    /**
     * Foto contoh per alat dasar ada di database/seeders/foto/{slug}.jpg (mis. "Erlenmeyer — 100 ml" → erlenmeyer.jpg).
     * Disalin per kode barang supaya mengganti/menghapus foto satu ukuran tidak ikut menghapus foto ukuran lain.
     */
    private function salinFoto(string $nama, string $kode): ?string
    {
        $sumber = database_path('seeders/foto/'.Str::slug(Str::before($nama, ' — ')).'.jpg');
        if (! is_file($sumber)) {
            return null;
        }

        $tujuan = 'barang/'.$kode.'.jpg';
        Storage::disk('public')->put($tujuan, file_get_contents($sumber));

        return $tujuan;
    }

    private function hapusKatalogLamaTanpaRiwayat(): void
    {
        foreach (Barang::with('unit')->get() as $barang) {
            $pernahDipakai = $barang->peminjamanDetail()->exists()
                || $barang->unit->contains(fn (UnitBarang $unit) => $unit->peminjamanUnit()->exists() || $unit->riwayatKondisi()->exists());
            if ($pernahDipakai) {
                continue;
            }

            $barang->unit()->delete();
            $barang->delete();
        }
    }

    /** Alat besar/tertentu yang tidak boleh dibawa keluar laboratorium. */
    private function hanyaDiLab(string $nama): bool
    {
        return in_array($nama, [
            'Laminar Air Flow',
            'Autoclave',
            'Oven',
            'Centrifuge',
            'Elektroforesis',
            'Water Bath',
            'Shaker',
            'Refrigerator',
        ], true);
    }

    private function memakaiQr(string $nama): bool
    {
        return in_array($nama, [
            'Kompor Listrik',
            'Timbangan',
            'Laminar Air Flow',
            'Autoclave',
            'Oven',
            'Vortex',
            'Shaker',
            'Elektroforesis',
            'Centrifuge',
            'Water Bath',
            'Mikro Pipet — 0,5–10 µl',
            'Mikro Pipet — 2–20 µl',
            'Mikro Pipet — 20–200 µl',
            'Mikro Pipet — 100–1000 µl',
            'Refrigerator',
        ], true);
    }

    /**
     * Setiap spesifikasi/varian adalah jenis barang tersendiri.
     *
     * @return array<int, array{string,string,string,int,int,?string,?string}>
     */
    private function inventaris(): array
    {
        return [
            [self::KATEGORI_KACA, 'Beaker Glass — 50 ml', 'BG050', 1, 1, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Beaker Glass — 500 ml', 'BG500', 5, 5, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Beaker Glass — 800 ml', 'BG800', 1, 1, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Erlenmeyer — 50 ml', 'ER050', 2, 2, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Erlenmeyer — 100 ml', 'ER100', 16, 16, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Erlenmeyer — 250 ml', 'ER250', 9, 9, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Erlenmeyer — 300 ml', 'ER300', 2, 2, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Erlenmeyer — 500 ml', 'ER500', 1, 1, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Erlenmeyer — 1000 ml', 'ER1K', 4, 4, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Erlenmeyer — 2000 ml', 'ER2K', 1, 1, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Botol Penanaman Media — 100 ml', 'BPM10', 400, 400, null, null],
            [self::KATEGORI_KACA, 'Botol Penanaman Media — 200 ml', 'BPM20', 2000, 2000, null, null],
            [self::KATEGORI_KACA, 'Botol Penanaman Media — 300 ml', 'BPM30', 400, 400, null, null],
            [self::KATEGORI_KACA, 'Pipet Volumetrik — 0,1 ml', 'PV01', 3, 3, 'Iwaki', null],
            [self::KATEGORI_KACA, 'Pipet Volumetrik — 1 ml', 'PV001', 8, 8, 'Iwaki', null],
            [self::KATEGORI_KACA, 'Pipet Volumetrik — 5 ml', 'PV005', 7, 7, 'Fisherbrand dan Iwaki', 'Rincian merk: Fisherbrand 2, Iwaki 5.'],
            [self::KATEGORI_KACA, 'Pipet Volumetrik — 10 ml', 'PV010', 9, 9, 'Fisherbrand, Herma, HBG, dan Iwaki', 'Rincian merk: Fisherbrand 2, Herma 1, HBG 1, Iwaki 5.'],
            [self::KATEGORI_KACA, 'Pipet Volumetrik — 25 ml', 'PV025', 10, 10, 'Fisherbrand dan Iwaki', 'Rincian merk: Fisherbrand 5, Iwaki 5.'],
            [self::KATEGORI_KACA, 'Labu Ukur — 100 ml', 'LU100', 8, 8, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Labu Ukur — 250 ml', 'LU250', 10, 10, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Labu Ukur — 500 ml', 'LU500', 8, 8, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Labu Ukur — 1000 ml', 'LU1K', 3, 3, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Labu Ukur — 2000 ml', 'LU2K', 2, 2, 'Iwaki Pyrex', null],
            [self::KATEGORI_KACA, 'Gelas Ukur — 10 ml', 'GU010', 10, 10, 'Iwaky Pyrex', null],
            [self::KATEGORI_KACA, 'Gelas Ukur — 25 ml', 'GU025', 6, 6, 'Iwaky Pyrex', null],
            [self::KATEGORI_KACA, 'Gelas Ukur — 50 ml', 'GU050', 12, 12, 'Iwaky Pyrex', null],
            [self::KATEGORI_KACA, 'Gelas Ukur — 100 ml', 'GU100', 6, 6, 'Iwaky Pyrex', null],
            [self::KATEGORI_KACA, 'Gelas Ukur — 250 ml', 'GU250', 1, 1, 'Iwaky Pyrex', null],
            [self::KATEGORI_KACA, 'Gelas Ukur — 500 ml', 'GU500', 3, 3, 'Iwaky Pyrex', null],
            [self::KATEGORI_KACA, 'Gelas Ukur — 1000 ml', 'GU1K', 3, 3, 'Iwaky Pyrex', null],
            [self::KATEGORI_KACA, 'Botol Duran — 100 ml', 'BD100', 1, 1, 'Schott Duran', null],
            [self::KATEGORI_KACA, 'Botol Duran — 250 ml', 'BD250', 2, 2, 'Schott Duran', null],
            [self::KATEGORI_KACA, 'Botol Duran — 500 ml', 'BD500', 5, 5, 'Schott Duran', null],
            [self::KATEGORI_KACA, 'Botol Duran — 1000 ml', 'BD1K', 4, 4, 'Schott Duran', null],
            [self::KATEGORI_KACA, 'Petridish — Kaca', 'PDK', 32, 32, null, null],
            [self::KATEGORI_KACA, 'Spatula — Besi', 'SPB', 23, 23, null, null],
            [self::KATEGORI_KACA, 'Spatula — Kaca', 'SPK', 3, 3, null, null],
            [self::KATEGORI_KACA, 'Lampu Spritus', 'LSP', 14, 14, null, null],
            [self::KATEGORI_KULTUR, 'Kompor Listrik', 'KPL', 7, 5, null, null],
            [self::KATEGORI_KULTUR, 'Scalpel', 'SCL', 33, 33, null, null],
            [self::KATEGORI_KULTUR, 'Pinset — Biasa', 'PTB', 44, 44, null, null],
            [self::KATEGORI_KULTUR, 'Pinset — Dental', 'PTD', 35, 35, null, null],
            [self::KATEGORI_KULTUR, 'Pinset — Panjang', 'PTP', 5, 5, null, null],
            [self::KATEGORI_KULTUR, 'Gunting', 'GNT', 30, 30, null, null],
            [self::KATEGORI_KULTUR, 'Timbangan', 'TMB', 2, 2, null, null],
            [self::KATEGORI_KULTUR, 'Laminar Air Flow', 'LAF', 5, 4, 'ESCO dan rakitan', null],
            [self::KATEGORI_KULTUR, 'Autoclave', 'AUT', 2, 0, 'My Life MA 631 dan Hirayama', null],
            [self::KATEGORI_KULTUR, 'Oven', 'OVN', 1, 0, 'DHG', null],
            [self::KATEGORI_KULTUR, 'Vortex', 'VTX', 1, 1, 'VM-300', null],
            [self::KATEGORI_KULTUR, 'Shaker', 'SHK', 2, 2, 'Wise Shake', null],
            [self::KATEGORI_KULTUR, 'Elektroforesis', 'ELF', 1, 1, 'Mupid-Ex', null],
            [self::KATEGORI_KULTUR, 'Centrifuge', 'CNF', 1, 1, 'Corning', null],
            [self::KATEGORI_KULTUR, 'Water Bath', 'WTB', 1, 1, 'S.HH.W21', null],
            [self::KATEGORI_KULTUR, 'Mikro Pipet — 0,5–10 µl', 'MP010', 1, 1, 'DLAB', null],
            [self::KATEGORI_KULTUR, 'Mikro Pipet — 2–20 µl', 'MP020', 4, 4, 'Pipet PAL, Lab Mate, dan DLAB', 'Rincian merk: Pipet PAL 2, Lab Mate 1, DLAB 1.'],
            [self::KATEGORI_KULTUR, 'Mikro Pipet — 20–200 µl', 'MP200', 3, 3, 'Pipet PAL, Dragon Lab, dan DLAB', 'Rincian merk: Pipet PAL 1, Dragon Lab 1, DLAB 1.'],
            [self::KATEGORI_KULTUR, 'Mikro Pipet — 100–1000 µl', 'MP1K', 3, 3, 'Pipet MAN, Nesco, dan DLAB', 'Rincian merk: Pipet MAN 1, Nesco 1, DLAB 1.'],
            [self::KATEGORI_KULTUR, 'Rak Tips — Putih', 'RTP', 1, 1, 'Maximum Recovery', null],
            [self::KATEGORI_KULTUR, 'Rak Tips — Kuning', 'RTK', 2, 2, 'Axygen', null],
            [self::KATEGORI_KULTUR, 'Rak Tips — Biru', 'RTB', 1, 1, 'Axygen', null],
            [self::KATEGORI_KULTUR, 'Rak Tube — 1,5–2 ml, 96 lubang', 'RT96', 1, 1, null, null],
            [self::KATEGORI_KULTUR, 'Rak Tube — 1,5–2 ml, 80 lubang', 'RT80', 2, 2, null, null],
            [self::KATEGORI_KULTUR, 'Rak Tube — 0,1 ml, 96 lubang', 'RT01', 1, 1, null, null],
            [self::KATEGORI_KULTUR, 'Mortar — Besar', 'MRB', 5, 5, null, null],
            [self::KATEGORI_KULTUR, 'Mortar — Kecil', 'MRK', 4, 4, null, null],
            [self::KATEGORI_PENDUKUNG, 'Rak Besi Tempat Botol Kultur', 'RBB', 6, 6, null, null],
            [self::KATEGORI_PENDUKUNG, 'Lemari Besi', 'LMB', 4, 4, null, null],
            [self::KATEGORI_PENDUKUNG, 'Refrigerator', 'RFG', 2, 2, null, null],
            [self::KATEGORI_PENDUKUNG, 'Baki — Standar Besar', 'BKB', 9, 9, null, null],
            [self::KATEGORI_PENDUKUNG, 'Baki — Standar Kecil', 'BKS', 3, 3, null, null],
            [self::KATEGORI_PENDUKUNG, 'Baki — Berlubang', 'BKL', 8, 8, null, null],
            [self::KATEGORI_PENDUKUNG, 'Nampan', 'NMP', 3, 3, null, null],
            [self::KATEGORI_PENDUKUNG, 'Sarung Tangan Panas', 'SGP', 4, 4, null, null],
            [self::KATEGORI_PENDUKUNG, 'Saringan', 'SGR', 4, 4, null, null],
        ];
    }
}
