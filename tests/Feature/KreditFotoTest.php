<?php

namespace Tests\Feature;

use App\Models\Barang;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KreditFotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_detail_alat_menampilkan_kredit_foto_commons(): void
    {
        $barang = Barang::where('nama', 'Erlenmeyer — 100 ml')->firstOrFail();

        $this->get(route('peminjam.katalog.show', $barang))->assertOk()
            ->assertSee('Foto ilustrasi:')
            ->assertSee('Hannes Grobe')
            ->assertSee('https://creativecommons.org/licenses/by-sa/2.5/', false);
    }

    public function test_kredit_hilang_bila_foto_diganti(): void
    {
        $barang = Barang::where('nama', 'Erlenmeyer — 100 ml')->firstOrFail();
        $barang->update(['foto' => UploadedFile::fake()->image('lab.jpg')->store('barang', 'public')]);

        $this->get(route('peminjam.katalog.show', $barang))->assertOk()->assertDontSee('Foto ilustrasi:');
    }

    public function test_halaman_sumber_foto_memuat_semua_kredit(): void
    {
        $this->get(route('peminjam.sumber-foto'))->assertOk()
            ->assertSee('Sumber Foto')
            ->assertSee('Rak Besi Tempat Botol Kultur')
            ->assertSee('Nadina Wiórkiewicz (Nadine90)');
        $this->assertCount(34, config('kredit_foto'));
        $this->get('/')->assertSee(route('peminjam.sumber-foto'), false);
    }
}
