<?php

namespace App\Http\Controllers\Administrator;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\AbsensiWakil;
use App\Models\JadwalPengajian;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Poin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JadwalController extends Controller
{
    /**
     * Semua jadwal dikirim sekaligus; cari, filter status & halaman diolah DataTables di browser.
     */
    public function index()
    {
        $jadwal = JadwalPengajian::query()
            ->with('administrator')
            ->withCount(['peserta', 'absensi as jumlah_hadir' => fn ($q) => $q->whereIn('status_kehadiran', ['hadir', 'terlambat'])])
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->get();

        return view('administrator.jadwal.index', compact('jadwal'));
    }

    public function create()
    {
        return view('administrator.jadwal.form', [
            'jadwal' => new JadwalPengajian([
                'tanggal' => now(),
                'status' => 'aktif',
            ]),
            'users' => $this->daftarUser(),
            'pesertaTerpilih' => [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $jadwal = DB::transaction(function () use ($data, $request) {
            $jadwal = JadwalPengajian::create($data + ['created_by' => $request->user()->id]);
            $jadwal->pesertaUsers()->sync($this->pesertaDariRequest($request));

            return $jadwal;
        });

        ActivityLogger::tambah('jadwal_pengajian', $jadwal, "Jadwal \"{$jadwal->nama_pengajian}\" dibuat.");

        return redirect()->route('administrator.jadwal.index')
            ->with('success', 'Jadwal pengajian berhasil dibuat.');
    }

    public function show(Request $request, JadwalPengajian $jadwal)
    {
        $jadwal->load('administrator');

        $absensi = Absensi::with('diwakilkan.wakil')->where('jadwal_id', $jadwal->id)->get()->keyBy('user_id');

        // absensi diwakilkan pada jadwal ini (dicatat akun lain)
        $wakil = AbsensiWakil::with('wakil')->where('jadwal_id', $jadwal->id)->latest('created_at')->get();

        $peserta = $jadwal->pesertaUsers()
            ->orderBy('nama')
            ->get()
            ->map(function (User $user) use ($absensi) {
                $user->setRelation('absensiJadwal', $absensi->get($user->id));

                return $user;
            });

        $rekap = [
            'peserta' => $peserta->count(),
            'hadir' => $absensi->where('status_kehadiran', 'hadir')->count(),
            'terlambat' => $absensi->where('status_kehadiran', 'terlambat')->count(),
            'izin' => $absensi->where('status_kehadiran', 'izin')->count(),
            'sakit' => $absensi->where('status_kehadiran', 'sakit')->count(),
        ];
        $rekap['belum'] = $peserta->filter(fn (User $u) => ! $u->absensiJadwal)->count();

        // Tab yang dibuka: ?tab=wakil (Absensi Diwakilkan, mis. setelah edit / hapus), selain itu Absensi Individu
        $tab = $request->query('tab') === 'wakil' ? 'wakil' : 'akun';

        return view('administrator.jadwal.show', compact('jadwal', 'peserta', 'rekap', 'wakil', 'tab'));
    }

    /**
     * Poin kehadiran khusus jadwal ini: semua peserta, akun yang absen, dan nama lama tanpa akun, poin tertinggi dulu.
     */
    public function poin(JadwalPengajian $jadwal)
    {
        $absensi = Absensi::with(['user', 'diwakilkan.wakil'])->where('jadwal_id', $jadwal->id)->get()->keyBy('user_id');

        $baris = $jadwal->pesertaUsers()->get()->concat($absensi->pluck('user')->filter())->unique('id')
            ->map(fn (User $u) => ['user_id' => $u->id, 'kode' => $u->kode_pengguna, 'nama' => $u->nama,
                'wakil' => $absensi->get($u->id)?->diwakilkan?->wakil?->nama, 'absensi' => $absensi->get($u->id)])
            ->concat(AbsensiWakil::with('wakil')->where('jadwal_id', $jadwal->id)->whereNull('absensi_id')->get()
                ->map(fn (AbsensiWakil $w) => ['user_id' => null, 'kode' => $w->kode_wakil, 'nama' => $w->nama_lengkap,
                    'wakil' => $w->wakil?->nama, 'absensi' => $w]))
            ->map(fn (array $b) => $b + ['status' => $s = $b['absensi']?->status_kehadiran, 'poin' => $s ? Poin::nilai($s) : 0])
            ->sortBy([['poin', 'desc'], fn ($a, $b) => (int) ! $a['status'] <=> (int) ! $b['status'], fn ($a, $b) => strcasecmp($a['nama'], $b['nama'])])
            ->values();

        return view('administrator.jadwal.poin', compact('jadwal', 'baris'));
    }

    public function edit(JadwalPengajian $jadwal)
    {
        return view('administrator.jadwal.form', [
            'jadwal' => $jadwal,
            'users' => $this->daftarUser(),
            'pesertaTerpilih' => $jadwal->peserta()->pluck('user_id')->all(),
        ]);
    }

    public function update(Request $request, JadwalPengajian $jadwal)
    {
        $data = $this->validasi($request);
        $peserta = $this->pesertaDariRequest($request);

        // Peserta yang sudah tercatat absensinya tidak boleh dihapus dari jadwal
        $sudahAbsen = $jadwal->absensi()->pluck('user_id')->all();
        $peserta = array_values(array_unique(array_merge($peserta, $sudahAbsen)));

        $lama = $jadwal->getAttributes();

        DB::transaction(function () use ($jadwal, $data, $peserta) {
            $jadwal->update($data);
            $jadwal->pesertaUsers()->sync($peserta);
        });

        ActivityLogger::ubah('jadwal_pengajian', $jadwal, $lama, "Jadwal \"{$jadwal->nama_pengajian}\" diperbarui.");

        return redirect()->route('administrator.jadwal.index')
            ->with('success', 'Jadwal pengajian berhasil diperbarui.');
    }

    public function destroy(JadwalPengajian $jadwal)
    {
        if ($jadwal->absensi()->exists() || AbsensiWakil::where('jadwal_id', $jadwal->id)->exists()) {
            return back()->with('error', 'Jadwal sudah memiliki data absensi. Silakan ubah statusnya menjadi "batal" atau "selesai".');
        }

        $nama = $jadwal->nama_pengajian;
        $jadwal->delete();

        ActivityLogger::hapus('jadwal_pengajian', $jadwal, "Jadwal \"{$nama}\" dihapus.");

        return redirect()->route('administrator.jadwal.index')
            ->with('success', 'Jadwal pengajian berhasil dihapus.');
    }

    private function validasi(Request $request): array
    {
        $request->validate([
            'nama_pengajian' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(JadwalPengajian::KATEGORI))],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'absensi_mulai' => ['required', 'date_format:H:i'],
            'batas_terlambat' => ['required', 'date_format:H:i', 'after_or_equal:absensi_mulai'],
            'absensi_selesai' => ['required', 'date_format:H:i', 'after_or_equal:batas_terlambat'],
            'lokasi' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string'],
            'status' => ['required', Rule::in(JadwalPengajian::STATUS)],
            'semua_peserta' => ['nullable', 'boolean'],
            'peserta' => ['required_without:semua_peserta', 'array'],
            'peserta.*' => ['integer', Rule::exists('users', 'id')],
        ], [
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'batas_terlambat.after_or_equal' => 'Batas terlambat harus sama/setelah absensi dibuka.',
            'absensi_selesai.after_or_equal' => 'Absensi ditutup harus sama/setelah batas terlambat.',
            'peserta.required_without' => 'Pilih minimal satu peserta atau centang "Semua akun aktif".',
        ], [
            'nama_pengajian' => 'nama pengajian',
            'kategori' => 'kategori kegiatan',
            'jam_mulai' => 'jam mulai',
            'jam_selesai' => 'jam selesai',
            'absensi_mulai' => 'absensi dibuka',
            'absensi_selesai' => 'absensi ditutup',
            'batas_terlambat' => 'batas terlambat',
        ]);

        return $request->only([
            'nama_pengajian', 'kategori', 'tanggal', 'jam_mulai', 'jam_selesai', 'absensi_mulai',
            'absensi_selesai', 'batas_terlambat', 'lokasi', 'keterangan', 'status',
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function pesertaDariRequest(Request $request): array
    {
        if ($request->boolean('semua_peserta')) {
            return User::where('status', true)->pluck('id')->all();
        }

        return array_map('intval', $request->input('peserta', []));
    }

    /**
     * Semua akun aktif (jamaah & administrator), sama dengan akun yang dapat login.
     */
    private function daftarUser()
    {
        return User::where('status', true)
            ->orderBy('nama')
            ->get();
    }
}
