<?php

namespace App\Support;

use App\Models\Barang;
use Illuminate\Support\Facades\Storage;

/** Kredit foto contoh (Wikimedia Commons) yang wajib dicantumkan sesuai lisensinya. */
class KreditFoto
{
    /** Semua kredit, urut nama file. */
    public static function semua(): array
    {
        return collect(config('kredit_foto'))->sortKeys()->all();
    }

    /**
     * Kredit untuk foto barang, dicocokkan lewat isi file (md5) — bukan nama — sehingga
     * foto yang sudah diganti admin tidak ikut diberi kredit.
     */
    public static function untuk(Barang $barang): ?array
    {
        if (! $barang->foto || ! Storage::disk('public')->exists($barang->foto)) {
            return null;
        }

        $md5 = md5(Storage::disk('public')->get($barang->foto));

        return collect(config('kredit_foto'))->firstWhere('md5', $md5);
    }
}
