/**
 * Modul Face ID berbasis @vladmandic/face-api (dimuat global dari CDN: window.faceapi).
 * - Kamera & deteksi wajah
 * - Face descriptor 128 dimensi
 * - Oval panduan: wajah harus pas di dalam oval & diam sejenak sebelum diambil
 */

const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/model/';

let modelSiap = null;

export function loadModels() {
    if (!window.faceapi) {
        return Promise.reject(new Error('Library face-api gagal dimuat. Periksa koneksi internet.'));
    }

    modelSiap ??= Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
        faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
        faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
    ]);

    return modelSiap;
}

export async function startCamera(video) {
    if (!navigator.mediaDevices?.getUserMedia) {
        throw new Error('Browser tidak mendukung kamera. Buka lewat http://localhost / 127.0.0.1 atau HTTPS.');
    }

    const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
        audio: false,
    });

    video.srcObject = stream;
    await new Promise((resolve) => (video.onloadedmetadata = resolve));
    await video.play();

    return stream;
}

export function stopCamera(video) {
    video.srcObject?.getTracks().forEach((t) => t.stop());
    video.srcObject = null;
}

const opsiDeteksi = () => new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });

/**
 * Deteksi semua wajah pada frame. Mengembalikan array hasil (landmarks + descriptor).
 */
export async function detect(video) {
    return faceapi.detectAllFaces(video, opsiDeteksi()).withFaceLandmarks().withFaceDescriptors();
}


/* =====================================================================
 *  Oval panduan: wajah harus pas di dalam oval & diam sejenak,
 *  lalu data wajah langsung diambil (tanpa kedip, agar cepat).
 *  Ukuran oval sama dengan resources/views/user/partials/kamera.blade.php
 *  (lebar 50%, tinggi 75% dari kotak kamera, di tengah).
 * ===================================================================== */
const OVAL = { lebar: 0.5, tinggi: 0.75 };
const DIAM_MS = 1000; // lama wajah harus diam di dalam oval
const DIAM_GESER = 0.035; // pergeseran maksimal (proporsi lebar kotak kamera) agar dianggap diam

/**
 * Posisi wajah terhadap oval. Kotak wajah (koordinat video) diubah ke koordinat
 * kotak kamera di layar (video tampil dengan object-cover).
 * Hasil: 'pas' | 'geser' (belum di tengah) | 'jauh' (terlalu kecil) | 'dekat' (terlalu besar)
 */
export function posisiDalamOval(video, box) {
    const cw = video.clientWidth || video.videoWidth;
    const ch = video.clientHeight || video.videoHeight;
    const s = Math.max(cw / video.videoWidth, ch / video.videoHeight);
    const geserX = (video.videoWidth * s - cw) / 2;
    const geserY = (video.videoHeight * s - ch) / 2;

    const x = box.x * s - geserX;
    const y = box.y * s - geserY;
    const w = box.width * s;
    const h = box.height * s;

    const rx = (cw * OVAL.lebar) / 2;
    const ry = (ch * OVAL.tinggi) / 2;
    const dx = (x + w / 2 - cw / 2) / rx;
    const dy = (y + h / 2 - ch / 2) / ry;
    const rasio = w / (rx * 2); // lebar wajah dibanding lebar oval

    let keadaan = 'pas';
    if (rasio < 0.45) keadaan = 'jauh';
    else if (rasio > 1.05) keadaan = 'dekat';
    else if (dx * dx + dy * dy > 0.12) keadaan = 'geser';

    return { keadaan, pusat: { x: (x + w / 2) / cw, y: (y + h / 2) / ch }, rasio };
}

const PESAN_POSISI = {
    kosong: 'Hadapkan wajah ke kamera.',
    banyak: 'Terdeteksi lebih dari satu wajah. Pastikan hanya Anda di depan kamera.',
    jauh: 'Dekatkan wajah ke kamera hingga tepat di dalam oval.',
    dekat: 'Wajah terlalu dekat. Mundurkan sedikit hingga wajah tepat di dalam oval.',
    geser: 'Posisikan wajah tepat di tengah oval.',
    pas: 'Posisi sudah sesuai. Mohon tahan posisi dan tetap diam...',
};

/**
 * Alur otomatis: wajah pas di oval -> diam ~1 detik -> data wajah langsung diambil.
 * Bila wajah keluar oval / bergerak saat diambil, alur kembali ke awal.
 *
 * @param signal AbortSignal opsional untuk menghentikan alur
 * @returns {Promise<number[][]>} daftar descriptor wajah
 */
