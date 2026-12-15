<?php

namespace Database\Seeders;

use App\Enums\KondisiUnit;
use App\Enums\StatusUnit;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\UnitBarang;
use Illuminate\Database\Seeder;

/** Data inventaris Laboratorium Kultur Jaringan - sesuai list inventaris lab. */
class MasterBarangSeeder extends Seeder
{
    private array $kategori;
    private array $lokasi;

    public function run(): void
    {
        // Kategori: Glass, Kultur & Bioteknologi, Pendukung
        $this->kategori = [];
        foreach (['Glass', 'Kultur & Bioteknologi', 'Pendukung'] as $nama) {
            $this->kategori[$nama] = Kategori::create(['nama' => $nama]);
        }

        // Lokasi: Inventaris
        $this->lokasi = [];
        $this->lokasi['Inventaris'] = Lokasi::create(['nama' => 'Inventaris', 'keterangan' => 'Gudang/Inventaris Lab']);

        // === ALAT BERBAHAN KACA (GLASS) ===
        $this->seedGlassItems();

        // === ALAT KULTUR JARINGAN & BIOTEKNOLOGI ===
        $this->seedKulturBiotekItems();

        // === ALAT PENDUKUNG ===
        $this->seedPendukungItems();
    }

    private function seedGlassItems(): void
    {
        // Beaker Glass (3 ukuran digabung satu jenis atau kode beda)
        $this->unit('Glass', 'Beaker Glass 50ml', 'BKR50', 1, 'Iwaki Pyrex');
        $this->unit('Glass', 'Beaker Glass 500ml', 'BKR5H', 5, 'Iwaki Pyrex');
        $this->unit('Glass', 'Beaker Glass 800ml', 'BKR8H', 1, 'Iwaki Pyrex');

        // Erlenmeyer
        $this->unit('Glass', 'Erlenmeyer 50ml', 'ERL50', 2, 'Iwaki Pyrex');
        $this->unit('Glass', 'Erlenmeyer 100ml', 'ERL1H', 16, 'Iwaki Pyrex');
        $this->unit('Glass', 'Erlenmeyer 250ml', 'ERL2H', 9, 'Iwaki Pyrex');
        $this->unit('Glass', 'Erlenmeyer 300ml', 'ERL3H', 2, 'Iwaki Pyrex');
        $this->unit('Glass', 'Erlenmeyer 500ml', 'ERL5H', 1, 'Iwaki Pyrex');
        $this->unit('Glass', 'Erlenmeyer 1000ml', 'ERL1K', 4, 'Iwaki Pyrex');
        $this->unit('Glass', 'Erlenmeyer 2000ml', 'ERL2K', 1, 'Iwaki Pyrex');

        // Botol Penanaman Media (jumlah)
        $this->jumlah('Glass', 'Botol Penanaman Media 100ml', 'BPM1H', 400, 'Plastik/Glass untuk kultur');
        $this->jumlah('Glass', 'Botol Penanaman Media 200ml', 'BPM2H', 2000, 'Plastik/Glass untuk kultur');
        $this->jumlah('Glass', 'Botol Penanaman Media 300ml', 'BPM3H', 400, 'Plastik/Glass untuk kultur');

        // Pipet Volumetric (jumlah)
        $this->jumlah('Glass', 'Pipet Volumetric 0.1ml', 'PVK01', 3, 'Iwaki');
        $this->jumlah('Glass', 'Pipet Volumetric 1ml', 'PVK1', 8, 'Iwaki');
        $this->jumlah('Glass', 'Pipet Volumetric 5ml', 'PVK5', 7, 'Fisher brand, Herma, HBG, Iwaki');
        $this->jumlah('Glass', 'Pipet Volumetric 10ml', 'PVK10', 9, 'Fisher brand, Iwaki');
        $this->jumlah('Glass', 'Pipet Volumetric 25ml', 'PVK25', 10, 'Fisher brand, Iwaki');

        // Labu Ukur
        $this->unit('Glass', 'Labu Ukur 100ml', 'LBK1H', 8, 'Iwaki Pyrex');
        $this->unit('Glass', 'Labu Ukur 250ml', 'LBK2H', 10, 'Iwaki Pyrex');
        $this->unit('Glass', 'Labu Ukur 500ml', 'LBK5H', 8, 'Iwaki Pyrex');
        $this->unit('Glass', 'Labu Ukur 1000ml', 'LBK1K', 3, 'Iwaki Pyrex');
        $this->unit('Glass', 'Labu Ukur 2000ml', 'LBK2K', 2, 'Iwaki Pyrex');

        // Gelas Ukur
        $this->unit('Glass', 'Gelas Ukur 10ml', 'GLK10', 10, 'Iwaki pyrex');
        $this->unit('Glass', 'Gelas Ukur 25ml', 'GLK25', 6, 'Iwaki pyrex');
        $this->unit('Glass', 'Gelas Ukur 50ml', 'GLK50', 12, 'Iwaki pyrex');
        $this->unit('Glass', 'Gelas Ukur 100ml', 'GLK1H', 6, 'Iwaki pyrex');
        $this->unit('Glass', 'Gelas Ukur 250ml', 'GLK2H', 1, 'Iwaki pyrex');
        $this->unit('Glass', 'Gelas Ukur 500ml', 'GLK5H', 3, 'Iwaki pyrex');
        $this->unit('Glass', 'Gelas Ukur 1000ml', 'GLK1K', 3, 'Iwaki pyrex');

        // Botol Duran
        $this->unit('Glass', 'Botol Duran 100ml', 'BDN1H', 1, 'Schott Duran');
        $this->unit('Glass', 'Botol Duran 250ml', 'BDN2H', 2, 'Schott Duran');
        $this->unit('Glass', 'Botol Duran 500ml', 'BDN5H', 5, 'Schott Duran');
        $this->unit('Glass', 'Botol Duran 1000ml', 'BDN1K', 4, 'Schott Duran');

        // Petridish, Spatula, Lampu Spiritus (jumlah)
        $this->jumlah('Glass', 'Petridish Kaca', 'PTD', 32, 'Kaca');
        $this->jumlah('Glass', 'Spatula Besi', 'SPT', 23, 'Besi');
        $this->jumlah('Glass', 'Spatula Kaca', 'SPTK', 3, 'Kaca');
        $this->jumlah('Glass', 'Lampu Spiritus', 'LSP', 14, 'Kaca');
    }

