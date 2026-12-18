@php
    // Baris awal: dari input lama (setelah gagal validasi) atau barang yang dipilih di katalog
    $barisAwal = old('items') ?: [['barang_id' => $barangDipilih ? (string) $barangDipilih : '', 'jumlah' => 1]];
    $namaBarang = $barang->pluck('nama', 'id');
@endphp

<x-app-layout>
    {{-- Banner judul --}}
    <section class="relative overflow-hidden rounded-5xl bg-gradient-to-br from-marian-950 via-marian-800 to-marian-500 px-6 py-8 text-white sm:px-10">
        <div aria-hidden="true" class="absolute -right-16 -top-20 h-64 w-64 rounded-full bg-white/10"></div>
        <div class="relative flex flex-wrap items-center justify-between gap-6">
            <div class="max-w-2xl">
                <span class="rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider ring-1 ring-white/25">Tanpa login</span>
                <h1 class="mt-3 font-extrabold [font-size:clamp(1.6rem,3.4vw,2.5rem)]">Ajukan Peminjaman Alat</h1>
                <p class="mt-2 text-sm text-marian-100">Isi identitas, pilih alat dan tanggal. Kode peminjaman beserta QR pengambilan akan tampil setelah dikirim dan dikirim juga ke email Anda.</p>
            </div>
            <x-ikon-alat nama="labu" class="hidden h-24 w-24 text-white/30 sm:block" />
        </div>
    </section>

    {{-- Info surat peminjaman + estimasi peninjauan --}}
    <div class="mt-6 grid grid-cols-1 gap-4 lg:[grid-template-columns:minmax(0,1fr)_20rem]">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-3xl bg-marian-50 p-5 ring-1 ring-marian-200">
            <div class="flex min-w-0 items-start gap-3">
                <svg class="h-6 w-6 shrink-0 text-marian-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" /><path d="M14 3v5h5M9 13h6M9 17h6M9 9h1" /></svg>
                <div>
                    <p class="font-bold text-marian-900">
                        @if ($suratWajibHari > 0)
                            Surat peminjaman wajib untuk peminjaman lebih dari {{ $suratWajibHari }} hari.
                        @else
                            Surat peminjaman bersifat opsional.
                        @endif
                    </p>
                    <p class="mt-1 text-sm text-marian-700">@if ($suratWajibHari > 0)Peminjaman {{ $suratWajibHari }} hari atau kurang boleh tanpa surat. @endif Gunakan satu surat yang mencantumkan seluruh alat yang dipinjam dan tanggal peminjaman.</p>
                </div>
            </div>
            <a href="{{ route('peminjam.ajuan.template') }}" class="inline-flex items-center gap-2 rounded-2xl bg-white px-4 py-2.5 text-sm font-bold text-marian-900 shadow-sm ring-1 ring-marian-200 transition hover:bg-marian-100">
                Buka Template Surat
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5" /></svg>
            </a>
        </div>
        <div class="flex items-center gap-3 rounded-3xl bg-marian-50 p-5 ring-1 ring-marian-200">
            <svg class="h-6 w-6 shrink-0 text-marian-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
            <p class="font-bold text-marian-900">Estimasi peninjauan maksimal {{ $estimasiHari }} hari kerja.</p>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 items-start gap-6 lg:[grid-template-columns:minmax(0,1fr)_20rem]"
         x-data="formAjuan(@js($barisAwal), @js(old('tanggal_pinjam', $tanggalAwal)), @js(old('tanggal_rencana_kembali', $tanggalKembaliAwal)), @js($namaBarang), @js($barang->where('hanya_di_lab', true)->pluck('id')->values()), @js(old('kategori_pemakaian', \App\Enums\KategoriPemakaian::Laboratorium->value)), {{ $suratWajibHari }})"
         x-init="cekStok()">

        <form method="POST" action="{{ route('peminjam.ajuan.store') }}" enctype="multipart/form-data" 
              x-data="{ mengirim: false }" @submit="mengirim = true" class="space-y-6 rounded-5xl bg-white p-5 shadow-lembut ring-1 ring-marian-100 sm:p-8">
            @csrf
            <input type="hidden" name="token_ajuan" value="{{ $tokenAjuan }}">
            {{-- 1. Identitas (tanpa login). NIM dipakai untuk mencocokkan riwayat peminjaman. --}}
            <fieldset>
                <legend class="flex items-center gap-3 text-base font-extrabold text-marian-900">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-marian-800 text-sm text-white">1</span> Identitas Peminjam
                </legend>
                <div class="mt-4 grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(min(100%,15rem),1fr))]">
                    <div>
                        <x-input-label for="name" value="Nama Lengkap *" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name')" required maxlength="255" autocomplete="name" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="nomor_identitas" value="Nomor Identitas (NIM/NIP) *" />
                        <x-text-input id="nomor_identitas" name="nomor_identitas" class="mt-1 block w-full" :value="old('nomor_identitas')" required maxlength="50" placeholder="J0301…" />
                        <x-input-error :messages="$errors->get('nomor_identitas')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="email" value="Email *" />
                        <x-text-input id="email" type="email" name="email" class="mt-1 block w-full" :value="old('email')" required maxlength="255" autocomplete="email" />
                        <p class="mt-1 text-xs text-marian-500">Kode peminjaman dan kabar persetujuan dikirim ke email ini.</p>
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="no_hp" value="No. HP / WhatsApp *" />
                        <x-text-input id="no_hp" name="no_hp" class="mt-1 block w-full" :value="old('no_hp')" required maxlength="20" placeholder="08xxxxxxxxxx" autocomplete="tel" />
                        <x-input-error :messages="$errors->get('no_hp')" class="mt-2" />
                    </div>
                    <div class="col-span-full" x-data="{ unit: @js(old('unit', '')) }">
                        <x-input-label for="unit" value="Program Studi / Unit" />
                        <select id="unit" name="unit" x-model="unit" class="mt-1 block w-full rounded-xl border-marian-200 bg-white text-marian-950 shadow-sm focus:border-marian-500 focus:ring-marian-500">
                            <option value="">— Pilih Program Studi / Unit —</option>
                            @foreach ($programStudi as $nama => $singkatan)
                                <option value="{{ $nama }}" @selected(old('unit') === $nama)>{{ $nama }} ({{ $singkatan }})</option>
                            @endforeach
                            <option value="{{ \App\Http\Requests\Peminjam\AjuanRequest::LAINNYA }}" @selected(old('unit') === \App\Http\Requests\Peminjam\AjuanRequest::LAINNYA)>Lainnya (di luar 17 program studi)</option>
                        </select>
                        <x-input-error :messages="$errors->get('unit')" class="mt-2" />
                        {{-- Muncul bila memilih "Lainnya" --}}
                        <div x-show="unit === @js(\App\Http\Requests\Peminjam\AjuanRequest::LAINNYA)" x-cloak class="mt-3">
                            <x-input-label for="unit_lainnya" value="Nama Program Studi / Instansi *" />
                            <x-text-input id="unit_lainnya" name="unit_lainnya" class="mt-1 block w-full" :value="old('unit_lainnya')" maxlength="100"
                                          placeholder="Mis. Departemen Agronomi dan Hortikultura / instansi luar" x-bind:required="unit === 'Lainnya'" />
                            <x-input-error :messages="$errors->get('unit_lainnya')" class="mt-2" />
                        </div>
                    </div>
                </div>
                {{-- Jebakan bot: tidak terlihat oleh manusia, harus dibiarkan kosong --}}
                <div class="hidden" aria-hidden="true">
                    <label for="website">Website</label>
                    <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
                </div>
            </fieldset>

            {{-- 2. Alat (urutan: alat → kategori → tanggal & jam) --}}
            <fieldset class="border-t border-marian-100 pt-6">
                <legend class="flex items-center gap-3 text-base font-extrabold text-marian-900">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-marian-800 text-sm text-white">2</span> Alat yang Dipinjam *
                </legend>
                <p class="mt-2 text-xs text-marian-500">Tidak ada batas jumlah per ajuan; jumlah yang dapat diminta mengikuti stok tersedia pada tanggal yang dipilih di langkah 4. Alat bertanda "hanya di lab" tidak boleh dibawa pulang.</p>

                <div class="mt-3 space-y-3">
                    <template x-for="(baris, i) in items" :key="i">
                        <div class="rounded-3xl bg-marian-50 p-3 ring-1 ring-marian-100">
                            <div class="flex flex-wrap items-center gap-2">
                                <select :name="`items[${i}][barang_id]`" x-model="baris.barang_id" @change="cekStok()" aria-label="Pilih alat"
                                        class="min-w-[12rem] flex-1 rounded-xl border-marian-200 bg-white text-marian-950 shadow-sm focus:border-marian-500 focus:ring-marian-500">
                                    <option value="">— Pilih alat —</option>
                                    @foreach ($barang as $b)
                                        <option value="{{ $b->id }}">{{ $b->nama }}{{ $b->hanya_di_lab ? ' — hanya di lab' : '' }}</option>
                                    @endforeach
                                </select>
                                {{-- Jumlah dengan tombol - / + --}}
                                <div class="flex items-center rounded-full bg-white ring-1 ring-marian-200">
                                    <button type="button" @click="baris.jumlah = Math.max(1, (parseInt(baris.jumlah) || 1) - 1)" class="h-10 w-10 rounded-full text-lg font-bold text-marian-700 hover:bg-marian-50" aria-label="Kurangi">−</button>
                                    <input type="number" min="1" :name="`items[${i}][jumlah]`" x-model.number="baris.jumlah" aria-label="Jumlah"
                                           class="w-12 border-0 bg-transparent p-0 text-center font-bold text-marian-900 focus:ring-0">
                                    <button type="button" @click="baris.jumlah = (parseInt(baris.jumlah) || 0) + 1" class="h-10 w-10 rounded-full text-lg font-bold text-marian-700 hover:bg-marian-50" aria-label="Tambah">+</button>
                                </div>
                                <button type="button" @click="hapus(i)" x-show="items.length > 1"
                                        class="rounded-full px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                            </div>
                            <div class="mt-2 px-1 text-xs" x-show="baris.barang_id && stok[baris.barang_id] !== undefined">
                                <span class="font-semibold" :class="stok[baris.barang_id]?.sisa >= baris.jumlah ? 'text-marian-700' : 'text-red-600'"
                                      x-text="'Sisa ' + stok[baris.barang_id]?.sisa + ' unit pada tanggal tersebut'"></span>
                                {{-- Antrean: ajuan orang lain yang belum diverifikasi admin --}}
                                <span class="mt-0.5 block font-semibold text-magenta" x-show="stok[baris.barang_id]?.diajukan > 0"
                                      x-text="stok[baris.barang_id]?.diajukan + ' unit sedang diajukan orang lain pada tanggal yang sama' + (stok[baris.barang_id]?.sisa < parseInt(baris.jumlah || 0) + stok[baris.barang_id]?.diajukan ? ' — ajuan yang disetujui lebih dulu akan mendapatkan alat. Pertimbangkan tanggal lain.' : '.')"></span>
                            </div>
                        </div>
                    </template>
                </div>

                @foreach ($errors->get('items*') as $pesan)
                    <x-input-error :messages="$pesan" class="mt-2" />
                @endforeach

                <button type="button" @click="tambah()" class="mt-3 inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm font-bold text-marian-700 ring-1 ring-marian-200 hover:bg-marian-50">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>
                    Tambah alat
                </button>
            </fieldset>

            {{-- 3. Kategori peminjaman --}}
            <fieldset class="border-t border-marian-100 pt-6">
                <legend class="flex items-center gap-3 text-base font-extrabold text-marian-900">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-marian-800 text-sm text-white">3</span> Kategori Peminjaman *
                </legend>
                <div class="mt-4 grid gap-3 [grid-template-columns:repeat(auto-fit,minmax(min(100%,14rem),1fr))]">
                    @foreach (\App\Enums\KategoriPemakaian::cases() as $kp)
                        <label class="flex cursor-pointer items-start gap-3 rounded-3xl p-4 ring-1 ring-marian-200 transition hover:bg-marian-50"
                               :class="kategori === @js($kp->value) && '!ring-2 !ring-marian-700 bg-marian-50'">
                            <input type="radio" name="kategori_pemakaian" value="{{ $kp->value }}" x-model="kategori" required
                                   class="mt-0.5 border-marian-300 text-marian-800 focus:ring-marian-500">
                            <span>
                                <span class="block font-bold text-marian-900">{{ $kp->labelSingkat() }}</span>
                                <span class="block text-xs text-marian-600">{{ $kp === \App\Enums\KategoriPemakaian::Laboratorium ? 'Alat dipakai di dalam ruangan laboratorium.' : 'Alat dibawa keluar laboratorium dan dikembalikan sesuai jadwal.' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-2 text-sm font-semibold text-red-600" x-show="kategori === 'dibawa_pulang' && alatKhususLab().length" x-cloak
                   x-text="alatKhususLab().join(', ') + ' hanya boleh dipakai di laboratorium. Pilih kategori Laboratorium atau hapus alat tersebut.'"></p>
                <x-input-error :messages="$errors->get('kategori_pemakaian')" class="mt-2" />
            </fieldset>

            {{-- 4. Tanggal & jam --}}
            <fieldset class="border-t border-marian-100 pt-6">
                <legend class="flex items-center gap-3 text-base font-extrabold text-marian-900">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-marian-800 text-sm text-white">4</span> Tanggal &amp; Jam Peminjaman
                </legend>
                <div class="mt-4 grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(min(100%,11rem),1fr))]">
                    <div>
                        <x-input-label for="tanggal_pinjam" value="Tanggal Pinjam *" />
                        <x-text-input id="tanggal_pinjam" type="date" name="tanggal_pinjam" class="mt-1 block w-full"
                                      min="{{ now()->toDateString() }}" x-model="mulai" x-on:change="cekStok()" required />
                        <x-input-error :messages="$errors->get('tanggal_pinjam')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="jam_pinjam" value="Jam Pinjam *" />
                        <x-text-input id="jam_pinjam" type="time" name="jam_pinjam" class="mt-1 block w-full" :value="old('jam_pinjam', '08:00')" required />
                        <x-input-error :messages="$errors->get('jam_pinjam')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="tanggal_rencana_kembali" value="Tanggal Rencana Kembali *" />
                        <x-text-input id="tanggal_rencana_kembali" type="date" name="tanggal_rencana_kembali" class="mt-1 block w-full"
                                      x-bind:min="mulai" x-model="selesai" x-on:change="cekStok()" required />
                        <x-input-error :messages="$errors->get('tanggal_rencana_kembali')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="jam_rencana_kembali" value="Jam Rencana Kembali *" />
                        <x-text-input id="jam_rencana_kembali" type="time" name="jam_rencana_kembali" class="mt-1 block w-full" :value="old('jam_rencana_kembali', '16:00')" required />
                        <x-input-error :messages="$errors->get('jam_rencana_kembali')" class="mt-2" />
                    </div>
                </div>
                <p class="mt-2 text-xs text-marian-500">Lama pinjam maksimal {{ $maksHari }} hari.
                    <span x-show="lama() !== null" class="font-semibold" :class="lama() > {{ $maksHari }} ? 'text-red-600' : 'text-marian-800'" x-text="'Lama: ' + lama() + ' hari'"></span>
                </p>
            </fieldset>

            {{-- 5. Tujuan --}}
            <fieldset class="border-t border-marian-100 pt-6">
                <legend class="flex items-center gap-3 text-base font-extrabold text-marian-900">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-marian-800 text-sm text-white">5</span> Tujuan Peminjaman *
                </legend>
                <textarea id="tujuan" name="tujuan" rows="3" minlength="5" maxlength="500" required aria-label="Tujuan peminjaman"
                          class="mt-4 block w-full rounded-2xl border-marian-200 text-marian-950 shadow-sm placeholder:text-marian-300 focus:border-marian-500 focus:ring-marian-500"
                          placeholder="Mis. Inisiasi eksplan anggrek untuk praktikum Kultur Jaringan Tanaman">{{ old('tujuan') }}</textarea>
                <x-input-error :messages="$errors->get('tujuan')" class="mt-2" />
            </fieldset>

            {{-- 6. Syarat peminjaman (teks diatur admin) + persetujuan wajib --}}
            <fieldset class="border-t border-marian-100 pt-6">
                <legend class="flex items-center gap-3 text-base font-extrabold text-marian-900">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-marian-800 text-sm text-white">6</span> Syarat Peminjaman *
                </legend>
                {{-- Dilipat: tampil 3 baris dulu, dibuka dengan tombol supaya form tidak terasa panjang --}}
                <div x-data="{ buka: false }" class="mt-4 rounded-2xl bg-marian-50 p-4 ring-1 ring-marian-100">
                    <div class="whitespace-pre-line text-sm leading-relaxed text-marian-800" :class="buka || 'line-clamp-3'">{{ $syarat }}</div>
                    <button type="button" @click="buka = ! buka" :aria-expanded="buka"
                            class="mt-2 text-sm font-bold text-marian-800 hover:underline"
                            x-text="buka ? 'Tutup' : 'Baca selengkapnya'">Baca selengkapnya</button>
                </div>
                <label class="mt-3 flex items-start gap-3 text-sm font-semibold text-marian-900">
                    <input type="checkbox" name="setuju_syarat" value="1" required @checked(old('setuju_syarat'))
                           class="mt-0.5 h-5 w-5 shrink-0 rounded border-marian-300 text-marian-800 focus:ring-marian-500">
                    Saya menyetujui syarat peminjaman dan bertanggung jawab atas barang yang dipinjam
                </label>
                <x-input-error :messages="$errors->get('setuju_syarat')" class="mt-2" />
            </fieldset>

            {{-- 7. Upload surat peminjaman (opsional; wajib bila lama pinjam > pengaturan) --}}
            <fieldset class="border-t border-marian-100 pt-6" x-data="{ namaFile: '' }">
                <legend class="flex items-center gap-3 text-base font-extrabold text-marian-900">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-marian-800 text-sm text-white">7</span> Surat Peminjaman <span x-show="suratWajib()" x-cloak>*</span>
                    <span x-show="!suratWajib()" class="text-sm font-semibold text-marian-500">(opsional)</span>
                </legend>
                <p class="mt-2 text-xs" :class="suratWajib() ? 'font-semibold text-red-600' : 'text-marian-500'">
                    @if ($suratWajibHari > 0)
                        <span x-text="suratWajib() ? 'Wajib: lama pinjam Anda lebih dari {{ $suratWajibHari }} hari.' : 'Tidak wajib untuk peminjaman {{ $suratWajibHari }} hari atau kurang.'"></span>
                    @else
                        Tidak wajib.
                    @endif
                </p>
                <label for="surat_peminjaman"
                       class="mt-4 flex cursor-pointer items-center gap-4 rounded-3xl border-2 border-dashed border-marian-200 bg-marian-50/60 p-5 transition hover:border-marian-400 hover:bg-marian-50"
                       :class="namaFile && '!border-marian-500 !bg-marian-50'">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white text-marian-700 shadow-sm">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 18a4 4 0 0 1-.5-8A6 6 0 0 1 18 9a4 4 0 0 1 0 9" /><path d="M12 12v8M9 15l3-3 3 3" /></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate font-bold text-marian-900" x-text="namaFile || 'Pilih file surat'">Pilih file surat</span>
                        <span class="block text-sm text-marian-600" x-text="namaFile ? 'Klik untuk mengganti file' : 'PDF, DOC, atau DOCX · maksimal 4 MB'">PDF, DOC, atau DOCX · maksimal 4 MB</span>
                    </span>
                </label>
                <input id="surat_peminjaman" type="file" name="surat_peminjaman" accept=".pdf,.doc,.docx" x-bind:required="suratWajib()" class="sr-only"
                       @change="namaFile = $event.target.files[0]?.name || ''">
                <x-input-error :messages="$errors->get('surat_peminjaman')" class="mt-2" />
                <p class="mt-2 text-xs text-marian-500">Belum punya surat? <a href="{{ route('peminjam.ajuan.template') }}" class="font-semibold text-marian-800 underline">Unduh template surat</a>, isi, tanda tangani, lalu unggah di sini.</p>
            </fieldset>

            <div class="flex flex-wrap items-center gap-3 border-t border-marian-100 pt-6">
                <x-primary-button class="px-7 py-3" x-bind:disabled="mengirim">
                    <span x-show="!mengirim">Kirim Ajuan</span>
                    <span x-show="mengirim" x-cloak>Mengirim...</span>
                    <svg x-show="!mengirim" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                </x-primary-button>
                <a href="{{ route('peminjam.katalog.index') }}" class="text-sm font-semibold text-marian-600 hover:text-marian-900">Batal</a>
            </div>
        </form>

        {{-- Ringkasan (menempel saat digulir di layar lebar) --}}
        <aside class="lg:sticky lg:top-28">
            <div class="rounded-5xl bg-gradient-to-br from-marian-900 to-marian-600 p-6 text-white shadow-lembut">
                <h2 class="text-sm font-bold uppercase tracking-wider text-marian-100">Ringkasan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-marian-200">Kategori</dt><dd class="font-bold" x-text="kategori === 'dibawa_pulang' ? 'Dibawa Pulang' : 'Laboratorium'"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-marian-200">Lama pinjam</dt><dd class="font-bold" x-text="lama() !== null ? lama() + ' hari' : '—'"></dd></div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-marian-200">Total unit</dt>
                        <dd class="font-bold" x-text="total() + ' unit'"></dd>
                    </div>
                </dl>
                <ul class="mt-4 space-y-1.5 border-t border-white/15 pt-4 text-sm">
                    <template x-for="b in items.filter(b => b.barang_id)" :key="b.barang_id">
                        <li class="flex justify-between gap-3"><span class="truncate" x-text="nama[b.barang_id]"></span><span class="font-bold" x-text="'×' + b.jumlah"></span></li>
                    </template>
                    <li x-show="!items.some(b => b.barang_id)" class="text-marian-200">Belum ada alat dipilih.</li>
                </ul>
                {{-- Info pengambilan digabung ke kartu ringkasan (satu kartu saja) --}}
                <div class="mt-4 border-t border-white/15 pt-4 text-sm font-bold text-marian-100">Saat mengambil alat</div>
                <ul class="mt-2 list-inside list-disc space-y-1 text-xs text-marian-100">
                    <li>Tunjukkan QR kode peminjaman (layar atau email).</li>
                    <li>Bawa kartu identitas asli (KTM/KTP).</li>
                    <li x-text="kategori === 'dibawa_pulang' ? 'Alat dibawa pulang dan dikembalikan sesuai jadwal.' : 'Alat dipakai di dalam laboratorium.'"></li>
                </ul>
            </div>
        </aside>
    </div>

    <script>
        // Komponen Alpine untuk baris alat dinamis + cek sisa unit ke server
        function formAjuan(items, mulai, selesai, nama, khususLab, kategori, suratWajibHari) {
            return {
                items, mulai, selesai, nama, khususLab, kategori, suratWajibHari, stok: {},
                // Nama alat terpilih yang hanya boleh dipakai di lab
                alatKhususLab() { return this.items.filter(b => this.khususLab.includes(b.barang_id)).map(b => this.nama[b.barang_id]); },
                // Surat wajib bila lama pinjam melebihi pengaturan (0 = tidak pernah wajib)
                suratWajib() { return this.suratWajibHari > 0 && this.lama() !== null && this.lama() > this.suratWajibHari; },
                tambah() { this.items.push({ barang_id: '', jumlah: 1 }); },
                hapus(i) { this.items.splice(i, 1); this.cekStok(); },
                total() { return this.items.reduce((t, b) => t + (parseInt(b.jumlah) || 0), 0); },
                lama() {
                    if (!this.mulai || !this.selesai) return null;
                    const hari = (new Date(this.selesai) - new Date(this.mulai)) / 86400000;
                    return hari >= 0 ? hari : null;
                },
                async cekStok() {
                    const ids = this.items.map(b => b.barang_id).filter(Boolean);
                    if (!ids.length || !this.mulai || !this.selesai || this.selesai < this.mulai) { this.stok = {}; return; }
                    const params = new URLSearchParams({ mulai: this.mulai, selesai: this.selesai });
                    ids.forEach(id => params.append('barang[]', id));
                    try {
                        const res = await fetch(`{{ route('peminjam.ketersediaan') }}?${params}`, { headers: { Accept: 'application/json' } });
                        if (res.ok) this.stok = await res.json();
                    } catch (e) { /* abaikan; server tetap memvalidasi saat kirim */ }
                },
            };
        }
    </script>
</x-app-layout>
