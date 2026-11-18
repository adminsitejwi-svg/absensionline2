@extends('layouts.app')

{{-- Rekap Absensi — tampilan & fitur mengikuti dev.jwi.id/MonthlyReport:
     toolbar (Show, filter Bulan/Jadwal/Status, cari, Reset, Export Copy/CSV/Excel/PDF),
     tabel DataTables dengan Aksi Edit / Hapus / View (pop-up).
     Dua tab: Absensi Individu & Absensi Diwakilkan. --}}

@section('title', 'Rekap Absensi')
@section('subtitle', 'Rekap kehadiran per bulan: absensi individu dan absensi diwakilkan')
@section('icon', 'ti-clipboard-check')
@section('error-di-form', '1')

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <style>
        /* tabel: scroll di dalam card, header kolom tetap terlihat */
        .rfo-page .table-scroll { overflow: auto; }
        .rfo-page .table-scroll thead th { position: sticky !important; top: 0; z-index: 2; box-shadow: inset 0 -1px 0 var(--rf-border); }

        .rk-table td.rk-long { white-space: normal !important; min-width: 150px; max-width: 260px; }
        .rk-table.dataTable thead th { padding-left: 10px !important; padding-right: 22px !important; }
        .rk-table.dataTable tbody td { padding-left: 8px !important; padding-right: 8px !important; }

        .rk-sub { font-size: 12px; opacity: .72; }

        /* navbar Absensi Individu / Absensi Diwakilkan (seperti nav halaman Data ODC & ODP dev.jwi.id) */
        .rk-nav { display: flex; gap: 4px; padding: 5px; border: 1px solid var(--rf-border); border-radius: 14px; background: var(--rf-card); box-shadow: var(--rf-shadow); overflow-x: auto; }
        .rk-tab { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 10px; font-size: 14px; font-weight: 700; color: var(--rf-text); white-space: nowrap; cursor: pointer; border: 0; background: transparent; transition: background-color .15s, color .15s; }
        .rk-tab i { font-size: 18px; }
        .rk-tab:hover { background: var(--rf-soft); }
        .rk-tab .rk-jml { font-size: 12px; padding: 1px 8px; border-radius: 999px; background: rgba(127, 127, 127, .18); }
        .rk-tab.aktif { color: #fff; background: linear-gradient(135deg, #10b981, #059669); box-shadow: 0 4px 12px rgba(5, 150, 105, .3); }
        .rk-tab.aktif .rk-jml { background: rgba(255, 255, 255, .22); }
        .rk-panel[hidden] { display: none !important; }

        /* badge status */
        .rfo-page .badge-hadir { color: #16a34a !important; background: #e6f8ee !important; }
        .rfo-page .badge-terlambat { color: #d97706 !important; background: #fff4e0 !important; }
        .rfo-page .badge-izin { color: #2563eb !important; background: #e8f0fe !important; }
        .rfo-page .badge-sakit { color: #7c3aed !important; background: #f1ebff !important; }
        html.dark .rfo-page .badge-hadir { color: #86efac !important; background: rgba(34, 197, 94, .16) !important; }
        html.dark .rfo-page .badge-terlambat { color: #fcd34d !important; background: rgba(245, 158, 11, .16) !important; }
        html.dark .rfo-page .badge-izin { color: #bfdbfe !important; background: rgba(59, 130, 246, .2) !important; }
        html.dark .rfo-page .badge-sakit { color: #ddd6fe !important; background: rgba(139, 92, 246, .2) !important; }

        .rk-chip { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; color: #047857; background: #d1fae5; }
        .rk-chip.is-face { color: #0369a1; background: #e0f2fe; }
        html.dark .rk-chip { color: #6ee7b7; background: rgba(16, 185, 129, .16); }
        html.dark .rk-chip.is-face { color: #7dd3fc; background: rgba(14, 165, 233, .16); }

        /* pop-up View / Edit */
        .rk-modal { position: fixed; inset: 0; z-index: 1100; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(0, 0, 0, .5); }
        .rk-modal[hidden] { display: none !important; }
        .rk-table td.rk-jadwal { white-space: normal !important; min-width: 170px; }
        .rk-modal-box { width: 100%; max-width: 760px; max-height: 90vh; overflow-y: auto; border-radius: 14px; padding: 24px; background: var(--rf-card, #fff); color: var(--rf-text); box-shadow: 0 20px 50px rgba(0, 0, 0, .3); }
        .rk-modal-box.kecil { max-width: 560px; }
        .rk-view-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; font-size: 14px; }
        .rk-view-grid .lebar { grid-column: 1 / -1; }
        .rk-view-grid .lbl { opacity: .65; }
        .rk-view-grid .val { font-weight: 600; white-space: pre-line; word-break: break-word; }
        @media (max-width: 640px) { .rk-view-grid { grid-template-columns: 1fr; } }
    </style>
@endpush

@php
    $BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $daftarBulan = [];
    foreach ($absensi as $a) {
        if ($a->tanggal_absensi) $daftarBulan[$a->tanggal_absensi->format('Y-m')] = true;
    }
    foreach ($wakil as $w) {
        if ($w->tanggal_absensi) $daftarBulan[$w->tanggal_absensi->format('Y-m')] = true;
    }
    $daftarBulan = collect(array_keys($daftarBulan))->sortDesc()
        ->mapWithKeys(fn ($k) => [$k => $BULAN[(int) substr($k, 5, 2) - 1] . ' ' . substr($k, 0, 4)]);
    // bawaan: bulan berjalan bila sudah ada datanya
    $bulanIni = $daftarBulan->has(now()->format('Y-m')) ? now()->format('Y-m') : '';

    $labelStatus = ['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'izin' => 'Izin', 'sakit' => 'Sakit'];
    $ikonStatus = ['hadir' => 'ti-circle-check', 'terlambat' => 'ti-clock-exclamation', 'izin' => 'ti-mail', 'sakit' => 'ti-first-aid-kit'];
    $tabAwal = request('tab') === 'wakil' ? 'wakil' : 'akun';
@endphp

@section('content')
    <div class="rfo-page">
        {{-- NAVBAR: Absensi Individu / Absensi Diwakilkan --}}
        <nav class="rk-nav mb-5" role="tablist">
            <button type="button" class="rk-tab {{ $tabAwal === 'akun' ? 'aktif' : '' }}" data-tab="akun">
                <i class="ti ti-user-check"></i> Absensi Individu <span class="rk-jml">{{ $absensi->count() }}</span>
            </button>
            <button type="button" class="rk-tab {{ $tabAwal === 'wakil' ? 'aktif' : '' }}" data-tab="wakil">
                <i class="ti ti-users-plus"></i> Absensi Diwakilkan <span class="rk-jml">{{ $wakil->count() }}</span>
            </button>
        </nav>

        <div class="card w-full min-w-0">
            <div class="card-body">
                {{-- TOOLBAR --}}
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-3 flex-wrap">
                        <div id="lengthArea"></div>
                        <select id="filterBulan" class="filter-select" title="Filter Bulan">
                            <option value="">Semua Bulan</option>
                            @foreach ($daftarBulan as $k => $label)
                                <option value="{{ $k }}" @selected($k === $bulanIni)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select id="filterJadwal" class="filter-select" title="Filter Jadwal Pengajian">
                            <option value="">Semua Jadwal</option>
                            @foreach ($daftarJadwal as $j)
                                <option value="{{ $j->id }}">{{ $j->nama_pengajian }} ({{ $j->tanggal->format('d/m/Y') }})</option>
                            @endforeach
                        </select>
                        <select id="filterStatus" class="filter-select" title="Filter Status">
                            <option value="">Semua Status</option>
                            @foreach ($labelStatus as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <div class="rfo-search">
                            <i class="ti ti-search"></i>
                            <input type="text" id="customSearch" placeholder="Cari kode, nama, jadwal..." />
                        </div>
                        <button type="button" class="rfo-ghost-btn" id="btnReset"><i class="ti ti-refresh"></i> Reset</button>
                        <div id="exportArea"></div>
                    </div>
                </div>

                {{-- ===== TABEL ABSENSI INDIVIDU ===== --}}
                <div class="rk-panel" data-panel="akun" @if ($tabAwal !== 'akun') hidden @endif>
                    <div class="table-scroll">
                        <table id="tabelAkun" class="rfo-table rk-table display nowrap" style="width:100%" data-hp="scroll">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th class="no-export">Aksi</th>
                                    <th>Kode Username</th>
                                    <th>Nama Username</th>
                                    <th>Jadwal Pengajian</th>
                                    <th>Jam Absensi</th>
                                    <th>Status</th>
                                    <th>Metode</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($absensi as $a)
                                    @php
                                        $data = [
                                            'id' => $a->id,
                                            'user_id' => $a->user_id,
                                            'kode' => $a->user?->kode_pengguna ?? '-',
                                            'nama' => $a->user?->nama ?? '-',
                                            'no_hp' => $a->user?->no_hp ?? '-',
                                            'jadwal' => $a->jadwal?->nama_pengajian ?? '-',
                                            'tanggal' => $a->tanggal_absensi?->translatedFormat('l, d F Y') ?? '-',
                                            'lokasi' => $a->jadwal?->lokasi ?? '-',
                                            'jam' => $a->jam_absensi?->format('H:i:s') ?? '-',
                                            'status' => $a->status_kehadiran,
                                            'status_label' => $labelStatus[$a->status_kehadiran] ?? ucfirst($a->status_kehadiran),
                                            'metode' => $a->labelMetode(),
                                            'keterangan' => $a->keterangan ?? '',
                                            'url_simpan' => route('administrator.absensi.store', $a->jadwal_id),
                                            'url_hapus' => route('administrator.absensi.destroy', $a),
                                        ];
                                    @endphp
                                    <tr data-bulan="{{ $a->tanggal_absensi?->format('Y-m') }}" data-jadwal="{{ $a->jadwal_id }}" data-status="{{ $a->status_kehadiran }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="aksi">
                                                <button type="button" class="btn btn-sm btn-primary" title="Edit" data-row='@json($data)' onclick="editAkun(JSON.parse(this.dataset.row))"><i class="ti ti-edit"></i> <span>Edit</span></button>
                                                <button type="button" class="btn btn-sm btn-danger" title="Hapus" data-row='@json($data)' onclick="hapusData(JSON.parse(this.dataset.row), 'akun')"><i class="ti ti-trash"></i> <span>Hapus</span></button>
                                                <button type="button" class="btn btn-sm btn-info" title="View" data-row='@json($data)' onclick="lihatAkun(JSON.parse(this.dataset.row))"><i class="ti ti-eye"></i> <span>View</span></button>
                                            </div>
                                        </td>
                                        <td><span class="table-chip">{{ $data['kode'] }}</span></td>
                                        <td class="font-medium">{{ $data['nama'] }}</td>
                                        <td class="rk-jadwal" data-order="{{ $a->tanggal_absensi?->format('Y-m-d') }}">
                                            <span class="font-medium">{{ $data['jadwal'] }}</span>
                                            <div class="rk-sub">{{ $a->tanggal_absensi?->format('d/m/Y') }}</div>
                                        </td>
                                        <td data-order="{{ $a->jam_absensi?->format('Y-m-d H:i:s') }}">{{ $data['jam'] }}</td>
                                        <td><span class="badge badge-{{ $a->status_kehadiran }}"><i class="ti {{ $ikonStatus[$a->status_kehadiran] ?? 'ti-point' }}"></i> {{ $data['status_label'] }}</span></td>
                                        <td><span class="rk-chip {{ $a->metode_absensi === 'face_recognition' ? 'is-face' : '' }}">{{ $data['metode'] }}</span></td>
                                        <td class="rk-long">{{ $a->keterangan ?: '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ===== TABEL ABSENSI DIWAKILKAN ===== --}}
                <div class="rk-panel" data-panel="wakil" @if ($tabAwal !== 'wakil') hidden @endif>
                    <div class="table-scroll">
                        <table id="tabelWakil" class="rfo-table rk-table display nowrap" style="width:100%" data-hp="scroll">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th class="no-export">Aksi</th>
                                    <th>Kode Wakil</th>
                                    <th>Tanggal &amp; Jam Diwakilkan</th>
                                    <th>Jadwal Pengajian</th>
                                    <th>Nama Lengkap</th>
                                    <th>Status Kehadiran</th>
                                    <th>Keterangan</th>
                                    <th>Diwakilkan Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($wakil as $w)
                                    @php
                                        $data = [
                                            'id' => $w->id,
                                            'kode_wakil' => $w->kode_wakil,
                                            'dicatat' => $w->created_at?->format('d/m/Y H:i') ?? '-',
                                            'jadwal' => $w->jadwal?->nama_pengajian ?? '-',
                                            'tanggal' => $w->tanggal_absensi?->translatedFormat('l, d F Y') ?? '-',
                                            'lokasi' => $w->jadwal?->lokasi ?? '-',
                                            'nama_lengkap' => $w->nama_lengkap,
                                            'jam' => $w->jam_absensi?->format('H:i:s') ?? '-',
                                            'status' => $w->status_kehadiran,
                                            'status_label' => $labelStatus[$w->status_kehadiran] ?? ucfirst($w->status_kehadiran),
                                            'keterangan' => $w->keterangan ?? '',
                                            'oleh' => $w->wakil?->nama ?? '-',
                                            'oleh_kode' => $w->wakil?->kode_pengguna ?? '-',
                                            'url_simpan' => route('administrator.absensi.wakil.update', $w),
                                            'url_hapus' => route('administrator.absensi.wakil.destroy', $w),
                                        ];
                                    @endphp
                                    <tr data-bulan="{{ $w->tanggal_absensi?->format('Y-m') }}" data-jadwal="{{ $w->jadwal_id }}" data-status="{{ $w->status_kehadiran }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="aksi">
                                                <button type="button" class="btn btn-sm btn-primary" title="Edit" data-row='@json($data)' onclick="editWakil(JSON.parse(this.dataset.row))"><i class="ti ti-edit"></i> <span>Edit</span></button>
                                                <button type="button" class="btn btn-sm btn-danger" title="Hapus" data-row='@json($data)' onclick="hapusData(JSON.parse(this.dataset.row), 'wakil')"><i class="ti ti-trash"></i> <span>Hapus</span></button>
                                                <button type="button" class="btn btn-sm btn-info" title="View" data-row='@json($data)' onclick="lihatWakil(JSON.parse(this.dataset.row))"><i class="ti ti-eye"></i> <span>View</span></button>
                                            </div>
                                        </td>
                                        <td><span class="table-chip">{{ $w->kode_wakil }}</span></td>
                                        <td data-order="{{ $w->created_at?->format('Y-m-d H:i:s') }}">{{ $data['dicatat'] }}</td>
                                        <td class="rk-jadwal" data-order="{{ $w->tanggal_absensi?->format('Y-m-d') }}">
                                            <span class="font-medium">{{ $data['jadwal'] }}</span>
                                            <div class="rk-sub">{{ $w->tanggal_absensi?->format('d/m/Y') }}</div>
                                        </td>
                                        <td class="font-medium">{{ $w->nama_lengkap }}</td>
                                        <td><span class="badge badge-{{ $w->status_kehadiran }}"><i class="ti {{ $ikonStatus[$w->status_kehadiran] ?? 'ti-point' }}"></i> {{ $data['status_label'] }}</span></td>
                                        <td class="rk-long">{{ $w->keterangan ?: '-' }}</td>
                                        <td>
                                            <span class="font-medium">{{ $data['oleh'] }}</span>
                                            <div class="rk-sub">{{ $data['oleh_kode'] }}</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ====== POP UP VIEW ====== --}}
    <div id="viewModal" class="rk-modal fixed" hidden onclick="if (event.target === this) tutupModal('viewModal')">
        <div class="rk-modal-box">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-xl font-bold" id="viewJudul">View Absensi</h3>
                <button type="button" onclick="tutupModal('viewModal')" aria-label="Tutup"><i class="ti ti-x text-2xl"></i></button>
            </div>
            <div class="rk-view-grid" id="viewIsi"></div>
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="tutupModal('viewModal')" class="rfo-btn rfo-btn-gray">Tutup</button>
            </div>
        </div>
    </div>

    {{-- ====== POP UP EDIT ABSENSI INDIVIDU ====== --}}
    <div id="modalAkun" class="rk-modal fixed" hidden onclick="if (event.target === this) tutupModal('modalAkun')">
        <div class="rk-modal-box kecil rfo-form">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-xl font-bold">Edit Absensi</h3>
                <button type="button" onclick="tutupModal('modalAkun')" aria-label="Tutup"><i class="ti ti-x text-2xl"></i></button>
            </div>
            <form method="POST" id="formAkun">
                @csrf
                <input type="hidden" name="user_id">
                <div class="rf-group"><label class="rf-label">Kode &amp; Nama Username</label><input class="rf-input" id="akunNama" disabled></div>
                <div class="rf-group"><label class="rf-label">Jadwal Pengajian</label><input class="rf-input" id="akunJadwal" disabled></div>
                <div class="rf-group">
                    <label class="rf-label">Status <span class="req">*</span></label>
                    <select name="status_kehadiran" class="rf-input" required>
                        @foreach ($labelStatus as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                    <div class="rf-hint"><i class="ti ti-info-circle"></i> Face ID hanya untuk Hadir / Terlambat. Bila diubah ke Izin / Sakit, metode menjadi Manual.</div>
                </div>
                <div class="rf-group"><label class="rf-label">Keterangan</label><textarea name="keterangan" class="rf-input" rows="3" maxlength="500" placeholder="Opsional"></textarea></div>
                <div class="rfo-actions">
                    <button type="submit" class="rfo-btn rfo-btn-blue"><i class="ti ti-device-floppy"></i> Simpan</button>
                    <button type="button" class="rfo-btn rfo-btn-gray" onclick="tutupModal('modalAkun')">Batal</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ====== POP UP EDIT ABSENSI DIWAKILKAN ====== --}}
    <div id="modalWakil" class="rk-modal fixed" hidden onclick="if (event.target === this) tutupModal('modalWakil')">
        <div class="rk-modal-box kecil rfo-form">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-xl font-bold">Edit Absensi Diwakilkan</h3>
                <button type="button" onclick="tutupModal('modalWakil')" aria-label="Tutup"><i class="ti ti-x text-2xl"></i></button>
            </div>
            <form method="POST" id="formWakil">
                @csrf
                @method('PUT')
                <div class="rf-group"><label class="rf-label">Kode Wakil</label><input class="rf-input" id="wakilKode" disabled></div>
                <div class="rf-group"><label class="rf-label">Jadwal Pengajian</label><input class="rf-input" id="wakilJadwal" disabled></div>
                <div class="rf-group"><label class="rf-label">Nama Lengkap <span class="req">*</span></label><input name="nama_lengkap" class="rf-input" required minlength="3" maxlength="150" autocomplete="off"></div>
                <div class="rf-group">
                    <label class="rf-label">Status Kehadiran <span class="req">*</span></label>
                    <select name="status_kehadiran" class="rf-input" required>
                        @foreach ($labelStatus as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="rf-group"><label class="rf-label">Keterangan</label><textarea name="keterangan" class="rf-input" rows="3" maxlength="500" placeholder="Wajib untuk Izin / Sakit"></textarea></div>
                <div class="rfo-actions">
                    <button type="submit" class="rfo-btn rfo-btn-blue"><i class="ti ti-device-floppy"></i> Simpan</button>
                    <button type="button" class="rfo-btn rfo-btn-gray" onclick="tutupModal('modalWakil')">Batal</button>
                </div>
            </form>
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
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') ['viewModal', 'modalAkun', 'modalWakil'].forEach(tutupModal);
        });

        // ====== VIEW ======
        function tampilView(judul, isi) {
            document.getElementById('viewJudul').textContent = judul;
            document.getElementById('viewIsi').innerHTML = isi.map(([label, nilai, lebar]) =>
                `<div class="${lebar ? 'lebar' : ''}"><div class="lbl">${escapeHtml(label)}</div><div class="val">${escapeHtml(nilai === '' || nilai == null ? '-' : nilai)}</div></div>`
            ).join('');
            bukaModal('viewModal');
        }

        function lihatAkun(d) {
            tampilView('View Absensi', [
                ['Kode Username', d.kode], ['Nama Username', d.nama], ['No. Telepon', d.no_hp],
                ['Jadwal Pengajian', d.jadwal], ['Tanggal', d.tanggal], ['Lokasi', d.lokasi],
                ['Jam Absensi', d.jam], ['Status', d.status_label], ['Metode', d.metode],
                ['Keterangan', d.keterangan, true],
            ]);
        }

        function lihatWakil(d) {
            tampilView('View Absensi Diwakilkan', [
                ['Kode Wakil', d.kode_wakil], ['Tanggal & Jam Diwakilkan', d.dicatat], ['Diwakilkan Oleh', d.oleh + ' (' + d.oleh_kode + ')'],
                ['Jadwal Pengajian', d.jadwal], ['Tanggal', d.tanggal], ['Lokasi', d.lokasi],
                ['Nama Lengkap', d.nama_lengkap], ['Status Kehadiran', d.status_label], ['Jam Absen', d.jam],
                ['Keterangan', d.keterangan, true],
            ]);
        }

        // ====== EDIT ======
        function editAkun(d) {
            const f = document.getElementById('formAkun');
            f.action = d.url_simpan;
            f.elements.user_id.value = d.user_id;
            f.elements.status_kehadiran.value = d.status;
            f.elements.keterangan.value = d.keterangan || '';
            document.getElementById('akunNama').value = d.kode + ' — ' + d.nama;
            document.getElementById('akunJadwal').value = d.jadwal + ' (' + d.tanggal + ')';
            bukaModal('modalAkun');
        }

        function editWakil(d) {
            const f = document.getElementById('formWakil');
            f.action = d.url_simpan;
            f.elements.nama_lengkap.value = d.nama_lengkap;
            f.elements.status_kehadiran.value = d.status;
            f.elements.keterangan.value = d.keterangan || '';
            document.getElementById('wakilKode').value = d.kode_wakil;
            document.getElementById('wakilJadwal').value = d.jadwal + ' (' + d.tanggal + ')';
            bukaModal('modalWakil');
            setTimeout(() => f.elements.nama_lengkap.focus(), 50);
        }

        // ====== HAPUS ======
        function hapusData(d, jenis) {
            const nama = jenis === 'wakil' ? d.kode_wakil + ' — ' + d.nama_lengkap : d.kode + ' — ' + d.nama;
            Swal.fire({
                title: jenis === 'wakil' ? 'Hapus Absensi Diwakilkan?' : 'Hapus Absensi?',
                text: '"' + nama + ' (' + d.jadwal + ')" akan dihapus dan tidak dapat dikembalikan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((hasil) => {
                if (!hasil.isConfirmed) return;
                const form = document.getElementById('formHapus');
                form.action = d.url_hapus;
                form.submit();
            });
        }

        $(document).ready(function() {
            const judulFile = (jenis) => () => {
                const bulan = $('#filterBulan option:selected');
                return (jenis === 'wakil' ? 'Rekap Absensi Diwakilkan' : 'Rekap Absensi') + (bulan.val() ? ' ' + bulan.text() : '');
            };

            const exportConfig = {
                exportOptions: {
                    columns: ':not(.no-export)',
                    format: {
                        body: function(data) {
                            const tmp = document.createElement('div');
                            tmp.innerHTML = String(data).replace(/<br\s*\/?>/gi, '\n').replace(/<\/div>/g, '</div>\n');
                            return tmp.textContent.replace(/[ \t]+/g, ' ').replace(/\n\s*\n/g, '\n').trim();
                        }
                    }
                }
            };

            const tombol = (jenis, jenisTabel, teks, ikon, extra) => Object.assign({
                extend: jenis,
                text: '<i class="ti ' + ikon + '"></i> ' + teks,
                title: judulFile(jenisTabel),
                filename: judulFile(jenisTabel),
                ...exportConfig,
                action: function(e, dt, button, config) {
                    if (dt.rows({ search: 'applied' }).data().length === 0) {
                        return Swal.fire({ icon: 'warning', title: 'Data Kosong', text: 'Tidak ada data yang bisa diexport.', confirmButtonColor: '#059669' });
                    }
                    $.fn.dataTable.ext.buttons[jenis].action.call(this, e, dt, button, config);
                }
            }, extra || {});

            // filter Bulan / Jadwal / Status (dari atribut baris)
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                if (!['tabelAkun', 'tabelWakil'].includes(settings.nTable.id)) return true;
                const tr = settings.aoData[dataIndex].nTr.dataset;
                const bulan = $('#filterBulan').val(), jadwal = $('#filterJadwal').val(), status = $('#filterStatus').val();
                return (!bulan || tr.bulan === bulan) && (!jadwal || tr.jadwal === jadwal) && (!status || tr.status === status);
            });

            const URUTAN = { akun: [[5, 'desc']], wakil: [[3, 'desc']] };

            const opsiTabel = (jenis, kosong) => ({
                pageLength: 10,
                lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "Semua"]],
                order: URUTAN[jenis],
                columnDefs: [{ targets: [0, 1], orderable: false, searchable: false }],
                dom: "lBfrtip",
                buttons: [{
                    extend: 'collection',
                    text: '<i class="ti ti-download"></i> Export',
                    className: 'export-toggle',
                    buttons: [
                        tombol('copyHtml5', jenis, 'Copy', 'ti-copy'),
                        tombol('csvHtml5', jenis, 'Export CSV', 'ti-file-text'),
                        tombol('excelHtml5', jenis, 'Export Excel', 'ti-file-spreadsheet'),
                        tombol('pdfHtml5', jenis, 'Export PDF', 'ti-file-type-pdf', {
                            orientation: 'landscape',
                            pageSize: 'A4',
                            customize: function(doc) {
                                doc.styles.tableHeader = { fillColor: '#059669', color: '#fff', bold: true, alignment: 'left' };
                                doc.defaultStyle.fontSize = 9;
                            }
                        })
                    ]
                }],
                language: {
                    lengthMenu: "_MENU_",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 - 0 dari 0 data",
                    infoFiltered: "(disaring dari _MAX_ data)",
                    emptyTable: kosong,
                    zeroRecords: "Tidak ada data yang cocok dengan filter / pencarian",
                    paginate: { previous: "Sebelumnya", next: "Selanjutnya" }
                }
            });

            const tabel = {
                akun: $('#tabelAkun').DataTable(opsiTabel('akun', 'Data absensi belum tersedia')),
                wakil: $('#tabelWakil').DataTable(opsiTabel('wakil', 'Data absensi diwakilkan belum tersedia')),
            };

            // nomor urut mengikuti urutan & filter yang tampil
            Object.values(tabel).forEach((t) => {
                t.on('draw.dt order.dt search.dt', function() {
                    let i = t.page.info().start;
                    t.column(0, { page: 'current', search: 'applied', order: 'applied' }).nodes().each((cell) => { cell.innerHTML = ++i; });
                });
            });

            // toolbar (Show & Export) mengikuti tab yang aktif: kontrol milik tab lain dikembalikan ke tabelnya
            // Setiap tabel mengingat kontrol Show & Export miliknya sendiri, jadi toolbar selalu berisi
            // tepat satu Show & satu Export (tidak dobel / hilang walau tab yang sama diklik ulang).
            const wadah = (id) => $(tabel[id].table().container());
            const kontrol = {};
            Object.keys(tabel).forEach((k) => {
                kontrol[k] = { show: wadah(k).find('.dataTables_length'), exp: wadah(k).find('.dt-buttons') };
            });
            function aktifkan(tab) {
                $('.rk-tab').removeClass('aktif').filter('[data-tab="' + tab + '"]').addClass('aktif');
                $('.rk-panel').attr('hidden', true).filter('[data-panel="' + tab + '"]').removeAttr('hidden');
                Object.entries(kontrol).forEach(([k, c]) => {
                    if (k === tab) return;
                    c.show.hide().prependTo(wadah(k));
                    c.exp.hide().prependTo(wadah(k));
                });
                $('#lengthArea').append(kontrol[tab].show.show());
                $('#exportArea').append(kontrol[tab].exp.show());
                tabel[tab].columns.adjust().draw(false);
                try { history.replaceState(null, '', tab === 'wakil' ? '?tab=wakil' : location.pathname); } catch (e) {}
            }
            $('.rk-tab').on('click', function() { aktifkan(this.dataset.tab); });
            aktifkan(@json($tabAwal));

            $('#filterBulan, #filterJadwal, #filterStatus').on('change', () => Object.values(tabel).forEach((t) => t.draw()));
            $('#customSearch').on('keyup', function() {
                Object.values(tabel).forEach((t) => t.search(this.value).draw());
            });
            $('#btnReset').on('click', function() {
                $('#filterBulan, #filterJadwal, #filterStatus, #customSearch').val('');
                Object.entries(tabel).forEach(([k, t]) => t.search('').order(URUTAN[k]).draw());
            });
        });
    </script>
@endpush
