<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Nomor urut bersama (tabel penomoran), mis. 'kode_pengguna' & 'kode_wakil'.
 * Nomor yang sudah pernah dipakai tidak dipakai ulang walau datanya dihapus.
 */
class Penomoran
{
    /**
     * @param  callable|null  $awal  nilai awal bila baris penomoran belum ada (mis. dari kode terbesar yang sudah ada)
     */
    public static function berikutnya(string $nama, ?callable $awal = null): int
    {
        return DB::transaction(function () use ($nama, $awal) {
            $baris = DB::table('penomoran')->where('nama', $nama)->lockForUpdate()->first();

            if (! $baris) {
                $nomor = ($awal ? (int) $awal() : 0) + 1;
                DB::table('penomoran')->insert(['nama' => $nama, 'nilai' => $nomor]);

                return $nomor;
            }

            DB::table('penomoran')->where('nama', $nama)->increment('nilai');

            return $baris->nilai + 1;
        });
    }

    /**
     * Ambil nomor urut dari kode berformat XX-...-001.
     */
    public static function nomorDariKode(?string $kode): int
    {
        return $kode ? (int) substr(strrchr($kode, '-'), 1) : 0;
    }
}
