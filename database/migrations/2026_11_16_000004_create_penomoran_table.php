<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penghitung nomor urut (mis. kode pengguna) agar nomor yang pernah dipakai
 * tidak dipakai ulang walau akunnya sudah dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('penomoran')) {
            Schema::create('penomoran', function (Blueprint $table) {
                $table->string('nama', 50)->primary();
                $table->unsignedInteger('nilai')->default(0);
            });
        }

        // lanjutkan dari nomor kode pengguna terbesar yang sudah ada
        $terbesar = DB::table('users')->whereNotNull('kode_pengguna')->pluck('kode_pengguna')
            ->map(fn ($kode) => (int) substr(strrchr($kode, '-'), 1))
            ->max() ?? 0;

        DB::table('penomoran')->updateOrInsert(['nama' => 'kode_pengguna'], ['nilai' => $terbesar]);
    }

    public function down(): void
    {
        Schema::dropIfExists('penomoran');
    }
};
