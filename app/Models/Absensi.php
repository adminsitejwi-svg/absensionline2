<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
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
        'keterangan'
    ];

    protected function casts(): array
    {
        return [
            'tanggal_absensi' => 'date',
            'jam_absensi' => 'datetime',
            'confidence_score' => 'decimal:5',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function jadwal()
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
