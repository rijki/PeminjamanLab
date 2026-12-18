<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 7: info barang diterima (sumber/keterangan penerimaan) per unit/stok. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_barang', function (Blueprint $table) {
            $table->string('keterangan_perolehan', 150)->nullable()->after('tanggal_perolehan');
        });
    }

    public function down(): void
    {
        Schema::table('unit_barang', function (Blueprint $table) {
            $table->dropColumn('keterangan_perolehan');
        });
    }
};
