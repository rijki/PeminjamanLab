@use('App\Enums\KondisiUnit')
@php $p = $peminjaman; @endphp

<x-app-layout>
    <x-slot name="header"><span class="text-sm text-marian-500">Transaksi</span></x-slot>

    <x-admin.judul :judul="'Pengembalian '.$p->kode_peminjaman" :kembali="route('admin.peminjaman.show', $p)">
        @if ($p->detail->contains(fn ($detail) => $detail->barang->menggunakanQr()))
            <x-link-button variant="secondary" :href="route('admin.scan.index', ['mode' => 'kembali', 'peminjaman' => $p->id])">Pakai Scan QR</x-link-button>
        @endif
    </x-admin.judul>

    <div class="max-w-3xl rounded-3xl bg-white p-6 shadow-lembut ring-1 ring-marian-100">
        <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-3">
            <div><dt class="text-marian-500">Peminjam</dt><dd class="font-medium">{{ $p->peminjam->name }}</dd></div>
            <div><dt class="text-marian-500">Rencana kembali</dt><dd class="font-medium">{{ $p->tanggal_rencana_kembali->translatedFormat('d M Y') }}</dd></div>
            <div>
                <dt class="text-marian-500">Jika kembali hari ini</dt>
                <dd class="font-medium {{ $terlambatHariIni > 0 ? 'text-red-600' : 'text-marian-700' }}">
                    {{ $terlambatHariIni > 0 ? "Terlambat {$terlambatHariIni} hari" : 'Tepat waktu' }}
                </dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('admin.pengembalian.store', $p) }}" class="mt-6 space-y-5">
            @csrf

            <div>
                <x-input-label for="tanggal_kembali" value="Tanggal Kembali *" />
                <x-text-input id="tanggal_kembali" type="date" name="tanggal_kembali" class="mt-1 block w-full sm:w-1/2"
                              :value="old('tanggal_kembali', now()->toDateString())"
                              min="{{ $p->diserahkan_pada->toDateString() }}" max="{{ now()->toDateString() }}" required />
                <p class="mt-1 text-xs text-marian-500">Ubah hanya bila pencatatan dilakukan setelah barang sebenarnya kembali.</p>
                <x-input-error :messages="$errors->get('tanggal_kembali')" class="mt-2" />
            </div>

            <div>
                <x-input-label value="Barang yang dikembalikan (boleh sebagian)" />
                <div class="mt-2 divide-y rounded-2xl border">
                    @foreach ($p->detail as $detail)
                        @php
                            $barisBarang = $belumKembali->filter(fn ($row) => $row->unitBarang->barang_id === $detail->barang_id);
                            $barangId = $detail->barang_id;
                        @endphp
                        @if ($detail->barang->menggunakanQr())
                            @foreach ($barisBarang as $u)
                                @php $id = $u->unit_barang_id; @endphp
                                <div class="grid grid-cols-1 items-center gap-2 p-3 sm:grid-cols-12" x-data="{ pilih: {{ old("unit.$id.pilih", '1') ? 'true' : 'false' }} }">
                                    <label class="flex items-center gap-2 sm:col-span-4">
                                        <input type="hidden" name="unit[{{ $id }}][pilih]" value="0">
                                        <input type="checkbox" name="unit[{{ $id }}][pilih]" value="1" x-model="pilih" class="rounded border-marian-200 text-indigo-600">
                                        <span class="font-mono text-sm">{{ $u->unitBarang->kode_unit }}</span>
                                        <span class="text-xs text-marian-500">{{ $u->unitBarang->barang->nama }}</span>
                                    </label>
                                    <div class="sm:col-span-3">
                                        <x-select name="unit[{{ $id }}][kondisi]" class="block w-full text-sm" x-bind:disabled="!pilih" aria-label="Kondisi {{ $u->unitBarang->kode_unit }}">
                                            @foreach (KondisiUnit::cases() as $k)
                                                <option value="{{ $k->value }}" @selected(old("unit.$id.kondisi", KondisiUnit::Baik->value) === $k->value)>{{ $k->label() }}</option>
                                            @endforeach
                                        </x-select>
                                    </div>
                                    <div class="sm:col-span-5">
                                        <x-text-input name="unit[{{ $id }}][catatan]" class="block w-full text-sm" placeholder="Catatan (opsional)"
                                                      :value="old('unit.'.$id.'.catatan')" maxlength="255" x-bind:disabled="!pilih" />
                                    </div>
                                    <x-input-error :messages="$errors->get('unit.'.$id.'.kondisi')" class="sm:col-span-12" />
                                </div>
                            @endforeach
                        @else
                            <div class="grid grid-cols-1 items-center gap-2 p-3 sm:grid-cols-12">
                                <label for="jumlah-{{ $barangId }}" class="text-sm font-semibold sm:col-span-4">{{ $detail->barang->nama }} (tersisa {{ $barisBarang->count() }})</label>
                                <x-text-input id="jumlah-{{ $barangId }}" type="number" name="barang[{{ $barangId }}][jumlah]" min="0" max="{{ $barisBarang->count() }}"
                                              class="sm:col-span-2" :value="old('barang.'.$barangId.'.jumlah', $barisBarang->count())" />
                                <x-select name="barang[{{ $barangId }}][kondisi]" class="sm:col-span-2" aria-label="Kondisi {{ $detail->barang->nama }}">
                                    @foreach (KondisiUnit::cases() as $k)
                                        <option value="{{ $k->value }}" @selected(old('barang.'.$barangId.'.kondisi', KondisiUnit::Baik->value) === $k->value)>{{ $k->label() }}</option>
                                    @endforeach
                                </x-select>
                                <x-text-input name="barang[{{ $barangId }}][catatan]" class="sm:col-span-4" placeholder="Catatan (opsional)"
                                              :value="old('barang.'.$barangId.'.catatan')" maxlength="255" />
                                <x-input-error :messages="$errors->get('barang.'.$barangId.'.jumlah')" class="sm:col-span-12" />
                            </div>
                        @endif
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-marian-500">Rusak → unit masuk perbaikan. Hilang → unit ditandai hilang. Keduanya tidak bisa dipinjam lagi.</p>
            </div>

            <div class="flex items-center gap-3">
                <x-primary-button>Simpan Pengembalian</x-primary-button>
                <a href="{{ route('admin.peminjaman.show', $p) }}" class="text-sm text-marian-600 hover:text-marian-900">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
