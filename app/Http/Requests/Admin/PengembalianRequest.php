<?php

namespace App\Http\Requests\Admin;

use App\Enums\KondisiUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Bentuk input: unit[<unit_barang_id>][pilih|kondisi|catatan] + tanggal_kembali.
 * Hanya baris yang dicentang (pilih=1) yang diproses.
 */
class PengembalianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Dari halaman scan: pengembalian dicatat saat itu juga, jadi tanggalnya selalu hari ini menurut server.
        // (Tanggal di halaman scan diambil saat halaman dibuka; bila lewat tengah malam akan tercatat kemarin.)
        if ($this->boolean('dari_scan')) {
            $this->merge(['tanggal_kembali' => today()->toDateString()]);
        }
    }

    public function rules(): array
    {
        return [
            'tanggal_kembali' => ['required', 'date', 'before_or_equal:today'],
            'unit' => ['nullable', 'array'],
            'unit.*.pilih' => ['nullable', 'boolean'],
            'unit.*.kondisi' => ['required_if:unit.*.pilih,1', 'nullable', Rule::enum(KondisiUnit::class)],
            'unit.*.catatan' => ['nullable', 'string', 'max:255'],
            'barang' => ['nullable', 'array'],
            'barang.*.jumlah' => ['required', 'integer', 'min:0'],
            'barang.*.kondisi' => ['required', Rule::enum(KondisiUnit::class)],
            'barang.*.catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $adaUnit = collect($this->input('unit', []))->contains(fn ($data) => ! empty($data['pilih']));
                $adaJumlah = collect($this->input('barang', []))->contains(fn ($data) => (int) ($data['jumlah'] ?? 0) > 0);
                if (! $adaUnit && ! $adaJumlah) {
                    $validator->errors()->add('unit', 'Pilih unit QR atau isi jumlah barang yang dikembalikan.');
                }
            },
        ];
    }

    /** @return array<int, array{kondisi:string, catatan:?string}> unit yang dipilih */
    public function unitDipilih(): array
    {
        return collect($this->validated('unit', []))
            ->filter(fn ($u) => ! empty($u['pilih']))
            ->map(fn ($u) => ['kondisi' => $u['kondisi'], 'catatan' => $u['catatan'] ?? null])
            ->all();
    }

    /** @return array<string, array{jumlah:int, kondisi:string, catatan:?string}> */
    public function jumlahBarangDipilih(): array
    {
        return collect($this->validated('barang', []))
            ->filter(fn ($data) => (int) $data['jumlah'] > 0)
            ->map(fn ($data) => [
                'jumlah' => (int) $data['jumlah'],
                'kondisi' => $data['kondisi'],
                'catatan' => $data['catatan'] ?? null,
            ])
            ->all();
    }

    public function attributes(): array
    {
        return [
            'tanggal_kembali' => 'tanggal kembali',
            'unit.*.kondisi' => 'kondisi',
            'unit.*.catatan' => 'catatan',
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_kembali.before_or_equal' => 'Tanggal kembali tidak boleh di masa depan.',
            'unit.*.kondisi.required_if' => 'Pilih kondisi untuk setiap unit yang dikembalikan.',
        ];
    }
}
