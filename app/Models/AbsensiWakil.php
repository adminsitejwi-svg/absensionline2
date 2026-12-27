<?php

namespace App\Models;

use App\Models\Concerns\TampilanKehadiran;
use App\Support\Penomoran;
use Illuminate\Database\Eloquent\Model;

/**
 * Absensi Diwakilkan: akun yang login mencatatkan kehadiran akun lain. Data ini tampil di riwayat akun
 * yang mewakili, dan kehadirannya tercatat di absensi akun yang diwakilkan (absensi_id), isinya selalu sama.
 * Data lama dengan nama yang diketik manual tidak memiliki absensi_id.
 */
class AbsensiWakil extends Model
{
    use TampilanKehadiran;

    protected $table = 'absensi_wakil';

    protected $fillable = [
        'kode_wakil',
        'jadwal_id',
        'absensi_id',
        'diwakili_oleh',
        'nama_lengkap',
        'tanggal_absensi',
        'jam_absensi',
        'status_kehadiran',
        'keterangan',
    ];

    protected static function booted(): void
    {
        static::updated(fn (AbsensiWakil $w) => $w->absensi_id && Absensi::whereKey($w->absensi_id)
            ->update($w->only(['status_kehadiran', 'jam_absensi', 'keterangan'])));
        static::deleted(fn (AbsensiWakil $w) => $w->absensi_id && Absensi::whereKey($w->absensi_id)->delete());
    }

    protected function casts(): array
    {
        return [
            'tanggal_absensi' => 'date',
            'jam_absensi' => 'datetime',
        ];
    }

    public function jadwal()
    {
        return $this->belongsTo(JadwalPengajian::class, 'jadwal_id');
    }

    /**
     * Akun yang mewakili / mencatatkan.
     */
    public function wakil()
    {
        return $this->belongsTo(User::class, 'diwakili_oleh');
    }

    /**
     * Kode wakil otomatis: WK-<singkatan nama yang diwakili>-<nomor urut 3 digit>, mis. WK-NA-001.
     */
    public static function buatKode(string $namaDiwakili): string
    {
        $nomor = Penomoran::berikutnya('kode_wakil', fn () => static::pluck('kode_wakil')
            ->map(fn ($kode) => Penomoran::nomorDariKode($kode))->max() ?? 0);

        return sprintf('WK-%s-%03d', User::singkatanNama($namaDiwakili), $nomor);
    }
}
