{{-- Notifikasi sukses: banner hijau di tengah atas + progress bar (sama dengan dev.jwi.id) --}}
@if (session('success'))
    <div id="successAlert" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 w-full max-w-md px-4">
        <div class="bg-green-500 text-white rounded-xl shadow-xl overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-4">
                <i class="ti ti-circle-check text-3xl"></i>
                <div>
                    <h4 class="font-bold" style="color:#fff !important">Berhasil</h4>
                    <p class="text-sm">{{ session('success') }}</p>
                </div>
            </div>
            <div class="h-1 bg-green-400">
                <div id="progressBar" class="h-full bg-white w-full"></div>
            </div>
        </div>
    </div>
    <script>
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
@endif

{{-- notifAtas(judul, teks, ikon): pesan yang sama persis dengan "Berhasil" di atas (banner hijau di tengah atas,
     progress bar 3 detik, lalu memudar), dipanggil dari JavaScript, mis. kotak waktu sholat yang belum tiba --}}
<script>
    window.notifAtas = function(judul, teks, ikon) {
        const lama = document.getElementById('notifAtas');
        if (lama) lama.remove();

        const kotak = document.createElement('div');
        kotak.id = 'notifAtas';
        kotak.className = 'fixed top-5 left-1/2 -translate-x-1/2 z-50 w-full max-w-md px-4';
        kotak.innerHTML =
            '<div class="bg-green-500 text-white rounded-xl shadow-xl overflow-hidden">' +
            '  <div class="flex items-center gap-3 px-5 py-4">' +
            '    <i class="ti ' + (ikon || 'ti-circle-check') + ' text-3xl"></i>' +
            '    <div><h4 class="font-bold" style="color:#fff !important"></h4><p class="text-sm"></p></div>' +
            '  </div>' +
            '  <div class="h-1 bg-green-400"><div class="h-full bg-white w-full"></div></div>' +
            '</div>';
        kotak.querySelector('h4').textContent = judul;
        kotak.querySelector('p').textContent = teks;
        document.body.appendChild(kotak);

        const bar = kotak.querySelector('.h-full');
        bar.style.transition = 'width 3s linear';
        setTimeout(() => bar.style.width = '0%', 100);
        setTimeout(() => {
            kotak.style.transition = 'all 0.5s ease';
            kotak.style.opacity = '0';
            kotak.style.transform = 'translate(-50%, -20px)';
            setTimeout(() => kotak.remove(), 500);
        }, 3000);
    };
</script>

@if (session('error'))
    <div class="mb-5 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        <i class="ti ti-alert-circle text-lg leading-5"></i>
        <div>{{ session('error') }}</div>
    </div>
@endif

{{-- halaman yang menampilkan error di dalam form sendiri memakai @section('error-di-form') --}}
@if ($errors->any() && ! View::hasSection('error-di-form'))
    <div class="mb-5 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        <i class="ti ti-alert-circle text-lg leading-5"></i>
        {{-- cukup ikon "!" di depan, tanpa titik/bullet --}}
        <div class="space-y-1">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    </div>
@endif
