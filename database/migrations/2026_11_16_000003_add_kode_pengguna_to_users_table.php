<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kode pengguna otomatis: PG-<singkatan nama>-<nomor urut 3 digit>, mis. PG-NA-001.
 * Akun yang sudah ada diberi kode berurutan sesuai urutan dibuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'kode_pengguna')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('kode_pengguna', 30)->nullable()->unique()->after('id');
            });
        }

        $nomor = 0;
        foreach (DB::table('users')->orderBy('created_at')->orderBy('id')->get(['id', 'nama', 'kode_pengguna']) as $baris) {
            $nomor++;
            if ($baris->kode_pengguna) {
                continue;
            }
            DB::table('users')->where('id', $baris->id)->update([
                'kode_pengguna' => User::formatKode($baris->nama, $nomor),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['kode_pengguna']);
            $table->dropColumn('kode_pengguna');
        });
    }
};