    private function seedKulturBiotekItems(): void
    {
        // Kompor Listrik (7 baik + 2 rusak)
        $this->unit('Kultur & Bioteknologi', 'Kompor Listrik', 'KPL', 7, 'Listrik');
        $this->unitRusak('Kultur & Bioteknologi', 'Kompor Listrik', 'KPL', 2, 8);

        // Scalpel, Pinset, Gunting (jumlah)
        $this->jumlah('Kultur & Bioteknologi', 'Scalpel', 'SCP', 33, 'Stainless steel');
        $this->jumlah('Kultur & Bioteknologi', 'Pinset Biasa', 'PNS', 44, 'Stainless steel');
        $this->jumlah('Kultur & Bioteknologi', 'Pinset Dental', 'PNSD', 35, 'Stainless steel');
        $this->jumlah('Kultur & Bioteknologi', 'Pinset Panjang', 'PNSP', 5, 'Stainless steel');
        $this->jumlah('Kultur & Bioteknologi', 'Gunting', 'GNT', 30, 'Stainless steel');

        // Timbangan
        $this->unit('Kultur & Bioteknologi', 'Timbangan', 'TMB', 2, 'Timbangan analitik');

        // Laminar Air Flow (5 baik + 1 rusak)
        $this->unit('Kultur & Bioteknologi', 'Laminar Air Flow', 'LAF', 5, 'ESCO dan rakitan');
        $this->unitRusak('Kultur & Bioteknologi', 'Laminar Air Flow', 'LAF', 1, 6);

        // Autoclave (semua rusak)
        $this->unitRusak('Kultur & Bioteknologi', 'Autoclave', 'ACL', 2, 1);

        // Oven (1 baik + 1 rusak)
        $this->unit('Kultur & Bioteknologi', 'Oven', 'OVN', 1, 'DHG');
        $this->unitRusak('Kultur & Bioteknologi', 'Oven', 'OVN', 1, 2);

        // Vortex, Shaker, Elektroforesis, Centrifuge, Water Bath
        $this->unit('Kultur & Bioteknologi', 'Vortex', 'VRX', 1, 'VM-300');
        $this->unit('Kultur & Bioteknologi', 'Shaker', 'SHK', 2, 'Wise Shake');
        $this->unit('Kultur & Bioteknologi', 'Elektroforesis', 'ELK', 1, 'Mupid-Ex');
        $this->unit('Kultur & Bioteknologi', 'Centrifuge', 'CNF', 1, 'Corning');
        $this->unit('Kultur & Bioteknologi', 'Water Bath', 'WBH', 1, 'S.HH.W21');

        // Mikro Pipet (jumlah)
        $this->jumlah('Kultur & Bioteknologi', 'Mikro Pipet 0.5-10μl', 'MPP01', 1, 'DLAB');
        $this->jumlah('Kultur & Bioteknologi', 'Mikro Pipet 2-20μl', 'MPP02', 4, 'Pipet PAL, Lab Mate, DLAB');
        $this->jumlah('Kultur & Bioteknologi', 'Mikro Pipet 20-200μl', 'MPP20', 3, 'Pipet PAL, Dragon Lab, DLAB');
        $this->jumlah('Kultur & Bioteknologi', 'Mikro Pipet 100-1000μl', 'MPP1K', 3, 'Pipet MAN, Nesco, DLAB');

        // Rak Tips (jumlah)
        $this->jumlah('Kultur & Bioteknologi', 'Rak Tips Putih', 'RKTP', 1, 'Maximum Recovery');
        $this->jumlah('Kultur & Bioteknologi', 'Rak Tips Kuning', 'RKTK', 2, 'Axygen');
        $this->jumlah('Kultur & Bioteknologi', 'Rak Tips Biru', 'RKTB', 1, 'Axygen');

        // Rak Tube (jumlah)
        $this->jumlah('Kultur & Bioteknologi', 'Rak Tube 1.5ml-2ml (96 lubang)', 'RTB96', 1, 'Plastik');
        $this->jumlah('Kultur & Bioteknologi', 'Rak Tube 1.5ml-2ml (80 lubang)', 'RTB80', 2, 'Plastik');
        $this->jumlah('Kultur & Bioteknologi', 'Rak Tube 0.1ml (96 lubang)', 'RTB01', 1, 'Plastik');

        // Mortar (jumlah)
        $this->jumlah('Kultur & Bioteknologi', 'Mortar Besar', 'MTRB', 5, 'Porselen/Batu');
        $this->jumlah('Kultur & Bioteknologi', 'Mortar Kecil', 'MTRK', 4, 'Porselen/Batu');
    }

