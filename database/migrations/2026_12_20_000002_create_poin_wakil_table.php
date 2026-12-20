<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jumlah kehadiran Pengajian Daerah & Desa untuk orang yang diwakilkan (tidak punya akun), diisi administrator.
 * Orang dikenali dari akun yang mewakili (user_id) + nama. Poinnya terpisah, tidak menambah poin akun tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('poin_wakil')) {
            Schema::create('poin_wakil', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('kunci', 150); // nama huruf kecil tanpa spasi ganda, lihat Poin::kunci()
                $table->string('nama', 150);
                $table->string('jenis', 20);
                $table->unsignedSmallInteger('tahun');
                $table->unsignedTinyInteger('bulan');
                $table->unsignedTinyInteger('jumlah');
                $table->timestamps();

                $table->unique(['user_id', 'kunci', 'jenis', 'tahun', 'bulan']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('poin_wakil');
    }
};
