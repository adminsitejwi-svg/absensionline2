<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Perhitungan Peningkatan Poin, seluruhnya otomatis dari absensi.
 *
 * - Nilai per kehadiran mengikuti status: On Time, Terlambat, Izin, Sakit (config('absensi.poin.nilai')).
 *   Izin & sakit tetap dihitung jumlahnya, tetapi tidak mendapat poin.
 * - Jenis poin (Daerah, Desa, Kelompok) mengikuti kategori jadwal (jadwal_pengajian.kategori).
 *
 * Akun yang mewakili dan akun yang diwakilkan masing-masing mendapat poin dari absensinya sendiri. Nama yang dahulu
 * diketik manual pada Absensi Diwakilkan (tanpa akun) dihitung terpisah lewat wakil().
 *
 * Total dihitung per tahun, sehingga setiap 1 Januari kembali ke 0 tanpa menghapus data tahun sebelumnya.
 *
 * Istilah: "sel" = jumlah absensi per status, mis. ['hadir' => 3, 'terlambat' => 1, 'izin' => 1].
 */
class Poin
{
    public const JENIS = ['daerah' => 'Daerah', 'desa' => 'Desa', 'kelompok' => 'Kelompok'];

    /** status_kehadiran => label */
    public const STATUS = ['hadir' => 'On Time', 'terlambat' => 'Terlambat', 'izin' => 'Izin', 'sakit' => 'Sakit'];

    public const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public static function nilai(string $status): int
    {
        return (int) config("absensi.poin.nilai.{$status}", 0);
    }

