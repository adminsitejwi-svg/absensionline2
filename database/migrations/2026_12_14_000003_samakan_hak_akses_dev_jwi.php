<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hak Akses disamakan dengan dev.jwi.id: satu daftar halaman (tanpa pilihan jenis login),
 * Beranda & Profile ikut diatur per role / per akun.
 *
 * - Kunci lama per jenis login (admin.jadwal, jamaah.absensi, ...) diganti kunci baru (jadwal, absensi, ...).
 * - Role & akun akses khusus yang sudah ada diberi Beranda + Profile (sebelumnya selalu terbuka),
 *   sehingga tidak ada akun yang kehilangan halaman.
 * - Halaman Request (request_form.halaman) ikut diganti.
 */
return new class extends Migration
{
    private const PETA = [
        'admin.jadwal' => 'jadwal',
        'admin.rekap' => 'rekap',
        'admin.absen' => 'absensi',
        'admin.riwayat' => 'riwayat',
        'admin.wakil' => 'wakil',
        'admin.users' => 'users',
        'admin.log' => 'log',
        'jamaah.absensi' => 'absensi',
        'jamaah.riwayat' => 'riwayat',
        'jamaah.wakil' => 'wakil',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('role_akses')) {
            return;
        }

        $this->ganti('role_akses', 'role_id', DB::table('roles')->where('is_admin', false)->pluck('id')->all());
        $this->ganti('user_akses', 'user_id', DB::table('users')->where('akses_khusus', true)->pluck('id')->all());

        if (Schema::hasTable('request_form')) {
            foreach (self::PETA as $lama => $baru) {
                DB::table('request_form')->where('halaman', $lama)->update(['halaman' => $baru]);
            }
        }
    }

    /** ganti kunci lama + tambah Beranda & Profile untuk setiap pemilik (role / akun) */
    private function ganti(string $tabel, string $kolom, array $pemilik): void
    {
        $baris = DB::table($tabel)->get();
        $baru = [];

        foreach ($baris as $b) {
            $kunci = self::PETA[$b->halaman] ?? $b->halaman;
            $baru[$b->{$kolom} . '|' . $kunci] = [$kolom => $b->{$kolom}, 'halaman' => $kunci];
        }
        foreach ($pemilik as $id) {
            foreach (['beranda', 'profile'] as $kunci) {
                $baru[$id . '|' . $kunci] = [$kolom => $id, 'halaman' => $kunci];
            }
        }

        DB::transaction(function () use ($tabel, $baru) {
            DB::table($tabel)->delete();
            foreach (array_chunk(array_values($baru), 200) as $potong) {
                DB::table($tabel)->insert($potong);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('role_akses')) {
            return;
        }

        foreach (['role_akses', 'user_akses'] as $tabel) {
            DB::table($tabel)->whereIn('halaman', ['beranda', 'profile'])->delete();
        }

        // kembalikan ke kunci per jenis login (memakai jenis login role / akun)
        $peranRole = DB::table('roles')->pluck('peran', 'id');
        $peranUser = DB::table('users')->pluck('role', 'id');
        $balik = fn (string $kunci, ?string $peran) => $peran === 'administrator'
            ? (['absensi' => 'admin.absen'][$kunci] ?? 'admin.' . $kunci)
            : 'jamaah.' . $kunci;

        foreach (DB::table('role_akses')->get() as $b) {
            DB::table('role_akses')->where('id', $b->id)->update(['halaman' => $balik($b->halaman, $peranRole[$b->role_id] ?? null)]);
        }
        foreach (DB::table('user_akses')->get() as $b) {
            DB::table('user_akses')->where('id', $b->id)->update(['halaman' => $balik($b->halaman, $peranUser[$b->user_id] ?? null)]);
        }
    }
};
