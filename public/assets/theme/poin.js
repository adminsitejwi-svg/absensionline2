/* Grafik Peningkatan Poin (SVG, tanpa library):
   [data-poin-garis] total berjalan, [data-poin-kolom] poin per bulan (data-satuan="kali": jumlah kehadiran;
   data-poin-tahunan + data-tahun: tampilan per tahun lewat tombol [data-poin-mode]; data-sorot: bulan yang disorot), [data-poin-peringkat] poin per orang, tertinggi dulu */
(function() {
    var BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    var JENIS = { daerah: 'Daerah', desa: 'Desa', kelompok: 'Kelompok' };
    var TINGGI = 260, ATAS = 22, BAWAH = 28, KIRI = 44, KANAN = 12;
    var tip;

    function svg(nama, atribut, induk) {
        var el = document.createElementNS('http://www.w3.org/2000/svg', nama);
        for (var k in atribut) el.setAttribute(k, atribut[k]);
        if (induk) induk.appendChild(el);
        return el;
    }

    function elemen(nama, kelas, teks, induk) {
        var el = document.createElement(nama);
        if (kelas) el.className = kelas;
        if (teks != null) el.textContent = teks;
        if (induk) induk.appendChild(el);
        return el;
    }

    function warna(kunci) { return 'var(--pn-' + kunci + ')'; }

    // ---- keterangan saat kursor / fokus keyboard: baris = [[nilai, label, kunci warna]] ----
    function sembunyi() {
        if (tip) tip.remove();
        tip = null;
    }

    function pasangTip(el, judul, baris) {
        function tampil(e) {
            sembunyi();
            tip = elemen('div', 'poin-tip', null, document.body);
            elemen('b', '', judul, tip);
            baris.forEach(function(b) {
                var d = elemen('div', '', null, tip);
                if (b[2]) elemen('i', '', null, d).style.background = getComputedStyle(el.closest('.poin')).getPropertyValue('--pn-' + b[2]);
                elemen('b', '', b[0], d);
                elemen('span', '', b[1], d);
            });
            var r = el.getBoundingClientRect();
            var x = e.clientX || r.left + r.width / 2, y = e.clientY || r.top + 20;
            tip.style.left = Math.max(8, Math.min(x + 14, innerWidth - tip.offsetWidth - 8)) + 'px';
            tip.style.top = Math.max(8, Math.min(y - 10, innerHeight - tip.offsetHeight - 8)) + 'px';
        }
        el.setAttribute('tabindex', '0');
        el.setAttribute('role', 'img');
        el.setAttribute('aria-label', judul + ': ' + baris.map(function(b) { return b[1] + ' ' + b[0]; }).join(', '));
        el.addEventListener('pointermove', tampil);
        el.addEventListener('focus', tampil);
        el.addEventListener('pointerleave', sembunyi);
        el.addEventListener('blur', sembunyi);
    }

    function legenda(el, daftar) {
        var l = elemen('div', 'poin-legenda', null, el);
        daftar.forEach(function(k) {
            var s = elemen('span', '', null, l);
            elemen('i', '', null, s).style.background = warna(k[0]);
            s.appendChild(document.createTextNode(k[1]));
        });
    }

    function kosong(el) { elemen('p', 'poin-kosong', 'Belum ada data pada periode ini', el); }

    // ---- bidang grafik (12 bulan, atau label lain) + garis bantu ----
    function bidang(el, maks, label) {
        label = label || BULAN;
        var lebar = Math.max(280, el.clientWidth), dasar = TINGGI - BAWAH;
        var kasar = maks / 4, pangkat = Math.pow(10, Math.floor(Math.log10(kasar)));
        var langkah = Math.max(1, [1, 2, 5, 10].map(function(n) { return n * pangkat; }).find(function(n) { return n >= kasar; }));
        var puncak = Math.ceil(maks / langkah) * langkah, sempit = lebar < 480;
        // layar sempit: tepi dirapatkan dan nama bulan dimiringkan supaya semua bulan (Jan - Des) tetap terlihat
        var kiri = sempit ? Math.min(KIRI, puncak.toLocaleString('id-ID').length * 7 + 12) : KIRI, kanan = sempit ? 2 : KANAN;
        var pita = (lebar - kiri - kanan) / label.length, miring = pita < 28;
        var s = svg('svg', { 'class': 'poin-svg', viewBox: '0 0 ' + lebar + ' ' + TINGGI, height: TINGGI }, el);
        var x = function(i) { return kiri + pita * (i + .5); };
        var y = function(v) { return dasar - (dasar - ATAS) * v / puncak; };

        for (var v = 0; v <= puncak; v += langkah) {
            svg('line', { x1: kiri, x2: lebar - kanan, y1: y(v), y2: y(v), style: 'stroke:var(--pn-' + (v ? 'grid' : 'sumbu') + ')' }, s);
            svg('text', { x: kiri - 8, y: y(v) + 4, 'text-anchor': 'end' }, s).textContent = v.toLocaleString('id-ID');
        }
        label.forEach(function(b, i) {
            svg('text', miring
                ? { 'text-anchor': 'end', transform: 'translate(' + (x(i) + 5) + ',' + (dasar + 12) + ') rotate(-45)' }
                : { x: x(i), y: TINGGI - 8, 'text-anchor': 'middle' }, s).textContent = b;
        });

        return {
            svg: s, x: x, y: y, pita: pita, dasar: dasar,
            sasaran: function(i) { return svg('rect', { 'class': 'pita', x: x(i) - pita / 2, y: ATAS, width: pita, height: dasar - ATAS }, s); }
        };
    }

    function kolom(el, seri) {
        var tahunan = el.dataset.mode === 'tahun', label = tahunan ? JSON.parse(el.dataset.tahun) : BULAN;
        var sorot = tahunan || !el.dataset.sorot ? -1 : el.dataset.sorot - 1;
        if (tahunan) seri = JSON.parse(el.dataset.poinTahunan);
        var total = label.map(function(_, i) { return seri.reduce(function(a, s) { return a + s.nilai[i]; }, 0); });
        var maks = Math.max.apply(null, total);
        if (!maks) return kosong(el);
        var judul = el.dataset.satuan === 'kali' ? 'Total absensi' : 'Total poin';

        legenda(el, seri.map(function(s) { return [s.kunci, s.nama]; }));
        var g = bidang(el, maks, label), w = Math.min(tahunan ? 56 : 24, g.pita * .6);
        total.forEach(function(t, i) {
            if (!t) return;
            var isi = seri.filter(function(s) { return s.nilai[i]; }), tumpuk = 0, kiri = g.x(i) - w / 2;
            isi.forEach(function(s, n) {
                var bawah = g.y(tumpuk) - (n ? 2 : 0); // celah 2px antar bagian
                tumpuk += s.nilai[i];
                var atas = Math.min(g.y(tumpuk), bawah - 1);
                var r = n === isi.length - 1 ? Math.min(4, bawah - atas) : 0;
                svg('path', {
                    style: 'fill:' + warna(s.kunci) + (sorot < 0 || sorot === i ? '' : ';opacity:.3'),
                    d: 'M' + kiri + ',' + bawah + 'V' + (atas + r) + 'q0,' + -r + ' ' + r + ',' + -r +
                        'h' + (w - 2 * r) + 'q' + r + ',0 ' + r + ',' + r + 'V' + bawah + 'Z'
                }, g.svg);
            });
            if (tahunan || (sorot < 0 ? total.indexOf(maks) : sorot) === i) svg('text', { 'class': 'akhir', x: g.x(i), y: g.y(t) - 6, 'text-anchor': 'middle' }, g.svg).textContent = t.toLocaleString('id-ID');
            pasangTip(g.sasaran(i), label[i], [[t, judul]].concat(isi.map(function(s) { return [s.nilai[i], s.nama, s.kunci]; })));
        });
    }

    function garis(el, nilai) {
        var akhir = nilai.length - 1;
        if (!nilai[akhir]) return kosong(el);

        var g = bidang(el, nilai[akhir]);
        var jalur = nilai.map(function(v, i) { return g.x(i) + ',' + g.y(v); }).join('L');
        svg('path', { d: 'M' + g.x(0) + ',' + g.dasar + 'L' + jalur + 'L' + g.x(akhir) + ',' + g.dasar + 'Z', style: 'fill:' + warna('garis') + ';fill-opacity:.1' }, g.svg);
        svg('path', { d: 'M' + jalur, style: 'fill:none;stroke-width:2;stroke-linejoin:round;stroke-linecap:round;stroke:' + warna('garis') }, g.svg);
        nilai.forEach(function(v, i) {
            svg('circle', { cx: g.x(i), cy: g.y(v), r: 5, style: 'stroke:var(--rf-card);stroke-width:2;fill:' + warna('garis') }, g.svg);
            pasangTip(g.sasaran(i), BULAN[i], [[v, 'Total poin']]);
        });
        svg('text', { 'class': 'akhir', x: g.x(akhir), y: g.y(nilai[akhir]) - 9, 'text-anchor': 'middle' }, g.svg).textContent = nilai[akhir].toLocaleString('id-ID');
    }

    function peringkat(el, baris) {
        if (!baris.length) return kosong(el);

        var kunci = Object.keys(JENIS).filter(function(k) { return k in baris[0].poin; }); // poin satu jadwal: hanya kategorinya
        var jumlah = function(b) { return kunci.reduce(function(a, k) { return a + b.poin[k]; }, 0); };
        var maks = Math.max.apply(null, baris.map(jumlah));
        legenda(el, kunci.map(function(k) { return [k, JENIS[k]]; }));
        var kepala = elemen('div', 'poin-baris kepala', null, el);
        ['', '', 'Poin', 'Izin', 'Sakit'].forEach(function(t) { elemen('span', '', t, kepala); });
        baris.forEach(function(b) {
            var r = elemen('div', 'poin-baris', null, el), isi = kunci.filter(function(k) { return b.poin[k]; });
            elemen('span', 'nama', b.nama, r);
            var batang = elemen('div', 'batang', null, r);
            isi.forEach(function(k) {
                var s = elemen('span', '', null, batang);
                s.style.width = b.poin[k] / maks * 100 + '%';
                s.style.background = warna(k);
            });
            elemen('b', '', jumlah(b), r);
            ['izin', 'sakit'].forEach(function(k) { elemen('span', b[k] ? 'poin-' + k : 'nol', b[k], r); });
            pasangTip(r, b.nama, isi.map(function(k) { return [b.poin[k], 'poin ' + JENIS[k], k]; })
                .concat([[b.izin, 'kali Izin', 'izin'], [b.sakit, 'kali Sakit', 'sakit']]));
        });
    }

    function gambar() {
        sembunyi();
        [['poin-kolom', kolom], ['poin-garis', garis], ['poin-peringkat', peringkat]].forEach(function(p) {
            document.querySelectorAll('[data-' + p[0] + ']').forEach(function(el) {
                el.replaceChildren();
                p[1](el, JSON.parse(el.getAttribute('data-' + p[0])));
            });
        });
    }

    // ---- tombol Per Bulan / Per Tahun: pilihan tetap diingat setelah halaman disaring ----
    document.querySelectorAll('.poin-mode').forEach(function(grup, n) {
        var kartu = grup.closest('.card'), el = kartu.querySelector('[data-poin-tahunan]'), kunci = 'poin-mode-' + n;
        function pilih(mode) {
            el.dataset.mode = mode;
            kartu.querySelector('[data-poin-judul]').textContent = mode === 'tahun' ? 'per Tahun' : 'per Bulan';
            grup.querySelectorAll('button').forEach(function(b) { b.setAttribute('aria-pressed', b.dataset.poinMode === mode); });
        }
        grup.addEventListener('click', function(e) {
            var b = e.target.closest('[data-poin-mode]');
            if (!b) return;
            pilih(b.dataset.poinMode);
            try { sessionStorage.setItem(kunci, b.dataset.poinMode); } catch (_) { }
            gambar();
        });
        try { if (sessionStorage.getItem(kunci) === 'tahun') pilih('tahun'); } catch (_) { }
    });

    gambar();
    var lebar = innerWidth, tunggu;
    addEventListener('resize', function() {
        if (innerWidth === lebar) return;
        lebar = innerWidth;
        clearTimeout(tunggu);
        tunggu = setTimeout(gambar, 150);
    });
})();