    private function seedPendukungItems(): void
    {
        // Rak Besi, Lemari Besi (jumlah)
        $this->jumlah('Pendukung', 'Rak Besi Botol Kultur', 'RBB', 6, 'Rak besi untuk menyimpan botol kultur');
        $this->jumlah('Pendukung', 'Lemari Besi', 'LMB', 4, 'Lemari penyimpanan alat');

        // Refrigerator (unit)
        $this->unit('Pendukung', 'Refrigerator', 'RFR', 2, 'Kulkas penyimpanan media');

        // Baki (jumlah)
        $this->jumlah('Pendukung', 'Baki Besar', 'BKIB', 9, 'Baki standar besar');
        $this->jumlah('Pendukung', 'Baki Kecil', 'BKIK', 3, 'Baki standar kecil');
        $this->jumlah('Pendukung', 'Baki Berlubang', 'BKILB', 8, 'Baki berlubang');

        // Nampan, Sarung Tangan, Saringan (jumlah)
        $this->jumlah('Pendukung', 'Nampan', 'NMP', 3, 'Nampan plastik');
        $this->jumlah('Pendukung', 'Sarung Tangan Panas', 'STP', 4, 'Sarung tangan tahan panas');
        $this->jumlah('Pendukung', 'Saringan', 'SRG', 4, 'Saringan mesh');
    }

    /** Buat barang tipe unit dengan unit fisik. */
    private function unit(string $kategori, string $nama, string $prefix, int $jumlah, string $keterangan): void
    {
        $barang = Barang::create([
            'kategori_id' => $this->kategori[$kategori]->id,
            'kode' => $prefix,
            'tipe' => 'unit',
            'stok' => 0,
            'nama' => $nama,
            'deskripsi' => $keterangan,
            'foto' => null,
        ]);

        for ($n = 1; $n <= $jumlah; $n++) {
            UnitBarang::create([
                'barang_id' => $barang->id,
                'lokasi_id' => $this->lokasi['Inventaris']->id,
                'kode_unit' => sprintf('%s-%03d', $prefix, $n),
                'kondisi' => KondisiUnit::Baik,
                'status' => StatusUnit::Tersedia,
                'tanggal_perolehan' => now()->subMonths(rand(3, 36))->startOfMonth(),
            ]);
        }
    }

    /** Buat unit rusak (untuk alat yang kondisinya rusak dari awal). */
    private function unitRusak(string $kategori, string $nama, string $prefix, int $jumlah, int $startNo): void
    {
        $barang = Barang::where('nama', $nama)->first();
        if (! $barang) {
            $barang = Barang::create([
                'kategori_id' => $this->kategori[$kategori]->id,
                'kode' => $prefix,
                'tipe' => 'unit',
                'stok' => 0,
                'nama' => $nama,
                'deskripsi' => 'Unit rusak',
                'foto' => null,
            ]);
        }

        for ($n = $startNo; $n < $startNo + $jumlah; $n++) {
            UnitBarang::create([
                'barang_id' => $barang->id,
                'lokasi_id' => $this->lokasi['Inventaris']->id,
                'kode_unit' => sprintf('%s-%03d', $prefix, $n),
                'kondisi' => KondisiUnit::Rusak,
                'status' => StatusUnit::Perbaikan,
                'tanggal_perolehan' => now()->subMonths(rand(3, 36))->startOfMonth(),
            ]);
        }
    }

    /** Buat barang tipe jumlah (stok angka, tidak punya unit fisik per-item). */
    private function jumlah(string $kategori, string $nama, string $prefix, int $stok, string $keterangan): void
    {
        Barang::create([
            'kategori_id' => $this->kategori[$kategori]->id,
            'kode' => $prefix,
            'tipe' => 'jumlah',
            'stok' => $stok,
            'nama' => $nama,
            'deskripsi' => $keterangan,
            'foto' => null,
        ]);
    }
}
