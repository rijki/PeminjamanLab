<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DataPeminjaman;
use Tests\TestCase;

/** Filter jadwal admin membatasi matriks ke jenis alat yang dipilih. */
class JadwalFilterAlatTest extends TestCase
{
    use DataPeminjaman, RefreshDatabase;

    public function test_matriks_hanya_menampilkan_alat_yang_dipilih(): void
    {
        $prj = $this->buatBarang('PRJ', 2, 'Proyektor');
        $this->buatBarang('MKR', 2, 'Mikroskop');

        $this->get(route('peminjam.katalog.show', $prj))->assertOk()
            ->assertDontSee('Lihat Alat Ini dalam Matriks')
            ->assertDontSee('Jadwal Alat');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.jadwal', ['barang_id' => $prj->id]))->assertOk()
            ->assertSee('PRJ-001')->assertDontSee('MKR-001');
    }
}
