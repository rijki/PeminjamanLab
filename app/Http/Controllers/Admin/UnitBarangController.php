<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KondisiUnit;
use App\Enums\MetodePencatatan;
use App\Enums\StatusUnit;
use App\Exceptions\PeminjamanException;
use App\Http\Controllers\Concerns\HapusBanyak;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PerbaikanSelesaiRequest;
use App\Http\Requests\Admin\UnitBarangStoreRequest;
use App\Http\Requests\Admin\UnitBarangUpdateRequest;
use App\Models\Barang;
use App\Models\UnitBarang;
use App\Services\KetersediaanService;
use App\Services\KodeUnitService;
use App\Services\KondisiUnitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UnitBarangController extends Controller
{
    use HapusBanyak;

    public function index(Request $request): View
    {
        $unit = UnitBarang::query()
            ->with('barang')
            ->whereNotNull('kode_unit')
            ->when($request->filled('q'), fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('kode_unit', 'like', '%'.$request->q.'%')
                    ->orWhereHas('barang', fn ($barang) => $barang->where('nama', 'like', '%'.$request->q.'%'));
            }))
            ->when($request->filled('barang_id'), fn ($q) => $q->where('barang_id', $request->barang_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('barang_id')
            ->orderBy('kode_unit')
            ->paginate(15)
            ->withQueryString();

        $stokJumlah = Barang::query()
            ->where('metode_pencatatan', MetodePencatatan::Jumlah)
            ->withCount([
                'unit as tersedia_count' => fn ($q) => $q->where('kondisi', KondisiUnit::Baik)->where('status', StatusUnit::Tersedia),
                'unit as dipinjam_count' => fn ($q) => $q->where('status', StatusUnit::Dipinjam),
                'unit as perbaikan_count' => fn ($q) => $q->where('status', StatusUnit::Perbaikan),
                'unit as hilang_count' => fn ($q) => $q->where('status', StatusUnit::Hilang),
            ])
            ->when($request->filled('q'), fn ($q) => $q->where('nama', 'like', '%'.$request->q.'%'))
            ->when($request->filled('barang_id'), fn ($q) => $q->whereKey($request->barang_id))
            ->when($request->filled('status'), fn ($q) => $q->whereHas('unit', fn ($unit) => $unit->where('status', $request->status)))
            ->orderBy('nama')
            ->paginate(10, ['*'], 'stok_page')
            ->withQueryString();

        return view('admin.unit.index', [
            'unit' => $unit,
            'stokJumlah' => $stokJumlah,
            'barang' => Barang::orderBy('nama')->get(['id', 'nama', 'kode']),
        ]);
    }

    public function create(Request $request, KodeUnitService $kodeUnit): View
    {
        $barang = Barang::orderBy('nama')->get(['id', 'nama', 'kode', 'metode_pencatatan']);

        // Pratinjau kode berikutnya untuk tiap jenis barang (ditampilkan di form)
        $kodeBerikutnya = $barang->filter(fn ($b) => $b->metode_pencatatan === MetodePencatatan::Qr)
            ->mapWithKeys(fn ($b) => [
                $b->id => $kodeUnit->format($b->kode, $kodeUnit->nomorTerakhir($b->kode) + 1),
            ]);

        return view('admin.unit.create', [
            'barang' => $barang,
            'kodeBerikutnya' => $kodeBerikutnya,
            'barangDipilih' => $request->query('barang_id'),
        ]);
    }

    public function store(UnitBarangStoreRequest $request, KodeUnitService $kodeUnit): RedirectResponse
    {
        $barang = Barang::findOrFail($request->barang_id);
        $unitBaru = $kodeUnit->buatUnit($barang, $request->validated(), $request->integer('jumlah'));

        $rentang = $barang->metode_pencatatan === MetodePencatatan::Qr && $unitBaru->count() === 1
            ? $unitBaru->first()->kode_unit
            : ($barang->metode_pencatatan === MetodePencatatan::Qr
                ? $unitBaru->first()->kode_unit.' s/d '.$unitBaru->last()->kode_unit
                : "{$unitBaru->count()} unit tanpa kode QR");

        return redirect()->route('admin.barang.show', $barang)
            ->with('success', "{$unitBaru->count()} unit {$barang->nama} berhasil ditambahkan ({$rentang}).");
    }

    public function edit(UnitBarang $unit): View
    {
        $unit->load(['barang', 'riwayatKondisi.pencatat', 'riwayatKondisi.peminjaman']);

        return view('admin.unit.edit', [
            'unit' => $unit,
        ]);
    }

    public function update(UnitBarangUpdateRequest $request, UnitBarang $unit, KondisiUnitService $kondisiUnit, KetersediaanService $ketersediaan): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($unit, $data, $request, $kondisiUnit) {
            $unit->update(collect($data)->only(['tanggal_perolehan', 'keterangan_perolehan'])->all());
            // Perubahan kondisi/status lewat service supaya tercatat di riwayat
            $kondisiUnit->catat($unit, KondisiUnit::from($data['kondisi']), StatusUnit::from($data['status']),
                'ubah_manual', $request->user(), $data['keterangan'] ?? null);
        });

        return redirect()->route('admin.barang.show', $unit->barang_id)
            ->with('success', ($unit->kode_unit ? "Unit {$unit->kode_unit}" : "Stok {$unit->barang->nama}").' berhasil diperbarui.')
            // Unit rusak/hilang bisa membuat ajuan yang sudah disetujui kekurangan stok: beri tahu admin
            ->with('error', $ketersediaan->peringatanKekurangan([$unit->barang_id]));
    }

    /** Tombol "Perbaikan selesai": unit rusak kembali baik & tersedia. */
    public function perbaikanSelesai(PerbaikanSelesaiRequest $request, UnitBarang $unit, KondisiUnitService $kondisiUnit): RedirectResponse
    {
        try {
            $kondisiUnit->perbaikanSelesai($unit, $request->user(), $request->validated('keterangan'));
        } catch (PeminjamanException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.unit.edit', $unit)
            ->with('success', ($unit->kode_unit ? "Perbaikan unit {$unit->kode_unit}" : "Perbaikan stok {$unit->barang->nama}").' selesai. Stok kembali tersedia untuk dipinjam.');
    }

    public function destroy(UnitBarang $unit): RedirectResponse
    {
        // Unit yang pernah dipinjam tetap disimpan demi riwayat; ubah statusnya saja
        if ($alasan = $unit->alasanTidakBisaDihapus()) {
            return back()->with('error', ($unit->kode_unit ? "Unit {$unit->kode_unit}" : "Stok {$unit->barang->nama}")." tidak bisa dihapus karena {$alasan}. Ubah statusnya bila tidak dipakai lagi.");
        }

        $unit->delete();

        return back()->with('success', ($unit->kode_unit ? "Unit {$unit->kode_unit}" : "Stok {$unit->barang->nama}").' berhasil dihapus.');
    }

    public function hapusTerpilih(Request $request): RedirectResponse
    {
        return $this->hapusBanyak($request, UnitBarang::query(), 'unit', fn ($u) => $u->kode_unit ?? 'stok barang '.$u->barang_id, fn ($u) => $u->alasanTidakBisaDihapus());
    }
}
