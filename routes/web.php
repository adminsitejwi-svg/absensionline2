
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\DashboardController;

// Halaman utama
Route::get('/', function () {
    return redirect()->route('login');
});

// Authentication
Route::middleware('guest')->group(function () {

    Route::get('/login', [LoginController::class, 'index'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'login'])
        ->name('login.process');

    Route::get('/register', [RegisterController::class, 'index'])
        ->name('register');

    Route::post('/register', [RegisterController::class, 'register'])
        ->name('register.process');

    // Forgot Password
    Route::get('/forgot-password', [
        ForgotPasswordController::class,
        'index'
    ])->name('password.request');

    Route::post('/forgot-password', [
        ForgotPasswordController::class,
        'sendLink'
    ])->name('password.email');

    Route::get('/reset-password/{token}', [
        ForgotPasswordController::class,
        'resetForm'
    ])->name('password.reset');

    Route::post('/reset-password', [
        ForgotPasswordController::class,
        'reset'
    ])->name('password.update');
});

// Logout
Route::post('/logout', [
    LoginController::class,
    'logout'
])->middleware('auth')->name('logout');

// Administrator
Route::middleware(['auth', 'role:administrator'])
    ->prefix('administrator')
    ->name('administrator.')
    ->group(function () {

        Route::get('/dashboard', [
            DashboardController::class,
            'administrator'
        ])->name('dashboard');

    });

// User
Route::middleware(['auth', 'role:user'])
    ->prefix('user')
    ->name('user.')
    ->group(function () {

        Route::get('/dashboard', [
            DashboardController::class,
            'user'
        ])->name('dashboard');

    });
