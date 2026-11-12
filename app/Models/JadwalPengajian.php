
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalPengajian extends Model
{
    protected $table = 'jadwal_pengajian';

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
        'created_by'
    ];

    public function peserta()
    {
        return $this->hasMany(JadwalPeserta::class, 'jadwal_id');
    }

    public function absensi()
    {
        return $this->hasMany(Absensi::class, 'jadwal_id');
    }

    public function administrator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
