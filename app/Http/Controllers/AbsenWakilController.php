<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\AbsensiWakil;
use App\Models\JadwalPengajian;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Absensi Diwakilkan (admin & jamaah): pengguna yang login mencatatkan kehadiran akun lain
 * (Hadir / Izin / Sakit) yang belum absen pada jadwal tersebut.
 * Setiap data mendapat kode wakil otomatis (WK-<singkatan>-001), tampil di riwayat akun yang mewakili
 * (tabel absensi_wakil), dan tercatat sebagai absensi akun yang diwakilkan (tabel absensi).
 */
class AbsenWakilController extends Controller
{
    public static function rute(User $user): string
    {
        return $user->isAdministrator() ? 'administrator.wakil.' : 'user.wakil.';
    }

    /**
     * Daftar absen yang pernah diwakilkan oleh pengguna ini.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $data = AbsensiWakil::with('jadwal')
            ->where('diwakili_oleh', $user->id)
            ->latest('created_at')
            ->latest('id')
            ->get();

        return view('wakil.index', [
            'data' => $data,
            'rute' => self::rute($user),
        ]);
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $jadwal = $this->jadwalTersedia();

        return view('wakil.create', [
            'jadwal' => $jadwal,
            // jadwal mana yang absensinya sedang dibuka (Hadir hanya boleh saat dibuka)
            'buka' => $jadwal->mapWithKeys(fn (JadwalPengajian $j) => [$j->id => $j->absensiDibuka()]),
            'akun' => $jadwal->mapWithKeys(fn (JadwalPengajian $j) => [
                $j->id => $this->akunBelumAbsen($j, $user)->map->only(['id', 'nama', 'kode_pengguna'])->values(),
            ]),
            'rute' => self::rute($user),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'jadwal_id' => ['required', 'integer', Rule::exists('jadwal_pengajian', 'id')],
            'user_id' => ['required', 'integer'],
            'status' => ['required', Rule::in(['hadir', 'izin', 'sakit'])],
            'keterangan' => ['nullable', 'required_unless:status,hadir', 'string', 'max:500'],
        ], [
            'jadwal_id.required' => 'Pilih jadwal pengajian.',
            'user_id.required' => 'Pilih nama lengkap yang diwakili.',
            'status.required' => 'Pilih status kehadiran.',
            'keterangan.required_unless' => 'Keterangan wajib diisi untuk Izin / Sakit.',
        ]);

        $jadwal = JadwalPengajian::findOrFail($data['jadwal_id']);
        $jendela = $jadwal->statusJendelaAbsensi();

        if (! in_array($jendela, ['belum_dibuka', 'dibuka'], true)) {
            throw ValidationException::withMessages(['jadwal_id' => 'Jadwal ini tidak aktif atau waktu absensinya sudah ditutup.']);
        }

        if ($data['status'] === 'hadir' && $jendela !== 'dibuka') {
            throw ValidationException::withMessages(['status' => 'Status Hadir hanya bisa dicatat saat waktu absensi dibuka.']);
        }

        $diwakili = $this->akunBelumAbsen($jadwal, $user)->firstWhere('id', (int) $data['user_id']);
        $tidakTersedia = fn () => ValidationException::withMessages(['user_id' => 'Akun ini sudah tercatat absen atau bukan peserta jadwal tersebut.']);
        if (! $diwakili) {
            throw $tidakTersedia();
        }

        $sekarang = now();
        $hadir = $data['status'] === 'hadir';

        $wakil = DB::transaction(function () use ($data, $jadwal, $user, $diwakili, $sekarang, $hadir, $tidakTersedia) {
            $isi = [
                'tanggal_absensi' => $jadwal->tanggal,
                'jam_absensi' => $hadir ? $sekarang : null,
                'status_kehadiran' => $hadir ? $jadwal->tentukanStatusKehadiran($sekarang) : $data['status'],
                'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: null,
            ];

            // sama seperti absen sendiri: administrator otomatis tercatat sebagai peserta
            if ($diwakili->isAdministrator()) {
                $jadwal->pesertaUsers()->syncWithoutDetaching([$diwakili->id]);
            }

            $absensi = Absensi::createOrFirst(
                ['user_id' => $diwakili->id, 'jadwal_id' => $jadwal->id],
                $isi + ['metode_absensi' => 'diwakilkan'],
            );
            // akun tersebut absen sendiri pada saat yang bersamaan
            if (! $absensi->wasRecentlyCreated) {
                throw $tidakTersedia();
            }

            return AbsensiWakil::create($isi + [
                'kode_wakil' => AbsensiWakil::buatKode($diwakili->nama),
                'jadwal_id' => $jadwal->id,
                'absensi_id' => $absensi->id,
                'diwakili_oleh' => $user->id,
                'nama_lengkap' => $diwakili->nama,
            ]);
        });

        ActivityLogger::tambah('absensi', $wakil, "Absensi diwakilkan {$wakil->kode_wakil}: {$wakil->nama_lengkap} dicatat {$wakil->labelLengkap()} pada \"{$jadwal->nama_pengajian}\".");

        return redirect()->route(self::rute($user) . 'index')
            ->with('success', "Absensi {$wakil->nama_lengkap} berhasil dicatat {$wakil->labelLengkap()} dengan kode {$wakil->kode_wakil}.");
    }

    /**
     * Form edit: jadwal & akun tetap, status / keterangan bisa diubah (nama hanya untuk data lama yang diketik manual). Kode wakil tidak berubah.
     */
    public function edit(Request $request, AbsensiWakil $wakil)
    {
        $this->pastikanMilik($request, $wakil);
        $wakil->load('jadwal');

        return view('wakil.create', [
            'item' => $wakil,
            'jadwal' => collect([$wakil->jadwal])->filter(),
            // Hadir boleh dipilih bila absensi sedang dibuka atau datanya memang sudah Hadir
            'buka' => [$wakil->jadwal_id => ($wakil->jadwal?->absensiDibuka() ?? false) || $this->sudahHadir($wakil)],
            'rute' => self::rute($request->user()),
        ]);
    }

