<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function index()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->merge(['nama' => trim((string) $request->input('nama'))]);

        $credentials = $request->validate([
            'nama' => 'required|string|max:150',
            'password' => 'required',
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // login memakai Nama Lengkap: huruf besar/kecil tidak dibedakan
        $akun = User::whereRaw('LOWER(nama) = ?', [mb_strtolower($credentials['nama'])])->first();
        if ($akun) {
            $credentials['nama'] = $akun->nama;
        }

        if ($akun && $akun->status && Hash::check($credentials['password'], $akun->password)) {
            if (\App\Support\HakAkses::halamanAwal($akun) === null) {
                return back()->withInput($request->only('nama'))->withErrors([
                    'nama' => 'Akun Anda belum diberi hak akses ke halaman mana pun. Silakan hubungi Administrator.',
                ]);
            }

            // login disimpan pada guard sesuai role, sehingga akun role lain di browser yang sama tetap login
            $peran = $akun->isAdministrator() ? 'administrator' : 'user';

            // login() bawaan Laravel mengganti ID session (cegah session fixation) sekaligus token CSRF.
            // Token lama dikembalikan supaya form di tab akun lain yang sedang terbuka tidak kena error 419.
            $token = $request->session()->token();
            Auth::guard($peran)->login($akun, $request->boolean('remember'));
            Auth::shouldUse($peran);
            $request->session()->put('_token', $token);

            ActivityLogger::log('Login', 'Login ke sistem.', null, ['aksi' => 'login', 'halaman' => 'auth']);

            // alamat tujuan sebelum login hanya dipakai bila milik role ini
            $tujuan = $request->session()->pull('url.intended');
            $awalan = url('/' . $peran) . '/';

            return redirect(is_string($tujuan) && str_starts_with($tujuan, $awalan)
                ? $tujuan
                : route($akun->dashboardRoute()));
        }

        return back()
            ->withErrors([
                'nama' => 'Nama lengkap atau password tidak sesuai, atau akun dinonaktifkan.',
            ])
            ->onlyInput('nama');
    }

    public function logout(Request $request)
    {
        ActivityLogger::log('Logout', 'Keluar dari sistem.', null, ['aksi' => 'logout', 'halaman' => 'auth']);

        $peran = Auth::getDefaultDriver();
        Auth::guard($peran)->logout();

        $masihLogin = collect(['administrator', 'user'])
            ->reject(fn ($g) => $g === $peran)
            ->contains(fn ($g) => Auth::guard($g)->check());

        if ($masihLogin) {
            // akun role lain di browser ini tetap login
            $request->session()->migrate(true);
        } else {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login');
    }
}
