<?php

namespace App\Support;

/**
 * Pencocokan wajah berbasis face descriptor 128 dimensi (face-api.js).
 * Jarak euclidean < threshold dianggap orang yang sama.
 */
class FaceMatcher
{
    public const DIMENSI = 128;

    public static function threshold(): float
    {
        return (float) config('absensi.face_threshold', 0.5);
    }

    /**
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    public static function jarak(array $a, array $b): float
    {
        $total = 0.0;

        foreach ($a as $i => $nilai) {
            $selisih = (float) $nilai - (float) ($b[$i] ?? 0);
            $total += $selisih * $selisih;
        }

        return sqrt($total);
    }

    public static function cocok(array $a, array $b): bool
    {
        return self::jarak($a, $b) < self::threshold();
    }

    /**
     * Skor kemiripan 0..1 (1 = identik) untuk disimpan di confidence_score.
     */
    public static function skor(float $jarak): float
    {
        return round(max(0, min(1, 1 - $jarak)), 5);
    }

    /**
     * Rata-rata beberapa sampel descriptor menjadi satu template.
     *
     * @param  array<int, array<int, float>>  $sampel
     * @return array<int, float>
     */
    public static function rataRata(array $sampel): array
    {
        $hasil = array_fill(0, self::DIMENSI, 0.0);

        foreach ($sampel as $descriptor) {
            foreach ($descriptor as $i => $nilai) {
                $hasil[$i] += (float) $nilai;
            }
        }

        return array_map(fn ($nilai) => round($nilai / count($sampel), 8), $hasil);
    }
}
