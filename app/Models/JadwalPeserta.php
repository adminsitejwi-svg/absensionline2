<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalPeserta extends Model
{
    public $timestamps = false;

    protected $table = 'jadwal_peserta';

    protected $fillable = [
        'jadwal_id',
        'user_id'
    ];

    public function jadwal()
    {
        return $this->belongsTo(JadwalPengajian::class, 'jadwal_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
