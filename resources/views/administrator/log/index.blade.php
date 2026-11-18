@extends('layouts.app')

{{-- Tampilan & fitur mengikuti halaman Change Log dev.jwi.id (portal-toko3 app/Views/Logs/index.php) --}}

@section('title', 'Log Aktivitas')
@section('subtitle', 'Riwayat aktivitas penambahan, perubahan, dan penghapusan data oleh pengguna')
@section('icon', 'ti-report-search')

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    <style>
        /* badge aksi Change Log mengikuti warna badge RFO */
        .rfo-page .badge-create { color: #16a34a !important; background: #e6f8ee !important; }
        .rfo-page .badge-update { color: #d97706 !important; background: #fff4e0 !important; }
        .rfo-page .badge-delete { color: #ef4444 !important; background: #feecec !important; }
        .rfo-page .badge-login { color: #047857 !important; background: #e0f5ec !important; }
        .rfo-page .badge-lain { color: #64748b !important; background: #f1f5f9 !important; }
        html.dark .rfo-page .badge-create { color: #86efac !important; background: rgba(34, 197, 94, .16) !important; }
        html.dark .rfo-page .badge-update { color: #fcd34d !important; background: rgba(245, 158, 11, .16) !important; }
        html.dark .rfo-page .badge-delete { color: #fca5a5 !important; background: rgba(239, 68, 68, .16) !important; }
        html.dark .rfo-page .badge-login { color: #a7f3d0 !important; background: rgba(16, 185, 129, .16) !important; }
        html.dark .rfo-page .badge-lain { color: #e2e8f0 !important; background: rgba(255, 255, 255, .1) !important; }

        /* kolom keterangan boleh turun baris agar tabel tidak terlalu lebar */
        #logTable td.ket { white-space: normal !important; min-width: 260px; max-width: 420px; }
    </style>
@endpush

@php
    $labelAksi = ['create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus', 'login' => 'Login', 'logout' => 'Logout'];
@endphp

@section('content')
    <div class="rfo-page">
        <!-- TABEL HISTORY -->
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
                        <div id="exportArea"></div>
                    </div>
                </div>
                <div class="table-scroll">
                    <table id="logTable" class="rfo-table display nowrap" style="width:100%" data-hp="scroll">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Username</th>
                                <th>Tanggal</th>
                                <th>Jam</th>
                                <th>Aksi</th>
                                <th>Halaman</th>
                                <th>Keterangan</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $row)
                                @php
                                    $aksi = $row->kodeAksi();
                                    $label = $labelAksi[$aksi] ?? $row->aktivitas;
                                    $ts = $row->created_at?->timestamp ?? 0;
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="font-medium">{{ $row->user?->nama ?? '-' }}</td>
                                    <td data-order="{{ $ts }}">{{ $row->created_at?->format('d-m-Y') }}</td>
                                    <td>{{ $row->created_at?->format('H:i:s') }}</td>
                                    <td>
                                        @if ($aksi === 'create')
                                            <span class="badge badge-create"><i class="ti ti-plus"></i> Tambah</span>
                                        @elseif ($aksi === 'update')
                                            <span class="badge badge-update"><i class="ti ti-edit"></i> Ubah</span>
                                        @elseif ($aksi === 'delete')
                                            <span class="badge badge-delete"><i class="ti ti-trash"></i> Hapus</span>
                                        @elseif ($aksi === 'login')
                                            <span class="badge badge-login"><i class="ti ti-login"></i> Login</span>
                                        @elseif ($aksi === 'logout')
                                            <span class="badge badge-lain"><i class="ti ti-logout"></i> Logout</span>
                                        @else
                                            <span class="badge badge-lain">{{ $label }}</span>
                                        @endif
                                    </td>
                                    <td><span class="table-chip">{{ $row->namaHalaman() }}</span></td>
                                    <td class="ket">{{ $row->deskripsi ?? '-' }}</td>
                                    <td>
                                        <div class="aksi">
                                            <button type="button" class="btn btn-sm btn-info btn-detail" title="Detail"
                                                data-user="{{ $row->user?->nama ?? '-' }}"
                                                data-action="{{ $label }}"
                                                data-table="{{ $row->namaHalaman() }}"
                                                data-time="{{ $row->created_at?->format('d-m-Y H:i:s') }}"
                                                data-desc="{{ $row->deskripsi ?? '-' }}"
                                                {{-- Data Lama & Data Baru hanya untuk perubahan Jadwal Pengajian --}}
                                                @if ($aksi === 'update' && $row->halaman === 'jadwal_pengajian' && ($row->old_data || $row->new_data))
                                                    data-old="{{ $row->old_data }}"
                                                    data-new="{{ $row->new_data }}"
                                                @endif>
                                                <i class="ti ti-eye"></i> <span>Detail</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL DETAIL -->
    <div id="detailModal" class="fixed inset-0 z-[2000] hidden items-center justify-center bg-black/50 p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl max-h-[85vh] overflow-hidden flex flex-col">
            <div class="flex items-center justify-between px-5 py-4 bg-primary-500 text-white">
                <h3 class="font-semibold flex items-center gap-2" style="color:#fff !important"><i class="ti ti-history"></i> Detail Aktivitas</h3>
                <button type="button" onclick="closeDetail()" class="hover:opacity-80" aria-label="Tutup"><i class="ti ti-x text-xl"></i></button>
            </div>
            <div class="p-5 overflow-y-auto custom-scroll text-sm" id="detailBody"></div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            var table = $('#logTable').DataTable({
                pageLength: 10,
                lengthMenu: [
                    [10, 15, 25, 50, -1],
                    [10, 15, 25, 50, "Semua"]
                ],
                columnDefs: [{
                    targets: [0, 7],
                    orderable: false,
                    searchable: false
                }],
                order: [
                    [2, 'desc'] // urutkan berdasarkan Tanggal, terbaru dulu
                ],
                language: {
                    lengthMenu: "_MENU_",
                    info: "Menampilkan _START_-_END_ dari _TOTAL_ aktivitas",
                    infoEmpty: "Tidak ada aktivitas",
                    infoFiltered: "(disaring dari _MAX_ total)",
                    emptyTable: "Belum ada aktivitas tercatat",
                    zeroRecords: "Tidak ada aktivitas yang cocok dengan pencarian",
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
            $('#exportArea').append($('.dt-buttons'));

            $('#customSearch').on('keyup', function() {
                table.search(this.value).draw();
            });
            $('#customSearch').on('keypress', function(e) {
                if (e.which === 13) table.search(this.value).draw();
            });

            $('#sortOrder').on('change', function() {
                table.order([2, this.value || 'desc']).draw(); // kolom 2 = Tanggal (punya data-order timestamp)
            });

            // ubah nama field jadi label rapi: nama_pengajian -> "Nama Pengajian", jadwal_id -> "Jadwal"
            function prettyField(key) {
                var k = String(key).replace(/_id$/, '').replace(/_/g, ' ').trim();
                var upper = { id: 'ID', ip: 'IP' };
                return k.split(' ').map(function(w) {
                    var lw = w.toLowerCase();
                    if (upper[lw]) return upper[lw];
                    return w.charAt(0).toUpperCase() + w.slice(1);
                }).join(' ');
            }

            function esc(v) {
                return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            }

            function renderSnapshot(jsonStr) {
                if (!jsonStr) return '<em class="opacity-50">-</em>';
                try {
                    var obj = JSON.parse(jsonStr);
                    var keys = Object.keys(obj);
                    if (!keys.length) return '<em class="opacity-50">-</em>';
                    var rows = keys.map(function(k) {
                        var v = obj[k];

                        // ===== Khusus field status akun: 1/aktif => Aktif (hijau), lainnya => Non Aktif (merah) =====
                        if (String(k).toLowerCase() === 'status' && /^(0|1|true|false)$/i.test(String(v))) {
                            var isAktif = /^(1|true)$/i.test(String(v));
                            var badge = '<span class="inline-block px-3 py-1 rounded-full text-xs font-semibold text-white" style="background:' +
                                (isAktif ? '#16a34a' : '#ef4444') + '">' + (isAktif ? 'Aktif' : 'Non Aktif') + '</span>';
                            return '<tr><td class="pr-3 py-1 font-medium align-top whitespace-nowrap">' + prettyField(k) +
                                '</td><td class="py-1 break-all">' + badge + '</td></tr>';
                        }

                        if (v === null) v = '';
                        var safe = esc(v);
                        if (safe === '') safe = '<em class="opacity-50">kosong</em>';
                        return '<tr><td class="pr-3 py-1 font-medium align-top whitespace-nowrap">' + prettyField(k) +
                            '</td><td class="py-1 break-all">' + safe + '</td></tr>';
                    }).join('');
                    return '<table class="w-full text-sm">' + rows + '</table>';
                } catch (e) {
                    return '<em class="opacity-50">-</em>';
                }
            }

            $('#logTable').on('click', '.btn-detail', function() {
                var d = this.dataset;
                var html =
                    '<div class="mb-4 p-3 rounded-lg bg-gray-50 text-sm">' +
                    '<div class="text-gray-500 text-xs mb-1">Keterangan</div>' +
                    '<div class="font-medium">' + esc(d.desc || '-') + '</div>' +
                    '</div>' +
                    '<div class="grid grid-cols-2 gap-3 mb-4">' +
                    '<div><div class="text-gray-500 text-xs">User</div><div class="font-medium">' + esc(d.user) + '</div></div>' +
                    '<div><div class="text-gray-500 text-xs">Waktu</div><div class="font-medium">' + esc(d.time) + '</div></div>' +
                    '<div><div class="text-gray-500 text-xs">Aksi</div><div class="font-medium">' + esc(d.action) + '</div></div>' +
                    '<div><div class="text-gray-500 text-xs">Halaman</div><div class="font-medium">' + esc(d.table) + '</div></div>' +
                    '</div>';

                // Data Lama & Data Baru hanya tampil untuk perubahan Jadwal Pengajian
                // (mis. "Pengajian Kelompok" -> "Pengajian Kelompok 2")
                if (d.old !== undefined || d.new !== undefined) {
                    html +=
                        '<div class="grid md:grid-cols-2 gap-4">' +
                        '<div><div class="text-xs font-semibold text-red-500 mb-1">Data Lama</div><div class="border rounded p-2">' + renderSnapshot(d.old) + '</div></div>' +
                        '<div><div class="text-xs font-semibold text-green-600 mb-1">Data Baru</div><div class="border rounded p-2">' + renderSnapshot(d.new) + '</div></div>' +
                        '</div>';
                }
                document.getElementById('detailBody').innerHTML = html;
                var m = document.getElementById('detailModal');
                m.classList.remove('hidden');
                m.classList.add('flex');
            });
        });

        function closeDetail() {
            var m = document.getElementById('detailModal');
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
        document.getElementById('detailModal').addEventListener('click', function(e) {
            if (e.target === this) closeDetail();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeDetail();
        });
    </script>
@endpush
