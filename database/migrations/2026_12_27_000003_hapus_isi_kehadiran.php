<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Halaman Isi Kehadiran dihapus: semua poin (Daerah, Desa, Kelompok) dihitung dari absensi.
 * Tabel isiannya (poin_kehadiran, poin_wakil) dihapus beserta datanya.
 *
 * poin_dilihat kini menyimpan jumlah poin (dahulu jumlah kehadiran), agar poin lama tidak diberitahukan lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        $poin = [];
        $absensi = DB::table('absensi')->join('jadwal_pengajian', 'jadwal_pengajian.id', '=', 'absensi.jadwal_id')
            ->whereIn('status_kehadiran', ['hadir', 'terlambat'])
            ->get(['user_id', 'tanggal_absensi', 'kategori', 'status_kehadiran']);
        foreach ($absensi as $a) {
            [$tahun, $bulan] = array_map('intval', explode('-', (string) $a->tanggal_absensi));
            $kunci = "{$tahun}-{$bulan}-{$a->kategori}";
            $poin[$a->user_id][$kunci] = ($poin[$a->user_id][$kunci] ?? 0) + ($a->status_kehadiran === 'hadir' ? 5 : 4);
        }

        foreach (DB::table('poin_dilihat')->get() as $b) {
            $data = [];
            foreach (json_decode($b->data, true) ?: [] as $kunci => $jumlah) {
                $data[$kunci] = min($jumlah * 5, $poin[$b->user_id][$kunci] ?? 0);
            }
            DB::table('poin_dilihat')->where('user_id', $b->user_id)->update(['data' => json_encode((object) array_filter($data))]);
        }

        Schema::dropIfExists('poin_wakil');
        Schema::dropIfExists('poin_kehadiran');
    }

    /** data isian yang sudah dihapus tidak dapat dikembalikan dari sini */
    public function down(): void {}
};
