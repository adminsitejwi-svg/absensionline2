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
                ['route' => 'administrator.absen.index', 'label' => 'Absensi', 'icon' => 'ti-scan'],
                ['route' => 'administrator.absen.riwayat', 'label' => 'Riwayat Absensi', 'icon' => 'ti-clock-check'],
                ['route' => 'administrator.wakil.index', 'label' => 'Absensi Diwakilkan', 'icon' => 'ti-users-plus'],
            ],
            // Data Jamaah & Profile dalam satu kelompok
            'Jamaah & Akun' => [
                ['route' => 'administrator.users.index', 'label' => 'Data Jamaah', 'icon' => 'ti-users'],
                ['route' => 'profile.index', 'label' => 'Profile', 'icon' => 'ti-user-circle'],
            ],
            'Informasi' => [
                ['route' => 'administrator.log.index', 'label' => 'Log Aktivitas', 'icon' => 'ti-history'],
            ],
        ]
        : [
            'Halaman Utama' => [
                ['route' => 'user.dashboard', 'label' => 'Dashboard', 'icon' => 'ti-home'],
            ],
            'Absensi' => [
                ['route' => 'user.absensi.index', 'label' => 'Absensi', 'icon' => 'ti-scan'],
                ['route' => 'user.absensi.riwayat', 'label' => 'Riwayat Absensi', 'icon' => 'ti-clock-check'],
                ['route' => 'user.wakil.index', 'label' => 'Absensi Diwakilkan', 'icon' => 'ti-users-plus'],
            ],
            'Akun' => [
                ['route' => 'profile.index', 'label' => 'Profile', 'icon' => 'ti-user-circle'],
            ],
        ];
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
    @stack('scripts')
</body>

</html>
