<?php

namespace App\Http\Controllers\Administrator;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PoinController as PoinSaya;
use App\Models\User;
use App\Support\Poin;
use Illuminate\Http\Request;

/**
 * Data Peningkatan Poin: grafik & rekap semua jamaah.
 */
class PoinController extends Controller
{
    public function index(Request $request)
    {
        $tahun = Poin::rapikanTahun($request->query('tahun'));
        $bulan = self::bulan($request);
        $jenis = isset(Poin::JENIS[(string) $request->string('jenis')]) ? (string) $request->string('jenis') : null;

        $kehadiran = Poin::kehadiran($tahun);
        $akun = User::orderBy('nama')->get(['id', 'nama', 'kode_pengguna', 'status'])->keyBy('id');

        // satu baris per akun, lalu satu baris per orang yang diwakilkan (poinnya terpisah dari akun)
        $orang = $akun->map(fn (User $u) => [
            'user' => $u, 'wakil' => null, 'nama' => $u->nama, 'perBulan' => $kehadiran[$u->id] ?? [], 'tampil' => $u->status,
        ])->values()->concat(collect(Poin::wakil($tahun))->values()->map(fn ($w) => [
            'user' => $akun[$w['user_id']], 'wakil' => $w['kunci'], 'nama' => $w['nama'], 'perBulan' => $w['perBulan'], 'tampil' => true,
        ]));

        $gabungan = [];
        $rekap = [];

        foreach ($orang as $o) {
            $perBulan = $o['perBulan'];
            if ($bulan) {
                $perBulan = array_intersect_key($perBulan, [$bulan => 1]);
            }
            if ($jenis) {
                $perBulan = array_map(fn ($isi) => array_intersect_key($isi, [$jenis => 1]), $perBulan);
            }

            foreach ($perBulan as $b => $isi) {
                foreach ($isi as $j => $sel) {
                    $gabungan[$b][$j] = Poin::gabung([$gabungan[$b][$j] ?? [], $sel]);
                }
            }

            $perJenis = Poin::perJenis($perBulan);
            $total = Poin::gabung($perJenis);

            // akun nonaktif hanya tampil bila memiliki absensi
            if ($o['tampil'] || array_sum($total)) {
                $rekap[] = $o + ['perJenis' => $perJenis, 'total' => $total, 'poin' => Poin::poin($total)];
            }
        }

        $rekap = collect($rekap)->sortByDesc('poin')->values();

        return view('administrator.poin.index', compact('tahun', 'bulan', 'jenis', 'rekap', 'gabungan'));
    }

    public function show(Request $request, User $user)
    {
        $tahun = Poin::rapikanTahun($request->query('tahun'));

        // ?wakil=<nama> : poin orang yang diwakilkan akun ini
        if ($request->filled('wakil')) {
            $wakil = Poin::wakil($tahun, $user->id)[$user->id . '|' . $request->string('wakil')] ?? abort(404);

            return view('poin.index', PoinSaya::susun($wakil['nama'], $tahun, $wakil['perBulan']) + ['milikSendiri' => false, 'diwakili' => $user->nama]);
        }

        return view('poin.index', PoinSaya::data($user, $tahun) + ['milikSendiri' => false]);
    }

    private static function bulan(Request $request): ?int
    {
        $bulan = $request->integer('bulan');

        return isset(Poin::BULAN[$bulan]) ? $bulan : null;
    }
}
