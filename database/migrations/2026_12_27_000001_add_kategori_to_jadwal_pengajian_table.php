<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori kegiatan jadwal: desa | daerah | kelompok. Jadwal yang sudah ada menjadi "kelompok",
 * sama dengan perhitungan poinnya selama ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('jadwal_pengajian', 'kategori')) {
            Schema::table('jadwal_pengajian', function (Blueprint $table) {
                $table->string('kategori', 20)->default('kelompok')->after('nama_pengajian');
            });
        }
    }

    public function down(): void
    {
        Schema::table('jadwal_pengajian', function (Blueprint $table) {
            $table->dropColumn('kategori');
        });
    }
};
