<?php

namespace App\Http\Controllers\Administrator;

use App\Http\Controllers\Controller;
use App\Models\FaceTemplate;
use App\Models\JadwalPengajian;
use App\Models\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\HakAkses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Daftar akun — tampilan mengikuti halaman Pengguna dev.jwi.id (settings):
     * semua data dikirim sekaligus lalu diolah DataTables di browser.
     */
    public function index()
    {
        $users = User::query()
            ->with(HakAkses::tersedia() ? ['faceTemplate', 'roleAkses'] : ['faceTemplate'])
            ->withCount('absensi')
            ->orderBy('nama')
            ->get();

        return view('administrator.users.index', compact('users'));
    }

    /**
     * Halaman Register User terpisah (tombol "Tambah Akun").
     */
    public function create()
    {
        $roles = HakAkses::tersedia() ? Role::orderByDesc('is_admin')->orderBy('peran')->orderBy('nama')->get() : collect();

        return view('administrator.users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'nama' => trim((string) $request->input('nama')),
            'no_hp' => User::rapikanNoHp($request->input('no_hp')),
        ]);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150', 'unique:users,nama'],
            'no_hp' => ['required', 'regex:/^\+?[0-9]{8,15}$/', 'unique:users,no_hp'],
            'password' => ['required', 'confirmed', 'min:8'],
            // role hak akses (halaman Hak Akses); "role" lama tetap diterima: administrator / user
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'role' => ['required_without:role_id', 'nullable', Rule::in(['administrator', 'user'])],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi',
            'nama.unique' => 'Nama lengkap sudah digunakan oleh akun lain (nama digunakan untuk login).',
            'no_hp.required' => 'Nomor telepon wajib diisi',
            'no_hp.regex' => 'Nomor telepon hanya angka, 8-15 digit (boleh diawali +)',
            'no_hp.unique' => 'Nomor telepon sudah digunakan',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sama',
        ]);

        // jenis login (users.role) mengikuti role yang dipilih
        if (! empty($data['role_id'])) {
            $data['role'] = Role::find($data['role_id'])->peran;
        } else {
            unset($data['role_id']);
        }

        $user = User::create($data + ['status' => true]);

        ActivityLogger::tambah('users', $user, "Akun {$user->kode_pengguna} {$user->nama} ({$user->role}) ditambahkan.");

        return redirect()->route('administrator.users.index')
            ->with('success', "Akun {$user->nama} berhasil ditambahkan dengan kode {$user->kode_pengguna}.");
    }

    public function toggleStatus(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $lama = $user->getAttributes();
        $user->update(['status' => ! $user->status]);

        $label = $user->status ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLogger::ubah('users', $user, $lama, "Akun {$user->nama} {$label}.");

        return back()->with('success', "Akun {$user->nama} {$label}.");
    }

    /**
     * Hapus akun beserta data milik akun itu (wajah, keikutsertaan jadwal, absensi).
     * Log aktivitas tetap ada (user_id otomatis menjadi NULL).
     */
    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if (HakAkses::isAdmin($user) && User::where('role', 'administrator')->get()->filter(fn ($u) => HakAkses::isAdmin($u))->count() <= 1) {
            return back()->with('error', 'Administrator terakhir tidak dapat dihapus.');
        }

        $jumlahJadwal = JadwalPengajian::where('created_by', $user->id)->count();
        if ($jumlahJadwal > 0) {
            return back()->with('error', "{$user->nama} adalah pembuat {$jumlahJadwal} jadwal pengajian, jadi tidak dapat dihapus. Silakan nonaktifkan akun tersebut.");
        }

        $nama = $user->nama;
        $jumlahAbsensi = $user->absensi()->count();

        DB::transaction(function () use ($user) {
            // wajah orang lain yang dulu didaftarkan oleh akun ini dialihkan ke pemiliknya
            FaceTemplate::where('registered_by', $user->id)
                ->where('user_id', '!=', $user->id)
                ->update(['registered_by' => DB::raw('user_id')]);

            $user->faceTemplate()->delete();
            $user->absensi()->delete();
            $user->jadwalPeserta()->delete();
            $user->delete();
        });

        ActivityLogger::hapus('users', $user, "Akun {$nama} dihapus beserta {$jumlahAbsensi} data absensi.");

        return back()->with('success', "Akun {$nama} berhasil dihapus.");
    }

    public function resetFace(User $user)
    {
        if (! $user->faceTemplate) {
            return back()->with('error', "{$user->nama} belum mendaftarkan wajah.");
        }

        $template = $user->faceTemplate;
        $template->delete();

        ActivityLogger::hapus('face_templates', $template, "Face ID {$user->nama} direset oleh admin, user harus mendaftar ulang.");

        return back()->with('success', "Data wajah {$user->nama} dihapus. Pengguna dapat mendaftarkan wajah kembali.");
    }
}
