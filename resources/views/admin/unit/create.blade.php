@use('App\Enums\KondisiUnit')
<x-app-layout>
    <x-slot name="header"><span class="text-sm text-marian-500">Data Barang</span></x-slot>

    <x-admin.judul judul="Tambah Unit Barang"
                   :kembali="$barangDipilih ? route('admin.barang.show', $barangDipilih) : route('admin.unit.index')" />

    <div class="max-w-2xl rounded-3xl bg-white p-6 shadow-lembut ring-1 ring-marian-100"
         x-data="{ barang: '{{ old('barang_id', $barangDipilih) }}', kode: @js($kodeBerikutnya), mode: @js($barang->mapWithKeys(fn ($b) => [$b->id => $b->metode_pencatatan->value])), jumlah: {{ (int) old('jumlah', 1) }} }">
        <form method="POST" action="{{ route('admin.unit.store') }}" class="space-y-4">
            @csrf

            <div>
                <x-input-label for="barang_id" value="Jenis Barang *" />
                <x-select id="barang_id" name="barang_id" class="mt-1 block w-full" x-model="barang" required>
                    <option value="">— Pilih jenis barang —</option>
                    @foreach ($barang as $b)
                        <option value="{{ $b->id }}">{{ $b->nama }} ({{ $b->metode_pencatatan->label() }})</option>
                    @endforeach
                </x-select>
                <x-input-error :messages="$errors->get('barang_id')" class="mt-2" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="jumlah" value="Jumlah Unit *" />
                    <x-text-input id="jumlah" type="number" name="jumlah" min="1" x-bind:max="mode[barang] === 'jumlah' ? 1000 : 50" class="mt-1 block w-full" x-model.number="jumlah" required />
                    <p class="mt-1 text-xs text-marian-500" x-text="mode[barang] === 'jumlah' ? 'Maksimal 1.000 per sekali simpan.' : 'Maksimal 50 unit ber-QR per sekali simpan.'"></p>
                    <x-input-error :messages="$errors->get('jumlah')" class="mt-2" />
                </div>
                <div x-show="mode[barang] === 'qr'">
                    <x-input-label value="Kode Unit (otomatis)" />
                    <div class="mt-1 rounded-2xl border border-dashed border-marian-200 bg-marian-50 px-3 py-2 font-mono text-sm text-marian-700">
                        <span x-show="barang && kode[barang]" x-text="kode[barang] + (jumlah > 1 ? ' s/d …' : '')"></span>
                        <span x-show="!barang" class="text-marian-400">Pilih jenis barang</span>
                    </div>
                </div>
                <p x-show="barang && mode[barang] === 'jumlah'" class="self-end text-sm text-marian-600">
                    Stok dicatat berdasarkan jumlah dan tidak memakai kode QR per unit.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="kondisi" value="Kondisi *" />
                    <x-select id="kondisi" name="kondisi" class="mt-1 block w-full" required>
                        @foreach (KondisiUnit::cases() as $k)
                            <option value="{{ $k->value }}" @selected(old('kondisi', KondisiUnit::Baik->value) === $k->value)>{{ $k->label() }}</option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('kondisi')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="tanggal_perolehan" value="Tanggal Perolehan" />
                <x-text-input id="tanggal_perolehan" type="date" name="tanggal_perolehan" max="{{ now()->toDateString() }}" class="mt-1 block w-full sm:w-1/2" :value="old('tanggal_perolehan')" />
                <x-input-error :messages="$errors->get('tanggal_perolehan')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="keterangan_perolehan" value="Keterangan Penerimaan" />
                <x-text-input id="keterangan_perolehan" name="keterangan_perolehan" maxlength="150" class="mt-1 block w-full"
                              placeholder="Mis. Pengadaan BOPTN 2026 / hibah dari Dept. AGH" :value="old('keterangan_perolehan')" />
                <p class="mt-1 text-xs text-marian-500">Sumber atau catatan barang yang diterima; tampil di Riwayat Penerimaan jenis barang.</p>
                <x-input-error :messages="$errors->get('keterangan_perolehan')" class="mt-2" />
            </div>

            <div class="flex items-center gap-3">
                <x-primary-button>Simpan</x-primary-button>
                <a href="{{ $barangDipilih ? route('admin.barang.show', $barangDipilih) : route('admin.unit.index') }}" class="text-sm text-marian-600 hover:text-marian-900">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
