<?php

namespace App\Http\Requests\Admin;

use App\Enums\MetodePencatatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filter cetak label QR per jenis alat: pilihan (barang[]) atau kategori/metode pencatatan. */
class LabelJenisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'barang' => ['nullable', 'array', 'max:500'],
            'barang.*' => ['ulid'],
            'kategori_id' => ['nullable', 'ulid', 'exists:kategori,id'],
            // Kosong = semua; bawaan halaman = jumlah (alat tanpa label per unit)
            'metode' => ['nullable', Rule::in(['semua', ...array_column(MetodePencatatan::cases(), 'value')])],
            'kolom' => ['nullable', 'integer', 'in:3,4,5'],
        ];
    }
}
