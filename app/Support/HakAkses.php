<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Pemeriksa hak akses halaman (sama dengan App\Libraries\HakAkses di dev.jwi.id).
 *
 * Urutan pemeriksaan sebuah rute:
 * 1. rute "selalu" (Logout, Request)                      -> boleh
 * 2. role Administrator (is_admin)                         -> boleh semua
 * 3. rute "khusus_admin" (Hak Akses, tambah/hapus akun)   -> ditolak
 * 4. halaman yang dicentang: akses khusus akun, atau ikut role
 *    (termasuk Beranda & Profile, seperti bagian Informasi di dev.jwi.id)
 *
 * Jenis login (Administrator / Jamaah) role & akun ditentukan otomatis dari halaman yang dicentang
 * (lihat peranDari()). Selama tabel hak akses belum ada, semua halaman tetap terbuka seperti sebelumnya.
 */
class HakAkses
{
    private static ?bool $tersedia = null;

    /** @var array<int, array{role: ?Role, halaman: array}> */
    private static array $cache = [];

    /** role & halamannya cukup dibaca sekali per permintaan, berapa pun jumlah akunnya: @var array<string, array{0: ?Role, 1: array}> */
    private static array $cacheRole = [];

    public static function tersedia(): bool
    {
        return self::$tersedia ??= Schema::hasTable('roles') && Schema::hasColumn('users', 'role_id');
    }

    /** dipanggil setelah data hak akses diubah (dan di tes) */
    public static function lupakan(): void
    {
        self::$cache = [];
        self::$cacheRole = [];
        self::$tersedia = null;
    }

    /** daftar halaman per grup: [grup => [kunci => label]] */
    public static function grup(): array
    {
        $hasil = [];
        foreach (config('hak_akses.grup', []) as $grup => $isi) {
            foreach ($isi as $kunci => $h) {
                $hasil[$grup][$kunci] = $h['label'];
            }
        }

        return $hasil;
    }

    /** [kunci => label] semua halaman */
    public static function label(): array
    {
        return array_merge(...array_values(self::grup()) ?: [[]]);
    }

    /** [kunci => [label, rute, admin]] semua halaman */
    public static function daftar(): array
    {
        return array_merge(...array_values(config('hak_akses.grup', [])) ?: [[]]);
    }

    /** buang kunci yang tidak terdaftar */
    public static function rapikan(array $kunci): array
    {
        $sah = self::label();

        return array_values(array_unique(array_filter(
            array_map(fn ($k) => trim((string) $k), $kunci),
            fn ($k) => isset($sah[$k])
        )));
    }

    /**
     * Jenis login untuk daftar halaman: Administrator bila ada halaman yang hanya ada di login Administrator
     * (Jadwal, Rekap, Data Jamaah, Log Aktivitas), selain itu Jamaah.
     */
    public static function peranDari(array $halaman): string
    {
        $daftar = self::daftar();
        foreach ($halaman as $k) {
            if (! empty($daftar[$k]['admin'])) {
                return 'administrator';
            }
        }

        return 'user';
    }

    public static function role(User $user): ?Role
    {
        return self::data($user)['role'];
    }

    public static function isAdmin(User $user): bool
    {
        if (! self::tersedia()) {
            return $user->isAdministrator();
        }

        $role = self::role($user);

        return $role ? $role->is_admin && $user->isAdministrator() : false;
    }

    /** kunci halaman yang boleh dibuka akun (tanpa melihat is_admin) */
    public static function halaman(User $user): array
    {
        return self::data($user)['halaman'];
    }

    /**
     * Boleh membuka rute bernama $rute? Rute tanpa nama selalu boleh (dijaga middleware lain).
     */
    public static function boleh(User $user, ?string $rute): bool
    {
        if (! self::tersedia() || $rute === null) {
            return true;
        }

        if (Str::is(config('hak_akses.selalu', []), $rute)) {
            return true;
        }

        if (self::isAdmin($user)) {
            return true;
        }

        if (Str::is(config('hak_akses.khusus_admin', []), $rute)) {
            return false;
        }

        $daftar = self::daftar();
        foreach (self::halaman($user) as $kunci) {
            if (isset($daftar[$kunci]) && Str::is($daftar[$kunci]['rute'], $rute)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Nama rute sebuah halaman untuk jenis login tertentu (pola "x.*" menjadi "x.index"), null bila tidak ada.
     */
    public static function rute(string $kunci, string $peran): ?string
    {
        foreach (self::daftar()[$kunci]['rute'] ?? [] as $pola) {
            if (! str_starts_with($pola, $peran . '.') && ! str_starts_with($pola, 'profile.')) {
                continue;
            }
            $nama = str_ends_with($pola, '.*') ? substr($pola, 0, -2) . '.index' : $pola;
            if (! str_contains($nama, '*') && Route::has($nama)) {
                return $nama;
            }
        }

        return null;
    }

    /**
     * Halaman pertama yang boleh dibuka (tujuan setelah login / saat akses ditolak), sama dengan halamanAwal() dev.jwi.id:
     * Beranda bila boleh, selain itu halaman pertama yang dicentang. null = akun tidak diberi halaman apa pun.
     */
    public static function halamanAwal(User $user): ?string
    {
        $peran = (string) $user->role;

        if (! self::tersedia() || self::isAdmin($user)) {
            return $peran === 'administrator' ? 'administrator.dashboard' : 'user.dashboard';
        }

        $boleh = self::halaman($user);
        foreach (array_keys(self::daftar()) as $kunci) {
            if (in_array($kunci, $boleh, true) && ($rute = self::rute($kunci, $peran))) {
                return $rute;
            }
        }

        return null;
    }

    private static function dataRole(User $user): array
    {
        $role = $user->role_id ? Role::find($user->role_id) : null;
        // akun tanpa role (mis. dibuat sebelum hak akses ada) memakai role bawaan jenis loginnya
        $role ??= Role::bawaan((string) $user->role);

        return [$role, $role ? $role->halaman() : []];
    }

    private static function data(User $user): array
    {
        $id = (int) $user->getKey();

        if (isset(self::$cache[$id])) {
            return self::$cache[$id];
        }

        [$role, $halamanRole] = self::$cacheRole["{$user->role_id}|{$user->role}"] ??= self::dataRole($user);

        if ($user->akses_khusus && ! ($role?->is_admin)) {
            $halaman = DB::table('user_akses')->where('user_id', $id)->pluck('halaman')->all();
        } else {
            $halaman = $halamanRole;
        }

        return self::$cache[$id] = [
            'role' => $role,
            'halaman' => self::rapikan($halaman),
        ];
    }
}
