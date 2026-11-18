<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Administrator\JadwalController;
use App\Http\Controllers\Administrator\UserController;
use App\Http\Controllers\Administrator\AbsensiController as AdminAbsensiController;
use App\Http\Controllers\Administrator\ActivityLogController;
use App\Http\Controllers\ProfileController;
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
Route::middleware(['peran:administrator', 'role:administrator'])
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

        // Absensi Saya: administrator absen sendiri dengan Face ID (halaman sama seperti jamaah)
        Route::get('/absen-saya', [UserAbsensiController::class, 'index'])->name('absen.index');
        Route::get('/absen-saya/riwayat', [UserAbsensiController::class, 'riwayat'])->name('absen.riwayat');
        Route::get('/absen-saya/{jadwal}', [UserAbsensiController::class, 'scan'])->name('absen.scan');
        Route::post('/absen-saya/{jadwal}', [UserAbsensiController::class, 'store'])
            ->middleware('throttle:15,1')
            ->name('absen.store');
        Route::post('/absen-saya/{jadwal}/izin', [UserAbsensiController::class, 'storeIzin'])->name('absen.izin');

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
        Route::delete('/users/{user}/wajah', [UserController::class, 'resetFace'])->name('users.reset-face');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Log aktivitas
        Route::get('/log', [ActivityLogController::class, 'index'])->name('log.index');
    });

// User
Route::middleware(['peran:user', 'role:user'])
    ->prefix('user')
    ->name('user.')
    ->group(function () {

        Route::get('/dashboard', [
            DashboardController::class,
            'user'
        ])->name('dashboard');

        // alamat lama "Daftar Wajah" sekarang ada di halaman Profile
        Route::redirect('/wajah', '/user/profile');

        // Absensi sesuai jadwal
        Route::get('/absensi', [UserAbsensiController::class, 'index'])->name('absensi.index');
        Route::get('/absensi/riwayat', [UserAbsensiController::class, 'riwayat'])->name('absensi.riwayat');
        Route::get('/absensi/{jadwal}', [UserAbsensiController::class, 'scan'])->name('absensi.scan');
        Route::post('/absensi/{jadwal}', [UserAbsensiController::class, 'store'])
            ->middleware('throttle:15,1')
            ->name('absensi.store');
        // Izin / Sakit (tanpa Face ID, dengan keterangan)
        Route::post('/absensi/{jadwal}/izin', [UserAbsensiController::class, 'storeIzin'])->name('absensi.izin');

        // Absensi Diwakilkan: mencatatkan kehadiran jamaah lain
        Route::get('/absen-wakil', [AbsenWakilController::class, 'index'])->name('wakil.index');
        Route::get('/absen-wakil/tambah', [AbsenWakilController::class, 'create'])->name('wakil.create');
        Route::post('/absen-wakil', [AbsenWakilController::class, 'store'])->name('wakil.store');
        Route::get('/absen-wakil/{wakil}/edit', [AbsenWakilController::class, 'edit'])->name('wakil.edit');
        Route::put('/absen-wakil/{wakil}', [AbsenWakilController::class, 'update'])->name('wakil.update');
        Route::delete('/absen-wakil/{wakil}', [AbsenWakilController::class, 'destroy'])->name('wakil.destroy');
    });

// Profile (semua role): lihat & ubah akun, ganti password, daftar wajah (Face ID)
// alamat: /administrator/profile atau /user/profile
Route::middleware(['peran', 'role:administrator,user'])
    ->prefix('{peran}/profile')
    ->where(['peran' => 'administrator|user'])
    ->name('profile.')
    ->group(function () {
        Route::get('/', [ProfileController::class, 'index'])->name('index');
        Route::put('/', [ProfileController::class, 'update'])->name('update');
        Route::put('/password', [ProfileController::class, 'password'])->name('password');
        Route::post('/wajah', [ProfileController::class, 'storeFace'])
            ->middleware('throttle:10,1')
            ->name('wajah.store');
        Route::delete('/wajah', [ProfileController::class, 'destroyFace'])->name('wajah.destroy');
    });
