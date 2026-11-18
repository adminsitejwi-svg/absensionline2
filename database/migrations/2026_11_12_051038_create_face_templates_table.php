<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lewati jika tabel sudah dibuat manual (import SQL)
        if (Schema::hasTable('face_templates')) {
            return;
        }

        Schema::create('face_templates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            $table->longText('face_encoding');
            $table->string('algorithm_version', 50);

            $table->foreignId('registered_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('consent_at');
            $table->dateTime('registered_at');

            $table->boolean('status')->default(true);

            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('face_templates');
    }
};
