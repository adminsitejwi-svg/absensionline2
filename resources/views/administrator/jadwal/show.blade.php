@extends('layouts.app')

{{-- Rekap Jadwal — rekap absensi KHUSUS satu jadwal.
     Struktur: kartu judul (seperti dev.jwi.id Shift Handover) + kartu ringkasan jumlah orang
     (Hadir / Terlambat / Izin / Sakit / Diwakilkan / Belum Absen) + tabel yang sama dengan
     halaman Rekap Absensi (tab Absensi Individu & Absensi Diwakilkan, filter, cari, Reset, Export,
     aksi Edit / Hapus / View pop-up). Tanpa tombol Tambah. --}}

@section('title', 'Rekap Jadwal')
@section('tanpa-judul', '1')
@section('error-di-form', '1')

@php
    $sudahLewat = now()->gt($jadwal->waktu('absensi_selesai'));
    $labelBelum = $sudahLewat ? 'Tidak Hadir' : 'Belum Absen';
    $labelStatus = ['hadir' => 'Hadir (On Time)', 'terlambat' => 'Hadir (Terlambat)', 'izin' => 'Izin', 'sakit' => 'Sakit', 'belum' => $labelBelum];
    $ikonStatus = ['hadir' => 'ti-circle-check', 'terlambat' => 'ti-clock-exclamation', 'izin' => 'ti-mail', 'sakit' => 'ti-first-aid-kit', 'belum' => $sudahLewat ? 'ti-circle-x' : 'ti-hourglass'];
    $tanggalJadwal = $jadwal->tanggal->translatedFormat('l, d F Y');

    // jumlah orang per status: absen sendiri + diwakilkan. Akun yang diwakilkan juga ada di absensi, jadi dihitung sekali.
    $jumlah = fn (string $s) => [
        'akun' => $peserta->filter(fn ($p) => $p->absensiJadwal?->status_kehadiran === $s)->count()
            - $wakil->where('status_kehadiran', $s)->whereNotNull('absensi_id')->count(),
        'wakil' => $wakil->where('status_kehadiran', $s)->count(),
    ];
    $kartu = [];
    foreach (['hadir' => 'green', 'terlambat' => 'blue', 'izin' => 'amber', 'sakit' => 'red'] as $s => $warna) {
        $j = $jumlah($s);
        $kartu[] = [
            'label' => $labelStatus[$s], 'ikon' => $ikonStatus[$s], 'warna' => $warna,
            'nilai' => $j['akun'] + $j['wakil'],
            'note' => $j['akun'] . ' akun · ' . $j['wakil'] . ' diwakilkan',
            'tab' => 'akun', 'status' => $s,
        ];
    }
    $kartu[] = [
        'label' => 'Diwakilkan', 'ikon' => 'ti-users-plus', 'warna' => 'blue',
        'nilai' => $wakil->count(), 'note' => 'nama dicatat oleh akun lain',
        'tab' => 'wakil', 'status' => '',
    ];
    $kartu[] = [
        'label' => $labelBelum, 'ikon' => $ikonStatus['belum'], 'warna' => 'amber',
        'nilai' => $rekap['belum'], 'note' => 'dari ' . $rekap['peserta'] . ' peserta jadwal',
        'tab' => 'akun', 'status' => 'belum',
    ];

    $tabAwal = $tab === 'wakil' ? 'wakil' : 'akun';
