{{-- Kamera + oval panduan. Ukuran oval (lebar 50%, tinggi 75%) dipakai juga di resources/js/face.js (OVAL) --}}
<div class="relative mx-auto aspect-[4/3] w-full max-w-xl overflow-hidden rounded-xl bg-slate-900">
    <video id="video" class="h-full w-full -scale-x-100 object-cover" autoplay muted playsinline></video>
    <canvas id="overlay" class="pointer-events-none absolute inset-0 h-full w-full -scale-x-100 object-cover"></canvas>
    <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
        <div id="ovalPanduan" class="oval-panduan h-3/4 w-1/2 rounded-[50%]" data-keadaan="kosong"></div>
    </div>
    {{-- petunjuk besar di atas kamera (mis. "Tahan sebentar...") --}}
    <div id="petunjukKamera" class="pointer-events-none absolute inset-x-0 bottom-3 flex justify-center">
        <span class="hidden rounded-full bg-black/60 px-4 py-1.5 text-sm font-semibold text-white"></span>
    </div>
</div>
