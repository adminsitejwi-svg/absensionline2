/* =====================================================================
 *  Waktu sholat & adzan otomatis (dimuat di semua halaman lewat layouts/app)
 *
 *  - Jam memakai jam & zona waktu perangkat (Windows/HP) pengguna.
 *  - Lokasi: GPS browser (navigator.geolocation) atau kota yang dipilih manual,
 *    disimpan di localStorage perangkat ini. Koordinat TIDAK dikirim ke server/layanan luar.
 *  - Waktu sholat dihitung di browser dengan metode Kemenag RI
 *    (Subuh 20°, Isya 18°, Ashar Syafi'i, Imsak = Subuh - 10 menit), dikalibrasi terhadap jadwal resmi
 *    Kemenag (9 kota WIB/WITA/WIT, Maret/Juni/November 2026): ihtiyat Subuh/Maghrib/Isya +2, Dzuhur +3,
 *    Ashar +1,9 menit, terbit/terbenam pada ketinggian matahari -1°, dibulatkan ke atas (Terbit ke bawah).
 *  - Saat masuk waktu Subuh/Dzuhur/Ashar/Maghrib/Isya, video adzan (YouTube) diputar:
 *    di dashboard jam di tengah kartu Waktu Sholat ([data-adzan-panggung]) berubah menjadi video,
 *    di halaman lain muncul pop-up. Setelah video selesai, tampilan kembali seperti semula.
 *    Browser hanya mengizinkan suara otomatis setelah halaman pernah diklik; bila diblokir,
 *    pop-up menampilkan tombol "Putar Adzan".
 *
 *  API untuk halaman (mis. kartu Waktu Sholat di dashboard): window.Adzan
 * ===================================================================== */
