<?php

namespace Tests\Feature\Transaksi;

use App\Models\Peminjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\DataPeminjaman;
use Tests\TestCase;

class KirimAjuanGandaTest extends TestCase
{
    use DataPeminjaman, RefreshDatabase;

    public function test_dua_post_ajuan_berturut_turut_dengan_token_sama_hanya_satu_ajuan(): void
    {
        $barang = $this->buatBarang('PRJ', 3, 'Proyektor');
        $token = (string) Str::ulid();
        $data = [
            'token_ajuan' => $token,
            'name' => 'Budi', 'nomor_identitas' => 'J0301', 'email' => 'budi@test.com', 'no_hp' => '081234567890',
            'tujuan' => 'Seminar', 'tanggal_pinjam' => today()->toDateString(), 'tanggal_rencana_kembali' => today()->addDay()->toDateString(),
            'jam_pinjam' => '08:00', 'jam_rencana_kembali' => '16:00',
            'setuju_syarat' => '1', 'kategori_pemakaian' => 'laboratorium',
            'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
        ];

        $res1 = $this->post('/ajuan', $data);
        $res1->assertSessionHasNoErrors();
        $res2 = $this->post('/ajuan', $data);

        $res1->assertStatus(302);
        $res2->assertStatus(302);

        $this->assertEquals(1, Peminjaman::count());
    }

    public function test_token_berbeda_tetap_dua_ajuan(): void
    {
        $barang = $this->buatBarang('PIP', 3, 'Pipet');
        $data = [
            'name' => 'Budi', 'nomor_identitas' => 'J0301', 'email' => 'budi@test.com', 'no_hp' => '081234567890',
            'tujuan' => 'Seminar', 'tanggal_pinjam' => today()->toDateString(), 'tanggal_rencana_kembali' => today()->addDay()->toDateString(),
            'jam_pinjam' => '08:00', 'jam_rencana_kembali' => '16:00',
            'setuju_syarat' => '1', 'kategori_pemakaian' => 'laboratorium',
            'items' => [['barang_id' => $barang->id, 'jumlah' => 1]],
        ];

        $this->post('/ajuan', array_merge($data, ['token_ajuan' => (string) Str::ulid()]));
        $this->post('/ajuan', array_merge($data, ['token_ajuan' => (string) Str::ulid()]));

        $this->assertEquals(2, Peminjaman::count());
    }
}
