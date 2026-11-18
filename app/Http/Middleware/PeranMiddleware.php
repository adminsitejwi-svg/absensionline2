<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Login Administrator & Jamaah terpisah (guard "administrator" dan "user") di session yang sama,
 * sehingga kedua akun bisa login bersamaan di satu browser tanpa saling menimpa.
 *
 * Pemakaian: peran:administrator / peran:user, atau "peran" saja untuk rute ber-prefix {peran}
 * (Profile & Logout dipakai kedua role).
 */
class PeranMiddleware
{
    public const DAFTAR = ['administrator', 'user'];

    public function handle(Request $request, Closure $next, ?string $peran = null): Response
    {
        $peran ??= $request->route('peran');

        if (! in_array($peran, self::DAFTAR, true)) {
            abort(404);
        }

        // parameter {peran} hanya penanda guard, tidak diteruskan ke controller
        $request->route()?->forgetParameter('peran');

        if (! Auth::guard($peran)->check()) {
            return redirect()->guest(route('login'));
        }

        // auth()->user() / $request->user() memakai akun peran ini
        Auth::shouldUse($peran);

        // route('profile.*') & route('logout') otomatis mengikuti peran halaman yang sedang dibuka
        URL::defaults(['peran' => $peran]);

        return $next($request);
    }
}
