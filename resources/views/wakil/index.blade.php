@extends('layouts.app')

{{-- Daftar absen yang diwakilkan oleh pengguna ini (gaya Log Aktivitas, tanpa tombol Detail) --}}

@section('title', 'Absensi Diwakilkan')
@section('subtitle', 'Catat kehadiran orang lain — tercatat pada riwayat dan rekap akun Anda')
@section('icon', 'ti-users-plus')

@section('aksi')
    <a href="{{ route($rute . 'create') }}" class="rfo-btn rfo-btn-blue">
        <i class="ti ti-plus"></i> Tambah Absensi Diwakilkan
    </a>
@endsection

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    <style>
        .rfo-page .badge-hadir { color: #16a34a !important; background: #e6f8ee !important; }
        .rfo-page .badge-terlambat { color: #d97706 !important; background: #fff4e0 !important; }
        .rfo-page .badge-izin { color: #2563eb !important; background: #e8f0fe !important; }
        .rfo-page .badge-sakit { color: #7c3aed !important; background: #f1ebff !important; }
        html.dark .rfo-page .badge-hadir { color: #86efac !important; background: rgba(34, 197, 94, .16) !important; }
        html.dark .rfo-page .badge-terlambat { color: #fcd34d !important; background: rgba(245, 158, 11, .16) !important; }
        html.dark .rfo-page .badge-izin { color: #bfdbfe !important; background: rgba(59, 130, 246, .2) !important; }
        html.dark .rfo-page .badge-sakit { color: #ddd6fe !important; background: rgba(139, 92, 246, .2) !important; }
        #wakilTable td.wrap { white-space: normal !important; min-width: 150px; max-width: 260px; }
        /* kolom lebih rapat agar kolom Aksi muat tanpa digeser */
        #wakilTable.dataTable thead th { padding-left: 10px !important; padding-right: 22px !important; }
        #wakilTable.dataTable tbody td { padding-left: 8px !important; padding-right: 8px !important; }
        .detail-wakil { width: 100%; text-align: left; font-size: 14px; border-collapse: collapse; }
        .detail-wakil th { width: 38%; padding: 8px; color: inherit; opacity: .7; font-weight: 500; vertical-align: top; }
        .detail-wakil td { padding: 8px; color: inherit; font-weight: 600; word-break: break-word; }
        .detail-wakil tr + tr { border-top: 1px solid rgba(127, 127, 127, .25); }
    </style>
@endpush

@php
    $ikonStatus = [
        'hadir' => ['ti-circle-check', 'Hadir'],
        'terlambat' => ['ti-clock-exclamation', 'Terlambat'],
        'izin' => ['ti-mail', 'Izin'],
        'sakit' => ['ti-first-aid-kit', 'Sakit'],
    ];
@endphp

@section('content')
    <div class="rfo-page">
        <div class="card">
            <div class="card-body">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div id="lengthArea"></div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <select id="sortOrder" class="filter-select" title="Urutan data">
                            <option value="desc">Terbaru</option>
                            <option value="asc">Terlama</option>
                        </select>
                        <div class="rfo-search">
                            <i class="ti ti-search"></i>
                            <input type="text" id="customSearch" placeholder="Cari data..." />
                        </div>
                        <button type="button" class="rfo-ghost-btn rfo-reset"><i class="ti ti-refresh"></i> Reset</button>
                    </div>
                </div>

                <div class="table-scroll">
                    <table id="wakilTable" class="rfo-table display nowrap" style="width:100%" data-hp="scroll">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Aksi</th>
                                <th>Kode Wakil</th>
                                <th>Dicatat</th>
                                <th>Jadwal Pengajian</th>
                                <th>Nama Lengkap</th>
                                <th>Status Kehadiran</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data as $a)
                                @php
                                    [$ikon, $label] = $ikonStatus[$a->status_kehadiran] ?? ['ti-point', ucfirst($a->status_kehadiran)];
                                    // isi pop-up Lihat
                                    $detail = [
                                                    'Kode Wakil' => $a->kode_wakil,
                                                    'Nama Lengkap' => $a->nama_lengkap,
                                                    'Jadwal Pengajian' => $a->jadwal?->nama_pengajian ?? '-',
                                                    'Tanggal' => $a->jadwal?->tanggal?->translatedFormat('l, d F Y') ?? '-',
                                                    'Lokasi' => $a->jadwal?->lokasi ?? '-',
                                                    'Status Kehadiran' => $label,
                                                    'Jam Absen' => $a->jam_absensi?->format('H:i:s') ?? '-',
                                                    'Keterangan' => $a->keterangan ?: '-',
                                                    'Dicatat' => $a->created_at?->format('d-m-Y H:i') ?? '-',
                                                    'Terakhir Diubah' => $a->updated_at?->format('d-m-Y H:i') ?? '-',
                                                ];
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="aksi">
                                            <a href="{{ route($rute . 'edit', $a) }}" class="btn btn-sm btn-primary" title="Edit"><i class="ti ti-edit"></i> <span>Edit</span></a>
                                            <button type="button" class="btn btn-sm btn-danger" title="Hapus"
                                                onclick="hapusWakil(this)" data-url="{{ route($rute . 'destroy', $a) }}"
                                                data-teks="{{ 'Data ' . $a->kode_wakil . ' (' . $a->nama_lengkap . ') akan dihapus dari riwayat & rekap absensi.' }}">
                                                <i class="ti ti-trash"></i> <span>Hapus</span>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-info" title="View" onclick="lihatWakil(this)"
                                                data-detail='@json($detail)'>
                                                <i class="ti ti-eye"></i> <span>View</span>
                                            </button>
                                        </div>
                                    </td>
                                    <td><span class="table-chip">{{ $a->kode_wakil }}</span></td>
                                    <td data-order="{{ $a->created_at?->timestamp }}">{{ $a->created_at?->format('d-m-Y H:i') }}</td>
                                    <td class="wrap">
                                        <span class="font-medium">{{ $a->jadwal?->nama_pengajian }}</span>
                                        <div class="text-xs opacity-75">{{ $a->jadwal?->tanggal?->translatedFormat('d M Y') }}</div>
                                    </td>
                                    <td class="font-medium">{{ $a->nama_lengkap }}</td>
                                    <td><span class="badge badge-{{ $a->status_kehadiran }}"><i class="ti {{ $ikon }}"></i> {{ $label }}</span></td>
                                    <td class="wrap">{{ $a->keterangan ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- form tersembunyi untuk Hapus setelah dikonfirmasi --}}
    <form id="formHapus" method="POST" class="hidden">
        @csrf
        @method('DELETE')
    </form>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            var table = $('#wakilTable').DataTable({
                pageLength: 10,
                lengthMenu: [
                    [10, 15, 25, 50, -1],
                    [10, 15, 25, 50, "Semua"]
                ],
                columnDefs: [{ targets: [0, 1], orderable: false, searchable: false }],
                order: [[3, 'desc']],
                language: {
                    lengthMenu: "_MENU_",
                    info: "Menampilkan _START_-_END_ dari _TOTAL_ data",
                    infoEmpty: "Tidak ada data",
                    infoFiltered: "(disaring dari _MAX_ total)",
                    emptyTable: "Belum ada absen yang Anda wakilkan",
                    zeroRecords: "Tidak ada data yang cocok dengan pencarian",
                    paginate: { previous: "Sebelumnya", next: "Berikutnya" }
                }
            });

            table.on('draw.dt order.dt search.dt', function() {
                var i = table.page.info().start;
                table.column(0, { page: 'current', search: 'applied', order: 'applied' }).nodes().each(function(cell) {
                    cell.innerHTML = ++i;
                });
            });
            table.draw();

            $('#lengthArea').append($('.dataTables_length'));
            $('#customSearch').on('keyup', function() { table.search(this.value).draw(); });
            $('#sortOrder').on('change', function() { table.order([3, this.value || 'desc']).draw(); });
        });

        function escapeHtml(teks) {
            return String(teks).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        // Lihat: detail data dalam pop-up
        function lihatWakil(tombol) {
            const detail = JSON.parse(tombol.dataset.detail);
            const baris = Object.entries(detail)
                .map(([k, v]) => `<tr><th>${escapeHtml(k)}</th><td>${escapeHtml(v)}</td></tr>`).join('');
            Swal.fire({
                title: 'Detail Absensi Diwakilkan',
                html: `<table class="detail-wakil">${baris}</table>`,
                confirmButtonText: 'Tutup',
                confirmButtonColor: '#059669',
                width: 560,
            });
        }

        // Hapus: konfirmasi SweetAlert lalu kirim form DELETE
        function hapusWakil(tombol) {
            Swal.fire({
                title: 'Hapus Data?',
                text: tombol.dataset.teks,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((hasil) => {
                if (!hasil.isConfirmed) return;
                const form = document.getElementById('formHapus');
                form.action = tombol.dataset.url;
                form.submit();
            });
        }
    </script>
@endpush
