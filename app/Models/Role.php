<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Role hak akses. peran = jenis login (administrator / user), is_admin = semua halaman.
 */
class Role extends Model
{
    protected $fillable = ['nama', 'keterangan', 'peran', 'is_admin'];

    protected function casts(): array
    {
        return ['is_admin' => 'boolean'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }

    /** kunci halaman yang dicentang untuk role ini */
    public function halaman(): array
    {
        return DB::table('role_akses')->where('role_id', $this->id)->pluck('halaman')->all();
    }

    /** role bawaan untuk jenis login (akun lama / akun tanpa role) */
    public static function bawaan(string $peran): ?self
    {
        return static::where('peran', $peran)->orderByDesc('is_admin')->orderBy('id')->first();
    }
}
