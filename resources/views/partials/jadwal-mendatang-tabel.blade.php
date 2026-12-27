{{-- Tabel Jadwal Pengajian Mendatang (dashboard admin & jamaah), kartu terpisah di bawah kartu Waktu Sholat.
     Gaya tabel sama dengan halaman Jadwal Pengajian (rfo-table + DataTables).
     Halaman pemakai wajib memuat aset: @push('head-sebelum-tema') @include('partials.rfo-assets') @endpush
     Parameter: $jadwalMendatang, $semuaUrl (Lihat Semua), $peran ('administrator' | 'user'). --}}
<div class="rfo-page mt-6">
    <div class="card">
        <div class="card-body">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <h3 class="text-lg font-bold">Jadwal Pengajian Mendatang</h3>
                <a href="{{ $semuaUrl }}" class="rfo-ghost-btn"><i class="ti ti-list"></i> Lihat Semua</a>
            </div>

            <div class="table-scroll">
                <table id="jadwalMendatangTable" class="rfo-table display nowrap" style="width:100%" data-hp="scroll">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Aksi</th>
                            <th>Pengajian</th>
                            <th>Tanggal</th>
                            <th>Waktu Kajian</th>
                            <th>Waktu Absensi</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jadwalMendatang as $j)
                            @php $jendela = $j->status === 'aktif' && $j->tanggal->isToday() ? $j->statusJendelaAbsensi() : null; @endphp
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <div class="aksi">
                                        @if ($peran === 'administrator')
                                            <a href="{{ route('administrator.jadwal.show', $j) }}" class="btn btn-sm btn-warning" title="Rekap"><i class="ti ti-report-analytics"></i> <span>Rekap</span></a>
                                        @elseif ($jendela === 'dibuka')
                                            <a href="{{ route('user.absensi.form', $j) }}" class="btn btn-sm btn-primary" title="Absen"><i class="ti ti-clipboard-check"></i> <span>Absen</span></a>
                                        @else
                                            <a href="{{ route('user.absensi.index') }}" class="btn btn-sm btn-info" title="Lihat"><i class="ti ti-eye"></i> <span>Lihat</span></a>
                                        @endif
                                    </div>
                                </td>
                                <td class="wrap">
                                    <span class="font-semibold">{{ $j->nama_pengajian }}</span>
                                    <div class="jd-sub">{{ $j->labelKategori() }} · {{ $j->lokasi }}</div>
                                </td>
                                <td data-order="{{ $j->tanggal->format('Y-m-d') }} {{ $j->jam('jam_mulai') }}">
                                    {{ $j->tanggal->translatedFormat('l, d M Y') }}
                                    @if ($j->tanggal->isToday() || $j->tanggal->isTomorrow())
                                        <div class="jd-sub">{{ $j->tanggal->isToday() ? 'Hari ini' : 'Besok' }}</div>
                                    @endif
                                </td>
                                <td>{{ $j->jam('jam_mulai') }} - {{ $j->jam('jam_selesai') }}</td>
                                <td>
                                    {{ $j->jam('absensi_mulai') }} - {{ $j->jam('absensi_selesai') }}
                                    <div class="jd-sub">Terlambat &gt; {{ $j->jam('batas_terlambat') }}</div>
                                </td>
                                <td>@include('partials.badge', ['status' => $jendela ?? $j->status])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('head-sebelum-tema')
    <style>
        #jadwalMendatangTable td.wrap { white-space: normal !important; min-width: 180px; max-width: 300px; }
        #jadwalMendatangTable.dataTable thead th { padding-left: 10px !important; padding-right: 22px !important; }
        #jadwalMendatangTable.dataTable tbody td { padding-left: 8px !important; padding-right: 8px !important; }
        .jd-sub { font-size: 12px; opacity: .72; }
    </style>
@endpush

@push('scripts')
    <script>
        $(function() {
            $('#jadwalMendatangTable').DataTable({
                paging: false,
                info: false,
                searching: false,
                order: [[3, 'asc']],
                columnDefs: [{ targets: [0, 1], orderable: false }],
                language: { emptyTable: 'Belum ada jadwal pengajian mendatang' },
            });
        });
    </script>
@endpush
