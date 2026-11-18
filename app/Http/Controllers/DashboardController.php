<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Absensi;
use App\Models\JadwalPengajian;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Dashboard administrator: kartu Waktu Sholat (dihitung di browser) & Jadwal Pengajian Mendatang.
     */
    public function administrator()
    {
        // hari ini & seterusnya (tanpa yang batal)
        $jadwalMendatang = JadwalPengajian::withCount('peserta')
            ->whereDate('tanggal', '>=', today())
            ->where('status', '!=', 'batal')
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->limit(10)
            ->get();

        return view('administrator.dashboard', compact('jadwalMendatang'));
    }

    public function user()
    {
        $user = Auth::user();

        $totalAbsensi = Absensi::where('user_id', $user->id)
            ->count();

        $totalTerlambat = Absensi::where('user_id', $user->id)
            ->where('status_kehadiran', 'terlambat')
            ->count();

        $totalJadwal = JadwalPengajian::whereHas(
            'peserta',
            function ($query) use ($user) {
                $query->where('user_id', $user->id);
            }
        )->count();

        $jadwalHariIni = JadwalPengajian::untukUser($user->id)
            ->where('status', 'aktif')
            ->whereDate('tanggal', today())
            ->orderBy('absensi_mulai')
            ->get();

        $sudahAbsen = Absensi::where('user_id', $user->id)
            ->whereIn('jadwal_id', $jadwalHariIni->pluck('id'))
            ->get()
            ->keyBy('jadwal_id');

        $riwayatAbsensi = Absensi::with('jadwal')
            ->where('user_id', $user->id)
            ->latest('jam_absensi')
            ->limit(5)
            ->get();

        $punyaWajah = $user->hasActiveFace();

        // kartu "Jadwal Pengajian Mendatang": jadwal milik jamaah ini, hari ini & seterusnya
        $jadwalMendatang = JadwalPengajian::untukUser($user->id)
            ->where('status', 'aktif')
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->limit(10)
            ->get();

        return view('user.dashboard', compact(
            'user',
            'totalAbsensi',
            'totalTerlambat',
            'totalJadwal',
            'jadwalHariIni',
            'sudahAbsen',
            'riwayatAbsensi',
            'punyaWajah',
            'jadwalMendatang'
        ));
    }
}
