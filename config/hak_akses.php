<?php

/*
|--------------------------------------------------------------------------
| Hak Akses: daftar halaman yang bisa diatur per role / per akun
|--------------------------------------------------------------------------
| Sama dengan app/Config/HakAkses.php di dev.jwi.id (portal-toko3): satu daftar halaman per grup,
| urutan grup & halaman mengikuti sidebar.
|
| grup.<nama grup>.<kunci> = [label, rute, admin]
|   - kunci : disimpan di tabel role_akses / user_akses
|   - rute  : nama rute (boleh pola *) yang ikut terbuka bila halaman dicentang.
|             Halaman yang ada di kedua jenis login (Beranda, Absensi, ...) berisi rute keduanya.
|   - admin : true = halaman hanya ada di login Administrator. Role / akun yang mencentang salah satu
|             halaman ini otomatis login sebagai Administrator, selain itu login sebagai Jamaah.
|
| HALAMAN BARU WAJIB DIDAFTARKAN DI SINI, kalau tidak hanya role Administrator yang bisa membukanya.
*/

return [

    // jenis login (guard). Ditentukan otomatis dari halaman yang dicentang.
    'peran' => [
        'administrator' => 'Administrator',
        'user' => 'Jamaah',
    ],

    'grup' => [
        'Halaman Utama' => [
            'beranda' => [
                'label' => 'Beranda',
                'rute' => ['administrator.dashboard', 'user.dashboard'],
            ],
        ],
        'Pengajian' => [
            'jadwal' => [
                'label' => 'Jadwal Pengajian',
                // termasuk Rekap Jadwal (catat / ubah / hapus absensi dari halaman jadwal)
                'rute' => ['administrator.jadwal.*', 'administrator.absensi.store', 'administrator.absensi.destroy', 'administrator.absensi.wakil.*'],
                'admin' => true,
            ],
            'rekap' => [
                'label' => 'Rekap Absensi',
                'rute' => ['administrator.absensi.*'],
                'admin' => true,
            ],
        ],
        'Absensi' => [
            'absensi' => [
                'label' => 'Absensi',
                'rute' => ['administrator.absen.index', 'administrator.absen.form', 'administrator.absen.store',
                    'user.absensi.index', 'user.absensi.form', 'user.absensi.store'],
            ],
            'riwayat' => [
                'label' => 'Riwayat Absensi',
                'rute' => ['administrator.absen.riwayat', 'user.absensi.riwayat'],
            ],
            'wakil' => [
                'label' => 'Absensi Diwakilkan',
                'rute' => ['administrator.wakil.*', 'user.wakil.*'],
            ],
        ],
        'Pendataan Poin Kehadiran' => [
            'data-poin' => [
                'label' => 'Data Peningkatan Poin',
                // termasuk Isi Kehadiran (Daerah & Desa)
                'rute' => ['administrator.poin.*'],
                'admin' => true,
            ],
            'poin' => [
                'label' => 'Peningkatan Poin',
                'rute' => ['administrator.poin-saya.*', 'user.poin.*'],
            ],
        ],
        'Jamaah & Akun' => [
            'users' => [
                'label' => 'Data Jamaah',
                // tambah & hapus akun tetap khusus Administrator (lihat 'khusus_admin')
                'rute' => ['administrator.users.index', 'administrator.users.status'],
                'admin' => true,
            ],
        ],
        'Informasi' => [
            'profile' => [
                'label' => 'Profile',
                'rute' => ['profile.*'],
            ],
            'log' => [
                'label' => 'Log Aktivitas',
                'rute' => ['administrator.log.*'],
                'admin' => true,
            ],
        ],
    ],

    // selalu boleh untuk semua akun yang login (bukan halaman menu): logout
    // dan Informasi > Request (tiap akun hanya melihat request yang ditujukan ke akunnya)
    'selalu' => ['logout', 'request.index', 'request.isi', 'request.kirim', 'request.file'],

    // hanya role Administrator, tidak bisa diberikan ke role lain
    // (Request: kelola request & approval penanggung jawab)
    'khusus_admin' => ['administrator.hak-akses.*', 'administrator.users.create', 'administrator.users.store', 'administrator.users.destroy',
        'request.kelola.*', 'request.tangani.*'],
];
