{{-- Kartu Waktu Sholat & Jadwal Pengajian (dashboard admin & jamaah), satu kartu.
     Layar 16:9 dengan jam di tengah. Jam & tanggal mengikuti perangkat (Windows/HP); waktu sholat dihitung
     dari titik lokasi pengguna (GPS, atau pilihan Provinsi -> Kabupaten/Kota dari 514 kabupaten/kota di
     public/assets/theme/wilayah-indonesia.js) oleh public/assets/theme/adzan.js.
     - Saat masuk waktu adzan, jam di layar otomatis berubah menjadi video adzan ([data-adzan-panggung]).
     - Kotak waktu yang SUDAH lewat bisa diklik untuk memutar adzannya; yang belum tiba menunggu waktunya.
     - Tombol "Lihat Jadwal" mengubah layar menjadi daftar jadwal pengajian mendatang ([data-ws-layar]).
     Parameter: $jadwalMendatang, $semuaUrl (Lihat Semua), $barisUrl (fn ($jadwal) => url baris). --}}
<div class="db-card ws-card" id="waktuSholat" data-adzan-kartu>
    <div class="ws-atas">
        <div class="ws-judul">
            <span data-adzan-normal>Waktu Sholat</span>
            {{-- saat adzan: judul kartu menampilkan nama adzan (video tetap bersih tanpa tulisan di atasnya) --}}
            <span class="ws-adzan-label" data-adzan-label hidden>
                <small data-adzan-eyebrow>Telah masuk waktu sholat</small>
                <b data-adzan-judul>Adzan</b>
                <em data-adzan-info></em>
            </span>
        </div>
        <div class="ws-lokasi">
            <span class="ws-lokasi-teks" title="Lokasi untuk menghitung waktu sholat" data-ws="lokasi">Lokasi belum ditentukan</span>
            <button type="button" class="ws-btn is-hijau" data-ws="deteksi">Deteksi Lokasi</button>
            {{-- pilihan manual: Provinsi lalu Kabupaten/Kota (38 provinsi, 514 kabupaten/kota) --}}
            <select class="ws-select" data-ws="provinsi" title="Pilih provinsi">
                <option value="">Pilih provinsi…</option>
            </select>
            <select class="ws-select" data-ws="kota" title="Pilih kabupaten/kota" disabled>
                <option value="">Pilih kabupaten/kota…</option>
            </select>
        </div>
    </div>

    {{-- LAYAR: jam di tengah; berubah menjadi video saat adzan, atau daftar jadwal lewat "Lihat Jadwal" --}}
    <div class="ws-panggung" data-adzan-panggung>
        <div class="ws-layar-jam" data-adzan-jam>
            <div class="ws-zona" data-ws="zona">&nbsp;</div>
            <div class="ws-jam" data-ws="jam">--:--:--</div>
            <div class="ws-tgl" data-ws="tanggal">&nbsp;</div>
            <div class="ws-menuju" data-ws="menuju">Tentukan titik lokasi agar waktu sholat sesuai dengan tempat Anda berada.</div>
        </div>

        {{-- JADWAL PENGAJIAN MENDATANG (tampil lewat tombol "Lihat Jadwal") --}}
        <div class="ws-layar-jadwal" data-ws-layar="jadwal" hidden>
            <div class="ws-jadwal-head">
                <b>Jadwal Pengajian Mendatang</b>
                <a href="{{ $semuaUrl }}" class="ws-jadwal-semua">Lihat Semua</a>
            </div>
            <div class="ws-jadwal-isi">
                @forelse ($jadwalMendatang as $j)
                    <a href="{{ $barisUrl($j) }}" class="ws-jadwal-baris" title="{{ $j->nama_pengajian }}">
                        <span class="ws-jadwal-tgl">
                            <b>{{ $j->tanggal->format('d') }}</b>
                            <small>{{ $j->tanggal->translatedFormat('M') }}</small>
                        </span>
                        <span class="ws-jadwal-teks">
                            <b>{{ $j->nama_pengajian }}</b>
                            <small>
                                {{ $j->tanggal->isToday() ? 'Hari ini' : ($j->tanggal->isTomorrow() ? 'Besok' : $j->tanggal->translatedFormat('l')) }}
                                · Kajian {{ $j->jam('jam_mulai') }}–{{ $j->jam('jam_selesai') }}
                                · Absensi {{ $j->jam('absensi_mulai') }}–{{ $j->jam('absensi_selesai') }}
                                · {{ $j->lokasi }}
                            </small>
                        </span>
                        @include('partials.badge', ['status' => $j->status === 'aktif' && $j->tanggal->isToday() ? $j->statusJendelaAbsensi() : $j->status])
                    </a>
                @empty
                    <div class="ws-jadwal-kosong">Belum ada jadwal pengajian mendatang</div>
                @endforelse
            </div>
        </div>

        {{-- diisi adzan.js: video polos + satu tombol suara (Bisukan / Bunyikan) --}}
        <div class="ws-layar-video" data-adzan-video hidden></div>
    </div>

    <div class="ws-grid" data-ws="grid" hidden></div>

    <div class="ws-kaki">
        <label class="ws-saklar"><input type="checkbox" data-ws="aktif"> Adzan otomatis</label>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="ws-btn" data-ws="lihat-jadwal">Lihat Jadwal</button>
            <button type="button" class="ws-btn" data-ws="tes">Tes Adzan</button>
            <button type="button" class="ws-btn is-hijau" data-adzan-kembali hidden>Kembali ke Jam</button>
        </div>
    </div>
