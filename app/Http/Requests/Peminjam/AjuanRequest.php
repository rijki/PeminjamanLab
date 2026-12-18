<?php

namespace App\Http\Requests\Peminjam;

use App\Enums\KategoriPemakaian;
use App\Models\Barang;
use App\Models\Pengaturan;
use App\Services\IdentitasPeminjamService;
use App\Services\KeterlambatanService;
use App\Services\KetersediaanService;
use App\Services\PeminjamanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Form ajuan publik: peminjam tidak login, identitas diisi di form. */
class AjuanRequest extends FormRequest
{
    public const PROGRAM_STUDI = [
        'Komunikasi Digital dan Media' => 'KMN',
        'Ekowisata' => 'EKW',
        'Teknologi Rekayasa Perangkat Lunak' => 'TPL',
        'Teknologi Rekayasa Komputer' => 'TEK',
        'Supervisor Jaminan Mutu Pangan' => 'JMP',
        'Manajemen Industri Jasa Makanan dan Gizi' => 'GZI',
        'Pemuliaan Tanaman dan Teknologi Benih' => 'PTB',
        'Teknologi dan Manajemen Pembenihan Ikan' => 'IKN',
        'Teknologi dan Manajemen Ternak' => 'TNK',
        'Manajemen Agribisnis' => 'MAB',
        'Manajemen Industri' => 'MNI',
        'Analisis Kimia' => 'AKM',
        'Teknik dan Manajemen Lingkungan' => 'LNK',
        'Akuntansi' => 'AKN',
        'Paramedik Veteriner' => 'PVT',
        'Teknologi dan Manajemen Produksi Perkebunan' => 'TMP',
        'Teknologi Produksi dan Pengembangan Masyarakat Pertanian' => 'PPP',
    ];

    /** Pilihan untuk peminjam di luar 17 program studi; nama prodi/instansi diisi di unit_lainnya. */
    public const LAINNYA = 'Lainnya';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Buang baris barang yang kosong (baris tambahan yang tidak diisi)
        $items = collect($this->input('items', []))
            ->filter(fn ($i) => is_array($i) && filled($i['barang_id'] ?? null))
            ->values()
            ->all();

        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            // Identitas peminjam
            'name' => ['required', 'string', 'max:255'],
            'nomor_identitas' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'unit' => ['nullable', 'string', Rule::in([...array_keys(self::PROGRAM_STUDI), self::LAINNYA])],
            'unit_lainnya' => ['nullable', 'required_if:unit,'.self::LAINNYA, 'string', 'max:100'],
            'no_hp' => ['required', 'regex:/^[0-9+\-\s]{8,20}$/'],
            // Jebakan bot: kolom tersembunyi ini harus kosong
            'website' => ['prohibited'],

