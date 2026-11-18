<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Absen Diwakilkan memakai tabel sendiri:
 * - nama lengkap orang yang diwakili diketik manual (tidak harus punya akun)
 * - data masuk ke riwayat & rekap AKUN YANG MEWAKILI (diwakili_oleh)
 * - satu akun bisa mewakili beberapa orang di jadwal yang sama
 *
 * Kolom kode_wakil & diwakili_oleh di tabel absensi (versi sebelumnya) dihapus — belum ada datanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('absensi_wakil')) {
            Schema::create('absensi_wakil', function (Blueprint $table) {
                $table->id();
                $table->string('kode_wakil', 30)->unique();
                $table->foreignId('jadwal_id')->constrained('jadwal_pengajian')->cascadeOnDelete();
                $table->foreignId('diwakili_oleh')->constrained('users')->cascadeOnDelete();
                $table->string('nama_lengkap', 150);
                $table->date('tanggal_absensi');
                $table->dateTime('jam_absensi')->nullable();
                $table->enum('status_kehadiran', ['hadir', 'terlambat', 'izin', 'sakit']);
                $table->text('keterangan')->nullable();
                $table->timestamps();

                $table->index(['jadwal_id', 'nama_lengkap']);
                $table->index('diwakili_oleh');
                $table->index('tanggal_absensi');
            });
        }

        if (Schema::hasColumn('absensi', 'diwakili_oleh')) {
            Schema::table('absensi', function (Blueprint $table) {
                $table->dropConstrainedForeignId('diwakili_oleh');
            });
        }

        if (Schema::hasColumn('absensi', 'kode_wakil')) {
            Schema::table('absensi', function (Blueprint $table) {
                $table->dropUnique(['kode_wakil']);
                $table->dropColumn('kode_wakil');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_wakil');
    }
};
