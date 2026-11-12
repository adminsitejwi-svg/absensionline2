
<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Absensi;
use App\Models\JadwalPengajian;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function administrator()
    {
        $totalUser = User::where('role', 'user')
            ->where('status', 1)
            ->count();

        $totalJadwal = JadwalPengajian::count();

        $totalAbsensi = Absensi::count();

        $totalFace = User::where('role', 'user')
            ->whereHas('faceTemplate', function ($query) {
                $query->where('status', 1);
            })
            ->count();

        $jadwalTerbaru = JadwalPengajian::latest('tanggal')
            ->limit(5)
            ->get();

        return view('administrator.dashboard', compact(
            'totalUser',
            'totalJadwal',
            'totalAbsensi',
            'totalFace',
            'jadwalTerbaru'
        ));
    }

    public function user()
    {
        $user = Auth::user();

        $totalAbsensi = Absensi::where('user_id', $user->id)
            ->count();

        $totalJadwal = JadwalPengajian::whereHas(
            'peserta',
            function ($query) use ($user) {
                $query->where('user_id', $user->id);
            }
        )->count();

        $riwayatAbsensi = Absensi::with('jadwal')
            ->where('user_id', $user->id)
            ->latest('jam_absensi')
            ->limit(5)
            ->get();

        return view('user.dashboard', compact(
            'user',
            'totalAbsensi',
            'totalJadwal',
            'riwayatAbsensi'
        ));
    }
}