    public function update(Request $request, AbsensiWakil $wakil)
    {
        $this->pastikanMilik($request, $wakil);
        if ($wakil->absensi_id) {
            $request->merge(['nama_lengkap' => $wakil->nama_lengkap]);
        }
        $data = $this->validasi($request);
        $jadwal = $wakil->jadwal;

        if ($data['status'] === 'hadir' && ! $this->sudahHadir($wakil) && ! $jadwal?->absensiDibuka()) {
            throw ValidationException::withMessages(['status' => 'Status Hadir hanya bisa dicatat saat waktu absensi dibuka.']);
        }

        $this->cekNamaGanda($wakil->jadwal_id, $data['nama_lengkap'], $wakil->id);

        $lama = $wakil->getAttributes();

        if ($data['status'] === 'hadir') {
            if (! $this->sudahHadir($wakil)) {
                $sekarang = now();
                $wakil->status_kehadiran = $jadwal->tentukanStatusKehadiran($sekarang);
                $wakil->jam_absensi = $sekarang;
            }
        } else {
            $wakil->status_kehadiran = $data['status'];
            $wakil->jam_absensi = null;
        }

        $wakil->nama_lengkap = $data['nama_lengkap'];
        $wakil->keterangan = isset($data['keterangan']) && trim($data['keterangan']) !== '' ? trim($data['keterangan']) : null;
        $wakil->save();

        ActivityLogger::ubah('absensi', $wakil, $lama, "Absensi diwakilkan {$wakil->kode_wakil} ({$wakil->nama_lengkap}) diubah.");

        return redirect()->route(self::rute($request->user()) . 'index')
            ->with('success', "Data {$wakil->kode_wakil} berhasil diperbarui.");
    }

    public function destroy(Request $request, AbsensiWakil $wakil)
    {
        $this->pastikanMilik($request, $wakil);
        $wakil->load('jadwal');
        $wakil->delete();

        ActivityLogger::hapus('absensi', $wakil, "Absensi diwakilkan {$wakil->kode_wakil}: {$wakil->nama_lengkap} pada \"{$wakil->jadwal?->nama_pengajian}\" dihapus.");

        return redirect()->route(self::rute($request->user()) . 'index')
            ->with('success', "Data {$wakil->kode_wakil} ({$wakil->nama_lengkap}) berhasil dihapus.");
    }

    /**
     * Hanya akun yang mencatat (mewakili) yang boleh melihat, mengubah & menghapus datanya.
     */
    private function pastikanMilik(Request $request, AbsensiWakil $wakil): void
    {
        abort_unless($wakil->diwakili_oleh === $request->user()->id, 403, 'Data ini dicatat oleh akun lain.');
    }

    private function sudahHadir(AbsensiWakil $wakil): bool
    {
        return in_array($wakil->status_kehadiran, ['hadir', 'terlambat'], true);
    }

    private function validasi(Request $request): array
    {
        $request->merge(['nama_lengkap' => preg_replace('/\s+/', ' ', trim((string) $request->input('nama_lengkap')))]);

        return $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:150'],
            'status' => ['required', Rule::in(['hadir', 'izin', 'sakit'])],
            'keterangan' => ['nullable', 'required_unless:status,hadir', 'string', 'max:500'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap orang yang diwakili wajib diisi.',
            'nama_lengkap.min' => 'Nama lengkap minimal 3 huruf.',
            'status.required' => 'Pilih status kehadiran.',
            'keterangan.required_unless' => 'Keterangan wajib diisi untuk Izin / Sakit.',
        ]);
    }

    /**
     * Nama yang sama (huruf besar/kecil tidak dibedakan) tidak boleh dicatat dua kali pada jadwal yang sama.
     */
    private function cekNamaGanda(int $jadwalId, string $nama, ?int $kecualiId = null): void
    {
        $sudahAda = AbsensiWakil::where('jadwal_id', $jadwalId)
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))
            ->whereRaw('LOWER(nama_lengkap) = ?', [mb_strtolower($nama)])
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages(['nama_lengkap' => 'Nama ini sudah dicatat (diwakilkan) pada jadwal tersebut.']);
        }
    }

    /**
     * Akun aktif yang boleh absen pada jadwal ini (peserta & administrator) dan belum tercatat, selain akun yang mewakili.
     */
    private function akunBelumAbsen(JadwalPengajian $jadwal, User $kecuali): Collection
    {
        $namaDicatat = AbsensiWakil::where('jadwal_id', $jadwal->id)->pluck('nama_lengkap')->map(fn ($n) => mb_strtolower($n));

        return User::where('status', true)
            ->whereKeyNot($kecuali->id)
            ->where(fn ($q) => $q->where('role', 'administrator')->orWhereIn('id', $jadwal->peserta()->select('user_id')))
            ->whereNotIn('id', $jadwal->absensi()->select('user_id'))
            ->orderBy('nama')
            ->get()
            ->reject(fn (User $u) => $namaDicatat->contains(mb_strtolower($u->nama)))
            ->values();
    }

    /**
     * Jadwal aktif yang waktu absensinya belum ditutup.
     */
    private function jadwalTersedia(): Collection
    {
        return JadwalPengajian::where('status', 'aktif')
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('absensi_mulai')
            ->get()
            ->filter(fn (JadwalPengajian $j) => in_array($j->statusJendelaAbsensi(), ['belum_dibuka', 'dibuka'], true))
            ->values();
    }
}
