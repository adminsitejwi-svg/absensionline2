{{-- Aset halaman bergaya dev.jwi.id (tabel DataTables + tema rfo.css/rfo.js + SweetAlert).
     Dipakai dengan: @push('head-sebelum-tema') @include('partials.rfo-assets') @endpush --}}
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<link rel="stylesheet" href="{{ asset('assets/theme/rfo.css') }}?v={{ @filemtime(public_path('assets/theme/rfo.css')) ?: '1' }}">
<script src="{{ asset('assets/theme/rfo.js') }}?v={{ @filemtime(public_path('assets/theme/rfo.js')) ?: '1' }}" defer></script>
<style>
    /* sembunyikan search bawaan DataTables — pakai custom search saja */
    .dataTables_filter { display: none; }

    /* halaman memakai latar tema (siluet masjid), bukan gradasi rfo-page */
    .rfo-page,
    html.dark .rfo-page { background: transparent !important; min-height: 0; }

    .table-scroll table { min-width: 880px; }

    .dataTables_length select { min-width: 110px; cursor: pointer; }

    /* ===== Tombol aksi tabel (seragam di semua halaman, seperti Rekap Absensi) =====
       cukup ikon: Edit (ungu) · Hapus (merah) · View (hijau); keterangan muncul saat kursor diarahkan */
    .rfo-table td .aksi { display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
    .rfo-table td .aksi .btn { min-width: 30px; padding: 5px 7px !important; margin: 0 !important; justify-content: center; }
    .rfo-table td .aksi .btn span { display: none; }

    .table-chip {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        background: var(--rf-soft);
        color: var(--rf-text);
    }

    /* tombol lihat password di dalam input (halaman Register) */
    .pw-eye {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 18px;
        color: var(--rf-muted);
    }

    .pw-eye:hover { color: #059669; }
</style>
