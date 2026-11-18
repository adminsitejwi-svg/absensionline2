<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Email diganti Nomor Telepon, login memakai Nama Lengkap:
 * - kolom no_hp (unik) ditambahkan
 * - nama dibuat unik (dipakai untuk login)
 * - email tidak dipakai lagi -> boleh kosong (data lama tidak dihapus)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'no_hp')) {
                $table->string('no_hp', 20)->nullable()->unique()->after('nama');
            }
            $table->string('email', 150)->nullable()->change();
        });

        // nama dipakai untuk login, jadi harus unik
        $duplikat = DB::table('users')->select('nama')->groupBy('nama')->havingRaw('COUNT(*) > 1')->pluck('nama');
        if ($duplikat->isNotEmpty()) {
            throw new RuntimeException('Nama lengkap berikut dipakai lebih dari satu akun, ubah dulu sebelum migrasi: ' . $duplikat->implode(', '));
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('nama', 'users_nama_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_nama_unique');
            $table->dropUnique(['no_hp']);
            $table->dropColumn('no_hp');
        });
    }
};
