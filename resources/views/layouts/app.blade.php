<!DOCTYPE html>
<html lang="id" class="light">

{{-- Tata letak disalin dari dev.jwi.id (portal-toko3 app/Views/manager/dashboard.php) + tema ruang.css/ruang.js --}}

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard')</title>
    {{-- setiap halaman selalu dibuka dari paling atas (browser tidak mengembalikan posisi scroll / lompat ke #bagian) --}}
    <script>
        if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
        if (location.hash) history.replaceState(null, '', location.pathname + location.search);
        window.addEventListener('load', () => window.scrollTo({ top: 0, behavior: 'instant' }));
    </script>
    @include('partials.favicon')
    {{-- blokir klik kanan, Ctrl+U, F12 & Ctrl+Shift+I (penghalang, bukan pengamanan utama) --}}
    @include('partials.blokir-inspect')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.35.0/dist/tabler-icons.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- CSS/JS halaman yang harus dimuat sebelum tema (mis. rfo.css untuk Log Aktivitas) --}}
    @stack('head-sebelum-tema')
    @include('partials.theme')
    {{-- video adzan dari file sendiri: public/Video/Adzan.mp4 (tanpa YouTube). Tidak ada file = cadangan video YouTube.
         ?v = waktu ubah file, agar video baru langsung terpakai bila filenya diganti. --}}
    {{-- Di hosting (Vercel) video 56 MB tidak ikut diunggah: isi ADZAN_VIDEO_URL dengan link mp4 sendiri,
         atau biarkan kosong agar memakai cadangan YouTube. --}}
    @php
        $fileAdzan = collect(['Video/Adzan.mp4', 'video/adzan.mp4'])->first(fn ($f) => is_file(public_path($f)));
        $urlAdzan = config('absensi.adzan_video_url') ?: ($fileAdzan ? asset($fileAdzan) . '?v=' . filemtime(public_path($fileAdzan)) : null);
    @endphp
    <script>window.ADZAN_VIDEO_LOKAL = @json($urlAdzan);</script>
    {{-- waktu sholat & adzan otomatis di semua halaman (lokasi pengguna, jam perangkat): lihat adzan.js --}}
    <link rel="stylesheet" href="{{ asset('assets/theme/adzan.css') }}?v={{ @filemtime(public_path('assets/theme/adzan.css')) ?: '1' }}">
    <script src="{{ asset('assets/theme/adzan.js') }}?v={{ @filemtime(public_path('assets/theme/adzan.js')) ?: '1' }}" defer></script>
    @stack('head')
</head>

@php
    $user = auth()->user();

    // ===== Request (Informasi > Request) =====
    // badge jumlah request yang belum diisi + jawaban yang menunggu approve / resolve (penanggung jawab),
    // dan pengingat di halaman yang dipilih Administrator pada request tersebut
    $rqTertunda = \App\Support\RequestForm::tertunda((int) $user->id);
    $rqTugas = \App\Support\RequestForm::tugasPj((int) $user->id);
    $rqRute = request()->route()?->getName();
    $rqDiHalaman = str_starts_with((string) $rqRute, 'request.') ? [] : array_values(array_filter(
        $rqTertunda,
        fn ($r) => $r['halaman'] && \App\Support\RequestForm::ruteCocok($r['halaman'], $rqRute)
    ));
    $rqPengingat = array_map(fn ($r) => [
        'url' => route('request.isi', $r['id']),
        'judul' => $r['judul'],
        'batas' => $r['batas_waktu'] ? \Illuminate\Support\Carbon::parse($r['batas_waktu'])->format('d M Y H:i') : '',
        'revisi' => $r['status_jawaban'] === 'revisi',
    ], $rqDiHalaman);
    $itemRequest = ['route' => 'request.index', 'label' => 'Request', 'icon' => 'ti-forms', 'badge' => count($rqTertunda) + $rqTugas];

    $menu = $user->isAdministrator()
        ? [
            'Halaman Utama' => [
                ['route' => 'administrator.dashboard', 'label' => 'Dashboard', 'icon' => 'ti-home'],
            ],
            'Pengajian' => [
                ['route' => 'administrator.jadwal.index', 'label' => 'Jadwal Pengajian', 'icon' => 'ti-calendar-event'],
                ['route' => 'administrator.absensi.index', 'label' => 'Rekap Absensi', 'icon' => 'ti-clipboard-check'],
            ],
            // administrator absen sendiri (halaman sama seperti jamaah)
            'Absensi Saya' => [
                ['route' => 'administrator.absen.index', 'label' => 'Absensi', 'icon' => 'ti-clipboard-check'],
                ['route' => 'administrator.absen.riwayat', 'label' => 'Riwayat Absensi', 'icon' => 'ti-clock-check'],
                ['route' => 'administrator.wakil.index', 'label' => 'Absensi Diwakilkan', 'icon' => 'ti-users-plus'],
            ],
            'Pendataan Poin Kehadiran' => [
                ['route' => 'administrator.poin.index', 'label' => 'Data Peningkatan Poin', 'icon' => 'ti-chart-bar'],
                ['route' => 'administrator.poin.isi', 'label' => 'Isi Kehadiran', 'icon' => 'ti-pencil'],
                ['route' => 'administrator.poin-saya.index', 'label' => 'Peningkatan Poin', 'icon' => 'ti-trending-up'],
            ],
            // Data Jamaah & Profile dalam satu kelompok
            'Jamaah & Akun' => [
                ['route' => 'administrator.users.index', 'label' => 'Data Jamaah', 'icon' => 'ti-users'],
                ['route' => 'profile.index', 'label' => 'Profile', 'icon' => 'ti-user-circle'],
            ],
            'Informasi' => [
                ['route' => 'administrator.log.index', 'label' => 'Log Aktivitas', 'icon' => 'ti-history'],
                ['route' => 'administrator.hak-akses.index', 'label' => 'Hak Akses', 'icon' => 'ti-shield-lock'],
                $itemRequest,
            ],
        ]
        : [
            'Halaman Utama' => [
                ['route' => 'user.dashboard', 'label' => 'Dashboard', 'icon' => 'ti-home'],
            ],
            'Absensi' => [
                ['route' => 'user.absensi.index', 'label' => 'Absensi', 'icon' => 'ti-clipboard-check'],
                ['route' => 'user.absensi.riwayat', 'label' => 'Riwayat Absensi', 'icon' => 'ti-clock-check'],
                ['route' => 'user.wakil.index', 'label' => 'Absensi Diwakilkan', 'icon' => 'ti-users-plus'],
            ],
            'Pendataan Poin Kehadiran' => [
                ['route' => 'user.poin.index', 'label' => 'Peningkatan Poin', 'icon' => 'ti-trending-up'],
            ],
            'Akun' => [
                ['route' => 'profile.index', 'label' => 'Profile', 'icon' => 'ti-user-circle'],
            ],
            'Informasi' => [
                $itemRequest,
            ],
        ];

    // menu yang tidak dicentang di Hak Akses disembunyikan (kelompok kosong ikut hilang)
    $menu = collect($menu)
        ->map(fn ($items) => array_values(array_filter($items, fn ($item) => \App\Support\HakAkses::boleh($user, $item['route']))))
        ->filter()
        ->all();
@endphp

<body class="text-[#065f46]">
    <!-- ============ SIDEBAR ============ -->
    <nav id="sidebar" class="pc-sidebar fixed top-0 left-0 h-screen bg-white text-[#065f46] z-[1030] flex flex-col">
        <!-- brand (diganti logo oleh ruang.js) -->
        <div class="flex items-center h-[74px] px-6 shrink-0">
            <a href="{{ route($user->dashboardRoute()) }}" class="flex items-center gap-2 text-white text-2xl font-semibold">
                <span class="brand-text">Absensi Pengajian</span>
            </a>
        </div>

        <!-- menu -->
        <div class="flex-1 overflow-y-auto overflow-x-hidden py-2.5">
            <ul class="px-0">
                @foreach ($menu as $judul => $items)
                    <li class="px-6 py-3 text-[11px] uppercase tracking-wide text-[#3f8a68] font-semibold">{{ $judul }}</li>
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ route($item['route']) }}"
                                class="pc-link flex items-center gap-3 px-6 py-2.5 text-[14px] hover:text-white relative">
                                <span class="pc-micon w-5"><i class="ti {{ $item['icon'] }}"></i></span>
                                <span class="pc-mtext">{{ $item['label'] }}</span>
                                @if (! empty($item['badge']))
                                    <b class="ra-menu-badge" title="Request yang belum diisi / menunggu approve dan resolve">{{ $item['badge'] }}</b>
                                @endif
                            </a>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    </nav>

    <!-- ============ MAIN ============ -->
    <div id="container" class="pc-container min-h-screen transition-[margin] duration-200">

        <!-- HEADER (tanggal/jam WIB & tombol dark mode ditambahkan ruang.js) -->
        <header class="pc-header sticky top-0 z-[1025] bg-white flex items-center px-6 shadow-[0_1px_20px_0_rgba(69,90,100,.08)]">
            <ul class="flex items-center gap-1">
                <li>
                    <a href="#" onclick="toggleSidebar();return false;" data-no-loader
                        class="head-link flex items-center justify-center w-10 h-10 rounded hover:bg-gray-100"
                        aria-label="Buka / tutup menu"><i class="ti ti-menu-2 text-xl"></i></a>
                </li>
            </ul>

            <ul class="flex items-center gap-1 ml-auto">
                <li>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="head-link ra-logout flex items-center justify-center w-10 h-10 rounded"
                            title="Logout ({{ $user->nama }})"><i class="ti ti-logout"></i></button>
                    </form>
                </li>
            </ul>
        </header>

        <!-- CONTENT -->
        <div class="db-page p-6">
            {{-- halaman dengan kartu judul sendiri (mis. Rekap Jadwal) memakai @section('tanpa-judul') --}}
            @unless (View::hasSection('tanpa-judul'))
            <div class="db-judul">
                <span class="db-judul-ic rfo-title-ic"><i class="ti @yield('icon', 'ti-home')"></i></span>
                <h1 class="db-judul-top">
                    <b>@yield('title', 'Dashboard')</b>
                    <small>@yield('subtitle', 'Sistem Absensi Pengajian · ' . $user->nama)</small>
                </h1>
                @hasSection('aksi')
                    <div class="db-judul-aksi">@yield('aksi')</div>
                @endif
            </div>
            @endunless

            @include('partials.flash')
            @include('partials.poin-baru')
            @yield('content')
            {{-- hiasan siluet masjid di bawah sidebar + halaman: lihat hijau.css (bagian "Siluet masjid") --}}
        </div>
    </div>

    <script>
        // ---- Sidebar toggle (sama dengan dev.jwi.id) ----
        let collapsed = false;

        function toggleSidebar() {
            const sb = document.getElementById('sidebar'),
                c = document.getElementById('container');
            if (window.innerWidth < 1024) {
                sb.classList.toggle('mobile-open');
            } else {
                collapsed = !collapsed;
                sb.style.transform = collapsed ? 'translateX(-100%)' : 'translateX(0)';
                c.style.marginLeft = collapsed ? '0' : '';
            }
        }

        // tutup sidebar di mobile kalau klik di luar sidebar & tombol menu
        document.addEventListener('click', function(e) {
            if (window.innerWidth >= 1024) return;
            const sb = document.getElementById('sidebar');
            const menuBtn = e.target.closest('[onclick*="toggleSidebar"]');
            if (sb.classList.contains('mobile-open') && !sb.contains(e.target) && !menuBtn) {
                sb.classList.remove('mobile-open');
            }
        });

        // ---- Tampilan HP: tabel jadi kartu bertumpuk (lihat responsive.css .ra-tabel-hp) ----
        // label setiap sel diambil dari judul kolom <th>
        // (tabel DataTables bertanda data-hp="scroll" tetap tabel yang bisa digeser ke samping)
        document.querySelectorAll('.pc-container table:not([data-hp="scroll"])').forEach(function(tabel) {
            const judul = Array.from(tabel.querySelectorAll('thead th')).map(th => th.textContent.trim());
            if (!judul.length) return;
            tabel.classList.add('ra-tabel-hp');
            tabel.querySelectorAll('tbody tr').forEach(function(tr) {
                Array.from(tr.children).forEach(function(td, i) {
                    if (td.tagName !== 'TD' || td.hasAttribute('colspan') || !judul[i]) return;
                    td.dataset.label = judul[i];
                    // sel tanpa isi (mis. aksi pada akun sendiri) disembunyikan di HP
                    if (!td.textContent.trim() && !td.querySelector('button, a, input, select, img')) {
                        td.classList.add('ra-sel-kosong');
                        return;
                    }
                    // isi sel yang lebih dari satu bagian dibungkus agar tetap bertumpuk di samping label
                    const bagian = Array.from(td.childNodes).filter(n => n.nodeType === 1 || n.textContent.trim());
                    if (i > 0 && bagian.length > 1) {
                        const bungkus = document.createElement('div');
                        bungkus.className = 'ra-sel';
                        while (td.firstChild) bungkus.appendChild(td.firstChild);
                        td.appendChild(bungkus);
                    }
                });
            });
        });

        // ---- Tampilan HP: latar gelap di belakang sidebar yang terbuka ----
        (function() {
            const sb = document.getElementById('sidebar');
            const latar = document.createElement('div');
            latar.className = 'ra-sb-latar';
            latar.addEventListener('click', () => sb.classList.remove('mobile-open'));
            document.body.appendChild(latar);
            new MutationObserver(() => latar.classList.toggle('show', sb.classList.contains('mobile-open')))
                .observe(sb, { attributes: true, attributeFilter: ['class'] });
        })();
    </script>
    @if ($rqDiHalaman)
        {{-- pengingat request untuk halaman ini (dipilih Administrator saat membuat request), sama dengan dev.jwi.id --}}
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var daftar = @json($rqPengingat);
                var kunci = 'rq-tutup-' + location.pathname;
                try { if (sessionStorage.getItem(kunci)) return; } catch (e) {}
                var gelap = document.documentElement.classList.contains('dark');
                var box = document.createElement('div');
                box.setAttribute('role', 'status');
                box.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:3000;width:340px;max-width:calc(100vw - 32px);' +
                    'border-radius:14px;box-shadow:0 18px 45px rgba(15,23,42,.25);overflow:hidden;font-size:13px;' +
                    (gelap ? 'background:#263240;color:#e2e8f0;border:1px solid rgba(255,255,255,.1)' : 'background:#fff;color:#065f46;border:1px solid #d1fae5');
                var esc = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
                var isi = '<div style="display:flex;align-items:center;gap:8px;padding:12px 14px;background:#078148;color:#fff;font-weight:700">' +
                    '<i class="ti ti-forms" style="font-size:18px;color:#fff"></i><span style="flex:1;color:#fff">Ada ' + daftar.length + ' request untuk halaman ini</span>' +
                    '<button type="button" aria-label="Tutup" style="background:none;border:0;color:#fff;font-size:18px;cursor:pointer;line-height:1">&times;</button></div>' +
                    '<div style="padding:8px 14px 12px">';
                daftar.forEach(function (r) {
                    isi += '<a href="' + esc(r.url) + '" style="display:block;padding:8px 0;border-bottom:1px dashed ' + (gelap ? 'rgba(255,255,255,.1)' : '#d1fae5') + ';color:inherit;text-decoration:none">' +
                        '<b style="display:block">' + esc(r.judul) + '</b>' +
                        '<span style="font-size:12px;opacity:.75">' + (r.revisi ? '<span style="color:#f59e0b;font-weight:600">Perlu revisi</span> · ' : '') +
                        (r.batas ? 'Batas ' + esc(r.batas) : 'Tanpa batas waktu') + '</span>' +
                        '<span style="display:block;margin-top:4px;color:' + (gelap ? '#6ee7b7' : '#078148') + ';font-weight:600">Isi sekarang &rarr;</span></a>';
                });
                box.innerHTML = isi + '</div>';
                box.querySelector('button').addEventListener('click', function () {
                    try { sessionStorage.setItem(kunci, '1'); } catch (e) {}
                    box.remove();
                });
                document.body.appendChild(box);
            });
        </script>
    @endif
    <style>
        /* badge merah jumlah request di menu sidebar */
        .ra-menu-badge { margin-left: auto; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px; background: #ef4444; color: #fff !important; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
    </style>
    @stack('scripts')
</body>

</html>
