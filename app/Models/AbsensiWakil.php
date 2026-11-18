<?php

namespace App\Models;

use App\Support\Penomoran;
use Illuminate\Database\Eloquent\Model;

/**
 * Absensi Diwakilkan: akun yang login mencatatkan kehadiran orang lain (nama diketik manual).
 * Data ini ikut tampil di riwayat & rekap akun yang mewakili.
 */
class AbsensiWakil extends Model
{
    protected $table = 'absensi_wakil';

    protected $fillable = [
        'kode_wakil',
        'jadwal_id',
        'diwakili_oleh',
        'nama_lengkap',
        'tanggal_absensi',
        'jam_absensi',
        'status_kehadiran',
        'keterangan',
    ];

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