            // Ajuan
            'tujuan' => ['required', 'string', 'min:5', 'max:500'],
            'token_ajuan' => ['required', 'ulid'],
            // Wajib menyetujui syarat peminjaman (teks syarat diatur admin)
            'setuju_syarat' => ['accepted'],
            'kategori_pemakaian' => ['required', Rule::enum(KategoriPemakaian::class)],
            // Surat opsional: PDF/DOC/DOCX maks 4 MB; wajib bila lama pinjam > pengaturan (dicek di after())
            'surat_peminjaman' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:4096'],
            'tanggal_pinjam' => ['required', 'date', 'after_or_equal:today'],
            'jam_pinjam' => ['required', 'date_format:H:i'],
            'tanggal_rencana_kembali' => ['required', 'date', 'after_or_equal:tanggal_pinjam'],
            'jam_rencana_kembali' => ['required', 'date_format:H:i'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['required', 'ulid', 'distinct', 'exists:barang,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Aturan bisnis hanya dicek bila format dasarnya sudah benar
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $identitas = app(IdentitasPeminjamService::class);
                foreach ($identitas->periksa($this->only(['name', 'nomor_identitas', 'email', 'unit', 'no_hp'])) as $field => $pesan) {
                    $validator->errors()->add($field, $pesan);
                }
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // Peminjam (berdasarkan NIM) yang masih punya pinjaman terlambat tidak boleh mengajukan
                $peminjam = $identitas->cari($this->input('nomor_identitas'));
                if ($peminjam && app(PeminjamanService::class)->punyaPinjamanTerlambat($peminjam)) {
                    $validator->errors()->add('nomor_identitas', 'Anda masih memiliki pinjaman yang terlambat. Kembalikan dulu sebelum mengajukan lagi.');

                    return;
                }
                // Masa penangguhan setelah mengembalikan terlambat
                if ($peminjam && $pesan = app(KeterlambatanService::class)->pesanPenangguhan($peminjam)) {
                    $validator->errors()->add('nomor_identitas', $pesan);

                    return;
                }

                $mulai = Carbon::parse($this->input('tanggal_pinjam'));
                $selesai = Carbon::parse($this->input('tanggal_rencana_kembali'));

                // Lama pinjam = selisih tanggal (tgl 1 → tgl 8 = 7 hari)
                $maksHari = Pengaturan::angka(Pengaturan::LAMA_PINJAM_MAKS);
                if ($mulai->diffInDays($selesai) > $maksHari) {
                    $validator->errors()->add('tanggal_rencana_kembali', "Lama pinjam maksimal {$maksHari} hari.");
                }

                // Di hari yang sama, jam kembali harus setelah jam pinjam
                if ($mulai->isSameDay($selesai) && $this->input('jam_rencana_kembali') <= $this->input('jam_pinjam')) {
                    $validator->errors()->add('jam_rencana_kembali', 'Jam rencana kembali harus setelah jam pinjam.');
                }

                // Surat wajib hanya untuk peminjaman yang lebih lama dari batas di pengaturan (0 = tidak pernah wajib)
                $batasSurat = Pengaturan::angka(Pengaturan::SURAT_WAJIB_LEBIH_DARI_HARI);
                if ($batasSurat > 0 && $mulai->diffInDays($selesai) > $batasSurat && ! $this->hasFile('surat_peminjaman')) {
                    $validator->errors()->add('surat_peminjaman', "Surat peminjaman wajib diunggah untuk peminjaman lebih dari {$batasSurat} hari.");
                }

                // Alat khusus laboratorium tidak boleh dibawa pulang
                if ($this->input('kategori_pemakaian') === KategoriPemakaian::DibawaPulang->value) {
                    $khususLab = Barang::whereIn('id', collect($this->input('items'))->pluck('barang_id'))
                        ->where('hanya_di_lab', true)->orderBy('nama')->pluck('nama');
                    if ($khususLab->isNotEmpty()) {
                        $validator->errors()->add('kategori_pemakaian', $khususLab->join(', ', ' dan ').' hanya boleh dipakai di laboratorium. Pilih kategori Laboratorium atau hapus alat tersebut.');
                    }
                }

                // Peringatan awal ketersediaan; dicek ulang saat admin menyetujui
                $permintaan = collect($this->input('items'))->pluck('jumlah', 'barang_id')->map(fn ($j) => (int) $j)->all();
                $kurang = app(KetersediaanService::class)->kekurangan($permintaan, $mulai, $selesai);
                if ($kurang !== []) {
                    $nama = Barang::whereIn('id', array_keys($kurang))->pluck('nama', 'id');
                    foreach ($this->input('items') as $i => $item) {
                        if (array_key_exists($item['barang_id'], $kurang)) {
                            $sisa = $kurang[$item['barang_id']];
                            $validator->errors()->add("items.$i.jumlah", "{$nama[$item['barang_id']]} hanya tersisa {$sisa} unit pada tanggal tersebut.");
                        }
                    }
                }
            },
        ];
    }

    /** Data identitas peminjam. */
    public function identitas(): array
    {
        $data = $this->safe()->only(['name', 'nomor_identitas', 'email', 'unit', 'no_hp']);
        // "Lainnya" diganti nama prodi/instansi yang diketik peminjam
        if (($data['unit'] ?? null) === self::LAINNYA) {
            $data['unit'] = trim((string) $this->validated('unit_lainnya'));
        }

        return $data;
    }

    /** Data ajuan (tanpa identitas). */
    public function ajuan(): array
    {
        return $this->safe()->only(['tujuan', 'kategori_pemakaian', 'tanggal_pinjam', 'jam_pinjam', 'tanggal_rencana_kembali', 'jam_rencana_kembali', 'items']);
    }

    public function tokenAjuan(): string
    {
        return $this->validated('token_ajuan');
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'nomor_identitas' => 'nomor identitas (NIM/NIP)',
            'no_hp' => 'no. HP',
            'unit' => 'unit/prodi',
            'unit_lainnya' => 'nama program studi/instansi',
            'kategori_pemakaian' => 'kategori peminjaman',
            'jam_pinjam' => 'jam pinjam',
            'jam_rencana_kembali' => 'jam rencana kembali',
            'tujuan' => 'tujuan peminjaman',
            'surat_peminjaman' => 'surat peminjaman',
            'tanggal_pinjam' => 'tanggal pinjam',
            'tanggal_rencana_kembali' => 'tanggal rencana kembali',
            'items' => 'daftar barang',
            'items.*.barang_id' => 'barang',
            'items.*.jumlah' => 'jumlah',
        ];
    }

    public function messages(): array
    {
        return [
            'nomor_identitas.regex' => 'Nomor identitas hanya boleh berisi huruf, angka, titik, atau tanda hubung.',
            'no_hp.regex' => 'No. HP hanya boleh berisi angka, spasi, + atau - (8–20 karakter).',
            'website.prohibited' => 'Ajuan tidak dapat diproses.',
            'setuju_syarat.accepted' => 'Centang persetujuan syarat peminjaman untuk mengirim ajuan.',
            'unit_lainnya.required_if' => 'Tulis nama program studi atau instansi Anda.',
            'surat_peminjaman.mimes' => 'Surat peminjaman harus berformat PDF, DOC, atau DOCX.',
            'surat_peminjaman.max' => 'Ukuran surat peminjaman maksimal 4 MB.',
            'tanggal_pinjam.after_or_equal' => 'Tanggal pinjam tidak boleh sebelum hari ini.',
            'tanggal_rencana_kembali.after_or_equal' => 'Tanggal rencana kembali tidak boleh sebelum tanggal pinjam.',
            'items.required' => 'Pilih minimal satu barang.',
            'items.*.barang_id.distinct' => 'Barang yang sama dipilih lebih dari sekali. Gabungkan jumlahnya.',
        ];
    }
}
