<?php

namespace Tests\Feature;

use App\Enums\MetodePencatatan;
use App\Models\Barang;
use App\Models\User;
use App\Services\QrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DataPeminjaman;
use Tests\TestCase;

class QrPindaiTest extends TestCase
{
    use DataPeminjaman, RefreshDatabase;

    private Barang $proyektor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proyektor = $this->buatBarang('PRJ', 2, 'Proyektor');
    }

    public function test_isi_qr_unit_memakai_app_url(): void
    {
        config(['app.url' => 'https://inventaris.example.ac.id/']);

        $this->assertSame('https://inventaris.example.ac.id/u/PRJ-001', app(QrService::class)->isiUnit('PRJ-001'));
    }

    public function test_scan_label_dengan_hp_membuka_form_ajuan_alat_itu(): void
    {
        $this->get('/u/PRJ-002')->assertRedirect(route('peminjam.ajuan.create', ['barang_id' => $this->proyektor->id]));
        // Huruf kecil (mis. diketik manual) tetap dikenali
        $this->get('/u/prj-002')->assertRedirect(route('peminjam.ajuan.create', ['barang_id' => $this->proyektor->id]));

        $this->get(route('peminjam.ajuan.create', ['barang_id' => $this->proyektor->id]))->assertOk();
    }

    public function test_kode_tidak_dikenal_kembali_ke_katalog_dengan_pesan(): void
    {
        $this->get('/u/XYZ-999')->assertRedirect(route('peminjam.katalog.index'))->assertSessionHas('error');
        $this->get('/u/kode<script>')->assertNotFound();
    }

    public function test_qr_jenis_alat_membuka_form_ajuan_alat_itu(): void
    {
        config(['app.url' => 'https://inventaris.example.ac.id']);
        $this->assertSame('https://inventaris.example.ac.id/a/PRJ', app(QrService::class)->isiJenis('PRJ'));

        $this->get('/a/prj')->assertRedirect(route('peminjam.ajuan.create', ['barang_id' => $this->proyektor->id]));
        $this->get('/a/ZZZ')->assertRedirect(route('peminjam.katalog.index'))->assertSessionHas('error');
    }

    public function test_cetak_label_jenis_bawaan_hanya_alat_berdasarkan_jumlah(): void
    {
        $spatula = $this->buatBarang('SPB', 0, 'Spatula Besi');
        $spatula->update(['metode_pencatatan' => MetodePencatatan::Jumlah]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.label-jenis'))->assertOk()
            ->assertSee('Spatula Besi')->assertDontSee('Proyektor')->assertSee('Cetak (1)');
        $this->actingAs($admin)->get(route('admin.label-jenis', ['barang' => [$this->proyektor->id]]))->assertOk()
            ->assertSee('Proyektor')->assertSee('Cetak (1)');
        // Peminjam / tamu tidak boleh membuka halaman admin
        auth()->logout();
        $this->get(route('admin.label-jenis'))->assertRedirect(route('login'));
    }

    public function test_scan_admin_menolak_qr_jenis_alat_dengan_pesan_jelas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->postJson('/admin/scan/cari', ['kode' => 'https://inventaris.example.ac.id/a/PRJ', 'mode' => 'serah'])
            ->assertStatus(422)->assertJsonPath('pesan', fn ($p) => str_contains($p, 'QR jenis alat'));
    }
}
