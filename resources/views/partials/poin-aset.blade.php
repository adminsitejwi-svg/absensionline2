{{-- Aset halaman Peningkatan Poin: tabel bergaya rfo + grafik (assets/theme/poin.css, poin.js) --}}
@include('partials.rfo-assets')
<link rel="stylesheet" href="{{ asset('assets/theme/poin.css') }}?v={{ @filemtime(public_path('assets/theme/poin.css')) ?: '1' }}">
<script src="{{ asset('assets/theme/poin.js') }}?v={{ @filemtime(public_path('assets/theme/poin.js')) ?: '1' }}" defer></script>
