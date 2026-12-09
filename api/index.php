<?php

/*
| Pintu masuk aplikasi di Vercel (runtime vercel-php). Semua request yang bukan file statis
| diarahkan ke sini oleh vercel.json.
|
| Di Vercel hanya folder /tmp yang bisa ditulis, jadi folder storage dipindah ke /tmp/storage.
| Isinya hilang setiap fungsi dimulai ulang; karena itu sesi memakai cookie, cache memakai
| database Supabase, dan log dikirim ke stderr (terlihat di Logs Vercel).
*/

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$storage = '/tmp/storage';
foreach (['framework/views', 'framework/cache/data', 'framework/sessions', 'app/private', 'app/public', 'logs'] as $dir) {
    if (! is_dir("$storage/$dir")) {
        mkdir("$storage/$dir", 0755, true);
    }
}

require __DIR__ . '/../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__ . '/../bootstrap/app.php';
$app->useStoragePath($storage);

$app->handleRequest(Request::capture());
