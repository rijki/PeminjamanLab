<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LabelJenisRequest;
use App\Http\Requests\Admin\LabelRequest;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\UnitBarang;
use App\Services\QrService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QrController extends Controller
{
    /** Gambar QR satu unit (SVG). ?unduh=1 untuk menyimpan sebagai file. */
    public function unit(UnitBarang $unit, QrService $qr): Response
    {
        abort_unless($unit->kode_unit !== null, 404, 'Stok jumlah tidak memiliki QR per unit.');

        // Ukuran dibatasi agar tidak bisa diminta gambar raksasa
        $ukuran = max(80, min(600, (int) request('ukuran', 240)));
        $response = response($qr->svg($qr->isiUnit($unit->kode_unit), $ukuran))
            ->header('Content-Type', 'image/svg+xml')
            ->header('Cache-Control', 'private, max-age=86400');

        if (request()->boolean('unduh')) {
            $response->header('Content-Disposition', 'attachment; filename="qr-'.$unit->kode_unit.'.svg"');
        }

        return $response;
    }

    /** Halaman cetak label massal: QR + kode unit + nama barang. */
    public function label(LabelRequest $request, QrService $qr): View
    {
        $unit = UnitBarang::with('barang')
            ->when($request->filled('unit'), fn ($q) => $q->whereIn('id', $request->input('unit')))
            ->when($request->filled('barang_id'), fn ($q) => $q->where('barang_id', $request->barang_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->whereNotNull('kode_unit')
            ->orderBy('kode_unit')
            ->limit(500)
            ->get();

        // SVG dibuat sekali per unit di server, lalu disisipkan langsung (tidak perlu request gambar per label)
        $svg = $unit->mapWithKeys(fn ($u) => [$u->id => $qr->svg($qr->isiUnit($u->kode_unit), 140)]);

        return view('admin.unit.label', [
            'unit' => $unit,
            'svg' => $svg,
            'kolom' => (int) $request->input('kolom', 4),
            'barang' => Barang::orderBy('nama')->get(['id', 'nama', 'kode']),
        ]);
    }

    /**
     * Cetak label QR per jenis alat (ditempel di rak/wadah). Dipindai peminjam → form ajuan alat itu.
     * Bawaan: alat berdasarkan jumlah, karena alat ber-QR sudah punya label per unit.
     */
    public function labelJenis(LabelJenisRequest $request, QrService $qr): View
    {
        $metode = $request->filled('barang') ? 'semua' : $request->input('metode', 'jumlah');

        $barang = Barang::with('kategori')
            ->when($request->filled('barang'), fn ($q) => $q->whereIn('id', $request->input('barang')))
            ->when($request->filled('kategori_id'), fn ($q) => $q->where('kategori_id', $request->kategori_id))
            ->when($metode !== 'semua', fn ($q) => $q->where('metode_pencatatan', $metode))
            ->orderBy('nama')
            ->limit(500)
            ->get();

        return view('admin.barang.label', [
            'barang' => $barang,
            'svg' => $barang->mapWithKeys(fn ($b) => [$b->id => $qr->svg($qr->isiJenis($b->kode), 160)]),
            'kolom' => (int) $request->input('kolom', 4),
            'metode' => $metode,
            'kategori' => Kategori::orderBy('nama')->get(['id', 'nama']),
        ]);
    }
}
