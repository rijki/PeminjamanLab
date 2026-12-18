<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\DataPeminjaman;
use Tests\TestCase;

/** Grafik Dashboard (per bulan, Most Borrowed, frekuensi; periode 3/6/12 bulan) & grafik Laporan Statistik. */
class GrafikDashboardTest extends TestCase
{
    use DataPeminjaman, RefreshDatabase;

    public function test_grafik_menghitung_berdasarkan_serah_terima_6_bulan(): void
    {
        $this->travelTo(Carbon::parse('2026-10-15 09:00'));
        $admin = User::factory()->admin()->create();
        $rina = User::factory()->create();
        $prj = $this->buatBarang('PRJ', 3, 'Proyektor');
        $mkr = $this->buatBarang('MKR', 3, 'Mikroskop');

        $p = $this->buatPeminjaman($rina, 'disetujui', '2026-10-01', '2026-10-03', [$prj->id => 2]);
        $this->serahkanUnit($p, ['PRJ-001', 'PRJ-002'], '2026-10-01 08:00');
        $p = $this->buatPeminjaman($rina, 'disetujui', '2026-08-05', '2026-08-06', [$mkr->id => 1]);
        $this->serahkanUnit($p, ['MKR-001'], '2026-08-05 08:00');
        // Di luar 6 bulan (Mar 2026) dan ajuan yang belum diserahkan tidak dihitung
        $p = $this->buatPeminjaman($rina, 'disetujui', '2026-03-02', '2026-03-03', [$mkr->id => 1]);
        $this->serahkanUnit($p, ['MKR-002'], '2026-03-02 08:00');
        $this->buatPeminjaman($rina, 'menunggu', '2026-10-20', '2026-10-21', [$mkr->id => 3]);

        $grafik = $this->actingAs($admin)->get('/admin/dashboard')->assertOk()
            ->assertSee('Jumlah peminjaman per bulan')->assertSee('Most Borrowed Items')->assertSee('Frekuensi penggunaan alat')
            ->viewData('grafik');

        $this->assertSame(['Mei 2026', 'Jun 2026', 'Jul 2026', 'Agt 2026', 'Sep 2026', 'Okt 2026'], $grafik['bulan']['label']);
        $this->assertSame([0, 0, 0, 1, 0, 1], $grafik['bulan']['nilai']);
        $this->assertSame(['Proyektor', 'Mikroskop'], $grafik['populer']['label']);
        $this->assertSame([2, 1], $grafik['populer']['nilai']);
        // Frekuensi = jumlah transaksi per alat
        $this->assertSame([1, 1], $grafik['frekuensi']['nilai']);

        // Periode 12 bulan ikut menghitung Maret 2026; nilai tidak dikenal kembali ke 6 bulan
        $grafik12 = $this->get('/admin/dashboard?periode=12')->assertOk()->assertSee('12 bulan')->viewData('grafik');
        $this->assertCount(12, $grafik12['bulan']['label']);
        $this->assertSame(['Mikroskop', 'Proyektor'], $grafik12['frekuensi']['label']);
        $this->assertSame([2, 1], $grafik12['frekuensi']['nilai']);
        $this->assertCount(6, $this->get('/admin/dashboard?periode=99')->viewData('grafik')['bulan']['label']);
    }

    public function test_laporan_statistik_menampilkan_grafik(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $mkr = $this->buatBarang('MKR', 2, 'Mikroskop');
        $p = $this->buatPeminjaman($admin, 'disetujui', '2026-10-05', '2026-10-06', [$mkr->id => 2]);
        $this->serahkanUnit($p, ['MKR-001', 'MKR-002'], '2026-10-05 08:00');

        $respon = $this->actingAs($admin)->get('/admin/laporan/statistik?dari=2026-09-01&sampai=2026-10-31')->assertOk()
            ->assertSee('Barang paling sering dipinjam')->assertSee('Rekap pemakaian per bulan')
            ->assertSee('x-ref="unit"', false);
        $grafik = collect($respon->viewData('laporan')['grafik'])->keyBy('ref');
        $this->assertSame(['Mikroskop'], $grafik['unit']['label']);
        $this->assertSame([2], $grafik['unit']['nilai']);
        $this->assertSame(['Sep 2026', 'Okt 2026'], $grafik['bulan']['label']);
        $this->assertSame([0, 1], $grafik['bulan']['nilai']);
    }

    public function test_frekuensi_laporan_diurutkan_menurut_jumlah_transaksi(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        // Mikroskop: 2 unit dalam 1 transaksi; Proyektor: 1 unit di tiap 2 transaksi (total 2 unit)
        $mkr = $this->buatBarang('MKR', 2, 'Mikroskop');
        $prj = $this->buatBarang('PRJ', 2, 'Proyektor');
        $this->serahkanUnit($this->buatPeminjaman($admin, 'disetujui', '2026-10-05', '2026-10-06', [$mkr->id => 2]), ['MKR-001', 'MKR-002'], '2026-10-05 08:00');
        $this->serahkanUnit($this->buatPeminjaman($admin, 'disetujui', '2026-10-07', '2026-10-08', [$prj->id => 1]), ['PRJ-001'], '2026-10-07 08:00');
        $this->serahkanUnit($this->buatPeminjaman($admin, 'disetujui', '2026-10-09', '2026-10-10', [$prj->id => 1]), ['PRJ-002'], '2026-10-09 08:00');

        $grafik = collect($this->actingAs($admin)->get('/admin/laporan/statistik?dari=2026-10-01&sampai=2026-10-31')
            ->assertOk()->viewData('laporan')['grafik'])->keyBy('ref');

        // Unit sama (2), jadi seri unit memakai urutan bawaan: transaksi terbanyak dulu
        $this->assertSame(['Proyektor', 'Mikroskop'], $grafik['unit']['label']);
        $this->assertSame([2, 2], $grafik['unit']['nilai']);
        $this->assertSame(['Proyektor', 'Mikroskop'], $grafik['frekuensi']['label']);
        $this->assertSame([2, 1], $grafik['frekuensi']['nilai']);
    }
}
