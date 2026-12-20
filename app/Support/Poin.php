<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Perhitungan Peningkatan Poin. Setiap kehadiran bernilai config('absensi.poin.nilai').
 *
 * - Daerah & Desa : jumlah kehadiran per bulan diisi administrator (tabel poin_kehadiran)
 * - Kelompok      : otomatis dari absensi berstatus hadir / terlambat (izin & sakit tidak mendapat poin)
 *
 * Orang yang diwakilkan (Absensi Diwakilkan) memiliki poin sendiri, tidak menambah poin akun yang mewakili.
 *
 * Total dihitung per tahun, sehingga setiap 1 Januari kembali ke 0 tanpa menghapus data tahun sebelumnya.
 */
class Poin
{
    public const JENIS = ['daerah' => 'Daerah', 'desa' => 'Desa', 'kelompok' => 'Kelompok'];

    /** jenis yang diisi administrator */
    public const DIISI = ['daerah', 'desa'];

    public const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public static function nilai(): int
    {
        return (int) config('absensi.poin.nilai');
    }

    public static function mulaiTahun(): int
    {
        return (int) config('absensi.poin.mulai_tahun');
    }

    /** tahun bawaan halaman: tahun berjalan, atau tahun pertama bila perhitungan belum dimulai */
    public static function tahunBawaan(): int
    {
        return max(now()->year, self::mulaiTahun());
    }

    /** pilihan tahun, terbaru dulu */
    public static function daftarTahun(): array
    {
        return range(self::tahunBawaan(), self::mulaiTahun());
    }

    public static function rapikanTahun(mixed $tahun): int
    {
        return is_numeric($tahun) && in_array((int) $tahun, self::daftarTahun(), true) ? (int) $tahun : self::tahunBawaan();
    }

    /**
     * Jumlah kehadiran: [user_id][bulan][jenis] => jumlah (hanya yang lebih dari 0).
     */
    public static function kehadiran(int $tahun, ?int $userId = null): array
    {
        $hasil = [];

        $diisi = DB::table('poin_kehadiran')->where('tahun', $tahun)->where('jumlah', '>', 0)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->get(['user_id', 'jenis', 'bulan', 'jumlah']);

        foreach ($diisi as $b) {
            $hasil[$b->user_id][(int) $b->bulan][$b->jenis] = (int) $b->jumlah;
        }

        if ($tahun >= self::mulaiTahun()) {
            $absensi = DB::table('absensi')
                ->whereDate('tanggal_absensi', '>=', "{$tahun}-01-01")
                ->whereDate('tanggal_absensi', '<=', "{$tahun}-12-31")
                ->whereIn('status_kehadiran', ['hadir', 'terlambat'])
                ->when($userId, fn ($q) => $q->where('user_id', $userId))
                ->get(['user_id', 'tanggal_absensi']);

            foreach ($absensi as $a) {
                $bulan = (int) substr((string) $a->tanggal_absensi, 5, 2);
                $hasil[$a->user_id][$bulan]['kelompok'] = ($hasil[$a->user_id][$bulan]['kelompok'] ?? 0) + 1;
            }
        }

        return $hasil;
    }

    /** nama orang yang diwakilkan untuk dicocokkan: "Budi  Santoso" = "budi santoso" */
    public static function kunci(string $nama): string
    {
        return mb_strtolower(Str::squish($nama));
    }

    /**
     * Orang yang pernah diwakilkan beserta kehadirannya pada $tahun, urut nama.
     *
     * @return array<string, array{user_id: int, kunci: string, nama: string, perBulan: array}> kunci array: "user_id|kunci"
     */
    public static function wakil(int $tahun, ?int $userId = null): array
    {
        $hasil = [];
        $orang = function (object $b, string $nama) use (&$hasil): string {
            $id = $b->user_id . '|' . self::kunci($nama);
            $hasil[$id] ??= ['user_id' => (int) $b->user_id, 'kunci' => self::kunci($nama), 'nama' => Str::squish($nama), 'perBulan' => []];

            return $id;
        };

        $absensi = DB::table('absensi_wakil')->when($userId, fn ($q) => $q->where('diwakili_oleh', $userId))
            ->orderByDesc('id')
            ->get(['diwakili_oleh as user_id', 'nama_lengkap', 'tanggal_absensi', 'status_kehadiran']);

        foreach ($absensi as $a) {
            $id = $orang($a, $a->nama_lengkap);
            [$tahunAbsensi, $bulan] = array_map('intval', explode('-', (string) $a->tanggal_absensi));
            if ($tahunAbsensi === $tahun && in_array($a->status_kehadiran, ['hadir', 'terlambat'], true)) {
                $hasil[$id]['perBulan'][$bulan]['kelompok'] = ($hasil[$id]['perBulan'][$bulan]['kelompok'] ?? 0) + 1;
            }
        }

        $diisi = DB::table('poin_wakil')->where('tahun', $tahun)->where('jumlah', '>', 0)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->get(['user_id', 'nama', 'jenis', 'bulan', 'jumlah']);

        foreach ($diisi as $b) {
            $hasil[$orang($b, $b->nama)]['perBulan'][(int) $b->bulan][$b->jenis] = (int) $b->jumlah;
        }

        uasort($hasil, fn ($a, $b) => strcmp($a['kunci'], $b['kunci']));

        return $hasil;
    }

