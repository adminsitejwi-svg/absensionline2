<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Absensi Diwakilkan lama (nama diketik manual) dihubungkan ke akun dengan nama yang sama, sehingga tercatat
 * di riwayat akun tersebut. Dilewati bila tidak ada akun dengan nama itu atau akunnya sudah absen pada jadwal tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rapikan = fn ($nama) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $nama)));
        $akun = DB::table('users')->get(['id', 'nama'])->groupBy(fn ($u) => $rapikan($u->nama));

        foreach (DB::table('absensi_wakil')->whereNull('absensi_id')->orderBy('id')->get() as $w) {
            $cocok = $akun->get($rapikan($w->nama_lengkap));
            if ($cocok?->count() !== 1) {
                continue;
            }

            $kunci = ['user_id' => $cocok[0]->id, 'jadwal_id' => $w->jadwal_id];
            if (DB::table('absensi')->where($kunci)->exists()) {
                continue;
            }

            $id = DB::table('absensi')->insertGetId($kunci + [
                'tanggal_absensi' => $w->tanggal_absensi,
                'jam_absensi' => $w->jam_absensi,
                'status_kehadiran' => $w->status_kehadiran,
                'metode_absensi' => 'diwakilkan',
                'keterangan' => $w->keterangan,
                'created_at' => $w->created_at,
                'updated_at' => $w->updated_at,
            ]);
            DB::table('absensi_wakil')->where('id', $w->id)->update(['absensi_id' => $id, 'nama_lengkap' => $cocok[0]->nama]);
        }
    }

    /** absensi yang sudah tercatat di akun tetap dipertahankan */
    public function down(): void {}
};
