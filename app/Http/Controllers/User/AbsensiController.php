<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\AbsensiWakil;
use App\Models\JadwalPengajian;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\FaceMatcher;
use Illuminate\Http\Request;

/**
 * Absensi Face ID untuk diri sendiri — dipakai jamaah (menu Absensi) dan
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
            'punyaWajah' => $user->hasActiveFace(),
            'rute' => self::rute($user),
        ]);
    }

    public function scan(Request $request, JadwalPengajian $jadwal)
    {
        $user = $request->user();

        // halaman bisa dibuka tanpa wajah terdaftar (untuk Izin / Sakit);
        // pilihan Hadir (Face ID) dinonaktifkan bila wajah belum terdaftar
        if ($pesan = $this->alasanTidakBolehAbsen($user, $jadwal, butuhWajah: false)) {
            return redirect()->route(self::rute($user) . 'index')->with('error', $pesan);
        }

        return view('user.absensi.scan', [
            'jadwal' => $jadwal,
            'rute' => self::rute($user),
            'punyaWajah' => $user->hasActiveFace(),
        ]);
    }

    /**
     * Izin / Sakit dari halaman Scan Absensi: tanpa Face ID, wajib keterangan.
     * Tercatat dengan metode manual (Face ID khusus untuk yang hadir).
     */
    public function storeIzin(Request $request, JadwalPengajian $jadwal)
    {
        $user = $request->user();

        if ($pesan = $this->alasanTidakBolehAbsen($user, $jadwal, butuhWajah: false)) {
            return redirect()->route(self::rute($user) . 'index')->with('error', $pesan);
        }

        $data = $request->validate([
            'status' => ['required', 'in:izin,sakit'],
            'keterangan' => ['required', 'string', 'max:500'],
        ], [
            'status.in' => 'Status hanya boleh Izin atau Sakit.',
            'keterangan.required' => 'Keterangan wajib diisi untuk Izin / Sakit.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
        ]);

        // administrator yang mengajukan otomatis tercatat sebagai peserta jadwal ini
        if ($user->isAdministrator()) {
            $jadwal->pesertaUsers()->syncWithoutDetaching([$user->id]);
        }

        $absensi = Absensi::create([
            'user_id' => $user->id,
            'jadwal_id' => $jadwal->id,
            'tanggal_absensi' => $jadwal->tanggal,
            'jam_absensi' => null,
            'status_kehadiran' => $data['status'],
            'metode_absensi' => 'manual',
            'keterangan' => trim($data['keterangan']),
        ]);

        $label = $data['status'] === 'sakit' ? 'Sakit' : 'Izin';

        ActivityLogger::tambah('absensi', $absensi, "Mengajukan {$label} pada \"{$jadwal->nama_pengajian}\": {$absensi->keterangan}");

        return redirect()->route(self::rute($user) . 'riwayat')
            ->with('success', "{$label} berhasil dicatat untuk \"{$jadwal->nama_pengajian}\".");
    }

    public function store(Request $request, JadwalPengajian $jadwal)
    {
        $user = $request->user();

        if ($pesan = $this->alasanTidakBolehAbsen($user, $jadwal)) {
            return response()->json(['message' => $pesan], 422);
        }

        $data = $request->validate([
            'descriptor' => ['required', 'array', 'size:' . FaceMatcher::DIMENSI],
            'descriptor.*' => ['required', 'numeric', 'between:-1,1'],
            'liveness' => ['required', 'accepted'],
        ], [
            'liveness.accepted' => 'Verifikasi posisi wajah di dalam oval belum berhasil. Silakan ulangi.',
        ]);

        $template = $user->faceTemplate->face_encoding;
        $jarak = FaceMatcher::jarak($data['descriptor'], $template);

        if ($jarak >= FaceMatcher::threshold()) {
            ActivityLogger::log(
                'Absensi Gagal',
                "Wajah tidak cocok pada \"{$jadwal->nama_pengajian}\" (jarak " . round($jarak, 3) . ').'
            );

            return response()->json([
                'message' => 'Wajah tidak cocok dengan data terdaftar. Pastikan pencahayaan cukup lalu coba lagi.',
                'skor' => FaceMatcher::skor($jarak),
            ], 422);
        }

        // administrator yang absen otomatis tercatat sebagai peserta jadwal ini
        if ($user->isAdministrator()) {
            $jadwal->pesertaUsers()->syncWithoutDetaching([$user->id]);
        }

        $sekarang = now();
        $status = $jadwal->tentukanStatusKehadiran($sekarang);

        $absensi = Absensi::create([
            'user_id' => $user->id,
            'jadwal_id' => $jadwal->id,
            'tanggal_absensi' => $jadwal->tanggal,
            'jam_absensi' => $sekarang,
            'status_kehadiran' => $status,
            'metode_absensi' => 'face_recognition',
            'confidence_score' => FaceMatcher::skor($jarak),
            'liveness_status' => true,
        ]);

        ActivityLogger::tambah('absensi', $absensi, "Absen {$status} (Face ID) pada \"{$jadwal->nama_pengajian}\" pukul {$sekarang->format('H:i')}.");

        session()->flash('success', 'Absensi berhasil dicatat: ' . ucfirst($status) . ' pukul ' . $sekarang->format('H:i') . '.');

        return response()->json([
            'message' => 'Absensi berhasil!',
            'status' => $status,
            'jam' => $absensi->jam_absensi->format('H:i:s'),
            'skor' => $absensi->confidence_score,
            'redirect' => route(self::rute($user) . 'riwayat'),
        ]);
    }

    public function riwayat(Request $request)
    {
        $user = $request->user();

        // semua data dikirim sekaligus lalu diolah DataTables (cari, urutan, halaman) di browser
        $riwayat = Absensi::with('jadwal')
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

        // absen yang diwakilkan oleh akun ini (nama diketik manual)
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

    /**
     * @param  bool  $butuhWajah  true untuk absen Hadir (Face ID); Izin / Sakit tidak butuh wajah
     */
    private function alasanTidakBolehAbsen(User $user, JadwalPengajian $jadwal, bool $butuhWajah = true): ?string
    {
        // administrator boleh absen di jadwal aktif mana pun
        if (! $user->isAdministrator() && ! $jadwal->peserta()->where('user_id', $user->id)->exists()) {
            return 'Anda tidak terdaftar sebagai peserta jadwal ini.';
        }

        if ($butuhWajah && ! $user->hasActiveFace()) {
            return 'Anda belum mendaftarkan wajah. Silakan daftar wajah terlebih dahulu di menu Profile.';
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
