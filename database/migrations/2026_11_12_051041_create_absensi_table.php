<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('absensi')) {
            Schema::create('absensi', function (Blueprint $table): void {
                $table->id();

                $table->foreignId('user_id')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->foreignId('jadwal_id')
                    ->constrained('jadwal_pengajian')
                    ->restrictOnDelete();

                $table->date('tanggal_absensi');
                $table->dateTime('jam_absensi')->nullable();

                $table->enum('status_kehadiran', [
                    'hadir',
                    'terlambat',
                    'izin',
                    'sakit'
                ]);

                $table->string('metode_absensi', 50)
                    ->default('face_recognition');

                $table->decimal('confidence_score', 6, 5)->nullable();
                $table->boolean('liveness_status')->nullable();

                $table->text('keterangan')->nullable();

                $table->timestamps();

                $table->unique(['user_id', 'jadwal_id']);
                $table->index('tanggal_absensi');
                $table->index('status_kehadiran');
                $table->index('jadwal_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi');
    }
};
