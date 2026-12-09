<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('jadwal_peserta')) {
            Schema::create('jadwal_peserta', function (Blueprint $table): void {
                $table->id();

                $table->foreignId('jadwal_id')
                    ->constrained('jadwal_pengajian')
                    ->cascadeOnDelete();

                $table->foreignId('user_id')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->timestamp('created_at')->useCurrent();

                $table->unique(['jadwal_id', 'user_id']);
                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_peserta');
    }
};
