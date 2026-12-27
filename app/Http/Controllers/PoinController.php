<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Poin;
use Illuminate\Http\Request;

/**
 * Peningkatan Poin milik akun yang login (jamaah & administrator).
 */
class PoinController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tahun = Poin::rapikanTahun($request->query('tahun'));

        // membuka halaman ini = sudah mengetahui poin terbaru, pemberitahuan ditutup
        if ($tahun === Poin::tahunBawaan() && Poin::baru($user)) {
            Poin::tandaiDilihat($user);
        }

        return view('poin.index', self::data($user, $tahun) + ['milikSendiri' => true]);
    }

    /** tombol tutup pada pemberitahuan poin */
    public function dilihat(Request $request)
    {
        Poin::tandaiDilihat($request->user());

        return back();
    }

    /** data halaman poin satu akun (juga dipakai administrator untuk melihat poin jamaah) */
    public static function data(User $user, int $tahun): array
    {
        $perBulan = Poin::kehadiran($tahun, $user->id)[$user->id] ?? [];

        return self::susun($user->nama, $tahun, $perBulan);
    }

    public static function susun(string $nama, int $tahun, array $perBulan): array
    {
        ksort($perBulan);

        return [
            'nama' => $nama,
            'tahun' => $tahun,
            'perBulan' => $perBulan,
            'perJenis' => $perJenis = Poin::perJenis($perBulan),
            'total' => Poin::gabung($perJenis),
        ];
    }
}
