<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\PeminjamanUnit;
use App\Models\UnitBarang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\DataPeminjaman;
use Tests\TestCase;

/** Audit 17 Des 2026: enam bug yang ditemukan dan diperbaiki (lihat docs/STLC.md bagian 16). */
class AuditBug17DesTest extends TestCase
{
    use DataPeminjaman, RefreshDatabase;

    private User $admin;

    private User $peminjam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-20 10:00'));
        Notification::fake();
        $this->admin = User::factory()->admin()->create();
        $this->peminjam = User::factory()->create(['nomor_identitas' => 'J0301201001']);
    }

    // AB-01: ajuan yang rentang tanggalnya sudah lewat tidak boleh disetujui
    public function test_ajuan_yang_tanggalnya_sudah_lewat_tidak_bisa_disetujui(): void
    {
        $prj = $this->buatBarang('PRJ', 1);
        $p = $this->buatPeminjaman($this->peminjam, 'menunggu', '2026-10-10', '2026-10-12', [$prj->id => 1]);

        $this->actingAs($this->admin)->post("/admin/ajuan/{$p->id}/setujui")
            ->assertSessionHas('error', fn ($e) => str_contains($e, 'sudah lewat'));
        $this->assertSame('menunggu', $p->fresh()->status->value);

        // Tanggal pinjam lewat tetapi rencana kembali belum: masih boleh disetujui
        $q = $this->buatPeminjaman($this->peminjam, 'menunggu', '2026-10-19', '2026-10-21', [$prj->id => 1]);
        $this->actingAs($this->admin)->post("/admin/ajuan/{$q->id}/setujui")->assertSessionMissing('error');
        $this->assertSame('disetujui', $q->fresh()->status->value);
    }

    // AB-01: serah-terima tidak boleh setelah tanggal rencana kembali (langsung terlambat)
    public function test_serah_terima_setelah_rencana_kembali_ditolak(): void
    {
        $prj = $this->buatBarang('PRJ', 1);
        $p = $this->buatPeminjaman($this->peminjam, 'disetujui', '2026-10-10', '2026-10-12', [$prj->id => 1]);

        $this->actingAs($this->admin)->post("/admin/peminjaman/{$p->id}/serah", ['kode_unit' => ['PRJ-001']])
            ->assertSessionHas('error', fn ($e) => str_contains($e, 'Tandai tidak diambil'));
        $this->assertSame('disetujui', $p->fresh()->status->value);
        $this->assertSame('tersedia', UnitBarang::where('kode_unit', 'PRJ-001')->first()->status->value);
    }

    // AB-02: email gagal terkirim tidak boleh membuat halaman error setelah data tersimpan
    public function test_email_gagal_tidak_membuat_error_500(): void
    {
        Notification::swap(new \Illuminate\Notifications\ChannelManager($this->app));
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 2]);
        $prj = $this->buatBarang('PRJ', 1);
        $p = $this->buatPeminjaman($this->peminjam, 'menunggu', '2026-10-21', '2026-10-22', [$prj->id => 1]);

        $this->actingAs($this->admin)->post("/admin/ajuan/{$p->id}/setujui")
            ->assertRedirect(route('admin.ajuan.index'))
            ->assertSessionHas('success');
        $this->assertSame('disetujui', $p->fresh()->status->value);
    }

    // AB-03: cek status tidak peka huruf besar/kecil pada NIM
    public function test_cek_status_nim_huruf_kecil_diterima(): void
    {
        $prj = $this->buatBarang('PRJ', 1);
        $p = $this->buatPeminjaman($this->peminjam, 'menunggu', '2026-10-21', '2026-10-22', [$prj->id => 1]);

        $this->post('/status', ['kode' => strtolower($p->kode_peminjaman), 'nomor_identitas' => 'j0301201001'])
            ->assertRedirect(route('peminjam.status.show', $p->kode_peminjaman));
    }

    // AB-04: kode jenis barang "PJM" bentrok dengan kode peminjaman saat scan
    public function test_kode_jenis_barang_pjm_ditolak(): void
    {
        $kategori = Kategori::create(['nama' => 'Umum']);

        $this->actingAs($this->admin)->post('/admin/barang', [
            'kategori_id' => $kategori->id, 'kode' => 'pjm', 'metode_pencatatan' => 'qr', 'nama' => 'Pipet Mikro',
        ])->assertSessionHasErrors('kode');
    }

    // AB-05: ubah unit ke perbaikan saat sudah dipesan ajuan disetujui → peringatan
    public function test_ubah_unit_yang_sudah_dipesan_memberi_peringatan(): void
    {
        $prj = $this->buatBarang('PRJ', 1);
        $p = $this->buatPeminjaman($this->peminjam, 'disetujui', '2026-10-21', '2026-10-22', [$prj->id => 1]);
        $unit = UnitBarang::where('kode_unit', 'PRJ-001')->first();

        $this->actingAs($this->admin)->put("/admin/unit/{$unit->id}", ['kondisi' => 'rusak', 'status' => 'perbaikan'])
            ->assertSessionHas('error', fn ($e) => str_contains($e, $p->kode_peminjaman));
        // Perubahan tetap tersimpan (unit memang rusak); admin diminta menindaklanjuti ajuan
        $this->assertSame('perbaikan', $unit->fresh()->status->value);
    }

    // AB-05: unit lain masih cukup → tidak ada peringatan
    public function test_ubah_unit_tanpa_dampak_tidak_memberi_peringatan(): void
    {
        $prj = $this->buatBarang('PRJ', 2);
        $this->buatPeminjaman($this->peminjam, 'disetujui', '2026-10-21', '2026-10-22', [$prj->id => 1]);
        $unit = UnitBarang::where('kode_unit', 'PRJ-001')->first();

        $this->actingAs($this->admin)->put("/admin/unit/{$unit->id}", ['kondisi' => 'rusak', 'status' => 'perbaikan'])
            ->assertSessionMissing('error');
    }

    // AB-05: unit dikembalikan rusak padahal sudah dipesan ajuan lain → peringatan
    public function test_pengembalian_rusak_memberi_peringatan_ajuan_terdampak(): void
    {
        $prj = $this->buatBarang('PRJ', 1);
        $lama = $this->buatPeminjaman($this->peminjam, 'dipinjam', '2026-10-18', '2026-10-20', [$prj->id => 1]);
        $this->serahkanUnit($lama, ['PRJ-001'], '2026-10-18 09:00');
        $berikut = $this->buatPeminjaman(User::factory()->create(), 'disetujui', '2026-10-22', '2026-10-23', [$prj->id => 1]);
        $unit = UnitBarang::where('kode_unit', 'PRJ-001')->first();

        $this->actingAs($this->admin)->post("/admin/pengembalian/{$lama->id}", [
            'tanggal_kembali' => '2026-10-20',
            'unit' => [$unit->id => ['pilih' => 1, 'kondisi' => 'rusak']],
        ])->assertSessionHas('success')
            ->assertSessionHas('error', fn ($e) => str_contains($e, $berikut->kode_peminjaman));
    }

    // AB-06: pengembalian dari halaman scan selalu memakai tanggal server hari ini
    public function test_pengembalian_dari_scan_memakai_tanggal_hari_ini(): void
    {
        $prj = $this->buatBarang('PRJ', 1);
        $p = $this->buatPeminjaman($this->peminjam, 'dipinjam', '2026-10-15', '2026-10-19', [$prj->id => 1]);
        $this->serahkanUnit($p, ['PRJ-001'], '2026-10-15 09:00');
        $unit = UnitBarang::where('kode_unit', 'PRJ-001')->first();

        // Halaman scan dibuka kemarin → tanggal yang terkirim masih kemarin
        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", [
            'dari_scan' => 1,
            'tanggal_kembali' => '2026-10-19',
            'unit' => [$unit->id => ['pilih' => 1, 'kondisi' => 'baik']],
        ])->assertSessionMissing('error');

        $baris = PeminjamanUnit::where('peminjaman_id', $p->id)->first();
        $this->assertSame('2026-10-20', $baris->dikembalikan_pada->toDateString());
        $this->assertSame(1, $baris->hari_terlambat);
    }
}
