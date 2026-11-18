<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Absen diwakilkan: seseorang mencatatkan kehadiran jamaah lain.
 * - kode_wakil   : kode otomatis WK-<singkatan nama yang diwakili>-<nomor urut>, mis. WK-NA-001
 * - diwakili_oleh: akun yang mencatatkan
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensi', function (Blueprint $table) {
            if (! Schema::hasColumn('absensi', 'kode_wakil')) {
                $table->string('kode_wakil', 30)->nullable()->unique()->after('metode_absensi');
            }
            if (! Schema::hasColumn('absensi', 'diwakili_oleh')) {
                $table->foreignId('diwakili_oleh')->nullable()->after('kode_wakil')
                    ->constrained('users')->nullOnDelete();
            }
        });

        if (Schema::hasTable('penomoran')) {
            DB::table('penomoran')->insertOrIgnore(['nama' => 'kode_wakil', 'nilai' => 0]);
        }
    }

    public function down(): void
    {
        Schema::table('absensi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diwakili_oleh');
            $table->dropUnique(['kode_wakil']);
            $table->dropColumn('kode_wakil');
        });
    }
};
