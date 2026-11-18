import { loadModels, startCamera, stopCamera, postJson, rataRataDescriptor, alurOval, resetPanduan } from './face';

/**
 * Halaman Scan Absensi:
 * - Status "Hadir": kamera menyala -> wajah pas di oval & diam sejenak ->
 *   data wajah diambil -> wajah dicocokkan & absensi tersimpan (Face ID).
 * - Status "Izin" / "Sakit": kamera dimatikan & disembunyikan, diganti form keterangan.
 */
const root = document.getElementById('scanAbsensi');

if (root) {
    const video = document.getElementById('video');
    const overlay = document.getElementById('overlay');
    const status = document.getElementById('status');
    const langkah = document.querySelectorAll('[data-langkah]');
    const tombol = document.getElementById('btnMulai');
    const pilihStatus = document.getElementById('pilihStatus');
    const statusIzin = document.getElementById('statusIzin');
    const url = root.dataset.url;
    const punyaWajah = root.dataset.punyaWajah === '1';

    const setStatus = (teks, tipe = 'info') => {
        status.textContent = teks;
        status.className = 'mx-auto mt-4 max-w-xl rounded-lg px-4 py-3 text-sm ' + {
            info: 'bg-slate-100 text-slate-700',
            ok: 'bg-emerald-50 text-emerald-800',
            error: 'bg-red-50 text-red-700',
        }[tipe];
    };

    const tandaiLangkah = (n) => {
        langkah.forEach((el) => {
            const aktif = Number(el.dataset.langkah) <= n;
            el.classList.toggle('bg-emerald-600', aktif);
            el.classList.toggle('text-white', aktif);
            el.classList.toggle('bg-slate-200', !aktif);
        });
    };

    let berjalan = false;
    let pembatal = null;

    const hentikanKamera = () => {
        if (pembatal) pembatal.abort();
        pembatal = null;
        stopCamera(video);
        resetPanduan();
        tandaiLangkah(0);
        const ctx = overlay.getContext('2d');
        ctx.clearRect(0, 0, overlay.width, overlay.height);
    };

    const jalankan = async () => {
        if (berjalan || !punyaWajah || pilihStatus.value !== 'hadir') return;
        berjalan = true;
        pembatal = new AbortController();
        const signal = pembatal.signal;
        tombol.disabled = true;
        tombol.textContent = 'Kamera aktif...';
        tandaiLangkah(0);

        try {
            setStatus('Memuat model pengenalan wajah...');
            await loadModels();
            if (signal.aborted) return;
            await startCamera(video);

            const sampel = await alurOval({ video, overlay, setStatus, jumlahSampel: 3, onLangkah: tandaiLangkah, signal });

            setStatus('Mencocokkan wajah...');
            const res = await postJson(url, { descriptor: rataRataDescriptor(sampel), liveness: 1 });
            tandaiLangkah(3);
            stopCamera(video);
            setStatus(`${res.message} Status: ${res.status.toUpperCase()} pukul ${res.jam}.`, 'ok');
            setTimeout(() => (window.location.href = res.redirect), 1500);
        } catch (e) {
            hentikanKamera();
            if (e.name !== 'AbortError') {
                setStatus(e.name === 'NotAllowedError' ? 'Akses kamera ditolak. Izinkan kamera di browser lalu tekan "Coba Lagi".' : e.message, 'error');
            }
        } finally {
            berjalan = false;
            tombol.disabled = false;
            tombol.textContent = 'Coba Lagi';
        }
    };

    // tampilkan bagian sesuai status: Hadir = kamera, Izin/Sakit = form keterangan
    const terapkanStatus = () => {
        const hadir = pilihStatus.value === 'hadir';
        document.querySelectorAll('[data-mode="hadir"]').forEach((el) => el.classList.toggle('hidden', !hadir));
        document.querySelectorAll('[data-mode="izin"]').forEach((el) => el.classList.toggle('hidden', hadir));

        if (hadir) {
            jalankan();
            return;
        }

        hentikanKamera();
        statusIzin.value = pilihStatus.value;
        const label = pilihStatus.value === 'sakit' ? 'Sakit' : 'Izin';
        document.querySelectorAll('[data-label-status]').forEach((el) => (el.textContent = label));
    };

    tombol.addEventListener('click', jalankan);
    pilihStatus.addEventListener('change', terapkanStatus);

    // kamera langsung menyala saat halaman dibuka (bila status Hadir)
    terapkanStatus();
}
