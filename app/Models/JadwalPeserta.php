<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPeserta extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'jadwal_peserta';

    protected $fillable = [
        'jadwal_id',
        'user_id',
    ];

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPengajian::class, 'jadwal_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
