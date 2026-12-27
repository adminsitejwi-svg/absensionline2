<?php

namespace App\Http\Controllers\Administrator;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\AbsensiWakil;
use App\Models\JadwalPengajian;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AbsensiController extends Controller
{
    /**
     * Rekap Absensi (gaya Monthly Report dev.jwi.id): semua data dikirim sekaligus,
     * filter / cari / export (Copy, CSV, Excel, PDF) dikerjakan DataTables di browser.
     */
    public function index()
    {
        $absensi = Absensi::with(['user', 'jadwal', 'diwakilkan.wakil'])
            ->orderByDesc('tanggal_absensi')
            ->orderByDesc('jam_absensi')
            ->get();

        $wakil = AbsensiWakil::with(['wakil', 'jadwal'])
            ->latest('created_at')
            ->get();

        $daftarJadwal = JadwalPengajian::orderByDesc('tanggal')->get(['id', 'nama_pengajian', 'tanggal']);

        return view('administrator.absensi.index', compact('absensi', 'wakil', 'daftarJadwal'));
    }

    public function store(Request $request, JadwalPengajian $jadwal)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('jadwal_peserta', 'user_id')->where('jadwal_id', $jadwal->id)],
            'status_kehadiran' => ['required', Rule::in(['hadir', 'terlambat', 'izin', 'sakit'])],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'user_id.exists' => 'User bukan peserta jadwal ini.',
        ]);

        $absensi = Absensi::firstOrNew([
            'user_id' => $data['user_id'],
            'jadwal_id' => $jadwal->id,
        ]);

        $baru = ! $absensi->exists;
        $lama = $absensi->getAttributes();

        // Hadir <-> Terlambat: metode asal dipertahankan. Perubahan lain & catatan baru menjadi manual.
        $statusHadir = in_array($data['status_kehadiran'], ['hadir', 'terlambat'], true);
        // Absensi yang diwakilkan tetap tercatat diwakilkan.
        $metodeTetap = $absensi->exists && ($absensi->metode_absensi === 'diwakilkan' || $absensi->status_kehadiran === $data['status_kehadiran']
            || ($statusHadir && in_array($absensi->status_kehadiran, ['hadir', 'terlambat'], true)));

        $absensi->fill([
            'tanggal_absensi' => $jadwal->tanggal,
            'jam_absensi' => $statusHadir ? ($absensi->jam_absensi ?? now()) : null,
            'status_kehadiran' => $data['status_kehadiran'],
            'metode_absensi' => $metodeTetap ? $absensi->metode_absensi : 'manual',
            'confidence_score' => $metodeTetap ? $absensi->confidence_score : null,
            'liveness_status' => $metodeTetap ? $absensi->liveness_status : null,
            'keterangan' => $data['keterangan'] ?? $absensi->keterangan,
        ])->save();

        $nama = User::find($data['user_id'])?->nama;
        $keterangan = "{$nama} dicatat {$absensi->labelLengkap()} secara manual pada \"{$jadwal->nama_pengajian}\".";
        $baru
            ? ActivityLogger::tambah('absensi', $absensi, $keterangan)
            : ActivityLogger::ubah('absensi', $absensi, $lama, $keterangan);

        return back()->with('success', "Kehadiran {$nama} berhasil disimpan.");
    }

    public function destroy(Absensi $absensi)
    {
        $absensi->load('user', 'jadwal');
        $absensi->delete();

        ActivityLogger::hapus('absensi', $absensi, "Absensi {$absensi->user?->nama} pada \"{$absensi->jadwal?->nama_pengajian}\" dihapus.");

        return back()->with('success', 'Data absensi berhasil dihapus.');
    }

    /**
     * Dibuka dari Rekap Jadwal (_dari=jadwal) kembali ke tab Absensi Diwakilkan di sana, selain itu ke Rekap Absensi.
     */
    private function kembaliWakil(Request $request, AbsensiWakil $wakil)
    {
        return $request->input('_dari') === 'jadwal'
            ? redirect()->route('administrator.jadwal.show', [$wakil->jadwal_id, 'tab' => 'wakil'])
            : redirect()->route('administrator.absensi.index', ['tab' => 'wakil']);
    }

    /**
     * Admin mengubah absensi diwakilkan dari halaman Rekap (kode wakil & jadwal tetap).
     */
    public function updateWakil(Request $request, AbsensiWakil $wakil)
    {
        // nama dari akun tidak dapat diubah; hanya nama lama yang diketik manual
        $request->merge(['nama_lengkap' => $wakil->absensi_id ? $wakil->nama_lengkap
            : preg_replace('/\s+/', ' ', trim((string) $request->input('nama_lengkap')))]);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:150'],
            'status_kehadiran' => ['required', Rule::in(['hadir', 'terlambat', 'izin', 'sakit'])],
            'keterangan' => ['nullable', 'required_if:status_kehadiran,izin,sakit', 'string', 'max:500'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'keterangan.required_if' => 'Keterangan wajib diisi untuk Izin / Sakit.',
        ]);

        $ganda = AbsensiWakil::where('jadwal_id', $wakil->jadwal_id)
            ->whereKeyNot($wakil->id)
            ->whereRaw('LOWER(nama_lengkap) = ?', [mb_strtolower($data['nama_lengkap'])])
            ->exists();
        if ($ganda) {
            throw ValidationException::withMessages(['nama_lengkap' => 'Nama ini sudah dicatat (diwakilkan) pada jadwal tersebut.']);
        }

        $lama = $wakil->getAttributes();
        $hadir = in_array($data['status_kehadiran'], ['hadir', 'terlambat'], true);

        $wakil->fill([
            'nama_lengkap' => $data['nama_lengkap'],
            'status_kehadiran' => $data['status_kehadiran'],
            'jam_absensi' => $hadir ? ($wakil->jam_absensi ?? now()) : null,
            'keterangan' => isset($data['keterangan']) && trim($data['keterangan']) !== '' ? trim($data['keterangan']) : null,
        ])->save();

        ActivityLogger::ubah('absensi', $wakil, $lama, "Absensi diwakilkan {$wakil->kode_wakil} ({$wakil->nama_lengkap}) diubah oleh administrator.");

        return $this->kembaliWakil($request, $wakil)
            ->with('success', "Data {$wakil->kode_wakil} berhasil diperbarui.");
    }

    public function destroyWakil(Request $request, AbsensiWakil $wakil)
    {
        $wakil->load('jadwal');
        $wakil->delete();

        ActivityLogger::hapus('absensi', $wakil, "Absensi diwakilkan {$wakil->kode_wakil}: {$wakil->nama_lengkap} pada \"{$wakil->jadwal?->nama_pengajian}\" dihapus oleh administrator.");

        return $this->kembaliWakil($request, $wakil)
            ->with('success', "Data {$wakil->kode_wakil} ({$wakil->nama_lengkap}) berhasil dihapus.");
    }
}
