<?php

namespace App\Models;

use App\Models\Concerns\TampilanKehadiran;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Absensi extends Model
{
    use HasFactory, TampilanKehadiran;

    protected $table = 'absensi';

    protected $fillable = [
        'user_id',
        'jadwal_id',
        'tanggal_absensi',
        'jam_absensi',
        'status_kehadiran',
        'metode_absensi',
        'confidence_score',
        'liveness_status',
        'keterangan',
    ];

    protected static function booted(): void
    {
        // perubahan absensi akun yang diwakilkan ikut ke data Absensi Diwakilkan
        static::updated(fn (Absensi $a) => AbsensiWakil::where('absensi_id', $a->id)
            ->update($a->only(['status_kehadiran', 'jam_absensi', 'keterangan'])));
    }

    protected function casts(): array
    {
        return [
            'tanggal_absensi' => 'date',
            'jam_absensi' => 'datetime',
            'confidence_score' => 'decimal:5',
            'liveness_status' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPengajian::class, 'jadwal_id');
    }

    /** data Absensi Diwakilkan bila absensi ini dicatat akun lain */
    public function diwakilkan(): HasOne
    {
        return $this->hasOne(AbsensiWakil::class, 'absensi_id');
    }

    protected function infoWakil(): ?string
    {
        if ($this->metode_absensi !== 'diwakilkan') {
            return null;
        }

        $nama = $this->diwakilkan?->wakil?->nama;

        return $nama ? "Diwakilkan oleh {$nama}" : 'Diwakilkan';
    }

    /**
     * Label metode untuk tampilan: Form (diisi sendiri) / Manual (dicatat administrator).
     * Face ID hanya untuk data lama, sebelum absensi memakai form.
     * Diwakilkan: dicatat akun lain lewat Absensi Diwakilkan.
     */
    public function labelMetode(): string
    {
        return match ($this->metode_absensi) {
            'form' => 'Form',
            'diwakilkan' => 'Diwakilkan',
            'face_recognition' => 'Face ID',
            default => 'Manual',
        };
    }
}
