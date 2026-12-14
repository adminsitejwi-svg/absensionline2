<?php

namespace App\Models;

use App\Support\HakAkses;
use App\Support\Penomoran;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'no_hp',
        'password',
        'role',
        'status',
        'kode_pengguna',
        'role_id',
        'akses_khusus',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => 'boolean',
            'akses_khusus' => 'boolean',
        ];
    }

    /**
     * Kode pengguna dibuat otomatis saat akun dibuat dan tidak berubah walau nama diganti.
     */
    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (! $user->kode_pengguna) {
                $user->kode_pengguna = self::buatKode($user->nama);
            }

            // akun baru tanpa role hak akses: role bawaan sesuai jenis login
            if (! $user->role_id && HakAkses::tersedia()) {
                $user->role_id = Role::bawaan((string) ($user->role ?: 'user'))?->id;
            }
        });
    }

    /**
     * Singkatan nama: huruf depan tiap kata (maks. 3), atau 3 huruf pertama bila satu kata.
     * "Nasher Amarulloh" -> NA, "Muhammad Rizki Pratama" -> MRP, "user" -> USE
     */
    public static function singkatanNama(string $nama): string
    {
        $kata = preg_split('/\s+/', trim(preg_replace('/[^\pL\s]/u', ' ', $nama)), -1, PREG_SPLIT_NO_EMPTY);

        if (! $kata) {
            return 'X';
        }

        $singkatan = count($kata) === 1
            ? mb_substr($kata[0], 0, 3)
            : implode('', array_map(fn ($k) => mb_substr($k, 0, 1), array_slice($kata, 0, 3)));

        return mb_strtoupper($singkatan);
    }

    public static function formatKode(string $nama, int $nomor): string
    {
        return sprintf('PG-%s-%03d', self::singkatanNama($nama), $nomor);
    }

    /**
     * Kode berikutnya: nomor urut dari tabel penomoran (001, 002, ...).
     * Nomor yang sudah pernah dipakai tidak dipakai ulang walau akunnya dihapus.
     */
    public static function buatKode(string $nama): string
    {
        // jaga-jaga bila baris penomoran belum ada: lanjut dari kode terbesar
        $nomor = Penomoran::berikutnya('kode_pengguna', fn () => static::whereNotNull('kode_pengguna')
            ->pluck('kode_pengguna')->map(fn ($kode) => Penomoran::nomorDariKode($kode))->max() ?? 0);

        return self::formatKode($nama, $nomor);
    }

    /**
     * Rapikan nomor telepon: buang spasi, titik & strip (contoh "0812-3456 7890" -> "081234567890").
     */
    public static function rapikanNoHp(?string $nomor): ?string
    {
        if ($nomor === null) {
            return null;
        }

        $nomor = preg_replace('/[^0-9+]/', '', trim($nomor));

        return $nomor === '' ? null : $nomor;
    }

    /** role hak akses (users.role tetap = jenis login administrator / user) */
    public function roleAkses(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function faceTemplate(): HasOne
    {
        return $this->hasOne(FaceTemplate::class, 'user_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'user_id');
    }

    public function jadwalPeserta(): HasMany
    {
        return $this->hasMany(JadwalPeserta::class, 'user_id');
    }

    public function jadwal(): BelongsToMany
    {
        return $this->belongsToMany(JadwalPengajian::class, 'jadwal_peserta', 'user_id', 'jadwal_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }

    public function isAdministrator(): bool
    {
        return $this->role === 'administrator';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    public function hasActiveFace(): bool
    {
        return $this->faceTemplate()->where('status', true)->exists();
    }

    public function dashboardRoute(): string
    {
        // Beranda, atau halaman pertama yang boleh dibuka bila Beranda tidak dicentang di Hak Akses
        return \App\Support\HakAkses::halamanAwal($this)
            ?? ($this->isAdministrator() ? 'administrator.dashboard' : 'user.dashboard');
    }

    public function getNameAttribute(): string
    {
        return $this->nama ?? '';
    }
}
