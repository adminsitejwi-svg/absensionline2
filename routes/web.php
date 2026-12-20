<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Administrator\JadwalController;
use App\Http\Controllers\Administrator\UserController;
use App\Http\Controllers\Administrator\AbsensiController as AdminAbsensiController;
use App\Http\Controllers\Administrator\ActivityLogController;
use App\Http\Controllers\Administrator\HakAksesController;
use App\Http\Controllers\Administrator\PoinController as AdminPoinController;
use App\Http\Controllers\PoinController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\AbsenWakilController;
use App\Http\Controllers\User\AbsensiController as UserAbsensiController;

// Halaman utama
Route::get('/', function () {
    foreach (['administrator', 'user'] as $peran) {
        if (Auth::guard($peran)->check()) {
            return redirect()->route(Auth::guard($peran)->user()->dashboardRoute());
        }
    }

    return redirect()->route('login');
});

// Authentication — halaman login selalu bisa dibuka, supaya akun Administrator & Jamaah
// bisa login bersamaan di satu browser (masing-masing punya guard sendiri)
Route::get('/login', [LoginController::class, 'index'])
    ->name('login');

Route::post('/login', [LoginController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.process');

// Logout: hanya mengeluarkan akun pada peran halaman yang sedang dibuka
Route::post('/{peran}/logout', [
    LoginController::class,
    'logout'
])->where('peran', 'administrator|user')->middleware('peran')->name('logout');

// Administrator
// akses: halaman yang tidak dicentang di Hak Akses ditolak (lihat config/hak_akses.php)
Route::middleware(['peran:administrator', 'role:administrator', 'akses'])
    ->prefix('administrator')
    ->name('administrator.')
    ->group(function () {

        Route::get('/dashboard', [
            DashboardController::class,
            'administrator'
        ])->name('dashboard');

        // Jadwal pengajian + rekap absensi per jadwal
        Route::resource('jadwal', JadwalController::class);

        // Absensi
        Route::get('/absensi', [AdminAbsensiController::class, 'index'])->name('absensi.index');
        Route::post('/jadwal/{jadwal}/absensi', [AdminAbsensiController::class, 'store'])->name('absensi.store');
        Route::delete('/absensi/{absensi}', [AdminAbsensiController::class, 'destroy'])->name('absensi.destroy');
        // Rekap: edit & hapus absensi diwakilkan
        Route::put('/absensi-wakil/{wakil}', [AdminAbsensiController::class, 'updateWakil'])->name('absensi.wakil.update');
        Route::delete('/absensi-wakil/{wakil}', [AdminAbsensiController::class, 'destroyWakil'])->name('absensi.wakil.destroy');

        // Absensi Saya: administrator absen sendiri lewat form (halaman sama seperti jamaah)
        Route::get('/absen-saya', [UserAbsensiController::class, 'index'])->name('absen.index');
        Route::get('/absen-saya/riwayat', [UserAbsensiController::class, 'riwayat'])->name('absen.riwayat');
        Route::get('/absen-saya/{jadwal}', [UserAbsensiController::class, 'form'])->name('absen.form');
        Route::post('/absen-saya/{jadwal}', [UserAbsensiController::class, 'store'])
            ->middleware('throttle:15,1')
            ->name('absen.store');

        // Absensi Diwakilkan: mencatatkan kehadiran jamaah lain
        Route::get('/absen-wakil', [AbsenWakilController::class, 'index'])->name('wakil.index');
        Route::get('/absen-wakil/tambah', [AbsenWakilController::class, 'create'])->name('wakil.create');
        Route::post('/absen-wakil', [AbsenWakilController::class, 'store'])->name('wakil.store');
        Route::get('/absen-wakil/{wakil}/edit', [AbsenWakilController::class, 'edit'])->name('wakil.edit');
        Route::put('/absen-wakil/{wakil}', [AbsenWakilController::class, 'update'])->name('wakil.update');
        Route::delete('/absen-wakil/{wakil}', [AbsenWakilController::class, 'destroy'])->name('wakil.destroy');

        // Data jamaah / user
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Log aktivitas
        Route::get('/log', [ActivityLogController::class, 'index'])->name('log.index');

        // Data Peningkatan Poin semua jamaah, dan poin milik administrator sendiri
        Route::get('/poin', [AdminPoinController::class, 'index'])->name('poin.index');
        Route::get('/poin/isi', [AdminPoinController::class, 'isi'])->name('poin.isi');
        Route::post('/poin/isi', [AdminPoinController::class, 'simpan'])->name('poin.simpan');
        Route::get('/poin/{user}', [AdminPoinController::class, 'show'])->whereNumber('user')->name('poin.show');
        Route::get('/poin-saya', [PoinController::class, 'index'])->name('poin-saya.index');
        Route::post('/poin-saya/dilihat', [PoinController::class, 'dilihat'])->name('poin-saya.dilihat');

        // Hak Akses: role & halaman per role / per akun (khusus role Administrator)
        Route::get('/hak-akses', [HakAksesController::class, 'index'])->name('hak-akses.index');
        Route::post('/hak-akses/role', [HakAksesController::class, 'saveRole'])->name('hak-akses.role.save');
        Route::delete('/hak-akses/role/{role}', [HakAksesController::class, 'deleteRole'])->name('hak-akses.role.delete');
        Route::post('/hak-akses/akun', [HakAksesController::class, 'saveAkun'])->name('hak-akses.akun.save');
    });

// User
Route::middleware(['peran:user', 'role:user', 'akses'])
    ->prefix('user')
    ->name('user.')
    ->group(function () {

        Route::get('/dashboard', [
            DashboardController::class,
            'user'
        ])->name('dashboard');

        // Absensi sesuai jadwal
        Route::get('/absensi', [UserAbsensiController::class, 'index'])->name('absensi.index');
        Route::get('/absensi/riwayat', [UserAbsensiController::class, 'riwayat'])->name('absensi.riwayat');
        Route::get('/poin', [PoinController::class, 'index'])->name('poin.index');
        Route::post('/poin/dilihat', [PoinController::class, 'dilihat'])->name('poin.dilihat');
        Route::get('/absensi/{jadwal}', [UserAbsensiController::class, 'form'])->name('absensi.form');
        Route::post('/absensi/{jadwal}', [UserAbsensiController::class, 'store'])
            ->middleware('throttle:15,1')
            ->name('absensi.store');

        // Absensi Diwakilkan: mencatatkan kehadiran jamaah lain
        Route::get('/absen-wakil', [AbsenWakilController::class, 'index'])->name('wakil.index');
        Route::get('/absen-wakil/tambah', [AbsenWakilController::class, 'create'])->name('wakil.create');
        Route::post('/absen-wakil', [AbsenWakilController::class, 'store'])->name('wakil.store');
        Route::get('/absen-wakil/{wakil}/edit', [AbsenWakilController::class, 'edit'])->name('wakil.edit');
        Route::put('/absen-wakil/{wakil}', [AbsenWakilController::class, 'update'])->name('wakil.update');
        Route::delete('/absen-wakil/{wakil}', [AbsenWakilController::class, 'destroy'])->name('wakil.destroy');
    });

// Profile: lihat & ubah akun, ganti password; dibuka sesuai Hak Akses (Informasi > Profile)
// alamat: /administrator/profile atau /user/profile
Route::middleware(['peran', 'role:administrator,user', 'akses'])
    ->prefix('{peran}/profile')
    ->where(['peran' => 'administrator|user'])
    ->name('profile.')
    ->group(function () {
        Route::get('/', [ProfileController::class, 'index'])->name('index');
        Route::put('/', [ProfileController::class, 'update'])->name('update');
        Route::put('/password', [ProfileController::class, 'password'])->name('password');
    });

// Request (Informasi > Request, di bawah Hak Akses) — form buatan Administrator, mengikuti dev.jwi.id
// alamat: /administrator/request/... atau /user/request/...
// - index, isi, kirim, file   : semua akun (hanya request yang ditujukan ke akunnya)
// - kelola.*                  : khusus role Administrator, hanya request buatannya sendiri
// - tangani.*                 : penanggung jawab request (role Administrator, dicek di controller)
Route::middleware(['peran', 'role:administrator,user', 'akses'])
    ->prefix('{peran}/request')
    ->where(['peran' => 'administrator|user'])
    ->name('request.')
    ->group(function () {
        Route::get('/', [RequestController::class, 'index'])->name('index');
        Route::get('/isi/{id}', [RequestController::class, 'isi'])->whereNumber('id')->name('isi');
        Route::post('/kirim/{id}', [RequestController::class, 'kirim'])->whereNumber('id')->middleware('throttle:20,1')->name('kirim');
        Route::get('/file/{jawaban}/{fid}', [RequestController::class, 'file'])->whereNumber('jawaban')->name('file');

        Route::get('/kelola/buat', [RequestController::class, 'buat'])->name('kelola.buat');
        Route::get('/kelola/{id}/ubah', [RequestController::class, 'ubah'])->whereNumber('id')->name('kelola.ubah');
        Route::post('/kelola', [RequestController::class, 'simpan'])->name('kelola.simpan');
        Route::delete('/kelola/{id}', [RequestController::class, 'hapus'])->whereNumber('id')->name('kelola.hapus');
        Route::patch('/kelola/{id}/status', [RequestController::class, 'status'])->whereNumber('id')->name('kelola.status');
        Route::get('/kelola/{id}/jawaban', [RequestController::class, 'jawaban'])->whereNumber('id')->name('kelola.jawaban');
        // penanggung jawab (akun role Administrator, dipilih pembuat setelah request ditutup): Approve -> Resolved / Batalkan
        Route::post('/kelola/{id}/pj', [RequestController::class, 'pilihPj'])->whereNumber('id')->name('kelola.pj');
        Route::get('/tangani/{id}', [RequestController::class, 'tangani'])->whereNumber('id')->name('tangani.show');
        Route::post('/tangani/proses', [RequestController::class, 'proses'])->name('tangani.proses');
    });
