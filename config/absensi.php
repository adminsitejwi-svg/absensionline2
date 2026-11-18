<?php

return [

    /*
    | Batas jarak euclidean face descriptor. Semakin kecil semakin ketat.
    | Rekomendasi face-api.js: 0.45 - 0.6
    */
    'face_threshold' => (float) env('FACE_THRESHOLD', 0.5),

    // Jumlah sampel wajah yang diambil saat pendaftaran wajah
    'face_samples' => 5,

    'algorithm_version' => 'face-api-1.7.15-128d',

];
