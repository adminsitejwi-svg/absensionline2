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

    // Link video adzan (mp4) untuk hosting. Kosong = public/Video/Adzan.mp4 bila ada, lalu cadangan YouTube.
    'adzan_video_url' => env('ADZAN_VIDEO_URL'),

    // Disk penyimpanan file upload jawaban Request (storage/app/private/request/<id> untuk disk "local").
    // Di Vercel folder storage bersifat sementara: isi REQUEST_DISK dengan disk penyimpanan tetap (mis. S3) bila diperlukan.
    'request_disk' => env('REQUEST_DISK', 'local'),

];
