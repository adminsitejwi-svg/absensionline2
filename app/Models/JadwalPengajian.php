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

    /** kategori kegiatan; menentukan jenis poin kehadiran (lihat App\Support\Poin) */
    public const KATEGORI = ['desa' => 'Desa', 'daerah' => 'Daerah', 'kelompok' => 'Kelompok'];

    protected $attributes = ['kategori' => 'kelompok'];

    protected $fillable = [
        'nama_pengajian',
        'kategori',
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

    public function labelKategori(): string
    {
        return self::KATEGORI[$this->kategori] ?? ucfirst((string) $this->kategori);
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

    /**
     * Teks agenda siap tempel ke WhatsApp (tombol Copy di Jadwal Pengajian).
     */
    public function teksAgenda(): string
    {
        $tebal = fn (string $teks): string => '*' . trim(preg_replace('/\h/u', ' ', str_replace('*', '', $teks))) . '*';

        $baris = [
            '📅 *AGENDA MUDA-MUDI ' . mb_strtoupper($this->labelKategori()) . '* 📅',
            '',
            $tebal($this->nama_pengajian),
            '',
            '🗓️ : ' . $tebal($this->tanggal->locale('id')->translatedFormat('l, d/m/Y')),
            '⏰ : *' . str_replace(':', '.', $this->jam('jam_mulai')) . ' - selesai*',
            '🕌 : ' . $tebal($this->lokasi),
        ];

        if ($materi = $this->materiAgenda()) {
            $baris[] = '📚 : ' . $materi;
        }

        return implode("\n", [
            ...$baris,
            '',
            '_*Semoga Alloh paring Aman, Selamat, Lancar, Barokah*_',
            '*اَلْحَمْدُلِلّهِ جَزَاكُمُ اللّهُ خَيْرَا*',
        ]);
    }

    /**
     * Keterangan jadwal sebagai daftar materi: satu baris = satu poin. Bila ada baris berawalan "-",
     * baris tanpa "-" dianggap lanjutan poin di atasnya. Poin "Nb" tidak ditebalkan.
     */
    private function materiAgenda(): string
    {
        // \h: termasuk spasi khusus (non-breaking) dari teks hasil tempel, yang tidak dibuang trim()
        $semua = preg_split('/\R/u', preg_replace('/\h/u', ' ', str_replace('*', '', (string) $this->keterangan)));
        $semua = array_values(array_filter(array_map('trim', $semua), fn (string $b): bool => trim($b, '- ') !== ''));
        $adaPoin = (bool) preg_grep('/^-/', $semua);

        $hasil = '';
        $poin = 0;

        foreach ($semua as $urutan => $teks) {
            $lanjutan = $adaPoin && $urutan > 0 && ! str_starts_with($teks, '-');
            $teks = ltrim($teks, '- ');
            $isi = preg_match('/^nb\b/i', $teks) ? $teks : "*{$teks}*";

            if ($lanjutan) {
                $hasil .= "\n          {$isi}";

                continue;
            }

            // spasi pada baris kosong & awal poin mengikuti format pesan yang dipakai kelompok
            $hasil .= match ($poin++) {
                0 => "- {$isi}",
                1 => "\n     \n        - {$isi}",
                default => "\n      \n        - {$isi}",
            };
        }

        return $hasil;
    }

    public function scopeUntukUser($query, int $userId)
    {
        return $query->whereHas('peserta', fn ($q) => $q->where('user_id', $userId));
    }
}
