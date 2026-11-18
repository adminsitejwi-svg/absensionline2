{{-- Tema dev.jwi.id (ruang.css + ruang.js) + tambahan absensi.css; versi = waktu ubah file agar cache browser ikut diperbarui --}}
@php $ver = fn (string $file) => @filemtime(public_path($file)) ?: '1'; @endphp
<link rel="stylesheet" href="{{ asset('assets/theme/absensi.css') }}?v={{ $ver('assets/theme/absensi.css') }}">
<link rel="stylesheet" href="{{ asset('assets/theme/ruang.css') }}?v={{ $ver('assets/theme/ruang.css') }}">
{{-- palet hijau-putih: latar hijau = tulisan putih, latar putih = tulisan hijau --}}
<link rel="stylesheet" href="{{ asset('assets/theme/hijau.css') }}?v={{ $ver('assets/theme/hijau.css') }}">
{{-- tampilan HP / tablet --}}
<link rel="stylesheet" href="{{ asset('assets/theme/responsive.css') }}?v={{ $ver('assets/theme/responsive.css') }}">
<script src="{{ asset('assets/theme/ruang.js') }}?v={{ $ver('assets/theme/ruang.js') }}"></script>