    /** jumlah kehadiran per jenis dari [bulan][jenis]: ['daerah' => n, 'desa' => n, 'kelompok' => n] */
    public static function perJenis(array $perBulan): array
    {
        $hasil = array_fill_keys(array_keys(self::JENIS), 0);
        foreach ($perBulan as $isi) {
            foreach ($isi as $jenis => $jumlah) {
                $hasil[$jenis] += $jumlah;
            }
        }

        return $hasil;
    }

    /** data grafik poin per bulan: [['nama' => .., 'kunci' => .., 'nilai' => [12 angka]], ...] */
    public static function seriBulanan(array $perBulan): array
    {
        return array_map(fn ($jenis) => [
            'nama' => self::JENIS[$jenis],
            'kunci' => $jenis,
            'nilai' => array_map(fn ($b) => ($perBulan[$b][$jenis] ?? 0) * self::nilai(), range(1, 12)),
        ], array_keys(self::JENIS));
    }

    /** total poin berjalan sampai bulan terakhir yang sudah lewat atau sudah berisi data */
    public static function kumulatif(array $perBulan, int $tahun): array
    {
        $sampai = $tahun < now()->year ? 12 : ($tahun === now()->year ? now()->month : 0);
        $sampai = max([$sampai, ...array_keys($perBulan)]);

        $total = 0;
        $hasil = [];
        for ($b = 1; $b <= $sampai; $b++) {
            $total += array_sum($perBulan[$b] ?? []) * self::nilai();
            $hasil[] = $total;
        }

        return $hasil;
    }

    /**
     * Poin tahun ini yang belum diketahui akun.
     *
     * @return array{poin: int, total: int, rincian: array<int, string>}|null
     */
    public static function baru(User $user): ?array
    {
        $tahun = self::tahunBawaan();
        $perBulan = self::kehadiran($tahun, $user->id)[$user->id] ?? [];
        if (! $perBulan) {
            return null;
        }

        $dilihat = json_decode((string) DB::table('poin_dilihat')->where('user_id', $user->id)->value('data'), true) ?: [];
        ksort($perBulan);

        $poin = 0;
        $rincian = [];
        foreach ($perBulan as $bulan => $isi) {
            foreach (array_intersect_key(self::JENIS, $isi) as $jenis => $label) {
                $tambah = ($isi[$jenis] - ($dilihat["{$tahun}-{$bulan}-{$jenis}"] ?? 0)) * self::nilai();
                if ($tambah > 0) {
                    $poin += $tambah;
                    $rincian[] = "Pengajian {$label} " . self::BULAN[$bulan] . " (+{$tambah})";
                }
            }
        }

        return $poin ? ['poin' => $poin, 'total' => array_sum(self::perJenis($perBulan)) * self::nilai(), 'rincian' => $rincian] : null;
    }

    /** tandai semua poin tahun ini sudah diketahui akun */
    public static function tandaiDilihat(User $user): void
    {
        $tahun = self::tahunBawaan();
        $data = [];
        foreach (self::kehadiran($tahun, $user->id)[$user->id] ?? [] as $bulan => $isi) {
            foreach ($isi as $jenis => $jumlah) {
                $data["{$tahun}-{$bulan}-{$jenis}"] = $jumlah;
            }
        }

        DB::table('poin_dilihat')->upsert([['user_id' => $user->id, 'data' => json_encode((object) $data)]], ['user_id'], ['data']);
    }
}
