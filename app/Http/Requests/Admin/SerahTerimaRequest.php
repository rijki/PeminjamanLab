<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Daftar kode unit yang diserahkan; kecocokan dengan ajuan dicek di PeminjamanService. */
class SerahTerimaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Gabungan dari checkbox (kode_unit[]) dan input ketik manual (dipisah koma/spasi/baris)
        $manual = preg_split('/[\s,;]+/', (string) $this->input('kode_manual'), -1, PREG_SPLIT_NO_EMPTY);
        $kode = collect($this->input('kode_unit', []))
            ->merge($manual)
            ->map(fn ($k) => strtoupper(trim((string) $k)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $this->merge([
            'kode_unit' => $kode,
            'jumlah_barang' => $this->input('jumlah_barang', []),
        ]);
    }

    public function rules(): array
    {
        return [
            'kode_unit' => ['nullable', 'array'],
            'kode_unit.*' => ['string', 'max:30'],
            'jumlah_barang' => ['nullable', 'array'],
            'jumlah_barang.*' => ['required', 'integer', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $adaKode = $this->input('kode_unit', []) !== [];
                $adaJumlah = collect($this->input('jumlah_barang', []))->contains(fn ($jumlah) => (int) $jumlah > 0);
                if (! $adaKode && ! $adaJumlah) {
                    $validator->errors()->add('kode_unit', 'Pilih unit QR atau isi jumlah barang yang diserahkan.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return ['jumlah_barang.*.integer' => 'Jumlah yang diserahkan harus berupa angka bulat.'];
    }
}
