{{-- Blokir klik kanan, Ctrl+U (lihat sumber), F12 & Ctrl+Shift+I/J/C (Inspect / Console), Ctrl+S (simpan halaman).
     Catatan: ini hanya PENGHALANG untuk pengguna biasa, bukan pengamanan sebenarnya. Orang yang paham
     tetap bisa membuka DevTools lewat menu browser. Keamanan data dijaga di server
     (lihat App\Http\Middleware\SecurityHeaders, login dibatasi, akses per peran). --}}
<script>
    (function() {
        // klik kanan (menu "Inspect" / "Lihat sumber halaman")
        document.addEventListener('contextmenu', function(e) { e.preventDefault(); });

        document.addEventListener('keydown', function(e) {
            const k = (e.key || '').toUpperCase();
            const ctrl = e.ctrlKey || e.metaKey;
            const blokir =
                k === 'F12' ||                                            // DevTools
                (ctrl && e.shiftKey && ['I', 'J', 'C', 'K'].includes(k)) || // Inspect, Console, pilih elemen
                (ctrl && e.altKey && ['I', 'J', 'C'].includes(k)) ||        // Mac: Cmd+Option+I/J/C
                (ctrl && !e.shiftKey && (k === 'U' || k === 'S'));          // lihat sumber, simpan halaman
            if (blokir) {
                e.preventDefault();
                e.stopPropagation();
            }
        }, true);
    })();
</script>
