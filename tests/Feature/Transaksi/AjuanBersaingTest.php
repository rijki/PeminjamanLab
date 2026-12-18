<?php

namespace Tests\Feature\Transaksi;

use App\Models\User;
use App\Services\KetersediaanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\DataPeminjaman;
use Tests\TestCase;

/**
 * Ajuan "menunggu" yang memperebutkan alat & tanggal yang sama:
 * antrean ditampilkan ke peminjam & admin, persetujuan yang gagal karena stok
 * membuka form Tolak berisi saran alasan.
 */
class AjuanBersaingTest extends TestCase
{
    use DataPeminjaman, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 10, 10)->setTime(10, 0));
        Notification::fake();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_ajuan_menunggu_tidak_mengurangi_sisa_tetapi_dihitung_sebagai_diajukan(): void
    {
        $b = $this->buatBarang('PRJ', 2, 'Proyektor');
        $this->buatPeminjaman(User::factory()->create(), 'menunggu', '2026-10-12', '2026-10-14', [$b->id => 2]);

        $svc = app(KetersediaanService::class);
        $this->assertSame(['kapasitas' => 2, 'terpakai' => 0, 'sisa' => 2, 'diajukan' => 2], $svc->hitung([$b->id], '2026-10-13', '2026-10-13')[$b->id]);
        // Rentang tidak bertabrakan → tidak dihitung
        $this->assertSame(0, $svc->hitung([$b->id], '2026-10-15', '2026-10-16')[$b->id]['diajukan']);
    }

    public function test_katalog_detail_dan_endpoint_form_menampilkan_antrean(): void
    {
        $b = $this->buatBarang('PRJ', 2, 'Proyektor');
        $this->buatPeminjaman(User::factory()->create(), 'menunggu', '2026-10-10', '2026-10-12', [$b->id => 1]);

        $this->get(route('peminjam.katalog.show', $b))->assertSee('1 unit sedang diajukan orang lain');
        $this->get('/')->assertSee('1 unit sedang diajukan orang lain');
        $this->getJson('/ketersediaan?mulai=2026-10-11&selesai=2026-10-11&barang[]='.$b->id)
            ->assertExactJson([(string) $b->id => ['sisa' => 2, 'diajukan' => 1]]);
    }

    public function test_panel_verifikasi_menampilkan_ajuan_bersaing(): void
    {
        $b = $this->buatBarang('PRJ', 2, 'Proyektor');
        $lebihDulu = $this->buatPeminjaman(User::factory()->create(), 'menunggu', '2026-10-11', '2026-10-13', [$b->id => 2]);
        $this->travel(5)->minutes();
        $ini = $this->buatPeminjaman(User::factory()->create(), 'menunggu', '2026-10-12', '2026-10-14', [$b->id => 1]);
        // Tanggal tidak bertabrakan → bukan pesaing
        $lain = $this->buatPeminjaman(User::factory()->create(), 'menunggu', '2026-10-20', '2026-10-21', [$b->id => 2]);

        $this->actingAs($this->admin)->get(route('admin.peminjaman.show', $ini))
            ->assertOk()
            ->assertSee('Ada 1 ajuan lain untuk alat & tanggal yang sama', false)
            ->assertSee($lebihDulu->kode_peminjaman)
            ->assertSee('diajukan lebih dulu')
            ->assertSee('Stok tidak cukup untuk semua ajuan ini')
            ->assertDontSee($lain->kode_peminjaman);
    }

    public function test_stok_sudah_habis_tombol_setujui_nonaktif_dan_alasan_tolak_disiapkan(): void
    {
        $b = $this->buatBarang('PRJ', 2, 'Proyektor');
        $this->buatPeminjaman(User::factory()->create(), 'disetujui', '2026-10-11', '2026-10-13', [$b->id => 2]);
        $p = $this->buatPeminjaman(User::factory()->create(), 'menunggu', '2026-10-12', '2026-10-14', [$b->id => 1]);

        $this->actingAs($this->admin)->get(route('admin.peminjaman.show', $p))
            ->assertOk()
            ->assertSee('Ajuan ini tidak dapat disetujui')
            ->assertSee('Tolak (stok tidak cukup)')
            ->assertSee('Proyektor (diminta 1, sisa 0)');
    }

    public function test_setujui_gagal_karena_stok_membuka_form_tolak_dengan_saran_alasan(): void
    {
        $b = $this->buatBarang('PRJ', 2, 'Proyektor');
        $a = $this->buatPeminjaman(User::factory()->create(), 'menunggu', '2026-10-11', '2026-10-13', [$b->id => 2]);
        $c = $this->buatPeminjaman(User::factory()->create(), 'menunggu', '2026-10-12', '2026-10-14', [$b->id => 2]);

        $this->actingAs($this->admin)->post("/admin/ajuan/{$a->id}/setujui")->assertSessionHas('success');

        $this->from(route('admin.peminjaman.show', $c))
            ->post("/admin/ajuan/{$c->id}/setujui")
            ->assertRedirect(route('admin.peminjaman.show', $c))
            ->assertSessionHas('error')
            ->assertSessionHas('saran_tolak', fn ($alasan) => str_contains($alasan, 'Proyektor (diminta 2, sisa 0)') && str_contains($alasan, 'ajukan ulang'));
        $this->assertSame('menunggu', $c->fresh()->status->value);

        // Halaman berikutnya: form Tolak terbuka & alasannya sudah terisi
        $this->get(route('admin.peminjaman.show', $c))
            ->assertSee('tolak: true', false)
            ->assertSee('Proyektor (diminta 2, sisa 0). Silakan ajukan ulang', false);

        // Admin cukup mengirim alasan yang disarankan
        $this->post("/admin/ajuan/{$c->id}/tolak", ['alasan_penolakan' => session('saran_tolak') ?? 'Stok alat sudah habis pada tanggal tersebut.'])
            ->assertSessionHas('success');
        $this->assertSame('ditolak', $c->fresh()->status->value);
    }
}
