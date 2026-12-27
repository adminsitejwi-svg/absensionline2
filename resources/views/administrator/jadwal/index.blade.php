@extends('layouts.app')

{{-- Daftar jadwal pengajian (gaya tabel dev.jwi.id). Aksi: Edit / Hapus / View (pop-up data jadwal) / Rekap (halaman rekap jadwal) / Poin (halaman poin jadwal) / Copy (teks agenda WhatsApp) --}}

@section('title', 'Jadwal Pengajian')
@section('subtitle', 'Kelola jadwal, waktu absensi, dan peserta pengajian')
@section('icon', 'ti-calendar-event')

@section('aksi')
    <a href="{{ route('administrator.jadwal.create') }}" class="rfo-btn rfo-btn-blue">
        <i class="ti ti-plus"></i> Tambah Jadwal
    </a>
@endsection

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    <style>
        #jadwalTable td.wrap { white-space: normal !important; min-width: 180px; max-width: 300px; }
        #jadwalTable.dataTable thead th { padding-left: 10px !important; padding-right: 22px !important; }
        #jadwalTable.dataTable tbody td { padding-left: 8px !important; padding-right: 8px !important; }
        .jd-sub { font-size: 12px; opacity: .72; }

        /* pop-up View (sama seperti Rekap Absensi) */
        .rk-modal { position: fixed; inset: 0; z-index: 1100; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(0, 0, 0, .5); }
        .rk-modal[hidden] { display: none !important; }
        .rk-modal-box { width: 100%; max-width: 760px; max-height: 90vh; overflow-y: auto; border-radius: 14px; padding: 24px; background: var(--rf-card, #fff); color: var(--rf-text); box-shadow: 0 20px 50px rgba(0, 0, 0, .3); }
        .rk-view-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; font-size: 14px; }
        .rk-view-grid .lebar { grid-column: 1 / -1; }
        .rk-view-grid .lbl { opacity: .65; }
        .rk-view-grid .val { font-weight: 600; white-space: pre-line; word-break: break-word; }
        @media (max-width: 640px) { .rk-view-grid { grid-template-columns: 1fr; } }
    </style>
@endpush

@section('content')
    <div class="rfo-page">
        <div class="card">
            <div class="card-body">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-3 flex-wrap">
                        <div id="lengthArea"></div>
                        <select id="filterStatus" class="filter-select" title="Filter Status">
                            <option value="">Semua Status</option>
                            @foreach (\App\Models\JadwalPengajian::STATUS as $s)
                                <option value="{{ $s }}">{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <div class="rfo-search">
                            <i class="ti ti-search"></i>
                            <input type="text" id="customSearch" placeholder="Cari nama / kategori / lokasi..." />
                        </div>
                        <button type="button" class="rfo-ghost-btn" id="btnReset"><i class="ti ti-refresh"></i> Reset</button>
                    </div>
                </div>

                <div class="table-scroll">
                    <table id="jadwalTable" class="rfo-table display nowrap" style="width:100%" data-hp="scroll">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Aksi</th>
                                <th>Pengajian</th>
                                <th>Tanggal</th>
                                <th>Waktu Kajian</th>
                                <th>Waktu Absensi</th>
                                <th>Hadir</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($jadwal as $item)
                                @php
                                    $data = [
                                        'nama' => $item->nama_pengajian,
                                        'kategori' => $item->labelKategori(),
                                        'tanggal' => $item->tanggal->translatedFormat('l, d M Y'),
                                        'lokasi' => $item->lokasi,
                                        'kajian' => $item->jam('jam_mulai') . ' - ' . $item->jam('jam_selesai'),
                                        'absensi_mulai' => $item->jam('absensi_mulai'),
                                        'batas_terlambat' => $item->jam('batas_terlambat'),
                                        'absensi_selesai' => $item->jam('absensi_selesai'),
                                        'status' => ucfirst($item->status),
                                        'peserta' => $item->peserta_count . ' orang',
                                        'hadir' => $item->jumlah_hadir . ' / ' . $item->peserta_count,
                                        'dibuat_oleh' => $item->administrator?->nama,
                                        'keterangan' => $item->keterangan,
                                    ];
                                @endphp
                                <tr data-status="{{ $item->status }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <div class="aksi">
                                            <a href="{{ route('administrator.jadwal.edit', $item) }}" class="btn btn-sm btn-primary" title="Edit"><i class="ti ti-edit"></i> <span>Edit</span></a>
                                            <button type="button" class="btn btn-sm btn-danger" title="Hapus"
                                                onclick="hapusJadwal(this)" data-url="{{ route('administrator.jadwal.destroy', $item) }}"
                                                data-nama="{{ $item->nama_pengajian . ' (' . $item->tanggal->format('d/m/Y') . ')' }}">
                                                <i class="ti ti-trash"></i> <span>Hapus</span>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-info" title="View" data-row='@json($data)' onclick="lihatJadwal(JSON.parse(this.dataset.row))"><i class="ti ti-eye"></i> <span>View</span></button>
                                            <a href="{{ route('administrator.jadwal.show', $item) }}" class="btn btn-sm btn-warning" title="Rekap"><i class="ti ti-report-analytics"></i> <span>Rekap</span></a>
                                            <a href="{{ route('administrator.jadwal.poin', $item) }}" class="btn btn-sm btn-primary" title="Poin"><i class="ti ti-trophy"></i> <span>Poin</span></a>
                                            <button type="button" class="btn btn-sm btn-success" title="Copy Jadwal" data-teks="{{ $item->teksAgenda() }}" onclick="salinJadwal(this.dataset.teks)"><i class="ti ti-copy"></i> <span>Copy</span></button>
                                        </div>
                                    </td>
                                    <td class="wrap">
                                        <span class="font-semibold">{{ $item->nama_pengajian }}</span>
                                        <div class="jd-sub">{{ $item->labelKategori() }} · {{ $item->lokasi }}</div>
                                    </td>
                                    <td data-order="{{ $item->tanggal->format('Y-m-d') }} {{ $item->jam('jam_mulai') }}">{{ $item->tanggal->translatedFormat('l, d M Y') }}</td>
                                    <td>{{ $item->jam('jam_mulai') }} - {{ $item->jam('jam_selesai') }}</td>
                                    <td>
                                        {{ $item->jam('absensi_mulai') }} - {{ $item->jam('absensi_selesai') }}
                                        <div class="jd-sub">Terlambat &gt; {{ $item->jam('batas_terlambat') }}</div>
                                    </td>
                                    <td data-order="{{ $item->jumlah_hadir }}">{{ $item->jumlah_hadir }} / {{ $item->peserta_count }}</td>
                                    <td>
                                        @include('partials.badge', ['status' => $item->status])
                                        @if ($item->status === 'aktif')
                                            <div class="mt-1">@include('partials.badge', ['status' => $item->statusJendelaAbsensi()])</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ====== POP UP VIEW ====== --}}
    <div id="viewModal" class="rk-modal fixed" hidden onclick="if (event.target === this) tutupModal('viewModal')">
        <div class="rk-modal-box">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-xl font-bold">View Jadwal Pengajian</h3>
                <button type="button" onclick="tutupModal('viewModal')" aria-label="Tutup"><i class="ti ti-x text-2xl"></i></button>
            </div>
            <div class="rk-view-grid" id="viewIsi"></div>
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="tutupModal('viewModal')" class="rfo-btn rfo-btn-gray">Tutup</button>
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
        function escapeHtml(s) {
            return (s == null ? '' : String(s)).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        function bukaModal(id) { document.getElementById(id).hidden = false; }
        function tutupModal(id) { document.getElementById(id).hidden = true; }
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutupModal('viewModal'); });

        // View: hanya menampilkan data jadwal pengajian (rekap ada di tombol Rekap)
        function lihatJadwal(d) {
            const isi = [
                ['Nama Pengajian', d.nama], ['Kategori Kegiatan', d.kategori], ['Tanggal', d.tanggal], ['Lokasi', d.lokasi],
                ['Waktu Kajian', d.kajian], ['Absensi Dibuka', d.absensi_mulai], ['Batas Terlambat', d.batas_terlambat],
                ['Absensi Ditutup', d.absensi_selesai], ['Status', d.status], ['Jumlah Peserta', d.peserta],
                ['Hadir', d.hadir], ['Dibuat Oleh', d.dibuat_oleh],
                ['Keterangan', d.keterangan, true],
            ];
            document.getElementById('viewIsi').innerHTML = isi.map(([label, nilai, lebar]) =>
                `<div class="${lebar ? 'lebar' : ''}"><div class="lbl">${escapeHtml(label)}</div><div class="val">${escapeHtml(nilai === '' || nilai == null ? '-' : nilai)}</div></div>`
            ).join('');
            bukaModal('viewModal');
        }

        // Copy: teks agenda siap ditempel ke WhatsApp
        async function salinJadwal(teks) {
            let berhasil = false;
            try {
                await navigator.clipboard.writeText(teks);
                berhasil = true;
            } catch (e) {
                // alamat http biasa (bukan localhost / https) tidak punya navigator.clipboard
                const kotak = document.createElement('textarea');
                kotak.value = teks;
                kotak.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
                document.body.appendChild(kotak);
                kotak.select();
                berhasil = document.execCommand('copy');
                kotak.remove();
            }
            berhasil
                ? notifAtas('Jadwal berhasil disalin', 'Silakan tempel di WhatsApp.', 'ti-copy')
                : notifAtas('Jadwal gagal disalin', 'Browser menolak akses salin. Silakan coba kembali.', 'ti-alert-circle');
        }

        function hapusJadwal(tombol) {
            Swal.fire({
                title: 'Hapus Jadwal?',
                text: '"' + tombol.dataset.nama + '" akan dihapus dan tidak dapat dikembalikan.',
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

        $(document).ready(function() {
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                if (settings.nTable.id !== 'jadwalTable') return true;
                const status = $('#filterStatus').val();
                return !status || settings.aoData[dataIndex].nTr.dataset.status === status;
            });

            const table = $('#jadwalTable').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Semua"]],
                order: [[3, 'desc']],
                columnDefs: [{ targets: [0, 1], orderable: false, searchable: false }],
                language: {
                    lengthMenu: "_MENU_",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 - 0 dari 0 data",
                    infoFiltered: "(disaring dari _MAX_ data)",
                    emptyTable: "Belum ada jadwal pengajian",
                    zeroRecords: "Tidak ada data yang cocok dengan filter / pencarian",
                    paginate: { previous: "Sebelumnya", next: "Selanjutnya" }
                }
            });

            table.on('draw.dt order.dt search.dt', function() {
                let i = table.page.info().start;
                table.column(0, { page: 'current', search: 'applied', order: 'applied' }).nodes().each((cell) => { cell.innerHTML = ++i; });
            });
            table.draw();

            $('#lengthArea').append($('.dataTables_length'));
            $('#filterStatus').on('change', () => table.draw());
            $('#customSearch').on('keyup', function() { table.search(this.value).draw(); });
            $('#btnReset').on('click', function() {
                $('#filterStatus, #customSearch').val('');
                table.search('').order([[3, 'desc']]).draw();
            });
        });
    </script>
@endpush
