<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Pencatat log aktivitas (ditampilkan di halaman Log Aktivitas, gaya Change Log dev.jwi.id).
 *
 * - log()     : aktivitas umum (login, logout, absensi gagal, ...)
 * - tambah()  : data baru dibuat   -> aksi "create", simpan Data Baru
 * - ubah()    : data diubah        -> aksi "update", simpan Data Lama & Data Baru (hanya kolom yang berubah)
 * - hapus()   : data dihapus       -> aksi "delete", simpan Data Lama
 */
class ActivityLogger
{
    /** kolom yang tidak boleh ikut tersimpan di log */
    private const RAHASIA = ['password', 'remember_token', 'face_encoding'];

    /** nama halaman untuk setiap tabel */
    public const HALAMAN = [
        'jadwal_pengajian' => 'Jadwal Pengajian',
        'jadwal_peserta' => 'Peserta Jadwal',
        'absensi' => 'Absensi',
        'users' => 'Data Jamaah',
        'face_templates' => 'Face ID',
        'profile' => 'Profile',
        'auth' => 'Login',
        'roles' => 'Hak Akses',
        'request_form' => 'Request',
        'poin_kehadiran' => 'Peningkatan Poin',
    ];

    public static function log(
        string $aktivitas,
        ?string $deskripsi = null,
        ?int $userId = null,
        array $detail = []
    ): void {
        ActivityLog::create([
            'user_id' => $userId ?? auth()->id(),
            'aktivitas' => $aktivitas,
            'aksi' => $detail['aksi'] ?? null,
            'halaman' => $detail['halaman'] ?? null,
            'record_id' => isset($detail['record_id']) ? (string) $detail['record_id'] : null,
            'deskripsi' => $deskripsi,
            'old_data' => self::json($detail['old'] ?? null),
            'new_data' => self::json($detail['new'] ?? null),
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }

    public static function tambah(string $halaman, Model $model, string $deskripsi): void
    {
        self::log('Tambah ' . (self::HALAMAN[$halaman] ?? $halaman), $deskripsi, null, [
            'aksi' => 'create',
            'halaman' => $halaman,
            'record_id' => $model->getKey(),
            'new' => $model->getAttributes(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $lama  atribut sebelum diubah ($model->getOriginal())
     */
    public static function ubah(string $halaman, Model $model, array $lama, string $deskripsi): void
    {
        $baru = $model->getChanges();
        unset($baru['updated_at']);

        self::log('Ubah ' . (self::HALAMAN[$halaman] ?? $halaman), $deskripsi, null, [
            'aksi' => 'update',
            'halaman' => $halaman,
            'record_id' => $model->getKey(),
            'old' => array_intersect_key($lama, $baru),
            'new' => $baru,
        ]);
    }

    public static function hapus(string $halaman, Model $model, string $deskripsi): void
    {
        self::log('Hapus ' . (self::HALAMAN[$halaman] ?? $halaman), $deskripsi, null, [
            'aksi' => 'delete',
            'halaman' => $halaman,
            'record_id' => $model->getKey(),
            'old' => $model->getAttributes(),
        ]);
    }

    private static function json(?array $data): ?string
    {
        if (! $data) {
            return null;
        }

        $data = array_diff_key($data, array_flip(self::RAHASIA));
        unset($data['created_at'], $data['updated_at']);

        foreach ($data as $kunci => $nilai) {
            if ($nilai instanceof \DateTimeInterface) {
                $data[$kunci] = $nilai->format('Y-m-d H:i:s');
            }
        }

        return $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null;
    }
}
