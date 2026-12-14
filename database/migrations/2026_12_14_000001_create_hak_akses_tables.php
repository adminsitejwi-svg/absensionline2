<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hak Akses (mengikuti halaman Hak Akses dev.jwi.id / portal-toko3):
 * - roles        : daftar role. "peran" = jenis login (administrator / user) karena menu & alamat
 *                  kedua jenis login berbeda. is_admin = selalu bisa membuka semua halaman.
 * - role_akses   : halaman yang boleh dibuka setiap role (kunci halaman dari config/hak_akses.php)
 * - user_akses   : halaman per akun bila users.akses_khusus = 1 (tidak ikut role)
 * - users.role_id + users.akses_khusus
 *
 * Data awal: role Administrator (semua halaman) & Jamaah (semua halaman jamaah).
 * Akun yang sudah ada mendapat role sesuai kolom users.role, jadi aksesnya tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 100)->unique();
                $table->string('keterangan', 255)->nullable();
                $table->string('peran', 20)->default('user');
                $table->boolean('is_admin')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('role_akses')) {
            Schema::create('role_akses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->string('halaman', 100);
                $table->unique(['role_id', 'halaman']);
            });
        }

        if (! Schema::hasTable('user_akses')) {
            Schema::create('user_akses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('halaman', 100);
                $table->unique(['user_id', 'halaman']);
            });
        }

        if (! Schema::hasColumn('users', 'role_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
                $table->boolean('akses_khusus')->default(false)->after('role_id');
            });
        }

        $sekarang = now();

        if (! DB::table('roles')->where('is_admin', true)->exists()) {
            DB::table('roles')->insert([
                'nama' => 'Administrator',
                'keterangan' => 'Pengelola sistem, dapat membuka semua halaman',
                'peran' => 'administrator',
                'is_admin' => true,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);
        }

        if (! DB::table('roles')->where('peran', 'user')->exists()) {
            $idJamaah = DB::table('roles')->insertGetId([
                'nama' => 'Jamaah',
                'keterangan' => 'Jamaah pengajian: absensi, riwayat, dan absensi diwakilkan',
                'peran' => 'user',
                'is_admin' => false,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);

            DB::table('role_akses')->insert(array_map(
                fn ($h) => ['role_id' => $idJamaah, 'halaman' => $h],
                ['jamaah.absensi', 'jamaah.riwayat', 'jamaah.wakil']
            ));
        }

        $idAdmin = DB::table('roles')->where('is_admin', true)->orderBy('id')->value('id');
        $idUser = DB::table('roles')->where('peran', 'user')->orderBy('id')->value('id');

        DB::table('users')->whereNull('role_id')->where('role', 'administrator')->update(['role_id' => $idAdmin]);
        DB::table('users')->whereNull('role_id')->where('role', 'user')->update(['role_id' => $idUser]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'role_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('role_id');
                $table->dropColumn('akses_khusus');
            });
        }

        Schema::dropIfExists('user_akses');
        Schema::dropIfExists('role_akses');
        Schema::dropIfExists('roles');
    }
};
