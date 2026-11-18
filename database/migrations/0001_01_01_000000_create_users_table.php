<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 150);
                $table->string('email', 150)->unique();
                $table->string('password');

                $table->enum('role', [
                    'administrator',
                    'user'
                ])->default('user');

                $table->string('foto_profil')->nullable();
                $table->boolean('status')->default(true);
                $table->timestamp('email_verified_at')->nullable();
                $table->rememberToken();
                $table->timestamps();

                $table->index('role');
                $table->index('status');
            });
        } elseif (! Schema::hasColumn('users', 'remember_token')) {
            // Tabel users hasil import manual belum punya remember_token
            Schema::table('users', function (Blueprint $table) {
                $table->rememberToken()->after('email_verified_at');
            });
        }

        // Dipakai fitur Lupa Password (Password broker Laravel)
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
