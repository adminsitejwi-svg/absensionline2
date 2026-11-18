{{-- Gaya halaman login disalin dari dev.jwi.id (portal-toko3 app/Views/auth/Login.php); latar diganti IMG/Background-Form.jpg --}}
<style>
        /* Halaman login (referensi: public/d/Tampilan login.jpg)
           latar halaman = gambar Background Login.jpg (sama di mode terang & gelap);
           panel kiri selalu navy; panel kanan (form): mode terang navy, mode gelap putih
           kartu dua kolom: kiri panel navy (branding NOC), kanan form Sign In */
        /* latar halaman: gambar jaringan (public/Logo/Background Login.jpg), sama di mode terang & gelap */
        body.login-page,
        html.dark body.login-page {
            font-family: 'Inter', sans-serif !important;
            background: url("{{ asset('IMG/Background-Form.jpg') }}") center / cover no-repeat fixed, #ffffff !important;
        }

        .lg-card {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 100%;
            max-width: 1060px;
            min-height: 620px;
            border-radius: 22px;
            overflow: hidden;
            background: var(--ra-card);
            box-shadow: 0 24px 60px rgba(15, 60, 39, .16);
        }

        html.dark .lg-card {
            box-shadow: 0 24px 60px rgba(0, 0, 0, .45);
        }

        /* panel kanan (form Sign In):
           mode terang = navy, mengikuti panel kiri; mode gelap = putih.
           variabel warna tema dibuat khusus di dalam panel ini */
        .lg-form {
            background: linear-gradient(160deg, #134b31 0%, #144c32 100%);
            color-scheme: dark;
            --ra-card: #144c32;
            --ra-heading: #ffffff;
            --ra-muted: #a9d6c1;
            --ra-input: #0f422a;
            --ra-border: #133224;
            --lg-aksen: #08a15a;
        }

        html.dark .lg-form {
            background: #ffffff;
            color-scheme: light;
            --ra-card: #ffffff;
            --ra-heading: #143d2a;
            --ra-muted: #7a9a8b;
            --ra-input: #ffffff;
            --ra-border: #e1eee8;
            --lg-aksen: #13623d;
        }

        /* isian otomatis browser mengikuti warna kotak isian */
        .lg-input:-webkit-autofill {
            -webkit-text-fill-color: var(--ra-heading);
            box-shadow: 0 0 0 1000px var(--ra-input) inset !important;
        }

        /* ===== panel kiri ===== */
        .lg-brand {
            position: relative;
            display: flex;
            flex-direction: column;
            padding: 54px 52px 52px;
            color: #fff;
            background:
                radial-gradient(ellipse 60% 45% at 82% 10%, rgba(20, 86, 55, .55), transparent 70%),
                radial-gradient(ellipse 50% 40% at 20% 0%, rgba(14, 63, 40, .35), transparent 70%),
                linear-gradient(160deg, #103f29 0%, #134b31 55%, #144c32 100%);
            overflow: hidden;
        }

        /* pola garis halus */
        .lg-brand::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, .025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, .025) 1px, transparent 1px);
            background-size: 4px 4px;
            pointer-events: none;
        }

        .lg-brand > * {
            position: relative;
        }

        /* logo N biru terang (public/Logo/Logo-N2.png) menggantikan tulisan "JWI", tanpa kotak */
        .lg-logo {
            display: inline-flex;
            align-items: center;
        }

        .lg-logo img {
            display: block;
            height: 72px;
            width: auto;
        }

        .lg-kecil {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: rgba(214, 245, 231, .8);
        }

        .lg-garis {
            width: 46px;
            height: 3px;
            border-radius: 3px;
            background: #078b4e;
        }

        .lg-judul {
            font-size: 44px;
            font-weight: 800;
            line-height: 1.12;
            letter-spacing: -.02em;
        }

        .lg-desk {
            max-width: 370px;
            font-size: 14.5px;
            line-height: 1.75;
            color: rgba(222, 248, 236, .85);
        }

        /* ===== panel kanan ===== */
        .lg-form {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 56px 80px 36px;
        }

        .lg-form-isi {
            width: 100%;
            max-width: 366px;
            margin: auto;
        }

        .lg-welcome {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--lg-aksen);
        }

        .lg-title {
            margin-top: 10px;
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -.02em;
            color: var(--ra-heading) !important;
        }

        .lg-sub {
            margin-top: 12px;
            font-size: 13px;
            color: var(--ra-muted);
        }

        .lg-label {
            display: block;
            margin-bottom: 8px;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--ra-heading) !important;
        }

        .lg-input {
            width: 100%;
            height: 48px;
            padding: 0 15px;
            border: 1px solid var(--ra-border);
            border-radius: 9px;
            font-size: 13.5px;
            background: var(--ra-input);
            color: var(--ra-heading);
            transition: border-color .15s, box-shadow .15s;
        }

        .lg-input::placeholder {
            color: #8aa699;
        }

        .lg-input:focus {
            outline: none;
            border-color: #13623d;
            box-shadow: 0 0 0 4px rgba(19, 98, 61, .12);
        }

        .lg-hide {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            display: grid;
            place-items: center;
            width: 32px;
            height: 32px;
            padding: 0;
            border: 0;
            background: transparent !important;
            box-shadow: none !important;
            outline: none !important;
            font-size: 20px;
            color: #8aa699;
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
            transition: color .15s;
        }

        .lg-hide:focus,
        .lg-hide:focus-visible,
        .lg-hide:active {
            outline: none !important;
            box-shadow: none !important;
            background: transparent !important;
        }

        .lg-hide:hover {
            color: var(--lg-aksen);
        }

        .lg-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            width: 100%;
            height: 48px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 700;
            color: #fff;
            background: #0f5f3a;
            box-shadow: 0 10px 22px rgba(15, 95, 58, .25);
            transition: background-color .15s, transform .15s, box-shadow .15s;
        }

        .lg-btn:hover {
            background: #0d5533;
            transform: translateY(-1px);
            box-shadow: 0 14px 26px rgba(15, 95, 58, .32);
        }

        .lg-btn:active {
            transform: translateY(1px);
        }

        .lg-btn i {
            font-size: 18px;
        }

        .lg-aman {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 26px;
            font-size: 11px;
            color: var(--ra-muted);
        }

        .lg-aman::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
        }

        .lg-copy {
            margin-top: 64px;
            text-align: center;
            font-size: 9.5px;
            color: var(--ra-muted);
        }

        /* panel kiri (Network Management System) selalu navy di mode terang & gelap;
           warna teksnya dibuat tegas agar tidak tertimpa warna judul/teks bawaan ruang.css */
        body.login-page .lg-brand .lg-judul { color: #ffffff !important; }
        body.login-page .lg-brand .lg-desk { color: rgba(222, 248, 236, .85); }
        body.login-page .lg-brand .lg-kecil { color: rgba(214, 245, 231, .8); }
        body.login-page .lg-brand .lg-logo { color: #ffffff; }

        /* animasi saat dibuka: kartu naik, isi muncul berurutan (delay dari --i) */
        @keyframes lgCardIn {
            from {
                opacity: 0;
                transform: translateY(30px) scale(.98);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        @keyframes lgItemIn {
            from {
                opacity: 0;
                transform: translateY(12px);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        .lg-card {
            animation: lgCardIn .6s cubic-bezier(.22, 1, .36, 1) backwards;
        }

        .lg-anim {
            animation: lgItemIn .5s cubic-bezier(.22, 1, .36, 1) backwards;
            animation-delay: calc(.3s + var(--i, 0) * .07s);
        }

        /* tombol dark/light melayang (dipasang ruang.js) */
        @keyframes lgToggleIn {
            from {
                opacity: 0;
                transform: scale(.3) rotate(-180deg);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        body.login-page .ra-theme-toggle.floating {
            animation: lgToggleIn .6s cubic-bezier(.34, 1.56, .64, 1) .9s backwards;
        }

        /* tahan animasi selama layar "Memuat halaman" (ruang.css) masih tampil */
        html.ra-pageload:not(.ra-pageload-out) body.login-page * {
            animation-play-state: paused;
        }

        @media (prefers-reduced-motion: reduce) {

            .lg-card,
            .lg-anim,
            body.login-page .ra-theme-toggle.floating {
                animation: none;
            }
        }

        @media (max-width: 900px) {
            .lg-card {
                grid-template-columns: 1fr;
                min-height: 0;
            }

            .lg-brand {
                padding: 36px 28px;
            }

            .lg-brand .lg-spasi {
                display: none;
            }

            .lg-judul {
                font-size: 32px;
            }

            .lg-form {
                padding: 40px 28px 28px;
            }

            .lg-copy {
                margin-top: 36px;
            }
        }
    
        /* tambahan Absensi Pengajian */
        .lg-logo img { height: 110px; }
        .lg-link { color: var(--lg-aksen); font-weight: 700; }
        .lg-link:hover { text-decoration: underline; }
        .lg-baris { display: flex; align-items: center; justify-content: space-between; gap: 12px; font-size: 12.5px; color: var(--ra-muted); }
        .lg-cek { display: inline-flex; align-items: center; gap: 8px; cursor: pointer; }
        .lg-cek input { width: 15px; height: 15px; accent-color: #0f5f3a; }
        .lg-daftar { margin-top: 18px; text-align: center; font-size: 12.5px; color: var(--ra-muted); }
        .lg-role { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .lg-role label { cursor: pointer; }
        .lg-role span.lg-role-box { display: flex; align-items: center; gap: 10px; height: 52px; padding: 0 12px; border: 1px solid var(--ra-border); border-radius: 9px; background: var(--ra-input); transition: border-color .15s, box-shadow .15s; }
        .lg-role span.lg-role-box i { font-size: 22px; color: var(--lg-aksen); }
        .lg-role b { display: block; font-size: 13px; color: var(--ra-heading); line-height: 1.2; }
        .lg-role small { display: block; font-size: 10.5px; color: var(--ra-muted); }
        .lg-role input:checked + span.lg-role-box { border-color: #13623d; box-shadow: 0 0 0 4px rgba(19, 98, 61, .14); }
        .lg-role input:focus-visible + span.lg-role-box { border-color: #13623d; }
        .lg-alert { display: flex; align-items: flex-start; gap: 8px; margin-top: 24px; padding: 12px; border-radius: 9px; font-size: 13px; }
        .lg-alert.is-error { color: #dc2626; background: #fef2f2; border: 1px solid #fecaca; }
        .lg-alert.is-ok { color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; }
        .lg-form.is-panjang { padding-top: 40px; padding-bottom: 28px; }
        .lg-form.is-panjang .lg-copy { margin-top: 28px; }
    </style>