    /** penjelasan aturan untuk subjudul halaman */
    public static function aturan(): string
    {
        return 'On Time ' . self::nilai('hadir') . ' poin, Terlambat ' . self::nilai('terlambat')
            . ' poin, Izin dan Sakit tidak mendapat poin. Dihitung ulang dari 0 setiap awal tahun';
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
     * Absensi per akun: [user_id][bulan][jenis] => sel.
     */
    public static function kehadiran(int $tahun, ?int $userId = null): array
    {
        if ($tahun < self::mulaiTahun()) {
            return [];
        }

        $hasil = [];
        $absensi = DB::table('absensi')
            ->join('jadwal_pengajian', 'jadwal_pengajian.id', '=', 'absensi.jadwal_id')
            ->whereDate('tanggal_absensi', '>=', "{$tahun}-01-01")
            ->whereDate('tanggal_absensi', '<=', "{$tahun}-12-31")
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->get(['user_id', 'tanggal_absensi', 'status_kehadiran', 'kategori']);

        foreach ($absensi as $a) {
            $sel = &$hasil[$a->user_id][(int) substr((string) $a->tanggal_absensi, 5, 2)][$a->kategori];
            $sel[$a->status_kehadiran] = ($sel[$a->status_kehadiran] ?? 0) + 1;
            unset($sel);
        }

        return $hasil;
    }

    /** nama orang yang diwakilkan untuk dicocokkan: "Budi  Santoso" = "budi santoso" */
    public static function kunci(string $nama): string
    {
        return mb_strtolower(Str::squish($nama));
    }

    /**
     * Orang tanpa akun yang pernah diwakilkan beserta absensinya pada $tahun, urut nama.
     *
     * @return array<string, array{user_id: int, kunci: string, nama: string, perBulan: array}> kunci array: "user_id|kunci"
     */
    public static function wakil(int $tahun, ?int $userId = null): array
    {
        $hasil = [];
        $absensi = DB::table('absensi_wakil')
            ->join('jadwal_pengajian', 'jadwal_pengajian.id', '=', 'absensi_wakil.jadwal_id')
            ->whereNull('absensi_wakil.absensi_id')
            ->when($userId, fn ($q) => $q->where('diwakili_oleh', $userId))
            ->orderByDesc('absensi_wakil.id')
            ->get(['diwakili_oleh', 'nama_lengkap', 'tanggal_absensi', 'status_kehadiran', 'kategori']);

        foreach ($absensi as $a) {
            $kunci = self::kunci($a->nama_lengkap);
            $id = "{$a->diwakili_oleh}|{$kunci}";
            $hasil[$id] ??= ['user_id' => (int) $a->diwakili_oleh, 'kunci' => $kunci, 'nama' => Str::squish($a->nama_lengkap), 'perBulan' => []];

            [$tahunAbsensi, $bulan] = array_map('intval', explode('-', (string) $a->tanggal_absensi));
            if ($tahunAbsensi === $tahun && $tahun >= self::mulaiTahun()) {
                $sel = &$hasil[$id]['perBulan'][$bulan][$a->kategori];
                $sel[$a->status_kehadiran] = ($sel[$a->status_kehadiran] ?? 0) + 1;
                unset($sel);
            }
        }

        uasort($hasil, fn ($a, $b) => strcmp($a['kunci'], $b['kunci']));

        return $hasil;
    }

    /** poin satu sel */
    public static function poin(array $sel): int
    {
        $poin = 0;
        foreach ($sel as $status => $jumlah) {
            $poin += $jumlah * self::nilai($status);
        }

        return $poin;
    }

    /** jumlah hadir (on time + terlambat) satu sel */
    public static function hadir(array $sel): int
    {
        return ($sel['hadir'] ?? 0) + ($sel['terlambat'] ?? 0);
    }

    /** jumlahkan beberapa sel menjadi satu sel berisi semua status */
    public static function gabung(iterable $daftarSel): array
    {
        $hasil = array_fill_keys(array_keys(self::STATUS), 0);
        foreach ($daftarSel as $sel) {
            foreach ($sel as $status => $jumlah) {
                $hasil[$status] += $jumlah;
            }
        }

        return $hasil;
    }

    /** [bulan][jenis] => sel menjadi [jenis] => sel, semua jenis selalu ada */
    public static function perJenis(array $perBulan): array
    {
        $hasil = [];
        foreach (array_keys(self::JENIS) as $jenis) {
            $hasil[$jenis] = self::gabung(array_filter(array_column($perBulan, $jenis)));
        }

        return $hasil;
    }

    /**
     * Data grafik poin menurut jenis: [['nama' => .., 'kunci' => .., 'nilai' => [angka per kolom]], ...]
     * $kolom = kunci $data yang menjadi kolom grafik: 12 bulan (bawaan) atau daftar tahun.
     */
    public static function seriJenis(array $data, ?array $kolom = null): array
    {
        return array_map(fn ($jenis) => [
            'nama' => self::JENIS[$jenis],
            'kunci' => $jenis,
            'nilai' => array_map(fn ($k) => self::poin($data[$k][$jenis] ?? []), $kolom ?? range(1, 12)),
        ], array_keys(self::JENIS));
    }

    /** data grafik jumlah absensi menurut status (On Time, Terlambat, Izin, Sakit); $kolom seperti seriJenis() */
    public static function seriStatus(array $data, ?array $kolom = null): array
    {
        $total = array_map(fn ($k) => self::gabung($data[$k] ?? []), $kolom ?? range(1, 12));

        return array_map(fn ($status) => [
            'nama' => self::STATUS[$status],
            'kunci' => $status,
            'nilai' => array_column($total, $status),
        ], array_keys(self::STATUS));
    }

    /** total poin berjalan sampai bulan terakhir yang sudah lewat atau sudah berisi data */
    public static function kumulatif(array $perBulan, int $tahun): array
    {
        $sampai = $tahun < now()->year ? 12 : ($tahun === now()->year ? now()->month : 0);
        $sampai = max([$sampai, ...array_keys($perBulan)]);

        $total = 0;
        $hasil = [];
        for ($b = 1; $b <= $sampai; $b++) {
            $total += self::poin(self::gabung($perBulan[$b] ?? []));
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
                $tambah = self::poin($isi[$jenis]) - ($dilihat["{$tahun}-{$bulan}-{$jenis}"] ?? 0);
                if ($tambah > 0) {
                    $poin += $tambah;
                    $rincian[] = "Pengajian {$label} " . self::BULAN[$bulan] . " (+{$tambah})";
                }
            }
        }

        return $poin ? ['poin' => $poin, 'total' => self::poin(self::gabung(self::perJenis($perBulan))), 'rincian' => $rincian] : null;
    }

    /** tandai semua poin tahun ini sudah diketahui akun */
    public static function tandaiDilihat(User $user): void
    {
        $tahun = self::tahunBawaan();
        $data = [];
        foreach (self::kehadiran($tahun, $user->id)[$user->id] ?? [] as $bulan => $isi) {
            foreach ($isi as $jenis => $sel) {
                $data["{$tahun}-{$bulan}-{$jenis}"] = self::poin($sel);
            }
        }

        DB::table('poin_dilihat')->upsert([['user_id' => $user->id, 'data' => json_encode((object) $data)]], ['user_id'], ['data']);
    }
}