export async function alurOval({ video, overlay, setStatus, jumlahSampel = 3, onLangkah = () => {}, signal = null }) {
    const oval = document.getElementById('ovalPanduan');
    const petunjuk = document.querySelector('#petunjukKamera span');
    const setOval = (k) => oval && (oval.dataset.keadaan = k);
    const setPetunjuk = (teks) => {
        if (!petunjuk) return;
        petunjuk.textContent = teks || '';
        petunjuk.classList.toggle('hidden', !teks);
    };

    let fase = 'posisi'; // posisi -> sampel
    let diamSejak = null;
    let pusatAwal = null;
    const sampel = [];

    const ulang = (pesan) => {
        fase = 'posisi';
        diamSejak = null;
        pusatAwal = null;
        sampel.length = 0;
        setPetunjuk('');
        onLangkah(1);
        if (pesan) setStatus(pesan);
    };

    onLangkah(1);
    setStatus(PESAN_POSISI.kosong);

    for (;;) {
        // dihentikan dari luar (mis. status diganti ke Izin / Sakit)
        if (signal?.aborted) throw new DOMException('Dibatalkan', 'AbortError');

        const hasil = await detect(video);
        const satu = hasil.length === 1 ? hasil[0] : null;
        const posisi = satu ? posisiDalamOval(video, satu.detection.box) : null;
        const pas = posisi && posisi.keadaan === 'pas' && satu.detection.score > 0.6;

        drawBox(overlay, video, hasil, pas ? '#10b981' : '#f59e0b');

        // wajah hilang / keluar oval -> mulai lagi dari posisi
        if (!pas) {
            setOval(satu ? 'geser' : 'kosong');
            const pesan = hasil.length > 1 ? PESAN_POSISI.banyak : PESAN_POSISI[posisi ? posisi.keadaan : 'kosong'];
            if (fase !== 'posisi') ulang(pesan);
            else {
                diamSejak = null;
                pusatAwal = null;
                setStatus(pesan);
            }
            await sleep(120);
            continue;
        }

        if (fase === 'posisi') {
            setOval('pas');
            // diam: pusat wajah tidak bergeser jauh selama DIAM_MS
            if (!pusatAwal || Math.hypot(posisi.pusat.x - pusatAwal.x, posisi.pusat.y - pusatAwal.y) > DIAM_GESER) {
                pusatAwal = posisi.pusat;
                diamSejak = Date.now();
                setStatus(PESAN_POSISI.pas);
            } else if (Date.now() - diamSejak >= DIAM_MS) {
                fase = 'sampel';
                onLangkah(2);
                setOval('berhasil');
                setPetunjuk('Mohon tahan posisi...');
                setStatus('Posisi wajah sudah sesuai. Mohon tahan posisi, data wajah sedang diambil...');
            }
        } else if (fase === 'sampel') {
            // wajah harus tetap diam saat data diambil
            if (Math.hypot(posisi.pusat.x - pusatAwal.x, posisi.pusat.y - pusatAwal.y) > DIAM_GESER * 2) {
                ulang('Wajah bergerak. Posisikan kembali wajah di dalam oval dan tetap diam.');
                continue;
            }
            sampel.push(Array.from(satu.descriptor));
            if (sampel.length >= jumlahSampel) {
                setPetunjuk('');
                return sampel;
            }
            await sleep(120);
            continue;
        }

        await sleep(100);
    }
}

/** Kembalikan oval & petunjuk ke keadaan awal (mis. setelah gagal). */
export function resetPanduan() {
    const oval = document.getElementById('ovalPanduan');
    const petunjuk = document.querySelector('#petunjukKamera span');
    if (oval) oval.dataset.keadaan = 'kosong';
    if (petunjuk) petunjuk.classList.add('hidden');
}

export function rataRataDescriptor(list) {
    const hasil = new Array(128).fill(0);
    list.forEach((d) => d.forEach((v, i) => (hasil[i] += v)));
    return hasil.map((v) => v / list.length);
}

/**
 * Gambar kotak wajah pada canvas overlay (cermin seperti video).
 */
export function drawBox(canvas, video, hasil, warna = '#10b981') {
    const ctx = canvas.getContext('2d');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    hasil.forEach((h) => {
        const { x, y, width, height } = h.detection.box;
        ctx.strokeStyle = warna;
        ctx.lineWidth = 3;
        ctx.strokeRect(x, y, width, height);
    });
}

export async function postJson(url, data) {
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify(data),
    });

    const body = await res.json().catch(() => ({}));

    if (!res.ok) {
        const pesan = body.errors ? Object.values(body.errors).flat()[0] : body.message;
        const err = new Error(pesan || 'Terjadi kesalahan pada server.');
        err.status = res.status;
        throw err;
    }

    return body;
}

export const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
