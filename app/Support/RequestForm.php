<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Bantuan untuk fitur Request (Informasi > Request), mengikuti App\Libraries\RequestForm dev.jwi.id.
 * Dipakai RequestController dan layouts/app (badge menu + pengingat di halaman yang dipilih admin).
 */
class RequestForm
{
    /** Jenis isian form (kunci => [label, ikon tabler]) */
    public const TIPE = [
        'teks' => ['Jawaban singkat', 'ti-forms'],
        'paragraf' => ['Paragraf', 'ti-align-left'],
        'angka' => ['Angka', 'ti-123'],
        'email' => ['Email', 'ti-mail'],
        'tanggal' => ['Tanggal', 'ti-calendar'],
        'waktu' => ['Jam', 'ti-clock'],
        'pilihan' => ['Pilihan ganda', 'ti-circle-dot'],
        'centang' => ['Kotak centang', 'ti-checkbox'],
        'dropdown' => ['Dropdown', 'ti-select'],
        'skala' => ['Skala linier', 'ti-adjustments-horizontal'],
        'file' => ['Upload file', 'ti-upload'],
        'bagian' => ['Judul bagian', 'ti-heading'],
    ];

    /** Jenis yang memakai daftar opsi */
    public const PAKAI_OPSI = ['pilihan', 'centang', 'dropdown'];

    /** Ekstensi file yang boleh di-upload pengisi */
    public const EKSTENSI = [
        'pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp',
        'doc', 'docx', 'xls', 'xlsx', 'csv', 'ppt', 'pptx', 'txt',
        'zip', 'rar', '7z', 'kmz', 'kml',
    ];

    /** Batas ukuran 1 file upload (KB) */
    public const MAKS_KB = 10240;

    /**
     * Status jawaban => [label, warna badge].
     * Alur approval: terkirim (Menunggu approval) -> diproses (Approve) / dibatalkan -> selesai (Resolved).
     */
    public const STATUS_JAWABAN = [
        'terkirim' => ['Menunggu approval', 'biru'],
        'diproses' => ['Diproses', 'kuning'],
        'selesai' => ['Resolved', 'hijau'],
        'dibatalkan' => ['Dibatalkan', 'merah'],
        'disetujui' => ['Disetujui', 'hijau'],
        'revisi' => ['Perlu revisi', 'kuning'],
    ];

    private static ?bool $siap = null;

    /** true bila tabel request sudah dibuat (php artisan migrate) */
    public static function tersedia(): bool
    {
        if (self::$siap === null) {
            try {
                self::$siap = Schema::hasTable('request_form') && Schema::hasTable('request_pj');
            } catch (\Throwable) {
                self::$siap = false;
            }
        }

        return self::$siap;
    }

    public static function lupakan(): void
    {
        self::$siap = null;
    }

    /** disk penyimpanan file jawaban (default storage/app/private/request/<id>) */
    public static function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return \Illuminate\Support\Facades\Storage::disk(config('absensi.request_disk', 'local'));
    }

    public static function folder(int $requestId): string
    {
        return 'request/' . $requestId;
    }

    /**
     * Request aktif untuk akun ini yang masih perlu diisi (belum dijawab atau diminta revisi, belum lewat batas waktu).
     */
    public static function tertunda(int $userId): array
    {
        if (! $userId || ! self::tersedia()) {
            return [];
        }

        try {
            return DB::table('request_form as r')
                ->select('r.id', 'r.judul', 'r.halaman', 'r.batas_waktu', 'j.status as status_jawaban')
                ->join('request_target as t', fn ($q) => $q->on('t.request_id', '=', 'r.id')->where('t.user_id', $userId))
                ->leftJoin('request_jawaban as j', fn ($q) => $q->on('j.request_id', '=', 'r.id')->where('j.user_id', $userId))
                ->where('r.status', 'aktif')
                ->where(fn ($q) => $q->whereNull('r.batas_waktu')->orWhere('r.batas_waktu', '>=', now()))
                ->where(fn ($q) => $q->whereNull('j.id')->orWhere('j.status', 'revisi'))
                ->orderByRaw('CASE WHEN r.batas_waktu IS NULL THEN 1 ELSE 0 END')
                ->orderBy('r.batas_waktu')
                ->get()->map(fn ($r) => (array) $r)->all();
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }

    /** Jumlah jawaban yang menunggu tindakan penanggung jawab ini (request ditutup; menunggu approval + diproses) */
    public static function tugasPj(int $userId): int
    {
        if (! $userId || ! self::tersedia()) {
            return 0;
        }

        try {
            return DB::table('request_jawaban as j')
                ->join('request_pj as p', fn ($q) => $q->on('p.request_id', '=', 'j.request_id')->where('p.user_id', $userId))
                ->join('request_form as r', fn ($q) => $q->on('r.id', '=', 'j.request_id')->where('r.status', 'ditutup'))
                ->join('request_target as t', fn ($q) => $q->on('t.request_id', '=', 'j.request_id')->on('t.user_id', '=', 'j.user_id'))
                ->whereIn('j.status', ['terkirim', 'diproses'])
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    /** Decode JSON susunan isian dengan aman */
    public static function fields(?string $json): array
    {
        $data = json_decode((string) $json, true);

        return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
    }

    /**
     * Halaman yang dapat dipilih di builder: [grup => [kunci => label]] (sama dengan daftar di Hak Akses).
     */
    public static function grupHalaman(): array
    {
        return HakAkses::grup();
    }

    /** Label halaman (atau 'Umum' bila tanpa halaman) */
    public static function labelHalaman(?string $kunci): string
    {
        if (! $kunci) {
            return 'Umum';
        }

        return HakAkses::label()[$kunci] ?? $kunci;
    }

    /** nama rute untuk tombol "Buka halaman" sesuai jenis login akun */
    public static function ruteHalaman(?string $kunci, string $peran): ?string
    {
        return $kunci ? HakAkses::rute($kunci, $peran) : null;
    }

    /** rute yang sedang dibuka termasuk halaman $kunci? */
    public static function ruteCocok(string $kunci, ?string $rute): bool
    {
        $pola = HakAkses::daftar()[$kunci]['rute'] ?? [];

        return $rute && $pola && Str::is($pola, $rute);
    }

    /** Akun dapat membuka halaman $kunci (untuk tanda "tanpa akses" di builder) */
    public static function bisaBuka(User $user, string $kunci): bool
    {
        $rute = self::ruteHalaman($kunci, (string) $user->role);

        return $rute && HakAkses::boleh($user, $rute);
    }

    /** Teks jawaban satu isian untuk tabel / export */
    public static function teksJawaban(array $field, $nilai): string
    {
        if ($nilai === null || $nilai === '' || $nilai === []) {
            return '';
        }

        if (($field['tipe'] ?? '') === 'file') {
            return is_array($nilai) ? (string) ($nilai['nama'] ?? '') : '';
        }

        if (is_array($nilai)) {
            return implode(', ', array_map('strval', $nilai));
        }

        return (string) $nilai;
    }
}
