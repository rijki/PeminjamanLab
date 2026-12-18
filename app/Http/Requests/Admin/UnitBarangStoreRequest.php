<?php

namespace App\Http\Requests\Admin;

use App\Enums\KondisiUnit;
use App\Models\Barang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UnitBarangStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'barang_id' => ['required', 'ulid', 'exists:barang,id'],
            'kondisi' => ['required', Rule::enum(KondisiUnit::class)],
            'tanggal_perolehan' => ['nullable', 'date', 'before_or_equal:today'],
            'keterangan_perolehan' => ['nullable', 'string', 'max:150'],
            // QR maks 50 label sekali simpan; stok jumlah (mis. spatula, cawan) boleh sampai 1000
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $barang = Barang::find($this->input('barang_id'));
                if ($barang?->menggunakanQr() && (int) $this->input('jumlah') > 50) {
                    $validator->errors()->add('jumlah', 'Unit ber-QR maksimal 50 per sekali simpan.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'barang_id' => 'jenis barang',
            'tanggal_perolehan' => 'tanggal perolehan',
            'keterangan_perolehan' => 'keterangan penerimaan',
            'jumlah' => 'jumlah unit',
        ];
    }
}
