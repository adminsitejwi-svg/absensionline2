<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak isian form yang berisi link atau kata-kata promosi judi online / iklan spam
 * (mis. "slot gacor", "togel", "maxwin", "bit.ly/...", "wa.me/...").
 *
 * Semua isian aplikasi ini (nama, keterangan, lokasi, no HP, ...) tidak pernah butuh link,
 * jadi link apa pun ditolak. Password, token & data wajah tidak diperiksa.
 * Dipasang untuk semua request web yang mengirim data (POST/PUT/PATCH) di bootstrap/app.php.
 */
class TolakSpamIklan
{
    /** Isian yang tidak diperiksa (kata sandi, token, data wajah, email). */
    private const DILEWATI = ['_token', '_method', 'email', 'password', 'password_lama', 'password_confirmation', 'descriptor', 'descriptors', 'face', 'wajah'];

    /** Link: http(s)://, www., nama domain (contoh.com / .xyz / .link ...), pemendek link, wa.me, t.me */
    private const POLA_LINK = '~(https?://|www\.|\b[a-z0-9-]{2,}\.(com|net|org|id|co|io|xyz|top|site|online|link|live|vip|club|info|biz|me|cc|asia|store|shop|pro|win|bet|app|sbs|icu|lol|fun|space|website)\b|\b(bit\.ly|s\.id|tinyurl|wa\.me|t\.me|linktr\.ee)\b)~i';

    /** Kata kunci khas promosi judi online & iklan spam */
    private const POLA_JUDI = '~\b(judi|slot\s*\w*|gacor|maxwin|max\s*win|togel|toto\s*(macau|gelap|4d|sgp|hk|sdy)|casino|kasino|poker|domino\s*qq|bandar\s*q|sbobet|sabung|scatter|jackpot|jp\s*paus|depo(sit)?\s*\d+|wd\s*\d+|rtp\s*(live)?|zeus|olympus|mahjong\s*ways|pragmatic|pg\s*soft|link\s*alternatif|situs\s*terpercaya|bonus\s*new\s*member|daftar\s*sekarang|pinjol|bet\d*|parlay|taruhan)\b~iu';

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            $salah = [];

            foreach ($this->isianTeks($request->except(self::DILEWATI)) as $kunci => $nilai) {
                if (preg_match(self::POLA_LINK, $nilai) || preg_match(self::POLA_JUDI, $nilai)) {
                    $salah[$kunci] = 'Isian tidak boleh berisi link atau promosi (judi/iklan).';
                }
            }

            if ($salah) {
                throw ValidationException::withMessages($salah);
            }
        }

        return $next($request);
    }

    /**
     * Ratakan input bertingkat menjadi [kunci.titik => teks], hanya teks pendek
     * (teks sangat panjang seperti gambar base64 dilewati).
     *
     * @return array<string, string>
     */
    private function isianTeks(array $input, string $awalan = ''): array
    {
        $hasil = [];

        foreach ($input as $kunci => $nilai) {
            $nama = $awalan === '' ? (string) $kunci : $awalan . '.' . $kunci;

            if (is_array($nilai)) {
                $hasil += $this->isianTeks($nilai, $nama);
            } elseif (is_string($nilai) && $nilai !== '' && mb_strlen($nilai) <= 5000) {
                $hasil[$nama] = $nilai;
            }
        }

        return $hasil;
    }
}
