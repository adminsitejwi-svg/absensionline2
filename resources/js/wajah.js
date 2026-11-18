import { loadModels, startCamera, stopCamera, postJson, alurOval, resetPanduan } from './face';

/**
 * Pendaftaran Face ID (halaman Profile):
 * wajah pas di oval & diam sejenak -> sampel wajah diambil & disimpan.
 */
const root = document.getElementById('daftarWajah');

if (root) {
    const video = document.getElementById('video');
    const overlay = document.getElementById('overlay');
    const status = document.getElementById('status');
    const progress = document.getElementById('progress');
    const tombol = document.getElementById('btnMulai');
    const persetujuan = document.getElementById('persetujuan');
    const target = Number(root.dataset.sampel || 5);
    const url = root.dataset.url;

    const setStatus = (teks, tipe = 'info') => {
        status.textContent = teks;
        status.className = 'mx-auto mt-4 max-w-xl rounded-lg px-4 py-3 text-sm ' + {
            info: 'bg-slate-100 text-slate-700',
            ok: 'bg-emerald-50 text-emerald-800',
            error: 'bg-red-50 text-red-700',
        }[tipe];
    };

    // progress: posisi (0%) -> sampel diambil (50%) -> tersimpan (100%)
    const onLangkah = (n) => (progress.style.width = `${Math.round(((n - 1) / 2) * 100)}%`);

    let berjalan = false;

    persetujuan.addEventListener('change', () => (tombol.disabled = !persetujuan.checked || berjalan));

    tombol.addEventListener('click', async () => {
        if (berjalan) return;
        berjalan = true;
        tombol.disabled = true;

        try {
            setStatus('Memuat model pengenalan wajah...');
            await loadModels();
            await startCamera(video);

            const sampel = await alurOval({ video, overlay, setStatus, jumlahSampel: target, onLangkah });

            progress.style.width = '100%';
            setStatus('Menyimpan data wajah...');
            const res = await postJson(url, { persetujuan: 1, descriptors: sampel });
            stopCamera(video);
            setStatus(res.message, 'ok');
            setTimeout(() => (window.location.href = res.redirect), 1200);
        } catch (e) {
            stopCamera(video);
            resetPanduan();
            progress.style.width = '0%';
            setStatus(e.name === 'NotAllowedError' ? 'Akses kamera ditolak. Izinkan kamera di browser.' : e.message, 'error');
            tombol.disabled = !persetujuan.checked;
            tombol.textContent = 'Ulangi';
            berjalan = false;
        }
    });
}
