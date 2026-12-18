<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->string('metode_pencatatan', 10)->default('qr')->after('kode');
        });

        // kode_unit dijadikan nullable (stok jumlah tidak punya kode QR).
        // Isi lama disalin dulu ke kolom sementara supaya kode QR unit yang sudah ada tidak hilang.
        Schema::table('unit_barang', function (Blueprint $table) {
            $table->string('kode_unit_lama', 30)->nullable();
        });
        DB::table('unit_barang')->update(['kode_unit_lama' => DB::raw('kode_unit')]);

        Schema::table('unit_barang', function (Blueprint $table) {
            $table->dropForeign(['lokasi_id']);
            $table->dropUnique(['kode_unit']);
            $table->dropColumn(['lokasi_id', 'kode_unit']);
        });

        Schema::table('unit_barang', function (Blueprint $table) {
            $table->string('kode_unit', 30)->nullable()->unique();
        });

        DB::table('unit_barang')->update(['kode_unit' => DB::raw('kode_unit_lama')]);
        Schema::table('unit_barang', function (Blueprint $table) {
            $table->dropColumn('kode_unit_lama');
        });

        Schema::dropIfExists('lokasi');

        DB::table('pengaturan')
            ->whereIn('key', ['unit_maks_per_ajuan', 'batas_ambil_hari'])
            ->delete();
    }

    public function down(): void
    {
        Schema::create('lokasi', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('nama', 100)->unique();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        $lokasiId = (string) Str::ulid();
        DB::table('lokasi')->insert([
            'id' => $lokasiId,
            'nama' => 'Lokasi belum ditentukan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('unit_barang', function (Blueprint $table) {
            $table->dropUnique(['kode_unit']);
        });

        foreach (DB::table('unit_barang')->whereNull('kode_unit')->orderBy('id')->get() as $unit) {
            $prefix = DB::table('barang')->where('id', $unit->barang_id)->value('kode') ?: 'UNIT';
            DB::table('unit_barang')->where('id', $unit->id)->update([
                'kode_unit' => $prefix.'-'.substr($unit->id, -6),
            ]);
        }

        Schema::table('unit_barang', function (Blueprint $table) {
            $table->foreignUlid('lokasi_id')->nullable()->after('barang_id')->constrained('lokasi')->cascadeOnDelete();
        });
        DB::table('unit_barang')->whereNull('lokasi_id')->update(['lokasi_id' => $lokasiId]);

        Schema::table('unit_barang', function (Blueprint $table) {
            $table->unique('kode_unit');
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn('metode_pencatatan');
        });

        DB::table('pengaturan')->insert([
            ['id' => (string) Str::ulid(), 'key' => 'unit_maks_per_ajuan', 'value' => '3', 'created_at' => now(), 'updated_at' => now()],
            ['id' => (string) Str::ulid(), 'key' => 'batas_ambil_hari', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
};
