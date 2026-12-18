<?php

namespace Tests\Feature;

use App\Enums\KategoriPemakaian;
use App\Enums\StatusPeminjaman;
use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\Pengaturan;
use App\Models\User;
use App\Notifications\AjuanKedaluwarsa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\DataPeminjaman;
use Tests\TestCase;

/** Sprint 7: prodi Lainnya, jam & kategori pemakaian, alat khusus lab, tidak diambil & kedaluwarsa otomatis. */
class Sprint7FormAturanTest extends TestCase
{
    use DataPeminjaman, RefreshDatabase;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-15 10:00'));
        Notification::fake();
        $this->barang = $this->buatBarang('PIP', 3, 'Pipet');
    }

    private function dataAjuan(array $ubah = []): array
    {
        return array_merge([
            'token_ajuan' => (string) \Illuminate\Support\Str::ulid(),
            'name' => 'Budi Santoso', 'nomor_identitas' => 'J0301209876', 'email' => 'budi@contoh.test', 'no_hp' => '081234567890',
            'tujuan' => 'Praktikum kultur jaringan', 'setuju_syarat' => '1',
            'kategori_pemakaian' => 'laboratorium',
            'tanggal_pinjam' => '2026-10-16', 'jam_pinjam' => '08:30',
            'tanggal_rencana_kembali' => '2026-10-17', 'jam_rencana_kembali' => '15:00',
            'items' => [['barang_id' => $this->barang->id, 'jumlah' => 1]],
        ], $ubah);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    // ---------- Form ajuan ----------

    public function test_form_menampilkan_prodi_lainnya_kategori_jam_dan_tanda_wajib(): void
    {
        $this->get('/ajuan')->assertOk()
            ->assertSee('Lainnya (di luar 17 program studi)')
            ->assertSee('Kategori Peminjaman *')
            ->assertSee('Dibawa Pulang')
            ->assertSee('Jam Pinjam *')
            ->assertSee('Tujuan Peminjaman *')
            ->assertSee('(opsional)');
    }

    public function test_jam_dan_kategori_tersimpan(): void
    {
        $this->post('/ajuan', $this->dataAjuan(['kategori_pemakaian' => 'dibawa_pulang']))->assertSessionHasNoErrors();

        $p = Peminjaman::firstOrFail();
        $this->assertSame('08:30', substr($p->jam_pinjam, 0, 5));
        $this->assertSame('15:00', substr($p->jam_rencana_kembali, 0, 5));
        $this->assertSame(KategoriPemakaian::DibawaPulang, $p->kategori_pemakaian);
        $this->assertSame('16 Okt 2026, 08:30', $p->waktuPinjam());
    }

    public function test_jam_wajib_dan_jam_kembali_setelah_jam_pinjam_di_hari_sama(): void
    {
        $this->post('/ajuan', $this->dataAjuan(['jam_pinjam' => null, 'kategori_pemakaian' => null]))
            ->assertSessionHasErrors(['jam_pinjam', 'kategori_pemakaian']);

        $this->post('/ajuan', $this->dataAjuan(['tanggal_rencana_kembali' => '2026-10-16', 'jam_rencana_kembali' => '08:00']))
            ->assertSessionHasErrors(['jam_rencana_kembali' => 'Jam rencana kembali harus setelah jam pinjam.']);

        $this->assertSame(0, Peminjaman::count());
    }

    public function test_prodi_lainnya_wajib_diisi_dan_disimpan_sebagai_unit(): void
    {
        $this->post('/ajuan', $this->dataAjuan(['unit' => 'Lainnya']))
            ->assertSessionHasErrors(['unit_lainnya' => 'Tulis nama program studi atau instansi Anda.']);
        $this->post('/ajuan', $this->dataAjuan(['unit' => 'Prodi Karangan']))->assertSessionHasErrors('unit');

        $this->post('/ajuan', $this->dataAjuan(['unit' => 'Lainnya', 'unit_lainnya' => 'Departemen Agronomi']))->assertSessionHasNoErrors();
        $this->assertSame('Departemen Agronomi', User::where('nomor_identitas', 'J0301209876')->value('unit'));
    }

    public function test_alat_khusus_lab_tidak_boleh_dibawa_pulang(): void
    {
        $laf = $this->buatBarang('LAF', 2, 'Laminar Air Flow');
        $laf->update(['hanya_di_lab' => true]);
        $items = [['barang_id' => $this->barang->id, 'jumlah' => 1], ['barang_id' => $laf->id, 'jumlah' => 1]];

        $this->post('/ajuan', $this->dataAjuan(['kategori_pemakaian' => 'dibawa_pulang', 'items' => $items]))
            ->assertSessionHasErrors(['kategori_pemakaian' => 'Laminar Air Flow hanya boleh dipakai di laboratorium. Pilih kategori Laboratorium atau hapus alat tersebut.']);

        $this->post('/ajuan', $this->dataAjuan(['kategori_pemakaian' => 'laboratorium', 'items' => $items]))->assertSessionHasNoErrors();
        $this->get('/ajuan')->assertSee('Laminar Air Flow — hanya di lab');
    }

    public function test_admin_bisa_menandai_alat_hanya_di_lab(): void
    {
        $this->actingAs($this->admin())->put(route('admin.barang.update', $this->barang), [
            'kategori_id' => $this->barang->kategori_id, 'kode' => 'PIP', 'metode_pencatatan' => 'qr',
            'nama' => 'Pipet', 'hanya_di_lab' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($this->barang->refresh()->hanya_di_lab);

        // Tanpa centang → false
        $this->put(route('admin.barang.update', $this->barang), [
            'kategori_id' => $this->barang->kategori_id, 'kode' => 'PIP', 'metode_pencatatan' => 'qr', 'nama' => 'Pipet',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($this->barang->refresh()->hanya_di_lab);
    }

    public function test_jadwal_admin_menampilkan_jam_pinjam_dan_kembali(): void
    {
        $peminjam = User::factory()->create(['role' => 'peminjam', 'password' => null]);
        $this->buatPeminjaman($peminjam, StatusPeminjaman::Disetujui, '2026-10-16', '2026-10-17', [$this->barang->id => 1],
            ['jam_pinjam' => '09:30', 'jam_rencana_kembali' => '14:00']);

        $this->actingAs($this->admin())->get(route('admin.jadwal', ['mulai' => '2026-10-15']))->assertOk()
            ->assertSee('16 Okt 09:30 – 17 Okt 14:00');
    }

    // ---------- Tidak diambil & kedaluwarsa ----------

    public function test_admin_menandai_tidak_diambil_mulai_tanggal_pinjam(): void
    {
        $peminjam = User::factory()->create(['role' => 'peminjam', 'password' => null]);
        $p = $this->buatPeminjaman($peminjam, StatusPeminjaman::Disetujui, '2026-10-16', '2026-10-17', [$this->barang->id => 1]);
        $this->actingAs($this->admin());

        // Sebelum tanggal pinjam: ditolak, tombol tidak tampil
        $this->get(route('admin.peminjaman.show', $p))->assertOk()->assertDontSee('Tandai tidak diambil');
        $this->post(route('admin.peminjaman.tidak-diambil', $p))->assertSessionHas('error');
        $this->assertSame(StatusPeminjaman::Disetujui, $p->refresh()->status);

        $this->travelTo(Carbon::parse('2026-10-16 15:00'));
        $this->get(route('admin.peminjaman.show', $p))->assertSee('Tandai tidak diambil');
        $this->post(route('admin.peminjaman.tidak-diambil', $p))->assertSessionHas('success');

        $this->assertSame(StatusPeminjaman::Kedaluwarsa, $p->refresh()->status);
        Notification::assertSentTo($peminjam, AjuanKedaluwarsa::class);
    }

    public function test_kedaluwarsa_otomatis_mati_bila_pengaturan_nol(): void
    {
        $peminjam = User::factory()->create(['role' => 'peminjam', 'password' => null]);
        $p = $this->buatPeminjaman($peminjam, StatusPeminjaman::Disetujui, '2026-10-01', '2026-10-03', [$this->barang->id => 1]);

        $this->artisan('peminjaman:kedaluwarsa')->assertSuccessful();
        $this->assertSame(StatusPeminjaman::Disetujui, $p->refresh()->status);
    }

    public function test_kedaluwarsa_otomatis_setelah_n_hari(): void
    {
        Pengaturan::atur(Pengaturan::KEDALUWARSA_OTOMATIS_HARI, 2);
        $peminjam = User::factory()->create(['role' => 'peminjam', 'password' => null]);
        $p = $this->buatPeminjaman($peminjam, StatusPeminjaman::Disetujui, '2026-10-10', '2026-10-20', [$this->barang->id => 1]);
        $dipinjam = $this->buatPeminjaman($peminjam, StatusPeminjaman::Dipinjam, '2026-10-01', '2026-10-20', [$this->barang->id => 1]);

        // 10 + 2 = 12 Okt masih boleh diambil
        $this->artisan('peminjaman:kedaluwarsa', ['--tanggal' => '2026-10-12'])->assertSuccessful();
        $this->assertSame(StatusPeminjaman::Disetujui, $p->refresh()->status);

        $this->artisan('peminjaman:kedaluwarsa', ['--tanggal' => '2026-10-13'])->assertSuccessful();
        $this->assertSame(StatusPeminjaman::Kedaluwarsa, $p->refresh()->status);
        $this->assertSame(StatusPeminjaman::Dipinjam, $dipinjam->refresh()->status);
        Notification::assertSentTo($peminjam, AjuanKedaluwarsa::class);
    }

    public function test_pengaturan_surat_dan_kedaluwarsa_bisa_diubah_admin(): void
    {
        $this->actingAs($this->admin())->get(route('admin.pengaturan.edit'))->assertOk()
            ->assertSee('Surat wajib bila lama pinjam lebih dari')
            ->assertSee('Kedaluwarsa otomatis bila tidak diambil');

        $this->put(route('admin.pengaturan.update'), [
            Pengaturan::LAMA_PINJAM_MAKS => 7, Pengaturan::LAMA_PENANGGUHAN_HARI => 7, Pengaturan::ESTIMASI_PENINJAUAN_HARI => 2,
            Pengaturan::SURAT_WAJIB_LEBIH_DARI_HARI => 5, Pengaturan::KEDALUWARSA_OTOMATIS_HARI => 1,
            Pengaturan::SYARAT_PEMINJAMAN => 'Syarat peminjaman alat laboratorium.',
        ])->assertSessionHasNoErrors();

        $this->assertSame(5, Pengaturan::angka(Pengaturan::SURAT_WAJIB_LEBIH_DARI_HARI));
        $this->assertSame(1, Pengaturan::angka(Pengaturan::KEDALUWARSA_OTOMATIS_HARI));
    }
}
