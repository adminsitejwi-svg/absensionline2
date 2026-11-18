<?php

namespace App\Http\Controllers;

use App\Models\FaceTemplate;
use App\Support\ActivityLogger;
use App\Support\FaceMatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Halaman Profile untuk semua role: lihat & ubah data akun, ganti password,
 * dan mendaftarkan wajah (Face ID).
 */
class ProfileController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->loadCount('absensi');

        $rekap = $user->absensi()
            ->selectRaw('status_kehadiran, COUNT(*) as jumlah')
            ->groupBy('status_kehadiran')
            ->pluck('jumlah', 'status_kehadiran');

        return view('profile.index', [
            'user' => $user,
            'faceTemplate' => $user->faceTemplate,
            'jumlahSampel' => config('absensi.face_samples'),
            'rekap' => $rekap,
            'jumlahJadwal' => $user->jadwal()->count(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $request->merge([
            'nama' => trim((string) $request->input('nama')),
            'no_hp' => \App\Models\User::rapikanNoHp($request->input('no_hp')),
        ]);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150', Rule::unique('users', 'nama')->ignore($user->id)],
            'no_hp' => ['required', 'regex:/^\+?[0-9]{8,15}$/', Rule::unique('users', 'no_hp')->ignore($user->id)],
        ], [
            'nama.unique' => 'Nama lengkap sudah digunakan oleh akun lain (nama digunakan untuk login).',
            'no_hp.required' => 'Nomor telepon wajib diisi.',
            'no_hp.regex' => 'Nomor telepon hanya angka, 8-15 digit (boleh diawali +).',
            'no_hp.unique' => 'Nomor telepon sudah digunakan akun lain.',
        ]);

        $lama = $user->getAttributes();
        $user->update($data);

        ActivityLogger::ubah('users', $user, $lama, "Profile {$user->nama} diperbarui sendiri.");

        return back()->with('success', 'Profile berhasil diperbarui.');
    }

    public function password(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'password_lama' => ['required'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
        ]);

        if (! Hash::check($request->password_lama, $user->password)) {
            return back()->withErrors(['password_lama' => 'Password lama tidak sesuai.']);
        }

        $user->update(['password' => $request->password]);

        ActivityLogger::log('Ganti Password', 'Password akun diganti melalui halaman profile.', null, ['aksi' => 'update', 'halaman' => 'profile', 'record_id' => $user->id]);

        return back()->with('success', 'Password berhasil diubah.');
    }

    /**
     * Hapus Face ID milik sendiri supaya bisa mendaftarkan wajah kembali.
     * Data absensi yang sudah tercatat tidak ikut terhapus.
     */
    public function destroyFace(Request $request)
    {
        $faceTemplate = $request->user()->faceTemplate()->first();

        if (! $faceTemplate) {
            return back()->with('error', 'Anda belum mendaftarkan wajah.');
        }

        $faceTemplate->delete();

        ActivityLogger::hapus('face_templates', $faceTemplate, 'Face ID dihapus sendiri melalui halaman profile untuk didaftarkan ulang.');

        return back()->with('success', 'Face ID berhasil dihapus. Silakan daftarkan wajah Anda kembali.');
    }

    /**
     * Daftarkan wajah (dipanggil dari kamera lewat fetch JSON).
     */
    public function storeFace(Request $request)
    {
        $user = $request->user();

        if ($user->faceTemplate()->exists()) {
            return response()->json([
                'message' => 'Wajah Anda sudah terdaftar. Hubungi admin jika ingin mendaftar ulang.',
            ], 422);
        }

        $minimal = (int) config('absensi.face_samples');

        $data = $request->validate([
            'persetujuan' => ['accepted'],
            'descriptors' => ['required', 'array', "min:{$minimal}", 'max:10'],
            'descriptors.*' => ['required', 'array', 'size:' . FaceMatcher::DIMENSI],
            'descriptors.*.*' => ['required', 'numeric', 'between:-1,1'],
        ], [
            'persetujuan.accepted' => 'Anda harus menyetujui penggunaan data wajah.',
        ]);

        $template = FaceMatcher::rataRata($data['descriptors']);

        // Pastikan sampel konsisten (orang yang sama selama pengambilan)
        foreach ($data['descriptors'] as $descriptor) {
            if (! FaceMatcher::cocok($descriptor, $template)) {
                return response()->json([
                    'message' => 'Sampel wajah tidak konsisten. Pastikan hanya Anda yang ada di depan kamera, lalu ulangi.',
                ], 422);
            }
        }

        // Cegah satu wajah dipakai oleh dua akun
        $duplikat = FaceTemplate::where('status', true)
            ->get()
            ->first(fn (FaceTemplate $lain) => FaceMatcher::cocok($template, $lain->face_encoding));

        if ($duplikat) {
            ActivityLogger::log('Daftar Wajah Ditolak', 'Wajah terdeteksi mirip dengan akun lain (ID ' . $duplikat->user_id . ').');

            return response()->json([
                'message' => 'Wajah ini sudah terdaftar pada akun lain. Hubungi admin.',
            ], 422);
        }

        $template = FaceTemplate::create([
            'user_id' => $user->id,
            'face_encoding' => $template,
            'algorithm_version' => config('absensi.algorithm_version'),
            'registered_by' => $user->id,
            'consent_at' => now(),
            'registered_at' => now(),
            'status' => true,
        ]);

        ActivityLogger::tambah('face_templates', $template, "Face ID {$user->nama} didaftarkan.");

        session()->flash('success', $user->isAdministrator()
            ? 'Wajah berhasil didaftarkan.'
            : 'Wajah berhasil didaftarkan. Sekarang Anda dapat melakukan absensi.');

        return response()->json([
            'message' => 'Wajah berhasil didaftarkan.',
            'redirect' => $user->isAdministrator() ? route('profile.index') : route('user.absensi.index'),
        ]);
    }
}
