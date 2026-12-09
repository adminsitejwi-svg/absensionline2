<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id',
        'aktivitas',
        'aksi',
        'halaman',
        'record_id',
        'deskripsi',
        'old_data',
        'new_data',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * Kode aksi: dari kolom aksi, atau ditebak dari nama aktivitas untuk log lama.
     */
    public function kodeAksi(): string
    {
        if ($this->aksi) {
            return $this->aksi;
        }

        $a = strtolower($this->aktivitas);

        return match (true) {
            str_starts_with($a, 'tambah'), str_starts_with($a, 'daftar wajah'), $a === 'absensi', $a === 'registrasi' => 'create',
            str_starts_with($a, 'ubah'), str_starts_with($a, 'status'), str_starts_with($a, 'ganti'), $a === 'absensi manual' => 'update',
            str_starts_with($a, 'hapus'), str_starts_with($a, 'reset') => 'delete',
            $a === 'login' => 'login',
            $a === 'logout' => 'logout',
            default => $a,
        };
    }

    public function namaHalaman(): string
    {
        if ($this->halaman) {
            return \App\Support\ActivityLogger::HALAMAN[$this->halaman] ?? $this->halaman;
        }

        $a = strtolower($this->aktivitas);

        return match (true) {
            str_contains($a, 'jadwal') => 'Jadwal Pengajian',
            str_contains($a, 'absensi') => 'Absensi',
            str_contains($a, 'wajah'), str_contains($a, 'face') => 'Face ID',
            str_contains($a, 'user'), str_contains($a, 'akun'), str_contains($a, 'registrasi') => 'Data Jamaah',
            str_contains($a, 'profile'), str_contains($a, 'password') => 'Profile',
            in_array($a, ['login', 'logout']) => 'Login',
            default => '-',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