@endphp

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <style>
        /* ===== KARTU JUDUL (dari Shift Handover) ===== */
        .ho-eyebrow { font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: #078148; }
        .ho-sub { font-size: 12px; color: var(--rf-muted); margin-top: 2px; }
        .ho-pic { font-weight: 700; text-transform: uppercase; color: var(--rf-text); }
        html.dark .ho-eyebrow { color: #09aa5f; }

        /* ===== KARTU RINGKASAN (klik = filter tabel) ===== */
        .rj-stats { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 14px; }
        @media (max-width: 1280px) { .rj-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 640px) { .rj-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .rj-stats .rfo-stat { gap: 12px; padding: 16px; cursor: pointer; transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease; }
        .rj-stats .rfo-stat:hover { transform: translateY(-2px); box-shadow: 0 12px 28px rgba(31, 68, 51, .12); }
        .rj-stats .rfo-stat.is-active { border-color: #089c57; box-shadow: 0 0 0 3px rgba(7, 129, 72, .18), var(--rf-shadow); }
        .rj-stats .rfo-stat-ic { width: 42px; height: 42px; font-size: 20px; border-radius: 12px; }
        .rj-stats .rfo-stat-label { font-size: 13px; }
        .rj-stats .rfo-stat-value { font-size: 24px; }
        .rj-stats .rfo-stat-note { font-size: 11.5px; }
        @media (max-width: 640px) { .rj-stats .rfo-stat-ic { display: none; } }

        /* ===== SAMA DENGAN REKAP ABSENSI ===== */
        .rfo-page .table-scroll { overflow: auto; }
        .rfo-page .table-scroll thead th { position: sticky !important; top: 0; z-index: 2; box-shadow: inset 0 -1px 0 var(--rf-border); }

        .rk-table td.rk-long { white-space: normal !important; min-width: 150px; max-width: 260px; }
        .rk-table.dataTable thead th { padding-left: 10px !important; padding-right: 22px !important; }
        .rk-table.dataTable tbody td { padding-left: 8px !important; padding-right: 8px !important; }
        .rk-sub { font-size: 12px; opacity: .72; }

        .rk-nav { display: flex; gap: 4px; padding: 5px; border: 1px solid var(--rf-border); border-radius: 14px; background: var(--rf-card); box-shadow: var(--rf-shadow); overflow-x: auto; }
        .rk-tab { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 10px; font-size: 14px; font-weight: 700; color: var(--rf-text); white-space: nowrap; cursor: pointer; border: 0; background: transparent; transition: background-color .15s, color .15s; }
        .rk-tab i { font-size: 18px; }
        .rk-tab:hover { background: var(--rf-soft); }
        .rk-tab .rk-jml { font-size: 12px; padding: 1px 8px; border-radius: 999px; background: rgba(127, 127, 127, .18); }
        .rk-tab.aktif { color: #fff; background: linear-gradient(135deg, #10b981, #059669); box-shadow: 0 4px 12px rgba(5, 150, 105, .3); }
        .rk-tab.aktif .rk-jml { background: rgba(255, 255, 255, .22); }
        .rk-panel[hidden] { display: none !important; }

        .rfo-page .badge-hadir { color: #16a34a !important; background: #e6f8ee !important; }
        .rfo-page .badge-izin { color: #854d0e !important; background: #fef08a !important; }
        .rfo-page .badge-sakit { color: #dc2626 !important; background: #fee2e2 !important; }
        .rfo-page .badge-belum { color: #64748b !important; background: #f1f5f9 !important; }
        .rfo-page .badge-alpa { color: #dc2626 !important; background: #feecec !important; }
        html.dark .rfo-page .badge-hadir { color: #86efac !important; background: rgba(34, 197, 94, .16) !important; }
        html.dark .rfo-page .badge-izin { color: #fde047 !important; background: rgba(234, 179, 8, .2) !important; }
        html.dark .rfo-page .badge-sakit { color: #fca5a5 !important; background: rgba(239, 68, 68, .24) !important; }
        html.dark .rfo-page .badge-belum { color: #cbd5e1 !important; background: rgba(148, 163, 184, .16) !important; }
        html.dark .rfo-page .badge-alpa { color: #fca5a5 !important; background: rgba(239, 68, 68, .16) !important; }

        .rk-chip { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; color: #047857; background: #d1fae5; }
        .rk-chip.is-face { color: #0369a1; background: #e0f2fe; }
        .rk-chip.is-kosong { color: var(--rf-muted); background: var(--rf-soft); }
        html.dark .rk-chip { color: #6ee7b7; background: rgba(16, 185, 129, .16); }
        html.dark .rk-chip.is-face { color: #7dd3fc; background: rgba(14, 165, 233, .16); }

        .rk-modal { position: fixed; inset: 0; z-index: 1100; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(0, 0, 0, .5); }
        .rk-modal[hidden] { display: none !important; }
        .rk-modal-box { width: 100%; max-width: 760px; max-height: 90vh; overflow-y: auto; border-radius: 14px; padding: 24px; background: var(--rf-card, #fff); color: var(--rf-text); box-shadow: 0 20px 50px rgba(0, 0, 0, .3); }
        .rk-modal-box.kecil { max-width: 560px; }
        .rk-view-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; font-size: 14px; }
        .rk-view-grid .lebar { grid-column: 1 / -1; }
        .rk-view-grid .lbl { opacity: .65; }
        .rk-view-grid .val { font-weight: 600; white-space: pre-line; word-break: break-word; }
        @media (max-width: 640px) { .rk-view-grid { grid-template-columns: 1fr; } }
    </style>
@endpush

@section('content')
    <div class="rfo-page">

        {{-- KARTU JUDUL --}}
        <div class="rfo-panel mb-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <span class="rfo-title-ic is-green"><i class="ti ti-clipboard-list"></i></span>
                    <div>
                        <div class="ho-eyebrow">Rekap Jadwal</div>
                        <h1 class="rfo-title">{{ $jadwal->nama_pengajian }} · {{ $jadwal->tanggal->translatedFormat('d M Y') }}</h1>
                        <div class="ho-sub">
                            <span class="ho-pic">{{ $jadwal->lokasi }}</span>
                            · {{ $jadwal->labelKategori() }}
                            · Kajian {{ $jadwal->jam('jam_mulai') }}–{{ $jadwal->jam('jam_selesai') }}
                            · Absensi {{ $jadwal->jam('absensi_mulai') }}–{{ $jadwal->jam('absensi_selesai') }} (terlambat &gt; {{ $jadwal->jam('batas_terlambat') }})
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @include('partials.badge', ['status' => $jadwal->status])
                            @if ($jadwal->status === 'aktif')
                                @include('partials.badge', ['status' => $jadwal->statusJendelaAbsensi()])
                            @endif
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('administrator.jadwal.poin', $jadwal) }}" class="rfo-btn rfo-btn-green"><i class="ti ti-trophy"></i> Poin</a>
                    <a href="{{ route('administrator.jadwal.index') }}" class="rfo-btn rfo-btn-gray">
                        <i class="ti ti-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>

        {{-- KARTU RINGKASAN: berapa orang hadir, sakit, diwakilkan, dst. (klik untuk menyaring tabel) --}}
        <div class="rj-stats mb-5">
            @foreach ($kartu as $k)
                <div class="rfo-stat rfo-stat-{{ $k['warna'] }}" role="button" tabindex="0"
                    data-tab="{{ $k['tab'] }}" data-status="{{ $k['status'] }}" title="Tampilkan {{ $k['label'] }}"
                    onclick="pilihKartu(this)" onkeydown="if (event.key === 'Enter') pilihKartu(this)">
                    <span class="rfo-stat-ic"><i class="ti {{ $k['ikon'] }}"></i></span>
                    <div class="flex-1 min-w-0">
                        <div class="rfo-stat-label">{{ $k['label'] }}</div>
                        <div class="rfo-stat-value">{{ $k['nilai'] }}</div>
                        <div class="rfo-stat-note">{{ $k['note'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- NAVBAR: Absensi Individu / Absensi Diwakilkan (sama dengan Rekap Absensi) --}}
        <nav class="rk-nav mb-5" role="tablist">
            <button type="button" class="rk-tab {{ $tabAwal === 'akun' ? 'aktif' : '' }}" data-tab="akun">
                <i class="ti ti-user-check"></i> Absensi Individu <span class="rk-jml">{{ $peserta->count() }}</span>
            </button>
            <button type="button" class="rk-tab {{ $tabAwal === 'wakil' ? 'aktif' : '' }}" data-tab="wakil">
                <i class="ti ti-users-plus"></i> Absensi Diwakilkan <span class="rk-jml">{{ $wakil->count() }}</span>
            </button>
        </nav>

        <div class="card w-full min-w-0">
            <div class="card-body">
                {{-- TOOLBAR (tanpa Tambah) --}}
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-3 flex-wrap">
                        <div id="lengthArea"></div>
                        <select id="filterStatus" class="filter-select" title="Filter Status">
                            <option value="">Semua Status</option>
                            <option value="hadir,terlambat">Hadir</option>
                            @foreach ($labelStatus as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                        <select id="filterMetode" class="filter-select" title="Filter Metode">
                            <option value="">Semua Metode</option>
                            <option value="form">Form</option>
                            @if ($peserta->contains(fn ($p) => $p->absensiJadwal?->metode_absensi === 'face_recognition'))
                                <option value="face_recognition">Face ID</option>
                            @endif
                            <option value="diwakilkan">Diwakilkan</option>
                            <option value="manual">Manual</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <div class="rfo-search">
                            <i class="ti ti-search"></i>
                            <input type="text" id="customSearch" placeholder="Cari kode, nama, keterangan..." />
                        </div>
                        <button type="button" class="rfo-ghost-btn" id="btnReset"><i class="ti ti-refresh"></i> Reset</button>
                        <div id="exportArea"></div>
                    </div>
                </div>

                {{-- ===== TABEL ABSENSI INDIVIDU (semua peserta jadwal ini) ===== --}}
                <div class="rk-panel" data-panel="akun" @if ($tabAwal !== 'akun') hidden @endif>
                    <div class="table-scroll">
                        <table id="tabelAkun" class="rfo-table rk-table display nowrap" style="width:100%" data-hp="scroll">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th class="no-export">Aksi</th>
                                    <th>Kode Username</th>
                                    <th>Nama Username</th>
                                    <th>No. Telepon</th>
                                    <th>Jam Absensi</th>
                                    <th>Status</th>
                                    <th>Metode</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($peserta as $p)
                                    @php
                                        $a = $p->absensiJadwal;
                                        $status = $a?->status_kehadiran ?? 'belum';
                                        $data = [
                                            'id' => $a?->id,
                                            'user_id' => $p->id,
                                            'kode' => $p->kode_pengguna ?? '-',
                                            'nama' => $p->nama,
                                            'no_hp' => $p->no_hp ?? '-',
                                            'jadwal' => $jadwal->nama_pengajian,
                                            'tanggal' => $tanggalJadwal,
                                            'lokasi' => $jadwal->lokasi,
                                            'jam' => $a?->jam_absensi?->format('H:i:s') ?? '-',
                                            'status' => $a?->status_kehadiran,
                                            'status_label' => $a ? $a->labelStatus() : $labelBelum,
                                            'metode' => $a ? $a->labelMetode() : '-',
                                            'keterangan' => $a?->keterangan ?? '',
                                            'keterangan_tampil' => $a?->keteranganTampil() ?? '-',
                                            'url_simpan' => route('administrator.absensi.store', $jadwal),
                                            'url_hapus' => $a ? route('administrator.absensi.destroy', $a) : null,
                                        ];
                                    @endphp
                                    <tr data-status="{{ $status }}" data-metode="{{ $a?->metode_absensi }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <div class="aksi">
                                                <button type="button" class="btn btn-sm btn-primary" title="{{ $a ? 'Edit' : 'Catat Absensi' }}" data-row='@json($data)' onclick="editAkun(JSON.parse(this.dataset.row))"><i class="ti ti-edit"></i> <span>Edit</span></button>
                                                @if ($a)
                                                    <button type="button" class="btn btn-sm btn-danger" title="Hapus" data-row='@json($data)' onclick="hapusData(JSON.parse(this.dataset.row), 'akun')"><i class="ti ti-trash"></i> <span>Hapus</span></button>
                                                @endif
                                                <button type="button" class="btn btn-sm btn-info" title="View" data-row='@json($data)' onclick="lihatAkun(JSON.parse(this.dataset.row))"><i class="ti ti-eye"></i> <span>View</span></button>
                                            </div>
                                        </td>
                                        <td><span class="table-chip">{{ $data['kode'] }}</span></td>
                                        <td class="font-medium">{{ $p->nama }}</td>
                                        <td>{{ $data['no_hp'] }}</td>
                                        <td data-order="{{ $a?->jam_absensi?->format('Y-m-d H:i:s') }}">{{ $data['jam'] }}</td>
                                        <td><span class="badge badge-{{ $a ? $a->statusTampil() : ($sudahLewat ? 'alpa' : 'belum') }}"><i class="ti {{ $ikonStatus[$a ? $a->statusTampil() : 'belum'] ?? 'ti-point' }}"></i> {{ $data['status_label'] }}</span></td>
                                        <td><span class="rk-chip {{ $a?->metode_absensi === 'face_recognition' ? 'is-face' : '' }} {{ $a ? '' : 'is-kosong' }}">{{ $data['metode'] }}</span></td>
                                        <td class="rk-long">{{ $a?->keteranganTampil() ?? '-' }}</td>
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
                                    <th>Nama Lengkap</th>
                                    <th>Jam Absen</th>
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
                                            'jadwal' => $jadwal->nama_pengajian,
                                            'tanggal' => $tanggalJadwal,
                                            'lokasi' => $jadwal->lokasi,
                                            'nama_lengkap' => $w->nama_lengkap,
                                            'dari_akun' => (bool) $w->absensi_id,
                                            'jam' => $w->jam_absensi?->format('H:i:s') ?? '-',
                                            'status' => $w->status_kehadiran,
                                            'status_label' => $w->labelStatus(),
                                            'keterangan' => $w->keterangan ?? '',
                                            'keterangan_tampil' => $w->keteranganTampil(),
                                            'oleh' => $w->wakil?->nama ?? '-',
                                            'oleh_kode' => $w->wakil?->kode_pengguna ?? '-',
                                            'url_simpan' => route('administrator.absensi.wakil.update', $w),
                                            'url_hapus' => route('administrator.absensi.wakil.destroy', $w),
                                        ];
                                    @endphp
                                    <tr data-status="{{ $w->status_kehadiran }}" data-metode="">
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
                                        <td class="font-medium">{{ $w->nama_lengkap }}</td>
                                        <td>{{ $data['jam'] }}</td>
                                        <td><span class="badge badge-{{ $w->statusTampil() }}"><i class="ti {{ $ikonStatus[$w->statusTampil()] ?? 'ti-point' }}"></i> {{ $data['status_label'] }}</span></td>
                                        <td class="rk-long">{{ $w->keteranganTampil() }}</td>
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
                <h3 class="text-xl font-bold" id="akunJudul">Edit Absensi</h3>
                <button type="button" onclick="tutupModal('modalAkun')" aria-label="Tutup"><i class="ti ti-x text-2xl"></i></button>
            </div>
            <form method="POST" id="formAkun" action="{{ route('administrator.absensi.store', $jadwal) }}">
                @csrf
                <input type="hidden" name="user_id">
                <div class="rf-group"><label class="rf-label">Kode &amp; Nama Username</label><input class="rf-input" id="akunNama" disabled></div>
                <div class="rf-group"><label class="rf-label">Jadwal Pengajian</label><input class="rf-input" id="akunJadwal" disabled></div>
                <div class="rf-group">
                    <label class="rf-label">Status <span class="req">*</span></label>
                    <select name="status_kehadiran" class="rf-input" required>
                        @foreach (['hadir', 'terlambat', 'izin', 'sakit'] as $k)
                            <option value="{{ $k }}">{{ $labelStatus[$k] }}</option>
                        @endforeach
                    </select>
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
                {{-- kembali ke halaman ini (tab Absensi Diwakilkan) setelah disimpan --}}
                <input type="hidden" name="_dari" value="jadwal">
                <div class="rf-group"><label class="rf-label">Kode Wakil</label><input class="rf-input" id="wakilKode" disabled></div>
                <div class="rf-group"><label class="rf-label">Jadwal Pengajian</label><input class="rf-input" id="wakilJadwal" disabled></div>
                <div class="rf-group"><label class="rf-label">Nama Lengkap <span class="req">*</span></label><input name="nama_lengkap" class="rf-input" required minlength="3" maxlength="150" autocomplete="off"></div>
                <div class="rf-group">
                    <label class="rf-label">Status Kehadiran <span class="req">*</span></label>
                    <select name="status_kehadiran" class="rf-input" required>
                        @foreach (['hadir', 'terlambat', 'izin', 'sakit'] as $k)
                            <option value="{{ $k }}">{{ $labelStatus[$k] }}</option>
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
        <input type="hidden" name="_dari" value="jadwal">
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
                ['Keterangan', d.keterangan_tampil, true],
            ]);
        }

        function lihatWakil(d) {
            tampilView('View Absensi Diwakilkan', [
                ['Kode Wakil', d.kode_wakil], ['Tanggal & Jam Diwakilkan', d.dicatat], ['Diwakilkan Oleh', d.oleh + ' (' + d.oleh_kode + ')'],
                ['Jadwal Pengajian', d.jadwal], ['Tanggal', d.tanggal], ['Lokasi', d.lokasi],
                ['Nama Lengkap', d.nama_lengkap], ['Status Kehadiran', d.status_label], ['Jam Absen', d.jam],
                ['Keterangan', d.keterangan_tampil, true],
            ]);
        }

        // ====== EDIT ======
        // Peserta yang belum absen juga bisa dicatat lewat Edit (status awal Izin, seperti catat manual sebelumnya)
        function editAkun(d) {
            const f = document.getElementById('formAkun');
            f.action = d.url_simpan;
            f.elements.user_id.value = d.user_id;
            f.elements.status_kehadiran.value = d.status || 'izin';
            f.elements.keterangan.value = d.keterangan || '';
            document.getElementById('akunJudul').textContent = d.id ? 'Edit Absensi' : 'Catat Absensi';
            document.getElementById('akunNama').value = d.kode + ' — ' + d.nama;
            document.getElementById('akunJadwal').value = d.jadwal + ' (' + d.tanggal + ')';
            bukaModal('modalAkun');
        }

        function editWakil(d) {
            const f = document.getElementById('formWakil');
            f.action = d.url_simpan;
            f.elements.nama_lengkap.value = d.nama_lengkap;
            f.elements.nama_lengkap.readOnly = d.dari_akun; // nama mengikuti akun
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

        // Gagal validasi di server: tampilkan pesannya
        @if ($errors->any())
            document.addEventListener('DOMContentLoaded', () => Swal.fire({
                icon: 'error',
                title: 'Gagal Menyimpan',
                html: @json($errors->all()).map(escapeHtml).join('<br>'),
                confirmButtonColor: '#059669'
            }));
        @endif

        let pilihKartu = () => {};

        $(document).ready(function() {
            const judulFile = (jenis) => () => (jenis === 'wakil' ? 'Rekap Absensi Diwakilkan' : 'Rekap Absensi') + ' - ' +
                @json($jadwal->nama_pengajian . ' ' . $jadwal->tanggal->format('d-m-Y'));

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

            // filter Status / Metode (dari atribut baris)
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                if (!['tabelAkun', 'tabelWakil'].includes(settings.nTable.id)) return true;
                const tr = settings.aoData[dataIndex].nTr.dataset;
                const status = $('#filterStatus').val(), metode = $('#filterMetode').val();
                return (!status || status.split(',').includes(tr.status)) && (!metode || tr.metode === metode);
            });

            const URUTAN = { akun: [[3, 'asc']], wakil: [[3, 'desc']] };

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
                akun: $('#tabelAkun').DataTable(opsiTabel('akun', 'Belum ada peserta pada jadwal ini. Tambahkan lewat Edit Jadwal.')),
                wakil: $('#tabelWakil').DataTable(opsiTabel('wakil', 'Belum ada absen yang diwakilkan pada jadwal ini')),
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
                // Metode & status "Belum Absen" hanya berlaku untuk Absensi Individu
                $('#filterMetode').toggle(tab === 'akun');
                $('#filterStatus option[value="belum"]').prop('hidden', tab !== 'akun');
                if (tab !== 'akun' && $('#filterStatus').val() === 'belum') $('#filterStatus').val('');
                tabel[tab].columns.adjust().draw(false);
                try { history.replaceState(null, '', tab === 'wakil' ? '?tab=wakil' : location.pathname); } catch (e) {}
            }
            $('.rk-tab').on('click', function() { aktifkan(this.dataset.tab); tandaiKartu(); });
            aktifkan(@json($tabAwal));

            // kartu ringkasan aktif = sesuai tab & filter status
            function tandaiKartu() {
                const tab = $('.rk-tab.aktif').data('tab'), status = $('#filterStatus').val();
                $('.rj-stats .rfo-stat').each(function() {
                    const aktif = this.dataset.tab === tab && (this.dataset.status === status) && (status !== '' || tab === 'wakil');
                    $(this).toggleClass('is-active', aktif);
                });
            }

            // klik kartu: buka tab-nya & saring status (klik lagi = lepas saringan)
            pilihKartu = function(el) {
                const sudah = el.classList.contains('is-active');
                aktifkan(el.dataset.tab);
                $('#filterStatus').val(sudah ? '' : el.dataset.status);
                Object.values(tabel).forEach((t) => t.draw());
                tandaiKartu();
                if (sudah) $('.rj-stats .rfo-stat').removeClass('is-active');
            };

            $('#filterStatus, #filterMetode').on('change', () => { Object.values(tabel).forEach((t) => t.draw()); tandaiKartu(); });
            $('#customSearch').on('keyup', function() {
                Object.values(tabel).forEach((t) => t.search(this.value).draw());
            });
            $('#btnReset').on('click', function() {
                $('#filterStatus, #filterMetode, #customSearch').val('');
                Object.entries(tabel).forEach(([k, t]) => t.search('').order(URUTAN[k]).draw());
                tandaiKartu();
            });
            tandaiKartu();
        });
    </script>
@endpush
