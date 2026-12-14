<?php

namespace App\Http\Middleware;

use App\Support\HakAkses;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tolak halaman yang tidak dicentang untuk role / akun ini (lihat halaman Hak Akses),
 * sama dengan AuthFilter dev.jwi.id. Dipasang setelah middleware peran & role.
 */
class AksesHalaman
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Route::redirect (mis. /user/wajah -> Profile) tidak perlu diperiksa
        $rute = $request->route();
        if ($rute && str_contains($rute->getActionName(), 'RedirectController')) {
            return $next($request);
        }

        if ($user && ! HakAkses::boleh($user, $rute?->getName())) {
            $pesan = 'Anda tidak memiliki akses ke halaman tersebut. Silakan hubungi Administrator.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $pesan], 403);
            }

            $tujuan = HakAkses::halamanAwal($user);

            // akun tidak diberi halaman apa pun -> keluarkan (hindari redirect berputar)
            if ($tujuan === null) {
                Auth::guard((string) $user->role)->logout();

                return redirect()->route('login')
                    ->withErrors(['nama' => 'Akun Anda belum diberi hak akses ke halaman mana pun. Silakan hubungi Administrator.']);
            }

            return redirect()->route($tujuan)->with('error', $pesan);
        }

        return $next($request);
    }
}