(function () {
    'use strict';

    var VIDEO_ID = 'vyaYa2Dr0gc';
    // video mentah (tanpa tampilan YouTube) bila tersedia: public/video/adzan.mp4 (diisi layouts/app)
    var VIDEO_LOKAL = window.ADZAN_VIDEO_LOKAL || null;
    var KUNCI_LOKASI = 'adzan-lokasi';
    var KUNCI_AKTIF = 'adzan-aktif';
    var KUNCI_DIPUTAR = 'adzan-diputar';
    var BATAS_PUTAR_MENIT = 5; // halaman yang dibuka sampai 5 menit setelah adzan masih memutar adzan

    var NAMA = { imsak: 'Imsak', subuh: 'Subuh', terbit: 'Terbit', dzuhur: 'Dzuhur', ashar: 'Ashar', maghrib: 'Maghrib', isya: 'Isya' };
    var URUTAN = ['imsak', 'subuh', 'terbit', 'dzuhur', 'ashar', 'maghrib', 'isya'];
    var WAKTU_ADZAN = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];

    // ---------- penyimpanan (aman bila localStorage diblokir) ----------
    function baca(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
    function simpan(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }

    function ambilLokasi() {
        try { var d = JSON.parse(baca(KUNCI_LOKASI) || 'null'); return d && isFinite(d.lat) && isFinite(d.lng) ? d : null; } catch (e) { return null; }
    }

    var pendengar = [];
    function kabari() { pendengar.forEach(function (f) { try { f(); } catch (e) {} }); }

    function setLokasi(d) {
        simpan(KUNCI_LOKASI, JSON.stringify(d));
        kabari();
    }

    function aktif() { return baca(KUNCI_AKTIF) !== '0'; }
    function setAktif(v) { simpan(KUNCI_AKTIF, v ? '1' : '0'); kabari(); }

    // ---------- kota terdekat (rumus haversine) ----------
    function jarakKm(a1, o1, a2, o2) {
        var r = Math.PI / 180, dA = (a2 - a1) * r, dO = (o2 - o1) * r;
        var h = Math.sin(dA / 2) * Math.sin(dA / 2) + Math.cos(a1 * r) * Math.cos(a2 * r) * Math.sin(dO / 2) * Math.sin(dO / 2);
        return 6371 * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
    }
    // kabupaten/kota terdekat dari titik GPS (data 514 kabupaten/kota: wilayah-indonesia.js)
    function kotaTerdekat(lat, lng) {
        var best = null;
        (window.WILAYAH_INDONESIA || []).forEach(function (prov) {
            prov[1].forEach(function (k) {
                var j = jarakKm(lat, lng, k[1], k[2]);
                if (!best || j < best.km) best = { nama: k[0], prov: prov[0], km: j };
            });
        });
        return best;
    }

    // ---------- deteksi lokasi GPS ----------
    function deteksi() {
        return new Promise(function (ok, gagal) {
            // kesalahan lokasi: e.judul & e.teks dipakai untuk pesan dari atas (notifAtas)
            function salah(judul, teks) { var e = new Error(judul + '. ' + teks); e.judul = judul; e.teks = teks; return e; }
            if (!navigator.geolocation) return gagal(salah('Browser tidak mendukung deteksi lokasi', 'Silakan pilih kota secara manual.'));
            navigator.geolocation.getCurrentPosition(function (p) {
                var lat = p.coords.latitude, lng = p.coords.longitude;
                var dekat = kotaTerdekat(lat, lng);
                var d = {
                    lat: lat, lng: lng, sumber: 'gps',
                    nama: dekat && dekat.km <= 60 ? 'Sekitar ' + dekat.nama : 'Titik lokasi Anda',
                    prov: dekat && dekat.km <= 60 ? dekat.prov : null,
                    akurasi: Math.round(p.coords.accuracy || 0),
                    waktu: Date.now(),
                };
                setLokasi(d);
                ok(d);
            }, function (e) {
                gagal(e.code === 1 ? salah('Izin lokasi ditolak', 'Izinkan lokasi di browser atau pilih kota secara manual.')
                    : e.code === 3 ? salah('Waktu habis saat membaca lokasi', 'Silakan coba kembali.')
                    : salah('Lokasi tidak dapat dibaca', 'Silakan coba kembali atau pilih kota secara manual.'));
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 10 * 60 * 1000 });
        });
    }

    // ---------- perhitungan waktu sholat (astronomi, metode Kemenag RI) ----------
    var R = Math.PI / 180;
    function sin(d) { return Math.sin(d * R); }
    function cos(d) { return Math.cos(d * R); }
    function tan(d) { return Math.tan(d * R); }
    function asin(x) { return Math.asin(x) / R; }
    function acos(x) { return Math.acos(Math.max(-1, Math.min(1, x))) / R; }
    function atan2(y, x) { return Math.atan2(y, x) / R; }
    function acot(x) { return Math.atan(1 / x) / R; }
    function fix(a, b) { a = a - b * Math.floor(a / b); return a < 0 ? a + b : a; }

    function julian(y, m, d) {
        if (m <= 2) { y -= 1; m += 12; }
        var A = Math.floor(y / 100), B = 2 - A + Math.floor(A / 4);
        return Math.floor(365.25 * (y + 4716)) + Math.floor(30.6001 * (m + 1)) + d + B - 1524.5;
    }

    function posisiMatahari(jd) {
        var D = jd - 2451545.0;
        var g = fix(357.529 + 0.98560028 * D, 360);
        var q = fix(280.459 + 0.98564736 * D, 360);
        var L = fix(q + 1.915 * sin(g) + 0.020 * sin(2 * g), 360);
        var e = 23.439 - 0.00000036 * D;
        var RA = atan2(cos(e) * sin(L), cos(L)) / 15;
        return { dekl: asin(sin(e) * sin(L)), eqt: q / 15 - fix(RA, 24) };
    }

    // jam (desimal, waktu lokal perangkat) untuk satu tanggal
    function hitung(tanggal, lat, lng) {
        var y = tanggal.getFullYear(), m = tanggal.getMonth() + 1, d = tanggal.getDate();
        var tz = -new Date(y, m - 1, d, 12).getTimezoneOffset() / 60; // zona waktu Windows pada tanggal itu
        var jd = julian(y, m, d) - lng / (15 * 24);

        function siang(t) { var s = posisiMatahari(jd + t); return fix(12 - s.eqt, 24); }
        function sudut(ang, t, arahPagi) {
            var s = posisiMatahari(jd + t);
            var z = siang(t);
            var v = acos((-sin(ang) - sin(s.dekl) * sin(lat)) / (cos(s.dekl) * cos(lat))) / 15;
            return z + (arahPagi ? -v : v);
        }
        function ashar(t) {
            var s = posisiMatahari(jd + t);
            var ang = -acot(1 + tan(Math.abs(lat - s.dekl)));
            return sudut(ang, t, false);
        }

        // dua putaran: perkiraan awal lalu diperhalus dengan posisi matahari pada jam tersebut
        var p = { subuh: 5, terbit: 6, dzuhur: 12, ashar: 13, maghrib: 18, isya: 18 };
        for (var i = 0; i < 2; i++) {
            p = {
                subuh: sudut(20, p.subuh / 24, true),
                terbit: sudut(1, p.terbit / 24, true),
                dzuhur: siang(p.dzuhur / 24),
                ashar: ashar(p.ashar / 24),
                maghrib: sudut(1, p.maghrib / 24, false),
                isya: sudut(18, p.isya / 24, false),
            };
        }

        var geser = tz - lng / 15;
        // ihtiyat (menit pengaman) hasil kalibrasi terhadap jadwal Kemenag
        var IHTIYAT = { subuh: 2, terbit: -2, dzuhur: 3, ashar: 1.9, maghrib: 2, isya: 2 };
        var hasil = {};
        Object.keys(p).forEach(function (k) {
            var x = (p[k] + geser) * 60 + IHTIYAT[k];
            var menit = k === 'terbit' ? Math.floor(x) : Math.ceil(x); // terbit = batas akhir Subuh: dibulatkan ke bawah
            hasil[k] = new Date(y, m - 1, d, 0, menit, 0, 0);
        });
        hasil.imsak = new Date(hasil.subuh.getTime() - 10 * 60000);
        return hasil;
    }

    function jadwalHariIni() {
        var lok = ambilLokasi();
        if (!lok) return null;
        return hitung(new Date(), lok.lat, lok.lng);
    }

    // waktu sholat berikutnya (melewati tengah malam -> Subuh besok)
    function berikutnya(sekarang) {
        var lok = ambilLokasi();
        if (!lok) return null;
        sekarang = sekarang || new Date();
        var hari = hitung(sekarang, lok.lat, lok.lng);
        for (var i = 0; i < URUTAN.length; i++) {
            var k = URUTAN[i];
            if (k !== 'imsak' && k !== 'terbit' && hari[k] > sekarang) return { kunci: k, nama: NAMA[k], waktu: hari[k] };
        }
        var besok = new Date(sekarang.getFullYear(), sekarang.getMonth(), sekarang.getDate() + 1);
        var b = hitung(besok, lok.lat, lok.lng);
        return { kunci: 'subuh', nama: NAMA.subuh, waktu: b.subuh };
    }

    // ---------- format jam & zona waktu perangkat ----------
    function dua(n) { return (n < 10 ? '0' : '') + n; }
    function jamMenit(t) { return dua(t.getHours()) + ':' + dua(t.getMinutes()); }
    function zona(t) {
        var off = -(t || new Date()).getTimezoneOffset() / 60;
        if (off === 7) return 'WIB';
        if (off === 8) return 'WITA';
        if (off === 9) return 'WIT';
        return 'GMT' + (off >= 0 ? '+' : '') + off;
    }

    // ---------- pop-up & pemutar adzan ----------
    var modal = null, apiSiap = null;

    function muatApiYoutube() {
        if (apiSiap) return apiSiap;
        apiSiap = new Promise(function (ok) {
            if (window.YT && window.YT.Player) return ok();
            var lama = window.onYouTubeIframeAPIReady;
            window.onYouTubeIframeAPIReady = function () { if (lama) lama(); ok(); };
            var s = document.createElement('script');
            s.src = 'https://www.youtube.com/iframe_api';
            document.head.appendChild(s);
        });
        return apiSiap;
    }

    // isi layar video: media + tirai (menutup tampilan YouTube; klik = jeda / putar) + tombol suara (Bisukan / Bunyikan).
    // Jeda / putar cukup satu: tombol bulat di tengah video, muncul saat kursor di atas video (video digelapkan)
    // dan selalu tampil saat dijeda.
    var IKON_JEDA = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1.2"/><rect x="14" y="5" width="4" height="14" rx="1.2"/></svg>';
    var IKON_PUTAR = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.4-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>';
    var HTML_LAYAR =
        '<div class="adzan-media" data-adzan-media></div>' +
        '<div class="adzan-tirai" data-adzan-tirai role="button" aria-label="Jeda">' +
        '<span class="adzan-teks" data-adzan-teks></span>' +
        '<span class="adzan-tengah" data-adzan-tengah>' + IKON_JEDA + '</span>' +
        '</div>' +
        '<div class="adzan-kontrol"><button type="button" class="adzan-tombol" data-adzan-suara>Bisukan</button></div>';

    function buatModal() {
        if (modal) return modal;
        modal = document.createElement('div');
        modal.className = 'adzan-modal fixed';
        modal.hidden = true;
        modal.innerHTML =
            '<div class="adzan-box" role="dialog" aria-modal="true" aria-labelledby="adzanJudul">' +
            '  <div class="adzan-head">' +
            '    <div><div class="adzan-eyebrow">Telah masuk waktu sholat</div><h3 id="adzanJudul">Adzan</h3><small id="adzanInfo"></small></div>' +
            '    <button type="button" class="adzan-tutup" aria-label="Tutup">&times;</button>' +
            '  </div>' +
            '  <div class="adzan-video" data-adzan-layar>' + HTML_LAYAR + '</div>' +
            '  <div class="adzan-kaki"><button type="button" class="adzan-btn-tutup">Tutup</button></div>' +
            '</div>';
        document.body.appendChild(modal);
        modal.querySelector('.adzan-tutup').onclick = tutup;
        modal.querySelector('.adzan-btn-tutup').onclick = tutup;
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) tutup(); });
        return modal;
    }

    // ---------- adzan yang sedang berjalan disimpan agar reload halaman tidak menghentikannya ----------
    // { kunci, waktu (ms), manual, posisi (detik), durasi (detik), jeda, disimpan (ms) }
    var KUNCI_SEDANG = 'adzan-sedang';
    var sedang = null; // { kunci, waktu, manual } adzan yang sedang diputar di halaman ini

    function simpanSedang(p, paksaJeda) {
        if (!sedang || !p || !p.posisi) return;
        simpan(KUNCI_SEDANG, JSON.stringify({
            kunci: sedang.kunci, waktu: sedang.waktu, manual: sedang.manual,
            posisi: p.posisi(), durasi: p.durasi(), jeda: paksaJeda || p.dijedaPengguna(), disimpan: Date.now(),
        }));
    }
    function hapusSedang() {
        sedang = null;
        try { localStorage.removeItem(KUNCI_SEDANG); } catch (e) {}
    }
    // posisi lanjutan setelah reload; null bila tidak ada / sudah selesai
    function ambilSedang() {
        var d;
        try { d = JSON.parse(baca(KUNCI_SEDANG) || 'null'); } catch (e) { return null; }
        if (!d || !isFinite(d.posisi) || !isFinite(d.disimpan)) return null;
        var lewat = (Date.now() - d.disimpan) / 1000;
        var posisi = d.jeda ? d.posisi : d.posisi + lewat;
        var durasi = d.durasi > 0 ? d.durasi : 600;
        if (lewat > 6 * 3600 || posisi >= durasi - 1) { hapusSedang(); return null; }
        d.mulai = posisi;
        return d;
    }

    // satu pemutar per tempat ("modal" = pop-up, "panggung" = layar jam di kartu dashboard)
    var pemutar = {};

    function hentikan(tempat) {
        var p = pemutar[tempat];
        if (p) { p.hentikan(); delete pemutar[tempat]; }
    }

    /**
     * Memutar video adzan polos di dalam `layar` (berisi HTML_LAYAR).
     * - Jeda / putar: klik video (satu kontrol saja). Saat dijeda video tetap terlihat (tidak digelapkan).
     * - Tombol suara: Bisukan / Bunyikan ("Bunyikan" disorot bila browser memblokir suara otomatis).
     * - opsi.mulai: detik awal (lanjutan setelah reload); opsi.jeda: mulai dalam keadaan dijeda.
     * Sumber: file mentah lokal (<video> tanpa kontrol) atau YouTube tanpa kontrol & tertutup tirai.
     */
    function putarDi(tempat, layar, saatSelesai, opsi) {
        hentikan(tempat);
        opsi = opsi || {};
        var host = layar.querySelector('[data-adzan-media]');
        var tirai = layar.querySelector('[data-adzan-tirai]');
        var tSuara = layar.querySelector('[data-adzan-suara]');
        var teks = layar.querySelector('[data-adzan-teks]');
        var tengah = layar.querySelector('[data-adzan-tengah]');
        host.innerHTML = '';

        var p = { status: function () { return { jeda: true, bisu: false }; } };
        var pernahJalan = false;
        var dijeda = !!opsi.jeda; // dijeda oleh pengguna (klik video)
        var tertutup = true;      // tirai hitam sedang menutup video (hanya saat memuat)
        var penyimpan = null;

        function selesai() {
            clearInterval(penyimpan);
            hapusSedang();
            if (saatSelesai) saatSelesai();
        }
        function bukaTirai() { tirai.classList.remove('is-tutup'); teks.textContent = ''; tertutup = false; }
        // ikon tombol tengah: Putar saat dijeda, Jeda saat berjalan
        function ikonTengah() {
            tirai.classList.toggle('is-dijeda', dijeda);
            tengah.innerHTML = dijeda ? IKON_PUTAR : IKON_JEDA;
            tirai.setAttribute('aria-label', dijeda ? 'Putar' : 'Jeda'); // tanpa tooltip (title) agar tidak muncul tulisan di atas video
        }

        function perbarui() {
            var st = p.status();
            if (dijeda) {
                // dijeda: video tetap terlihat dalam keadaan berhenti
                if (tertutup) bukaTirai();
            } else if (st.jeda) {
                // sedang memuat: tirai menutup agar judul, channel & logo YouTube tidak terlihat
                tertutup = true;
                tirai.classList.add('is-tutup');
                teks.textContent = pernahJalan ? 'Memuat…' : 'Memuat video adzan…';
            } else if (tertutup) {
                // mulai berjalan: tirai dibuka 0,8 detik kemudian agar ikon putar YouTube yang muncul sekejap tidak terlihat
                pernahJalan = true;
                tertutup = false;
                setTimeout(function () { if (!p.status().jeda || dijeda) bukaTirai(); }, 800);
            }
            if (!st.jeda) pernahJalan = true;
            ikonTengah();
            // tombol suara: "Bunyikan" disorot hijau saat video tanpa suara
            tSuara.textContent = st.bisu ? 'Bunyikan' : 'Bisukan';
            tSuara.classList.toggle('is-sorot', st.bisu);
            simpanSedang(p);
        }
        tSuara.onclick = function () { if (p.suara) p.suara(); setTimeout(perbarui, 150); };
        // jeda / putar: klik video
        tirai.onclick = function () {
            if (!p.jeda) return;
            var berjalan = !p.status().jeda;
            if (!berjalan && !pernahJalan && !dijeda) return; // masih memuat
            dijeda = berjalan;
            ikonTengah(); // ikon langsung berganti
            p.jeda();
            setTimeout(perbarui, 150);
        };

        function mulaiSimpan() {
            clearInterval(penyimpan);
            penyimpan = setInterval(function () {
                if (pemutar[tempat] !== p) return clearInterval(penyimpan);
                simpanSedang(p);
            }, 2000);
        }

        if (VIDEO_LOKAL) {
            var v = document.createElement('video');
            v.src = VIDEO_LOKAL;
            v.playsInline = true;
            v.preload = 'auto';
            host.appendChild(v);
            p = {
                jeda: function () { if (v.paused) v.play(); else v.pause(); },
                suara: function () { v.muted = !v.muted; },
                status: function () { return { jeda: v.paused, bisu: v.muted }; },
                posisi: function () { return v.currentTime || 0; },
                durasi: function () { return isFinite(v.duration) ? v.duration : 0; },
                dijedaPengguna: function () { return dijeda; },
                hentikan: function () { clearInterval(penyimpan); v.pause(); v.removeAttribute('src'); v.load(); },
            };
            ['play', 'playing', 'pause', 'waiting', 'loadeddata', 'volumechange'].forEach(function (ev) { v.addEventListener(ev, perbarui); });
            v.addEventListener('ended', selesai);
            if (opsi.mulai) v.addEventListener('loadedmetadata', function () { v.currentTime = opsi.mulai; }, { once: true });
            pemutar[tempat] = p;
            mulaiSimpan();
            if (dijeda) { v.addEventListener('loadeddata', perbarui, { once: true }); perbarui(); return; }
            v.play().catch(function () { v.muted = true; return v.play().catch(function () {}); }).then(perbarui);
            perbarui();
            return;
        }

        var div = document.createElement('div');
        host.appendChild(div);
        var yt = null;
        p = {
            jeda: function () { if (!yt) return; if (yt.getPlayerState() === 1) yt.pauseVideo(); else yt.playVideo(); },
            suara: function () { if (!yt) return; if (yt.isMuted()) { yt.unMute(); yt.setVolume(100); } else yt.mute(); },
            status: function () {
                if (!yt || !yt.getPlayerState) return { jeda: true, bisu: false };
                var s = yt.getPlayerState();
                return { jeda: s !== 1 && s !== 3, bisu: yt.isMuted() };
            },
            posisi: function () { return yt && yt.getCurrentTime ? yt.getCurrentTime() || 0 : (opsi.mulai || 0); },
            durasi: function () { return yt && yt.getDuration ? yt.getDuration() || 0 : 0; },
            dijedaPengguna: function () { return dijeda; },
            hentikan: function () { clearInterval(penyimpan); if (yt && yt.destroy) { try { yt.stopVideo(); yt.destroy(); } catch (e) {} } yt = null; },
        };
        pemutar[tempat] = p;
        perbarui();
        // video tidak juga berjalan (mis. internet terputus): beri tahu, jangan "Memuat…" terus-menerus
        setTimeout(function () {
            if (pemutar[tempat] === p && !pernahJalan && !dijeda) {
                teks.textContent = 'Video adzan tidak dapat dimuat. Periksa koneksi internet, lalu tekan Kembali ke Jam.';
            }
        }, 20000);
        muatApiYoutube().then(function () {
            if (pemutar[tempat] !== p) return; // sudah dihentikan sebelum API siap
            yt = new YT.Player(div, {
                videoId: VIDEO_ID,
                // tanpa kontrol, tombol layar penuh, rekomendasi & anotasi: tampilan video polos
                playerVars: {
                    autoplay: 1, controls: 0, disablekb: 1, fs: 0, iv_load_policy: 3, rel: 0, modestbranding: 1, playsinline: 1,
                    start: Math.floor(opsi.mulai || 0),
                },
                events: {
                    onReady: function (e) {
                        e.target.unMute(); e.target.setVolume(100);
                        if (opsi.mulai) e.target.seekTo(opsi.mulai, true);
                        if (dijeda) {
                            // lanjutan setelah reload dalam keadaan dijeda: tampilkan gambar di posisi itu lalu berhenti
                            e.target.playVideo();
                            setTimeout(function () { if (yt && dijeda) { yt.pauseVideo(); perbarui(); } }, 700);
                        } else {
                            e.target.playVideo();
                        }
                        mulaiSimpan();
                        // suara otomatis diblokir browser: putar tanpa suara, tombol "Bunyikan" disorot
                        setTimeout(function () {
                            if (pemutar[tempat] !== p || !yt || dijeda) return;
                            // 1 = berjalan, 3 = sedang memuat: bukan diblokir. Selain itu (belum mulai) = diblokir browser
                            var st = yt.getPlayerState();
                            if (st !== 1 && st !== 3) { yt.mute(); yt.playVideo(); }
                            perbarui();
                        }, 2500);
                    },
                    onStateChange: function (e) {
                        perbarui();
                        if (e.data === 0) selesai();
                    },
                },
            });
        });
    }

    // Pop-up ditutup (Tutup / × / Esc) di halaman lain: video TIDAK dibuang, tetapi disimpan dalam keadaan dijeda
    // di posisi terakhir. Saat kembali ke Dashboard, layar kartu langsung menampilkan video itu (dijeda), bukan jam.
    function tutup() {
        if (modal) modal.hidden = true;
        simpanSedang(pemutar.modal, true);
        hentikan('modal');
        sedang = null;
    }

    // video di pop-up selesai diputar: tutup & lupakan (tidak dilanjutkan di Dashboard)
    function selesaiModal() {
        if (modal) modal.hidden = true;
        hentikan('modal');
    }

    // ---------- layar jam di kartu dashboard: jam berubah menjadi video saat adzan ----------
    function panggung() { return document.querySelector('[data-adzan-panggung]'); }

    // bagian kartu di luar layar (judul & tombol "Kembali ke Jam"), bila ada
    function diKartu(pg, sel) {
        var kartu = pg.closest('[data-adzan-kartu]') || pg;
        return kartu.querySelector(sel);
    }
    function tampilkan(el, ya) { if (el) el.hidden = !ya; }

    function kembaliKeJam() {
        var pg = panggung();
        if (!pg || !pg.classList.contains('is-adzan')) return;
        hentikan('panggung');
        hapusSedang();
        pg.classList.remove('is-adzan');
        pg.querySelector('[data-adzan-video]').hidden = true;
        pg.querySelector('[data-adzan-jam]').hidden = false;
        tampilkan(diKartu(pg, '[data-adzan-label]'), false);
        tampilkan(diKartu(pg, '[data-adzan-normal]'), true);
        tampilkan(diKartu(pg, '[data-adzan-kembali]'), false);
    }

    // manual = diputar dari kotak waktu sholat yang diklik (bukan karena masuk waktu)
    // opsi: { mulai: detik, jeda: bool } untuk melanjutkan adzan setelah reload
    function putar(kunci, waktu, manual, opsi) {
        var lok = ambilLokasi();
        var tes = !NAMA[kunci];
        // Imsak & Terbit bukan adzan: judulnya cukup nama waktunya
        var judul = tes ? 'Tes Adzan' : (WAKTU_ADZAN.indexOf(kunci) >= 0 ? 'Adzan ' : '') + NAMA[kunci];
        var eyebrow = !NAMA[kunci] ? 'Uji coba suara adzan' : (manual ? 'Diputar dari jadwal waktu sholat' : 'Telah masuk waktu sholat');
        var info = [waktu ? jamMenit(waktu) + ' ' + zona(waktu) : '', lok ? lok.nama : ''].filter(Boolean).join(' · ');
        sedang = { kunci: kunci, waktu: waktu ? waktu.getTime() : null, manual: !!manual };

        // halaman dengan kartu Waktu Sholat: jam di tengah kartu berubah menjadi video
        var pg = panggung();
        if (pg) {
            [['[data-adzan-judul]', judul], ['[data-adzan-eyebrow]', eyebrow], ['[data-adzan-info]', info]].forEach(function (x) {
                var e = diKartu(pg, x[0]);
                if (e) e.textContent = x[1];
            });
            // Tes Adzan: judul kartu tetap "Waktu Sholat" (tanpa label uji coba & lokasi)
            tampilkan(diKartu(pg, '[data-adzan-label]'), !tes);
            tampilkan(diKartu(pg, '[data-adzan-normal]'), tes);
            // layar lain di kartu (mis. Lihat Jadwal) ditutup saat video diputar; tombol "Lihat Jadwal" dimunculkan lagi
            Array.prototype.forEach.call(pg.querySelectorAll('[data-ws-layar]'), function (l) { l.hidden = true; });
            tampilkan(diKartu(pg, '[data-ws="lihat-jadwal"]'), true);
            var kembali = diKartu(pg, '[data-adzan-kembali]');
            tampilkan(kembali, true);
            if (kembali) kembali.onclick = kembaliKeJam;
            var layar = pg.querySelector('[data-adzan-video]');
            if (!layar.querySelector('[data-adzan-media]')) layar.innerHTML = HTML_LAYAR;
            pg.querySelector('[data-adzan-jam]').hidden = true;
            layar.hidden = false;
            pg.classList.add('is-adzan');
            putarDi('panggung', layar, kembaliKeJam, opsi);
            return;
        }

        // halaman lain: pop-up
        buatModal();
        modal.querySelector('.adzan-eyebrow').textContent = eyebrow;
        modal.querySelector('#adzanJudul').textContent = judul;
        modal.querySelector('#adzanInfo').textContent = info;
        modal.hidden = false;
        putarDi('modal', modal.querySelector('[data-adzan-layar]'), selesaiModal, opsi);
    }

    // adzan yang sedang berjalan sebelum halaman di-reload: lanjutkan dari posisi terakhir
    function lanjutkanSetelahReload() {
        var d = ambilSedang();
        if (!d) return false;
        // video yang dijeda / pop-upnya ditutup hanya dibuka lagi di Dashboard (kartu Waktu Sholat);
        // di halaman lain pop-up tidak muncul lagi. Video yang sedang berjalan tetap dilanjutkan di halaman mana pun.
        if (d.jeda && !panggung()) return false;
        putar(d.kunci, d.waktu ? new Date(d.waktu) : null, d.manual, { mulai: d.mulai, jeda: d.jeda });
        return true;
    }

    // ---------- pemeriksa waktu adzan (tiap detik) ----------
    function hariKey(t) { return t.getFullYear() + '-' + dua(t.getMonth() + 1) + '-' + dua(t.getDate()); }

    function periksa() {
        if (!aktif()) return;
        var lok = ambilLokasi();
        if (!lok) return;
        var now = new Date();
        var hari = hitung(now, lok.lat, lok.lng);
        WAKTU_ADZAN.forEach(function (k) {
            var t = hari[k], selisih = now - t;
            if (selisih < 0 || selisih > BATAS_PUTAR_MENIT * 60000) return;
            var kunci = hariKey(now) + '|' + k;
            if (baca(KUNCI_DIPUTAR) === kunci) return;
            simpan(KUNCI_DIPUTAR, kunci);
            putar(k, t);
        });
    }

    window.Adzan = {
        NAMA: NAMA, URUTAN: URUTAN,
        lokasi: ambilLokasi, setLokasi: setLokasi, deteksi: deteksi, kotaTerdekat: kotaTerdekat,
        hitung: hitung, hariIni: jadwalHariIni, berikutnya: berikutnya,
        aktif: aktif, setAktif: setAktif, putar: putar, tutup: tutup, kembaliKeJam: kembaliKeJam,
        jamMenit: jamMenit, zona: zona,
        onUbah: function (f) { pendengar.push(f); },
    };

    // ubah lokasi / status dari tab lain ikut terbaca
    window.addEventListener('storage', function (e) { if (e.key === KUNCI_LOKASI || e.key === KUNCI_AKTIF) kabari(); });

    function mulai() {
        // kartu Waktu Sholat ada di halaman: siapkan API YouTube lebih awal agar video langsung tampil saat adzan / diklik
        if (!VIDEO_LOKAL && panggung()) muatApiYoutube();
        // reload saat adzan / Tes Adzan sedang berjalan: lanjutkan, jangan kembali ke jam
        lanjutkanSetelahReload();
        periksa();
        setInterval(periksa, 1000);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mulai); else mulai();
})();
