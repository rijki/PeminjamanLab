<?php

namespace App\Http\Controllers\Peminjam;

use App\Exceptions\PeminjamanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Peminjam\AjuanRequest;
use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\Pengaturan;
use App\Services\IdentitasPeminjamService;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Form ajuan publik: peminjam tidak perlu login. */
class AjuanController extends Controller
{
    public function create(Request $request): View
    {
        $tanggalAwal = $this->tanggalAwal($request->query('tanggal_pinjam'));

        return view('peminjam.ajuan.create', [
            'barang' => Barang::orderBy('nama')->get(['id', 'nama', 'kode', 'metode_pencatatan', 'hanya_di_lab']),
            'programStudi' => AjuanRequest::PROGRAM_STUDI,
            'barangDipilih' => $request->query('barang_id'),
            // Token unik untuk mencegah kiriman ganda
            'tokenAjuan' => \Illuminate\Support\Str::ulid(),
            // Dari halaman Jadwal: tanggal kosong yang diklik (tidak boleh sebelum hari ini)
            'tanggalAwal' => $tanggalAwal,
            'tanggalKembaliAwal' => Carbon::parse($tanggalAwal)->addDay()->toDateString(),
            'maksHari' => Pengaturan::angka(Pengaturan::LAMA_PINJAM_MAKS),
            'syarat' => Pengaturan::teks(Pengaturan::SYARAT_PEMINJAMAN),
            'estimasiHari' => Pengaturan::angka(Pengaturan::ESTIMASI_PENINJAUAN_HARI),
            'suratWajibHari' => Pengaturan::angka(Pengaturan::SURAT_WAJIB_LEBIH_DARI_HARI),
        ]);
    }

    private function tanggalAwal(mixed $nilai): string
    {
        try {
            $tanggal = is_string($nilai) && $nilai !== '' ? Carbon::parse($nilai)->startOfDay() : today();
        } catch (\Throwable) {
            $tanggal = today();
        }

        return $tanggal->max(today())->toDateString();
    }

    /** Unduh template surat: unggahan admin bila ada, selain itu template bawaan. */
    public function templateSurat(): BinaryFileResponse
    {
        $path = Pengaturan::teks(Pengaturan::TEMPLATE_SURAT);
        $file = $path && Storage::disk('public')->exists($path)
            ? Storage::disk('public')->path($path)
            : resource_path('template/template-surat-peminjaman-alat.docx');

        return response()->download($file, 'Template Surat Permohonan Peminjaman Alat.'.pathinfo($file, PATHINFO_EXTENSION));
    }

    public function store(AjuanRequest $request, IdentitasPeminjamService $identitas, PeminjamanService $service): RedirectResponse
    {
        $token = $request->tokenAjuan();
        $cacheKey = "ajuan:{$token}";

        // Idempotensi: jika token sudah menghasilkan ajuan, gunakan yang sudah ada
        if ($peminjamanId = Cache::get($cacheKey)) {
            $peminjaman = Peminjaman::find($peminjamanId);
            if ($peminjaman) {
                StatusController::beriAkses($request, $peminjaman);

                return redirect()->route('peminjam.status.show', $peminjaman->kode_peminjaman)
                    ->with('success', "Ajuan {$peminjaman->kode_peminjaman} sudah dikirim sebelumnya.");
            }
        }

        // Lock untuk mencegah request ganda bersamaan
        return Cache::lock("lock:{$cacheKey}", 10)->get(function () use ($request, $identitas, $service, $cacheKey) {
            // Cek ulang setelah lock didapat
            if ($peminjamanId = Cache::get($cacheKey)) {
                $peminjaman = Peminjaman::find($peminjamanId);
                if ($peminjaman) {
                    StatusController::beriAkses($request, $peminjaman);

                    return redirect()->route('peminjam.status.show', $peminjaman->kode_peminjaman)
                        ->with('success', "Ajuan {$peminjaman->kode_peminjaman} sudah dikirim sebelumnya.");
                }
            }

            // Surat disimpan di disk privat (berisi data pribadi), hanya admin yang bisa membuka
            $surat = $request->hasFile('surat_peminjaman') ? $request->file('surat_peminjaman')->store('surat', 'local') : null;

            try {
                $peminjam = $identitas->cariAtauBuat($request->identitas());
                $peminjaman = $service->ajukan($peminjam, $request->ajuan() + ['surat_peminjaman' => $surat]);

                // Simpan token untuk idempotensi selama 1 jam
                Cache::put($cacheKey, $peminjaman->id, 3600);
            } catch (PeminjamanException $e) {
                if ($surat) {
                    Storage::disk('local')->delete($surat);
                }

                return back()->withInput()->with('error', $e->getMessage());
            }

            // Pengaju langsung boleh melihat halaman status ajuannya di sesi ini
            StatusController::beriAkses($request, $peminjaman);

            return redirect()->route('peminjam.status.show', $peminjaman->kode_peminjaman)
                ->with('success', "Ajuan {$peminjaman->kode_peminjaman} berhasil dikirim. Simpan kode ini; rincian juga dikirim ke {$peminjam->email}.");
        }) ?: back()->withInput()->with('error', 'Sedang memproses ajuan Anda. Mohon tunggu.');
    }
}
