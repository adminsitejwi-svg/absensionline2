<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalPengajian extends Model
{
    use HasFactory;

    protected $table = 'jadwal_pengajian';

    public const STATUS = ['draft', 'aktif', 'selesai', 'batal'];

    protected $fillable = [
        'nama_pengajian',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'absensi_mulai',
        'absensi_selesai',
        'batas_terlambat',
        'lokasi',
        'keterangan',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(JadwalPeserta::class, 'jadwal_id');
    }

    public function pesertaUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'jadwal_peserta', 'jadwal_id', 'user_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'jadwal_id');
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Gabungkan tanggal jadwal dengan kolom jam (H:i:s) menjadi Carbon.
     */
    public function waktu(string $kolom): Carbon
    {
        return Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->{$kolom});
    }

    public function jam(string $kolom): string
    {
        return substr((string) $this->{$kolom}, 0, 5);
    }

    /**
     * Status jendela absensi terhadap waktu sekarang:
     * belum_dibuka | dibuka | ditutup | tidak_aktif
     */
    public function statusJendelaAbsensi(?Carbon $sekarang = null): string
    {
        $sekarang ??= now();

        if ($this->status !== 'aktif') {
            return 'tidak_aktif';
        }

        if ($sekarang->lt($this->waktu('absensi_mulai'))) {
            return 'belum_dibuka';
        }

        if ($sekarang->gt($this->waktu('absensi_selesai'))) {
            return 'ditutup';
        }

        return 'dibuka';
    }

    public function absensiDibuka(?Carbon $sekarang = null): bool
    {
        return $this->statusJendelaAbsensi($sekarang) === 'dibuka';
    }

    /**
     * Hadir jika absen sampai batas terlambat, selebihnya terlambat.
     */
    public function tentukanStatusKehadiran(?Carbon $waktuAbsen = null): string
    {
        $waktuAbsen ??= now();

        return $waktuAbsen->lte($this->waktu('batas_terlambat')) ? 'hadir' : 'terlambat';
    }

    public function scopeUntukUser($query, int $userId)
    {
        return $query->whereHas('peserta', fn ($q) => $q->where('user_id', $userId));
    }
}
