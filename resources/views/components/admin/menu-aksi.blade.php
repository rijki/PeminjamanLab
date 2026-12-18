@props(['label' => 'Kelola'])

{{--
    Menu aksi dropdown per baris (Lihat, Ubah, Hapus, ...). Isi slot dengan <x-admin.menu-aksi-item>.
    Panel memakai position: fixed supaya tidak terpotong tabel yang bisa digulir (overflow-x-auto).
--}}
<div x-data="{ buka: false, letakkan() { const r = $refs.tombol.getBoundingClientRect(); const m = $refs.menu; const bawah = window.innerHeight - r.bottom < m.offsetHeight + 8; m.style.top = (bawah ? r.top - m.offsetHeight - 4 : r.bottom + 4) + 'px'; m.style.left = Math.max(8, r.right - m.offsetWidth) + 'px'; } }"
     class="inline-block text-left" @click.outside="buka = false" @keydown.escape.window="buka = false" @scroll.window="buka = false" @resize.window="buka = false">
    <button type="button" x-ref="tombol" @click="buka = ! buka; if (buka) $nextTick(() => letakkan())" :aria-expanded="buka" aria-haspopup="menu"
            class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm font-semibold text-marian-800 ring-1 ring-marian-200 hover:bg-marian-50">
        {{ $label }}
        <svg class="h-4 w-4 transition" :class="buka && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6" /></svg>
    </button>
    <div x-ref="menu" x-show="buka" x-cloak role="menu"
         class="fixed z-50 w-52 rounded-2xl bg-white p-1.5 text-left shadow-lembut ring-1 ring-marian-100">
        {{ $slot }}
    </div>
</div>
