<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\UnitBarang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DataPeminjaman;
use Tests\TestCase;

/** Sprint 7: info barang diterima, batas jumlah tambah stok, menu aksi dropdown. */
class Sprint7InventarisTest extends TestCase
{
    use DataPeminjaman, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function barangJumlah(): Barang
    {
        return Barang::create([
            'kategori_id' => Kategori::firstOrCreate(['nama' => 'Umum'])->id,
            'kode' => 'SPT', 'nama' => 'Spatula', 'metode_pencatatan' => 'jumlah',
        ]);
    }

    public function test_penerimaan_stok_jumlah_dicatat_dan_tampil_di_detail(): void
    {
        $spatula = $this->barangJumlah();

        $this->post(route('admin.unit.store'), [
            'barang_id' => $spatula->id, 'kondisi' => 'baik', 'jumlah' => 120,
            'tanggal_perolehan' => '2026-01-05', 'keterangan_perolehan' => 'Pengadaan BOPTN 2026',
        ])->assertSessionHasNoErrors();

        $this->assertSame(120, UnitBarang::where('barang_id', $spatula->id)->whereNull('kode_unit')->count());
        $this->assertSame(120, UnitBarang::where('keterangan_perolehan', 'Pengadaan BOPTN 2026')->count());

        $this->get(route('admin.barang.show', $spatula))->assertOk()
            ->assertSee('Riwayat Penerimaan')
            ->assertSee('Pengadaan BOPTN 2026')
            ->assertSee('120 unit')
            ->assertSee('120 tersedia dari 120 unit')
            ->assertDontSee('Cetak Label QR');
    }

    public function test_unit_qr_maksimal_50_sekali_simpan(): void
    {
        $barang = $this->buatBarang('MKR', 0, 'Mikroskop');

        $this->post(route('admin.unit.store'), ['barang_id' => $barang->id, 'kondisi' => 'baik', 'jumlah' => 51])
            ->assertSessionHasErrors(['jumlah' => 'Unit ber-QR maksimal 50 per sekali simpan.']);
        $this->post(route('admin.unit.store'), ['barang_id' => $barang->id, 'kondisi' => 'baik', 'jumlah' => 2, 'keterangan_perolehan' => 'Hibah'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['MKR-001', 'MKR-002'], UnitBarang::orderBy('kode_unit')->pluck('kode_unit')->all());
    }

    public function test_keterangan_penerimaan_bisa_diubah_dan_masuk_laporan_inventaris(): void
    {
        $barang = $this->buatBarang('MKR', 1, 'Mikroskop');
        $unit = UnitBarang::firstOrFail();

        $this->put(route('admin.unit.update', $unit), [
            'kondisi' => 'baik', 'status' => 'tersedia', 'keterangan_perolehan' => 'Hibah Dept. AGH',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Hibah Dept. AGH', $unit->refresh()->keterangan_perolehan);

        $this->get(route('admin.laporan.show', 'inventaris'))->assertOk()->assertSee('Hibah Dept. AGH');
    }

    public function test_daftar_jenis_barang_dan_unit_memakai_menu_aksi_dropdown(): void
    {
        $barang = $this->buatBarang('MKR', 1, 'Mikroskop');
        $barang->update(['hanya_di_lab' => true]);

        $this->get(route('admin.barang.index'))->assertOk()
            ->assertSee('aria-haspopup="menu"', false)
            ->assertSee('Ubah jenis barang')
            ->assertSee('Cetak label QR')
            ->assertSee('Lihat jadwal')
            ->assertSee('Hanya di lab');

        $this->get(route('admin.unit.index'))->assertOk()
            ->assertSee('aria-haspopup="menu"', false)
            ->assertSee('Unduh QR')
            ->assertSee('Lihat jenis barang');
    }
}