</div>

@push('scripts')
    {{-- data 38 provinsi & 514 kabupaten/kota (koordinat pusat) untuk pilihan lokasi --}}
    <script src="{{ asset('assets/theme/wilayah-indonesia.js') }}?v={{ @filemtime(public_path('assets/theme/wilayah-indonesia.js')) ?: '1' }}"></script>
    <script>
        (function() {
            const kartu = document.getElementById('waktuSholat');
            const el = (n) => kartu.querySelector('[data-ws="' + n + '"]');
            const panggung = kartu.querySelector('[data-adzan-panggung]');
            const layarJam = kartu.querySelector('[data-adzan-jam]');
            const layarJadwal = kartu.querySelector('[data-ws-layar="jadwal"]');
            const tombolKembali = kartu.querySelector('[data-adzan-kembali]');
            const dua = (n) => String(n).padStart(2, '0');
            const fTanggal = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });


            function siap(f) {
                if (window.Adzan) return f();
                window.addEventListener('load', f);
            }

            siap(function() {
                const A = window.Adzan;

                // ---- pilihan lokasi manual: Provinsi -> Kabupaten/Kota ----
                const WILAYAH = window.WILAYAH_INDONESIA || [];
                WILAYAH.forEach(([prov], i) => el('provinsi').add(new Option(prov, i)));

                function isiKota(iProv, namaTerpilih) {
                    const sel = el('kota');
                    sel.length = 1; // sisakan "Pilih kabupaten/kota…"
                    sel.disabled = iProv === '';
                    if (iProv === '') return;
                    WILAYAH[iProv][1].forEach(([nama], i) => sel.add(new Option(nama, i)));
                    if (namaTerpilih) {
                        const j = WILAYAH[iProv][1].findIndex(([nama]) => nama === namaTerpilih);
                        sel.value = j >= 0 ? String(j) : '';
                    }
                }
                el('provinsi').addEventListener('change', function() { isiKota(this.value); });
                el('kota').addEventListener('change', function() {
                    const iProv = el('provinsi').value;
                    if (this.value === '' || iProv === '') return;
                    const [nama, lat, lng] = WILAYAH[iProv][1][this.value];
                    A.setLokasi({ lat, lng, nama, prov: WILAYAH[iProv][0], sumber: 'kota', waktu: Date.now() });
                });

                // lokasi pilihan tersimpan: tampilkan lagi provinsi & kabupaten/kotanya
                (function() {
                    const lok = A.lokasi();
                    if (!lok || lok.sumber !== 'kota' || !lok.prov) return;
                    const iProv = WILAYAH.findIndex(([prov]) => prov === lok.prov);
                    if (iProv < 0) return;
                    el('provinsi').value = String(iProv);
                    isiKota(String(iProv), lok.nama);
                })();

                el('deteksi').addEventListener('click', function() {
                    const tombol = this;
                    tombol.disabled = true;
                    tombol.textContent = 'Mendeteksi…';
                    A.deteksi()
                        .then(() => { el('provinsi').value = ''; isiKota(''); })
                        // kesalahan lokasi: pesan dari atas, sama persis dengan pesan "Berhasil" (partials/flash: notifAtas)
                        .catch((e) => window.notifAtas(e.judul || 'Lokasi tidak dapat dibaca', e.teks || e.message, 'ti-map-pin-off'))
                        .finally(() => {
                            tombol.disabled = false;
                            tombol.textContent = A.lokasi() ? 'Perbarui Lokasi' : 'Deteksi Lokasi';
                        });
                });

                el('aktif').checked = A.aktif();
                el('aktif').addEventListener('change', function() { A.setAktif(this.checked); });
                el('tes').addEventListener('click', () => A.putar('tes', null));

                // ---- Lihat Jadwal: layar jam berubah menjadi daftar jadwal pengajian ----
                el('lihat-jadwal').addEventListener('click', () => {
                    A.kembaliKeJam(); // video yang sedang diputar dihentikan dulu
                    layarJam.hidden = true;
                    layarJadwal.hidden = false;
                    tombolKembali.hidden = false;
                    el('lihat-jadwal').hidden = true;
                });
                // Kembali ke Jam (juga dipakai adzan.js untuk menghentikan video)
                tombolKembali.addEventListener('click', () => {
                    layarJadwal.hidden = true;
                    el('lihat-jadwal').hidden = false;
                    if (!panggung.classList.contains('is-adzan')) {
                        layarJam.hidden = false;
                        tombolKembali.hidden = true;
                    }
                });

                // ---- kotak waktu sholat: yang sudah lewat bisa diklik untuk memutar adzannya;
                //      yang belum tiba tidak diputar (adzan menunggu waktunya di titik lokasi pengguna) ----
                el('grid').addEventListener('click', (e) => {
                    const it = e.target.closest('.ws-item');
                    if (!it || !A.lokasi()) return;
                    const k = it.dataset.k;
                    const waktu = A.hariIni()[k];
                    if (waktu > new Date()) {
                        // pesan dari atas, sama persis dengan pesan "Berhasil" (partials/flash: notifAtas)
                        window.notifAtas(
                            A.NAMA[k] + ' belum tiba',
                            (['imsak', 'terbit'].includes(k) ? A.NAMA[k] + ' masuk' : 'Adzan ' + A.NAMA[k] + ' diputar otomatis')
                                + ' pukul ' + A.jamMenit(waktu) + ' ' + A.zona(waktu) + ' sesuai lokasi Anda.',
                            'ti-clock'
                        );
                        return;
                    }
                    A.putar(k, waktu, true);
                });

                function gambarJadwal() {
                    const lok = A.lokasi();
                    el('grid').hidden = !lok;
                    el('aktif').checked = A.aktif();
                    if (!lok) {
                        el('lokasi').textContent = 'Lokasi belum ditentukan';
                        el('menuju').textContent = 'Tentukan titik lokasi agar waktu sholat sesuai dengan tempat Anda berada.';
                        return;
                    }
                    el('lokasi').textContent = lok.nama + (lok.prov ? ', ' + lok.prov : '') + ' (' + lok.lat.toFixed(4) + ', ' + lok.lng.toFixed(4) + ')';
                    el('deteksi').textContent = 'Perbarui Lokasi';
                    const hari = A.hariIni();
                    el('grid').innerHTML = A.URUTAN.map((k) =>
                        '<button type="button" class="ws-item" data-k="' + k + '"><span>' + A.NAMA[k] + '</span><b>' + A.jamMenit(hari[k]) + '</b></button>'
                    ).join('');
                    tandai();
                }

                function tandai() {
                    if (!A.lokasi()) return;
                    const now = new Date();
                    const hari = A.hariIni();
                    const next = A.berikutnya(now);
                    kartu.querySelectorAll('.ws-item').forEach((it) => {
                        const k = it.dataset.k;
                        const lewat = hari[k] <= now;
                        it.classList.toggle('is-lewat', lewat);
                        it.classList.toggle('is-nanti', !lewat);
                        it.classList.toggle('is-berikut', !!next && k === next.kunci && next.waktu.getDate() === now.getDate());
                        it.title = lewat
                            ? 'Putar ' + (['imsak', 'terbit'].includes(k) ? '' : 'adzan ') + A.NAMA[k]
                            : A.NAMA[k] + ' belum tiba (' + A.jamMenit(hari[k]) + ')';
                    });
                    if (next) {
                        const sisa = Math.max(0, Math.floor((next.waktu - now) / 1000));
                        const besok = next.waktu.getDate() !== now.getDate() ? ' (besok)' : '';
                        el('menuju').textContent = 'Menuju ' + next.nama + besok + ' ' + A.jamMenit(next.waktu) + ' · '
                            + dua(Math.floor(sisa / 3600)) + ':' + dua(Math.floor(sisa % 3600 / 60)) + ':' + dua(sisa % 60) + ' lagi';
                    }
                }

                let hariTerakhir = new Date().getDate();
                function detik() {
                    const now = new Date();
                    el('jam').textContent = dua(now.getHours()) + ':' + dua(now.getMinutes()) + ':' + dua(now.getSeconds());
                    el('zona').textContent = A.zona(now);
                    el('tanggal').textContent = fTanggal.format(now);
                    if (now.getDate() !== hariTerakhir) { hariTerakhir = now.getDate(); gambarJadwal(); }
                    else tandai();
                }

                A.onUbah(gambarJadwal);
                gambarJadwal();
                detik();
                setInterval(detik, 1000);

                // belum ada lokasi & izin lokasi sudah pernah diberikan: deteksi otomatis tanpa bertanya
                if (!A.lokasi() && navigator.permissions) {
                    navigator.permissions.query({ name: 'geolocation' }).then((st) => {
                        if (st.state === 'granted') el('deteksi').click();
                    }).catch(() => {});
                }
            });
        })();
    </script>
@endpush
