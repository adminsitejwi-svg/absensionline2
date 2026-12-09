<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua halaman web (dipasang di bootstrap/app.php, sebelum sesi dimulai).
 *
 * - X-Frame-Options          : halaman tidak bisa ditanam di situs lain (mencegah clickjacking).
 * - X-Content-Type-Options   : browser tidak menebak-nebak tipe file (mencegah MIME sniffing).
 * - Referrer-Policy          : alamat lengkap halaman tidak dikirim ke situs lain.
 * - Permissions-Policy       : kamera (Face ID) & lokasi (waktu sholat) hanya untuk aplikasi ini;
 *                              mikrofon, pembayaran, USB, dsb. dimatikan.
 * - Cross-Origin-Opener-Policy: jendela situs lain tidak bisa mengendalikan halaman ini.
 * - Strict-Transport-Security: bila dibuka lewat https (ngrok), browser selalu memakai https.
 * - Cookie sesi otomatis "Secure" saat dibuka lewat https, dan header X-Powered-By (versi PHP) dihapus.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // lewat https (ngrok): cookie sesi hanya dikirim lewat https. Lokal (http) tetap bisa login.
        if ($request->isSecure()) {
            config(['session.secure' => true]);
        }

        $response = $next($request);

        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), geolocation=(self), microphone=(), payment=(), usb=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // Aplikasi privat: jangan diindeks Google dkk. (situs yang muncul di pencarian
        // jadi sasaran utama penyusup iklan judi / spam SEO).
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');

        // Content-Security-Policy: browser hanya mau memuat script, gaya, font, gambar,
        // video & iframe dari daftar di bawah. Script/iklan/banner judi dari domain lain
        // (atau iframe sisipan) ditolak browser walaupun berhasil disisipkan ke halaman.
        // Saat "npm run dev" (Vite hot) CSP dilewati agar server Vite lokal tetap bisa dipakai.
        if (! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', $this->kebijakanKonten($request));
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function kebijakanKonten(Request $request): string
    {
        // YouTube hanya untuk video adzan cadangan (dipakai di hosting Vercel, karena Adzan.mp4 tidak diunggah)
        $youtube = 'https://www.youtube.com https://s.ytimg.com';
        $cdnScript = "https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://code.jquery.com https://cdn.datatables.net {$youtube}";

        $aturan = [
            "default-src 'self'",
            // 'unsafe-inline' masih perlu karena tombol memakai onclick="..."; 'wasm-unsafe-eval' untuk Face ID (TensorFlow).
            "script-src 'self' 'unsafe-inline' 'wasm-unsafe-eval' {$cdnScript}",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdn.datatables.net",
            "font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net",
            "img-src 'self' data: blob:",
            "media-src 'self' blob:",
            "connect-src 'self' https://cdn.jsdelivr.net",
            "worker-src 'self' blob:",
            // iframe hanya boleh dari YouTube (video adzan); iframe dari domain lain tetap ditolak
            "frame-src https://www.youtube.com https://www.youtube-nocookie.com",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ];

        if ($request->isSecure()) {
            $aturan[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $aturan);
    }
}
