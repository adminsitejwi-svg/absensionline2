<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Peningkatan Poin:
 * - poin_kehadiran : jumlah kehadiran Pengajian Daerah & Desa per akun per bulan, diisi administrator.
 *                    (Pengajian Kelompok tidak disimpan di sini, dihitung dari tabel absensi.)
 * - poin_dilihat   : jumlah kehadiran yang sudah diketahui akun, untuk pemberitahuan poin baru.
 *
 * Halaman Peningkatan Poin diberikan ke role & akun akses khusus yang sudah memiliki Riwayat Absensi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('poin_kehadiran')) {
            Schema::create('poin_kehadiran', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('jenis', 20);
                $table->unsignedSmallInteger('tahun');
                $table->unsignedTinyInteger('bulan');
                $table->unsignedTinyInteger('jumlah');
                $table->timestamps();

                $table->unique(['user_id', 'jenis', 'tahun', 'bulan']);
                $table->index('tahun');
            });
        }

        if (! Schema::hasTable('poin_dilihat')) {
            Schema::create('poin_dilihat', function (Blueprint $table) {
                $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
                $table->text('data');
            });
        }

        foreach (['role_akses' => 'role_id', 'user_akses' => 'user_id'] as $tabel => $kolom) {
            $punya = DB::table($tabel)->where('halaman', 'poin')->pluck($kolom)->all();
            $baru = DB::table($tabel)->where('halaman', 'riwayat')->whereNotIn($kolom, $punya)->pluck($kolom);
            DB::table($tabel)->insert($baru->map(fn ($id) => [$kolom => $id, 'halaman' => 'poin'])->all());
        }
    }

    public function down(): void
    {
        foreach (['role_akses', 'user_akses'] as $tabel) {
            DB::table($tabel)->whereIn('halaman', ['poin', 'data-poin'])->delete();
        }

        Schema::dropIfExists('poin_dilihat');
        Schema::dropIfExists('poin_kehadiran');
    }
};
