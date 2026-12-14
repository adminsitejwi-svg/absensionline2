<?php

use App\Http\Middleware\AksesHalaman;
use App\Http\Middleware\PeranMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TolakSpamIklan;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'peran' => PeranMiddleware::class,
            'akses' => AksesHalaman::class,
        ]);

        // Akses lewat ngrok (https): percayai header X-Forwarded-* agar link, CSS & JS
        // memakai alamat https ngrok, bukan http://127.0.0.1 (kamera Face ID wajib https).
        // Hanya dari komputer ini (agen ngrok terhubung lewat 127.0.0.1), agar header tidak bisa dipalsukan orang lain.
        // Di Vercel semua request lewat proxy Vercel yang alamatnya berganti-ganti: env Vercel TRUSTED_PROXIES=*.
        // (getenv, bukan env(): file .env belum dibaca saat bagian ini dijalankan; di Vercel env adalah env sistem.)
        $proxy = getenv('TRUSTED_PROXIES') ?: '';
        $middleware->trustProxies(at: $proxy === '*' ? '*' : ($proxy !== '' ? array_map('trim', explode(',', $proxy)) : ['127.0.0.1', '::1']));

        // Header keamanan + cookie sesi "Secure" saat https (lihat App\Http\Middleware\SecurityHeaders)
        $middleware->web(prepend: [SecurityHeaders::class]);

        // Tolak isian form berisi link / promosi judi online & iklan spam (lihat App\Http\Middleware\TolakSpamIklan)
        $middleware->web(append: [TolakSpamIklan::class]);

        // User yang sudah login diarahkan ke dashboard sesuai role
        $middleware->redirectUsersTo(
            fn (Request $request) => route($request->user()->dashboardRoute())
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Di Vercel, log yang panjang dipotong dan hanya bagian akhirnya (stack trace) yang tersimpan.
        // Satu baris singkat ini memastikan jenis error, pesan, dan lokasinya selalu terlihat di Logs Vercel.
        if (getenv('VERCEL')) {
            $exceptions->report(function (Throwable $e): void {
                error_log(sprintf('[ERROR] %s: %s @ %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));
            });
        }
    })->create();
