<?php

namespace App\Models;

use App\Enums\MetodePencatatan;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Jenis alat, misal "Mikroskop Stereo". Unit fisiknya ada di UnitBarang. */
class Barang extends Model
{
    use HasFactory, HasUlids;

    protected $table = 'barang';

    protected $fillable = ['kategori_id', 'kode', 'metode_pencatatan', 'hanya_di_lab', 'nama', 'deskripsi', 'foto'];

    protected $casts = [
        'metode_pencatatan' => MetodePencatatan::class,
        // Alat besar/tertentu (mis. mikroskop) hanya boleh dipakai di dalam laboratorium
        'hanya_di_lab' => 'boolean',
    ];

    public function menggunakanQr(): bool
    {
        return $this->metode_pencatatan === MetodePencatatan::Qr;
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function unit(): HasMany
    {
        return $this->hasMany(UnitBarang::class);
    }

    public function peminjamanDetail(): HasMany
    {
        return $this->hasMany(PeminjamanDetail::class);
    }

    /** Alasan jenis barang tidak boleh dihapus (null = boleh). */
    public function alasanTidakBisaDihapus(): ?string
    {
        return match (true) {
            $this->unit()->exists() => 'masih memiliki unit',
            $this->peminjamanDetail()->exists() => 'tercatat di riwayat peminjaman',
            default => null,
        };
    }
}
