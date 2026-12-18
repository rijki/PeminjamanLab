<x-app-layout>
    <div class="rounded-5xl bg-white p-6 shadow-lembut ring-1 ring-marian-100 sm:p-8">
        <h1 class="font-extrabold text-marian-900 [font-size:clamp(1.5rem,3vw,2.1rem)]">Sumber Foto</h1>
        <p class="mt-2 max-w-3xl text-sm text-marian-600">
            Foto ilustrasi alat di katalog berasal dari Wikimedia Commons dan dipakai sesuai lisensinya.
            Foto dijadikan persegi (latar ditambah) tanpa mengubah isinya. Ukuran berbeda dari alat yang sama memakai foto yang sama.
        </p>

        {{-- HP: kartu bertumpuk; ≥ md: tabel --}}
        <div class="mt-6 grid grid-cols-1 divide-y divide-marian-100 text-sm">
            <div class="hidden gap-4 pb-2 text-xs font-semibold uppercase tracking-wide text-marian-500 md:grid md:grid-cols-[1fr_1.4fr_1.2fr_8rem]">
                <span>Alat</span><span>Judul asli</span><span>Pembuat</span><span>Lisensi</span>
            </div>
            @foreach ($kredit as $slug => $k)
                <div class="grid grid-cols-1 gap-1 py-3 md:grid-cols-[1fr_1.4fr_1.2fr_8rem] md:gap-4">
                    <span class="font-semibold text-marian-900">{{ Str::title(str_replace('-', ' ', $slug)) }}</span>
                    <a href="{{ $k['sumber'] }}" target="_blank" rel="noopener" class="break-words text-marian-700 underline hover:text-marian-900">{{ $k['judul'] }}</a>
                    <span class="break-words text-marian-700">{{ $k['pembuat'] }}</span>
                    <span>
                        @if ($k['lisensi_url'])
                            <a href="{{ $k['lisensi_url'] }}" target="_blank" rel="noopener" class="text-marian-700 underline hover:text-marian-900">{{ $k['lisensi'] }}</a>
                        @else
                            <span class="text-marian-700">{{ $k['lisensi'] }}</span>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
