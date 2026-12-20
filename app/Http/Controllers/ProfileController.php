<?php

namespace App\Http\Controllers;

use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Halaman Profile untuk semua role: lihat & ubah data akun, dan ganti password.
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
}
