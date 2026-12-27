<?php

return [

    // Peningkatan Poin: nilai per status_kehadiran (hadir = On Time) & tahun pertama perhitungan (lihat App\Support\Poin)
    'poin' => [
        'nilai' => ['hadir' => 5, 'terlambat' => 4, 'izin' => 0, 'sakit' => 0],
        'mulai_tahun' => 2026,
    ],

    // Link video adzan (mp4) untuk hosting. Kosong = public/Video/Adzan.mp4 bila ada, lalu cadangan YouTube.
    'adzan_video_url' => env('ADZAN_VIDEO_URL'),

    // Disk penyimpanan file upload jawaban Request (storage/app/private/request/<id> untuk disk "local").
    // Di Vercel folder storage bersifat sementara: isi REQUEST_DISK dengan disk penyimpanan tetap (mis. S3) bila diperlukan.
    'request_disk' => env('REQUEST_DISK', 'local'),

];
