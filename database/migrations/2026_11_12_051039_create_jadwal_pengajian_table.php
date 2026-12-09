<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('jadwal_pengajian')) {
            Schema::create('jadwal_pengajian', function (Blueprint $table): void {
                $table->id();

                $table->string('nama_pengajian', 150);
                $table->date('tanggal');

                $table->time('jam_mulai');
                $table->time('jam_selesai');

                $table->time('absensi_mulai');
                $table->time('absensi_selesai');
                $table->time('batas_terlambat');

                $table->string('lokasi', 255);
                $table->text('keterangan')->nullable();

                $table->enum('status', [
                    'draft',
                    'aktif',
                    'selesai',
                    'batal'
                ])->default('draft');

                $table->foreignId('created_by')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->timestamps();

                $table->index('tanggal');
                $table->index('status');
                $table->index(['tanggal', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_pengajian');
    }
};
