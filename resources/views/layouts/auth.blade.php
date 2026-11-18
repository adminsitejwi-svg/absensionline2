<!DOCTYPE html>
<html lang="id" data-ra-tema="penuh">

{{-- Tampilan disalin dari halaman login dev.jwi.id (portal-toko3 app/Views/auth/Login.php) --}}

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title')</title>
    @include('partials.favicon')
    {{-- blokir klik kanan, Ctrl+U, F12 & Ctrl+Shift+I (penghalang, bukan pengamanan utama) --}}
    @include('partials.blokir-inspect')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.35.0/dist/tabler-icons.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.theme')
    @include('partials.auth-style')
</head>

<body class="login-page min-h-screen flex items-center justify-center p-4">

    @if (session('success'))
        <div id="successAlert" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 w-full max-w-md px-4">
            <div class="bg-green-500 text-white rounded-xl shadow-xl overflow-hidden">
                <div class="flex items-center gap-3 px-5 py-4">
                    <i class="ti ti-circle-check text-3xl"></i>
                    <div>
                        <h4 class="font-bold">Berhasil</h4>
                        <p class="text-sm">{{ session('success') }}</p>
                    </div>
                </div>
                <div class="h-1 bg-green-400">
                    <div id="progressBar" class="h-full bg-white w-full"></div>
                </div>
            </div>
        </div>
    @endif

    <div class="lg-card">

        <!-- ===== KIRI: branding ===== -->
        <div class="lg-brand">
            <div class="lg-logo lg-anim" style="--i:0"><img src="{{ asset('IMG/logo-putih.png') }}" alt="Generus Harapan Jaya II"></div>
            <div class="lg-kecil mt-5 lg-anim" style="--i:1">Generus Harapan Jaya II</div>

            <div class="lg-garis mt-[66px] lg-anim" style="--i:2"></div>
            <h1 class="lg-judul mt-7 lg-anim" style="--i:3">Sistem<br>Absensi<br>Pengajian</h1>
            <p class="lg-desk mt-9 lg-anim" style="--i:4">Absensi kehadiran jamaah berbasis Face ID, terintegrasi dengan jadwal pengajian.</p>

            <div class="flex-1 lg-spasi"></div>
            <div class="lg-kecil lg-anim" style="--i:5; font-size:10px; letter-spacing:.16em">Generus Harapan Jaya II · Absensi Pengajian</div>
        </div>

        <!-- ===== KANAN: form ===== -->
        <div class="lg-form @yield('form-class')">
            <div class="lg-form-isi">
                <div class="lg-welcome lg-anim" style="--i:2">@yield('welcome')</div>
                <h2 class="lg-title lg-anim" style="--i:3">@yield('heading')</h2>
                <p class="lg-sub lg-anim" style="--i:4">@yield('subheading')</p>

                @if (session('error'))
                    <div class="lg-alert is-error lg-anim">
                        <i class="ti ti-alert-circle text-lg leading-5"></i>
                        <div>{{ session('error') }}</div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="lg-alert is-error lg-anim">
                        <i class="ti ti-alert-circle text-lg leading-5"></i>
                        <div>{{ $errors->first() }}</div>
                    </div>
                @endif

                @yield('content')

            </div>
        </div>
    </div>

    <script>
        // SHOW / HIDE PASSWORD: ikon mata dicoret = tersembunyi, mata terbuka = terlihat
        function togglePassword(id, tombol) {
            const input = document.getElementById(id);
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            tombol.querySelector('i').className = 'ti ' + (tampil ? 'ti-eye' : 'ti-eye-off');
            tombol.title = tampil ? 'Sembunyikan password' : 'Tampilkan password';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const alertBox = document.getElementById('successAlert');
            const progressBar = document.getElementById('progressBar');
            if (!alertBox) return;
            if (progressBar) {
                progressBar.style.transition = 'width 3s linear';
                setTimeout(() => progressBar.style.width = '0%', 100);
            }
            setTimeout(() => {
                alertBox.style.transition = 'all 0.5s ease';
                alertBox.style.opacity = '0';
                alertBox.style.transform = 'translate(-50%, -20px)';
                setTimeout(() => alertBox.remove(), 500);
            }, 3000);
        });
    </script>
</body>

</html>
