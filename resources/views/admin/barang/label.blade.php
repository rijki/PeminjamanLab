<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => 'Cetak Label QR Jenis Alat'])
    <style>
        /* Saat dicetak: hanya label yang tampil, ukuran kertas A4 */
        @page { size: A4; margin: 10mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .label { break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-marian-50 font-sans antialiased">
    <div class="no-print border-b bg-white">
        <div class="mx-auto flex max-w-5xl flex-wrap items-end gap-3 px-4 py-4">
            <a href="{{ route('admin.barang.index') }}" class="text-sm text-marian-500 hover:text-marian-700">&larr; Jenis Barang</a>
            <div>
                <h1 class="text-lg font-semibold text-marian-900">Cetak Label QR Jenis Alat</h1>
                <p class="text-xs text-marian-500">Tempel di rak/wadah. Peminjam memindai dengan kamera HP → form ajuan alat itu. <a href="{{ route('admin.unit.label') }}" class="underline">Label per unit</a></p>
            </div>

            <form method="GET" class="ms-auto flex flex-wrap items-end gap-2">
                @foreach (request('barang', []) as $id)
                    <input type="hidden" name="barang[]" value="{{ $id }}">
                @endforeach
                @unless (request()->filled('barang'))
                    <x-select name="metode" class="text-sm" aria-label="Metode pencatatan">
                        <option value="jumlah" @selected($metode === 'jumlah')>Alat berdasarkan jumlah</option>
                        <option value="qr" @selected($metode === 'qr')>Alat per unit dengan QR</option>
                        <option value="semua" @selected($metode === 'semua')>Semua jenis alat</option>
                    </x-select>
                    <x-select name="kategori_id" class="text-sm" aria-label="Kategori">
                        <option value="">Semua kategori</option>
                        @foreach ($kategori as $k)
                            <option value="{{ $k->id }}" @selected(request('kategori_id') == $k->id)>{{ $k->nama }}</option>
                        @endforeach
                    </x-select>
                @endunless
                <x-select name="kolom" class="text-sm" aria-label="Label per baris">
                    @foreach ([3 => '3 per baris (besar)', 4 => '4 per baris', 5 => '5 per baris (kecil)'] as $n => $label)
                        <option value="{{ $n }}" @selected($kolom === $n)>{{ $label }}</option>
                    @endforeach
                </x-select>
                <x-secondary-button type="submit">Terapkan</x-secondary-button>
                <x-primary-button type="button" onclick="window.print()">Cetak ({{ $barang->count() }})</x-primary-button>
            </form>
        </div>
        @if ($barang->isEmpty())
            <p class="mx-auto max-w-5xl px-4 pb-4 text-sm text-red-600">Tidak ada jenis alat yang cocok dengan filter.</p>
        @endif
    </div>

    <main class="mx-auto max-w-5xl bg-white p-4 print:p-0">
        <div class="grid gap-2" style="grid-template-columns: repeat({{ $kolom }}, minmax(0, 1fr));">
            @foreach ($barang as $b)
                <div class="label flex flex-col items-center rounded border border-dashed border-gray-400 p-2 text-center">
                    <div class="text-[10px] font-bold uppercase tracking-wide text-marian-700">Scan untuk pinjam</div>
                    <div class="mt-1 w-full [&>svg]:h-auto [&>svg]:w-full">{!! $svg[$b->id] !!}</div>
                    <div class="mt-1 text-sm font-bold leading-tight">{{ $b->nama }}</div>
                    <div class="font-mono text-xs tracking-wide">{{ $b->kode }}</div>
                    <div class="text-[9px] leading-tight text-marian-500">{{ config('peminjaman.mitra') }}</div>
                </div>
            @endforeach
        </div>
    </main>
</body>
</html>
