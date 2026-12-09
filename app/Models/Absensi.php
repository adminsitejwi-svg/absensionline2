<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absensi extends Model
{
    use HasFactory;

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

    /**
     * Label metode untuk tampilan: Face ID / Manual.
     * (Absensi diwakilkan disimpan terpisah di tabel absensi_wakil.)
     */
    public function labelMetode(): string
    {
        return $this->metode_absensi === 'face_recognition' ? 'Face ID' : 'Manual';
    }
}
