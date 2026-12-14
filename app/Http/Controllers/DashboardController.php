<?php

namespace App\Http\Controllers;

use App\Models\User;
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

    /**
     * Dashboard jamaah: kartu Waktu Sholat & Jadwal Pengajian Mendatang.
     */
    public function user()
    {
        $user = Auth::user();

        // kartu "Jadwal Pengajian Mendatang": jadwal milik jamaah ini, hari ini & seterusnya
        $jadwalMendatang = JadwalPengajian::untukUser($user->id)
            ->where('status', 'aktif')
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->limit(10)
            ->get();

        return view('user.dashboard', compact('user', 'jadwalMendatang'));
    }
}
