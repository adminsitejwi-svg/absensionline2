<?php

namespace App\Http\Controllers\Administrator;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PoinController as PoinSaya;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Poin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Data Peningkatan Poin: grafik & rekap semua jamaah, serta pengisian kehadiran Pengajian Daerah & Desa.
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
                foreach ($isi as $j => $jumlah) {
                    $gabungan[$b][$j] = ($gabungan[$b][$j] ?? 0) + $jumlah;
                }
            }

            $perJenis = Poin::perJenis($perBulan);
            $hadir = array_sum($perJenis);

            // akun nonaktif hanya tampil bila memiliki poin
            if ($o['tampil'] || $hadir) {
                $rekap[] = $o + ['perJenis' => $perJenis, 'hadir' => $hadir, 'poin' => $hadir * Poin::nilai()];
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

    public function isi(Request $request)
    {
        $tahun = Poin::rapikanTahun($request->query('tahun'));
        $bulan = self::bulan($request) ?? ($tahun === now()->year ? now()->month : 1);
        $kehadiran = Poin::kehadiran($tahun);
        $jamaah = User::where('status', true)->orderBy('nama')->get(['id', 'nama', 'kode_pengguna']);

        // orang yang diwakilkan, dikelompokkan per akun yang mewakili (isi dropdown kolom Diwakilkan)
        $wakil = collect(Poin::wakil($tahun))->values()->map(fn ($w, $i) => $w + ['nomor' => $i])->groupBy('user_id');

        return view('administrator.poin.isi', compact('tahun', 'bulan', 'kehadiran', 'jamaah', 'wakil'));
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', Rule::in(Poin::daftarTahun())],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'jumlah' => ['required', 'array'],
            'jumlah.*' => ['array:' . implode(',', Poin::DIISI)],
            'jumlah.*.*' => ['nullable', 'integer', 'between:0,31'],
            'wakil' => ['nullable', 'array'],
            'wakil.*.akun' => ['required', 'integer'],
            'wakil.*.nama' => ['required', 'string', 'max:150'],
            'wakil.*.daerah' => ['nullable', 'integer', 'between:0,31'],
            'wakil.*.desa' => ['nullable', 'integer', 'between:0,31'],
        ], [
            'wakil.*.*.integer' => 'Jumlah kehadiran harus berupa angka bulat.',
            'wakil.*.*.between' => 'Jumlah kehadiran harus antara 0 dan 31.',
            'jumlah.*.*.integer' => 'Jumlah kehadiran harus berupa angka bulat.',
            'jumlah.*.*.between' => 'Jumlah kehadiran harus antara 0 dan 31.',
        ]);

        $tahun = (int) $data['tahun'];
        $bulan = (int) $data['bulan'];
        $nama = User::whereIn('id', array_keys($data['jumlah']))->pluck('nama', 'id');

        $perubahan = DB::transaction(function () use ($data, $tahun, $bulan, $nama) {
            $lama = DB::table('poin_kehadiran')->where('tahun', $tahun)->where('bulan', $bulan)->get()
                ->mapWithKeys(fn ($b) => ["{$b->user_id}-{$b->jenis}" => (int) $b->jumlah]);
            $simpan = [];
            $perubahan = [];

            foreach ($data['jumlah'] as $id => $isi) {
                if (! isset($nama[$id])) {
                    continue;
                }

                foreach ($isi as $jenis => $jumlah) {
                    $jumlah = (int) $jumlah;
                    $sebelum = $lama["{$id}-{$jenis}"] ?? 0;
                    if ($jumlah === $sebelum) {
                        continue;
                    }

                    $simpan[] = [
                        'user_id' => $id, 'jenis' => $jenis, 'tahun' => $tahun, 'bulan' => $bulan,
                        'jumlah' => $jumlah, 'created_at' => now(), 'updated_at' => now(),
                    ];
                    $perubahan[] = "{$nama[$id]} " . Poin::JENIS[$jenis] . " {$sebelum} menjadi {$jumlah}";
                }
            }

            if ($simpan) {
                DB::table('poin_kehadiran')->upsert($simpan, ['user_id', 'jenis', 'tahun', 'bulan'], ['jumlah', 'updated_at']);
            }

            // orang yang diwakilkan: hanya nama yang memang tercatat diwakilkan akun tersebut
            $daftar = Poin::wakil($tahun);
            $simpan = [];
            foreach ($data['wakil'] ?? [] as $w) {
                $orang = $daftar[$w['akun'] . '|' . Poin::kunci($w['nama'])] ?? null;
                if (! $orang) {
                    continue;
                }

                foreach (Poin::DIISI as $jenis) {
                    $jumlah = (int) ($w[$jenis] ?? 0);
                    $sebelum = $orang['perBulan'][$bulan][$jenis] ?? 0;
                    if ($jumlah === $sebelum) {
                        continue;
                    }

                    $simpan[] = [
                        'user_id' => $orang['user_id'], 'kunci' => $orang['kunci'], 'nama' => $orang['nama'], 'jenis' => $jenis,
                        'tahun' => $tahun, 'bulan' => $bulan, 'jumlah' => $jumlah, 'created_at' => now(), 'updated_at' => now(),
                    ];
                    $perubahan[] = "{$orang['nama']} (diwakilkan) " . Poin::JENIS[$jenis] . " {$sebelum} menjadi {$jumlah}";
                }
            }

            if ($simpan) {
                DB::table('poin_wakil')->upsert($simpan, ['user_id', 'kunci', 'jenis', 'tahun', 'bulan'], ['jumlah', 'updated_at']);
            }

            return $perubahan;
        });

        $periode = Poin::BULAN[$bulan] . ' ' . $tahun;
        $kembali = redirect()->route('administrator.poin.isi', ['tahun' => $tahun, 'bulan' => $bulan]);

        if (! $perubahan) {
            return $kembali->with('success', "Tidak ada perubahan kehadiran {$periode}.");
        }

        ActivityLogger::log('Ubah Peningkatan Poin', "Kehadiran {$periode}: " . implode(', ', $perubahan) . '.', null, [
            'aksi' => 'update',
            'halaman' => 'poin_kehadiran',
        ]);

        return $kembali->with('success', "Kehadiran {$periode} berhasil disimpan dan poin sudah diperbarui.");
    }

    private static function bulan(Request $request): ?int
    {
        $bulan = $request->integer('bulan');

        return isset(Poin::BULAN[$bulan]) ? $bulan : null;
    }
}
