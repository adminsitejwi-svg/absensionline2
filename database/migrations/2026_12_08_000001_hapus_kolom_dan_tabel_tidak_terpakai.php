<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membuang kolom dan tabel yang tidak dipakai aplikasi:
 * - users.email, users.email_verified_at (login memakai Nama Lengkap, email sudah diganti no_hp)
 * - users.foto_profil (tidak ada fitur foto profil)
 * - tabel password_reset_tokens & password_resets (fitur lupa password sudah dihapus)
 * - tabel sessions (SESSION_DRIVER=file, sesi tidak disimpan di database)
 */
return new class extends Migration
{
    public function up(): void
    {
        // Index (mis. users_email_unique) harus dibuang dulu; SQLite menolak drop column yang masih ber-index.
        foreach (Schema::getIndexes('users') as $index) {
            if (! $index['primary'] && array_intersect($index['columns'], ['email', 'email_verified_at', 'foto_profil'])) {
                // PostgreSQL (Supabase): index unik adalah constraint, jadi harus dropUnique, bukan dropIndex.
                Schema::table('users', function (Blueprint $table) use ($index): void {
                    $index['unique'] ? $table->dropUnique($index['name']) : $table->dropIndex($index['name']);
                });
            }
        }

        foreach (['email', 'email_verified_at', 'foto_profil'] as $kolom) {
            if (Schema::hasColumn('users', $kolom)) {
                Schema::table('users', function (Blueprint $table) use ($kolom): void {
                    $table->dropColumn($kolom);
                });
            }
        }

        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('password_resets');
        Schema::dropIfExists('sessions');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'email')) {
                $table->string('email', 150)->nullable()->unique()->after('no_hp');
            }
            if (! Schema::hasColumn('users', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('users', 'foto_profil')) {
                $table->string('foto_profil')->nullable()->after('role');
            }
        });

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table): void {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table): void {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }
};
