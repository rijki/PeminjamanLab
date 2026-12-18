<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Sprint 7: jam pinjam, kategori pemakaian (lab / dibawa pulang), alat khusus lab, pengaturan surat & kedaluwarsa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->time('jam_pinjam')->nullable()->after('tanggal_pinjam');
            $table->time('jam_rencana_kembali')->nullable()->after('tanggal_rencana_kembali');
            $table->string('kategori_pemakaian', 20)->default('laboratorium')->after('tujuan');
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->boolean('hanya_di_lab')->default(false)->after('metode_pencatatan');
        });

        foreach (['surat_wajib_lebih_dari_hari' => '3', 'kedaluwarsa_otomatis_hari' => '0'] as $key => $value) {
            if (! DB::table('pengaturan')->where('key', $key)->exists()) {
                DB::table('pengaturan')->insert([
                    'id' => (string) Str::ulid(), 'key' => $key, 'value' => $value,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->dropColumn(['jam_pinjam', 'jam_rencana_kembali', 'kategori_pemakaian']);
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn('hanya_di_lab');
        });

        DB::table('pengaturan')->whereIn('key', ['surat_wajib_lebih_dari_hari', 'kedaluwarsa_otomatis_hari'])->delete();
    }
};
