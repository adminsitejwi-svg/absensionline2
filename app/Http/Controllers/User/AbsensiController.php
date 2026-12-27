<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\AbsensiWakil;
use App\Models\JadwalPengajian;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;

/**
 * Absensi (form) untuk diri sendiri — dipakai jamaah (menu Absensi) dan
 * administrator (menu Absensi Saya).
 *
 * - Jamaah: hanya jadwal yang dia ikuti (peserta).
 * - Administrator: semua jadwal aktif; saat absen otomatis dicatat sebagai peserta
 *   agar namanya ikut tampil di rekap jadwal.
 */
class AbsensiController extends Controller
{
    /**
     * Awalan nama route sesuai role (user.absensi.* / administrator.absen.*).
     */
    public static function rute(User $user): string
    {
        return $user->isAdministrator() ? 'administrator.absen.' : 'user.absensi.';
    }

    /**
     * Daftar jadwal: hari ini & yang akan datang.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $jadwal = JadwalPengajian::query()
            ->when(! $user->isAdministrator(), fn ($q) => $q->untukUser($user->id))
            ->where('status', 'aktif')
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('absensi_mulai')
            ->get();

        $absensiUser = Absensi::where('user_id', $user->id)
            ->whereIn('jadwal_id', $jadwal->pluck('id'))
            ->get()
            ->keyBy('jadwal_id');

        return view('user.absensi.index', [
            'jadwal' => $jadwal,
            'absensiUser' => $absensiUser,
            'rute' => self::rute($user),
        ]);
    }

    /**
     * Form absensi: nama dari akun yang login, acara dari jadwal, jam kehadiran otomatis.
     */
    public function form(Request $request, JadwalPengajian $jadwal)
    {
        $user = $request->user();

        if ($pesan = $this->alasanTidakBolehAbsen($user, $jadwal)) {
            return redirect()->route(self::rute($user) . 'index')->with('error', $pesan);
        }

        return view('user.absensi.form', [
            'user' => $user,
            'jadwal' => $jadwal,
            'rute' => self::rute($user),
        ]);
    }

    /**
     * Simpan absensi. Nama, acara & jam tidak diambil dari isian form, tetapi dari
     * akun yang login, jadwal, dan jam server. Izin / Sakit wajib deskripsi dan tanpa jam.
     */
    public function store(Request $request, JadwalPengajian $jadwal)
    {
        $user = $request->user();

        if ($pesan = $this->alasanTidakBolehAbsen($user, $jadwal)) {
            return redirect()->route(self::rute($user) . 'index')->with('error', $pesan);
        }

        $data = $request->validate([
            'status' => ['required', 'in:hadir,izin,sakit'],
            'keterangan' => ['nullable', 'required_if:status,izin,sakit', 'string', 'max:500'],
        ], [
            'status.required' => 'Status kehadiran wajib dipilih.',
            'status.in' => 'Status hanya boleh Hadir, Izin, atau Sakit.',
            'keterangan.required_if' => 'Deskripsi wajib diisi untuk Izin / Sakit.',
            'keterangan.max' => 'Deskripsi maksimal 500 karakter.',
        ]);

        // administrator yang absen otomatis tercatat sebagai peserta jadwal ini
        if ($user->isAdministrator()) {
            $jadwal->pesertaUsers()->syncWithoutDetaching([$user->id]);
        }

        $sekarang = now();
        $hadir = $data['status'] === 'hadir';
        $status = $hadir ? $jadwal->tentukanStatusKehadiran($sekarang) : $data['status'];

        // createOrFirst: form yang terkirim dua kali bersamaan tetap hanya tercatat satu kali
        $absensi = Absensi::createOrFirst([
            'user_id' => $user->id,
            'jadwal_id' => $jadwal->id,
        ], [
            'tanggal_absensi' => $jadwal->tanggal,
            'jam_absensi' => $hadir ? $sekarang : null,
            'status_kehadiran' => $status,
            'metode_absensi' => 'form',
            'keterangan' => $hadir ? null : trim($data['keterangan']),
        ]);

        if (! $absensi->wasRecentlyCreated) {
            return redirect()->route(self::rute($user) . 'index')->with('error', 'Anda sudah tercatat absen pada jadwal ini.');
        }

        $label = $absensi->labelLengkap();
        $rincian = $hadir ? "pukul {$sekarang->format('H:i')}" : "dengan deskripsi: {$absensi->keterangan}";

        ActivityLogger::tambah('absensi', $absensi, "Absen {$label} pada \"{$jadwal->nama_pengajian}\" {$rincian}.");

        return redirect()->route(self::rute($user) . 'riwayat')
            ->with('success', "Absensi berhasil dicatat: {$label}" . ($hadir ? " pukul {$sekarang->format('H:i')}" : '') . '.');
    }

    public function riwayat(Request $request)
    {
        $user = $request->user();

        // semua data dikirim sekaligus lalu diolah DataTables (cari, urutan, halaman) di browser
        $riwayat = Absensi::with(['jadwal', 'diwakilkan.wakil'])
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal_absensi')
            ->orderByDesc('jam_absensi')
            ->get();

        // Jadwal yang sudah lewat tapi tidak ada absensinya (alpa) — hanya jadwal yang diikuti
        $tidakHadir = JadwalPengajian::untukUser($user->id)
            ->whereIn('status', ['aktif', 'selesai'])
            ->whereDoesntHave('absensi', fn ($q) => $q->where('user_id', $user->id))
            ->get()
            ->filter(fn (JadwalPengajian $j) => now()->gt($j->waktu('absensi_selesai')))
            ->sortByDesc('tanggal')
            ->values();

        // absen yang diwakilkan oleh akun ini untuk orang lain
        $wakil = AbsensiWakil::with('jadwal')
            ->where('diwakili_oleh', $user->id)
            ->get();

        return view('user.absensi.riwayat', [
            'riwayat' => $riwayat,
            'wakil' => $wakil,
            'tidakHadir' => $tidakHadir,
            'rute' => self::rute($user),
        ]);
    }

    private function alasanTidakBolehAbsen(User $user, JadwalPengajian $jadwal): ?string
    {
        // administrator boleh absen di jadwal aktif mana pun
        if (! $user->isAdministrator() && ! $jadwal->peserta()->where('user_id', $user->id)->exists()) {
            return 'Anda tidak terdaftar sebagai peserta jadwal ini.';
        }

        if (Absensi::where('user_id', $user->id)->where('jadwal_id', $jadwal->id)->exists()) {
            return 'Anda sudah tercatat absen pada jadwal ini.';
        }

        return match ($jadwal->statusJendelaAbsensi()) {
            'tidak_aktif' => 'Jadwal ini tidak aktif.',
            'belum_dibuka' => 'Absensi belum dibuka. Dibuka pukul ' . $jadwal->jam('absensi_mulai') . ' tanggal ' . $jadwal->tanggal->translatedFormat('d F Y') . '.',
            'ditutup' => 'Waktu absensi sudah ditutup.',
            default => null,
        };
    }
}
