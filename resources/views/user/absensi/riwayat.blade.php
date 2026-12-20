@extends('layouts.app')

{{-- Tampilan mengikuti halaman Log Aktivitas (gaya Change Log dev.jwi.id), tanpa tombol Detail --}}

@section('title', 'Riwayat Absensi')
@section('subtitle', 'Riwayat kehadiran Anda di setiap pengajian')
@section('icon', 'ti-clock-check')

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    <style>
        /* badge status kehadiran (warna mengikuti badge Log Aktivitas) */
        .rfo-page .badge-hadir { color: #16a34a !important; background: #e6f8ee !important; }
        .rfo-page .badge-terlambat { color: #d97706 !important; background: #fff4e0 !important; }
        .rfo-page .badge-izin { color: #2563eb !important; background: #e8f0fe !important; }
        .rfo-page .badge-sakit { color: #7c3aed !important; background: #f1ebff !important; }
        .rfo-page .badge-alpa { color: #ef4444 !important; background: #feecec !important; }
        html.dark .rfo-page .badge-hadir { color: #86efac !important; background: rgba(34, 197, 94, .16) !important; }
        html.dark .rfo-page .badge-terlambat { color: #fcd34d !important; background: rgba(245, 158, 11, .16) !important; }
        html.dark .rfo-page .badge-izin { color: #bfdbfe !important; background: rgba(59, 130, 246, .2) !important; }
        html.dark .rfo-page .badge-sakit { color: #ddd6fe !important; background: rgba(139, 92, 246, .2) !important; }
        html.dark .rfo-page .badge-alpa { color: #fca5a5 !important; background: rgba(239, 68, 68, .16) !important; }

        /* kolom keterangan & pengajian boleh turun baris */
        #riwayatTable td.wrap { white-space: normal !important; min-width: 200px; max-width: 360px; }
    </style>
@endpush

@php
    $ikonStatus = [
        'hadir' => ['ti-circle-check', 'Hadir'],
        'terlambat' => ['ti-clock-exclamation', 'Terlambat'],
        'izin' => ['ti-mail', 'Izin'],
        'sakit' => ['ti-first-aid-kit', 'Sakit'],
        'alpa' => ['ti-circle-x', 'Tidak Hadir'],
    ];

    // gabungkan absensi tercatat + jadwal yang tidak dihadiri dalam satu tabel
    $baris = $riwayat->map(fn ($a) => [
        'ts' => ($a->jam_absensi ?? $a->tanggal_absensi)?->timestamp ?? 0,
        'tanggal' => $a->tanggal_absensi?->format('d-m-Y'),
        'jam' => $a->jam_absensi?->format('H:i:s') ?? '-',
        'pengajian' => $a->jadwal?->nama_pengajian ?? '-',
        'lokasi' => $a->jadwal?->lokasi ?? '-',
        'status' => $a->status_kehadiran,
        'metode' => $a->labelMetode(),
        'keterangan' => $a->keterangan ?: '-',
    ])->concat($wakil->map(fn ($w) => [
        'ts' => ($w->jam_absensi ?? $w->created_at)?->timestamp ?? 0,
        'tanggal' => $w->tanggal_absensi?->format('d-m-Y'),
        'jam' => $w->jam_absensi?->format('H:i:s') ?? '-',
        'pengajian' => $w->jadwal?->nama_pengajian ?? '-',
        'lokasi' => $w->jadwal?->lokasi ?? '-',
        'status' => $w->status_kehadiran,
        'metode' => 'Diwakilkan',
        'keterangan' => 'Mewakili: ' . $w->nama_lengkap . ' (' . $w->kode_wakil . ')' . ($w->keterangan ? ' — ' . $w->keterangan : ''),
    ]))->concat($tidakHadir->map(fn ($j) => [
        'ts' => $j->waktu('absensi_selesai')->timestamp,
        'tanggal' => $j->tanggal->format('d-m-Y'),
        'jam' => '-',
        'pengajian' => $j->nama_pengajian,
        'lokasi' => $j->lokasi,
        'status' => 'alpa',
        'metode' => '-',
        'keterangan' => 'Tidak absen sampai waktu absensi ditutup',
    ]))->sortByDesc('ts')->values();
@endphp

@section('content')
    <div class="rfo-page">
        <div class="card">
            <div class="card-body">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div id="lengthArea"></div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <!-- Filter urutan baru / lama -->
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
                    <table id="riwayatTable" class="rfo-table display nowrap" style="width:100%" data-hp="scroll">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Pengajian</th>
                                <th>Lokasi</th>
                                <th>Status</th>
                                <th>Metode</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($baris as $b)
                                @php [$ikon, $label] = $ikonStatus[$b['status']] ?? ['ti-point', ucfirst($b['status'])]; @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td data-order="{{ $b['ts'] }}">{{ $b['tanggal'] }}</td>
                                    <td>{{ $b['jam'] }}</td>
                                    <td class="wrap font-medium">{{ $b['pengajian'] }}</td>
                                    <td class="wrap">{{ $b['lokasi'] }}</td>
                                    <td><span class="badge badge-{{ $b['status'] }}"><i class="ti {{ $ikon }}"></i> {{ $label }}</span></td>
                                    <td>
                                        @if ($b['metode'] === 'Face ID')
                                            <span class="table-chip"><i class="ti ti-face-id"></i> Face ID</span>
                                        @elseif ($b['metode'] === 'Form')
                                            <span class="table-chip"><i class="ti ti-clipboard-check"></i> Form</span>
                                        @elseif ($b['metode'] === 'Diwakilkan')
                                            <span class="table-chip"><i class="ti ti-users-plus"></i> Diwakilkan</span>
                                        @elseif ($b['metode'] === 'Manual')
                                            <span class="table-chip"><i class="ti ti-pencil"></i> Manual</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="wrap">{{ $b['keterangan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            var table = $('#riwayatTable').DataTable({
                pageLength: 10,
                lengthMenu: [
                    [10, 15, 25, 50, -1],
                    [10, 15, 25, 50, "Semua"]
                ],
                columnDefs: [{
                    targets: [0],
                    orderable: false,
                    searchable: false
                }],
                order: [
                    [1, 'desc'] // urutkan berdasarkan Tanggal, terbaru dulu
                ],
                language: {
                    lengthMenu: "_MENU_",
                    info: "Menampilkan _START_-_END_ dari _TOTAL_ riwayat",
                    infoEmpty: "Tidak ada riwayat",
                    infoFiltered: "(disaring dari _MAX_ total)",
                    emptyTable: "Belum ada riwayat absensi",
                    zeroRecords: "Tidak ada riwayat yang cocok dengan pencarian",
                    paginate: {
                        previous: "Sebelumnya",
                        next: "Berikutnya"
                    }
                }
            });

            // penomoran ulang kolom No mengikuti urutan & halaman
            table.on('draw.dt order.dt search.dt', function() {
                var i = table.page.info().start;
                table.column(0, {
                    page: 'current',
                    search: 'applied',
                    order: 'applied'
                }).nodes().each(function(cell) {
                    cell.innerHTML = ++i;
                });
            });
            table.draw();

            $('#lengthArea').append($('.dataTables_length'));

            $('#customSearch').on('keyup', function() {
                table.search(this.value).draw();
            });
            $('#customSearch').on('keypress', function(e) {
                if (e.which === 13) table.search(this.value).draw();
            });

            $('#sortOrder').on('change', function() {
                table.order([1, this.value || 'desc']).draw(); // kolom 1 = Tanggal (punya data-order timestamp)
            });
        });
    </script>
@endpush
