<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Http\Requests\Peminjam\KetersediaanRequest;
use App\Services\KetersediaanService;
use Illuminate\Http\JsonResponse;

/** Endpoint JSON untuk form ajuan: sisa unit & unit yang sedang diajukan orang lain per alat pada rentang tanggal. */
class KetersediaanController extends Controller
{
    public function __invoke(KetersediaanRequest $request, KetersediaanService $ketersediaan): JsonResponse
    {
        $stok = $ketersediaan->hitung($request->validated('barang'), $request->validated('mulai'), $request->validated('selesai'));

        // diajukan = unit dari ajuan lain yang masih menunggu verifikasi (informasi antrean)
        return response()->json(collect($stok)->map(fn ($s) => ['sisa' => $s['sisa'], 'diajukan' => $s['diajukan']]));
    }
}
