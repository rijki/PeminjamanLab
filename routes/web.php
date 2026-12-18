<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Peminjam;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
| Peminjam TIDAK login: katalog, form ajuan, dan cek status bersifat publik.
| Login hanya untuk admin (semua route /admin dilindungi middleware role:admin).
*/

// ---------- Publik (peminjam) ----------
Route::name('peminjam.')->group(function () {
    Route::get('/', [Peminjam\KatalogController::class, 'index'])->name('katalog.index');
    Route::get('/katalog/{barang}', [Peminjam\KatalogController::class, 'show'])->name('katalog.show');
    // Tujuan QR label (scan dengan kamera HP → form ajuan alat itu): per unit & per jenis alat
    Route::get('/u/{kode}', [Peminjam\PindaiQrController::class, 'unit'])->where('kode', '[A-Za-z0-9-]{1,30}')->name('unit.pinjam');
    Route::get('/a/{kode}', [Peminjam\PindaiQrController::class, 'jenis'])->where('kode', '[A-Za-z0-9]{1,10}')->name('jenis.pinjam');
    Route::get('/sumber-foto', [Peminjam\KatalogController::class, 'sumberFoto'])->name('sumber-foto');
    Route::get('/ketersediaan', Peminjam\KetersediaanController::class)->middleware('throttle:60,1')->name('ketersediaan');

    Route::get('/ajuan', [Peminjam\AjuanController::class, 'create'])->name('ajuan.create');
    Route::get('/ajuan/template-surat', [Peminjam\AjuanController::class, 'templateSurat'])->name('ajuan.template');
    // Dibatasi supaya form publik tidak dibanjiri kiriman
    Route::post('/ajuan', [Peminjam\AjuanController::class, 'store'])->middleware('throttle:10,1')->name('ajuan.store')->block();

    Route::get('/status', [Peminjam\StatusController::class, 'form'])->name('status.form');
    Route::post('/status', [Peminjam\StatusController::class, 'cek'])->middleware('throttle:10,1')->name('status.cek')->block();
    Route::get('/status/{kode}', [Peminjam\StatusController::class, 'show'])->name('status.show');
    // Pembatalan dari tautan bertanda tangan di email: GET = halaman konfirmasi, POST = eksekusi
    Route::get('/status/{kode}/batal', [Peminjam\StatusController::class, 'konfirmasiBatal'])->middleware('signed')->name('status.batal.konfirmasi');
    Route::post('/status/{kode}/batal', [Peminjam\StatusController::class, 'batal'])->middleware('throttle:10,1')->name('status.batal');
});

// Tujuan bawaan setelah login (RouteServiceProvider::HOME)
Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))->middleware('auth')->name('dashboard');

// ---------- Admin ----------
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // Scan Barcode
    Route::get('/scan', [Admin\ScanController::class, 'index'])->name('scan.index');
    Route::post('/scan/cari', [Admin\ScanController::class, 'cari'])->name('scan.cari');
    Route::post('/scan/cek-unit', [Admin\ScanController::class, 'cekUnit'])->name('scan.cek-unit');

    // QR unit & cetak label (didaftarkan sebelum resource agar "label" tidak dianggap {unit})
    Route::get('/unit/label', [Admin\QrController::class, 'label'])->name('unit.label');
    Route::get('/label-jenis', [Admin\QrController::class, 'labelJenis'])->name('label-jenis');
    Route::get('/unit/{unit}/qr', [Admin\QrController::class, 'unit'])->name('unit.qr');

    // Data Barang & Data Peminjam
    // Hapus banyak dari checkbox "pilih banyak" (didaftarkan sebelum resource agar tidak dianggap {id})
    Route::delete('/kategori/hapus-terpilih', [Admin\KategoriController::class, 'hapusTerpilih'])->name('kategori.hapus-terpilih');
    Route::delete('/barang/hapus-terpilih', [Admin\BarangController::class, 'hapusTerpilih'])->name('barang.hapus-terpilih');
    Route::delete('/unit/hapus-terpilih', [Admin\UnitBarangController::class, 'hapusTerpilih'])->name('unit.hapus-terpilih');
    Route::delete('/peminjam/hapus-terpilih', [Admin\PeminjamController::class, 'hapusTerpilih'])->name('peminjam.hapus-terpilih');
    Route::delete('/pengaturan/admin/hapus-terpilih', [Admin\AkunAdminController::class, 'hapusTerpilih'])->name('akun-admin.hapus-terpilih');
    Route::resource('kategori', Admin\KategoriController::class)->except('show');
    Route::resource('barang', Admin\BarangController::class);
    Route::post('/unit/{unit}/perbaikan-selesai', [Admin\UnitBarangController::class, 'perbaikanSelesai'])->name('unit.perbaikan-selesai');
    Route::resource('unit', Admin\UnitBarangController::class)->except('show');
    // Tanpa create/store: data peminjam dibuat otomatis saat mengajukan
    Route::resource('peminjam', Admin\PeminjamController::class)->except(['create', 'store']);

    // Transaksi
    Route::get('/ajuan', [Admin\AjuanController::class, 'index'])->name('ajuan.index');
    Route::post('/ajuan/{peminjaman}/setujui', [Admin\AjuanController::class, 'setujui'])->name('ajuan.setujui');
    Route::post('/ajuan/{peminjaman}/tolak', [Admin\AjuanController::class, 'tolak'])->name('ajuan.tolak');

    Route::get('/peminjaman', [Admin\PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::get('/peminjaman/{peminjaman}', [Admin\PeminjamanController::class, 'show'])->name('peminjaman.show');
    Route::get('/peminjaman/{peminjaman}/bukti', [Admin\PeminjamanController::class, 'bukti'])->name('peminjaman.bukti');
    Route::get('/peminjaman/{peminjaman}/surat', [Admin\PeminjamanController::class, 'surat'])->name('peminjaman.surat');
    Route::get('/peminjaman/{peminjaman}/serah', [Admin\PeminjamanController::class, 'serahForm'])->name('peminjaman.serah');
    Route::post('/peminjaman/{peminjaman}/serah', [Admin\PeminjamanController::class, 'serahkan'])->name('peminjaman.serahkan');
    Route::post('/peminjaman/{peminjaman}/tidak-diambil', [Admin\PeminjamanController::class, 'tidakDiambil'])->name('peminjaman.tidak-diambil');

    Route::get('/pengembalian/{peminjaman}', [Admin\PengembalianController::class, 'create'])->name('pengembalian.create');
    Route::post('/pengembalian/{peminjaman}', [Admin\PengembalianController::class, 'store'])->name('pengembalian.store');

    Route::get('/riwayat', [Admin\RiwayatController::class, 'index'])->name('riwayat.index');
    Route::get('/jadwal', Admin\JadwalController::class)->name('jadwal');

    // Laporan
    Route::get('/laporan', [Admin\LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/{jenis}', [Admin\LaporanController::class, 'show'])
        ->whereIn('jenis', ['pengembalian', 'inventaris', 'keterlambatan', 'statistik'])
        ->name('laporan.show');

    // Pengaturan: data admin + aturan peminjaman
    Route::redirect('/pengaturan', '/admin/pengaturan/aturan');
    Route::get('/pengaturan/aturan', [Admin\PengaturanController::class, 'edit'])->name('pengaturan.edit');
    Route::put('/pengaturan/aturan', [Admin\PengaturanController::class, 'update'])->name('pengaturan.update');
    Route::resource('pengaturan/admin', Admin\AkunAdminController::class)
        ->except('show')
        ->parameters(['admin' => 'akunAdmin'])
        ->names('akun-admin');
});

require __DIR__.'/auth.php';
