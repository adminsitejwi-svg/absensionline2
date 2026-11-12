
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'email',
        'password',
        'role',
        'foto_profil',
        'status'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'boolean',
        ];
    }

    public function faceTemplate()
    {
        return $this->hasOne(FaceTemplate::class);
    }

    public function absensi()
    {
        return $this->hasMany(Absensi::class);
    }

    public function jadwalPeserta()
    {
        return $this->hasMany(JadwalPeserta::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function isAdministrator(): bool
    {
        return $this->role === 'administrator';
    }
}
