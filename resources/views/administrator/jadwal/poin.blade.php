@extends('layouts.app')

{{-- Poin Jadwal: poin kehadiran KHUSUS satu jadwal (grafik + tabel seperti Data Peningkatan Poin), mengikuti kategori, peserta, dan absensi jadwal tersebut. --}}

@php
    use App\Support\HakAkses;
    use App\Support\Poin;
    $bolehGrafik = HakAkses::boleh(auth()->user(), 'administrator.poin.show');
    // yang sudah memiliki absensi pada jadwal ini (izin & sakit tanpa poin)
    $peringkat = $baris->filter(fn ($b) => $b['status'])->map(fn ($b) => [
        'nama' => $b['nama'],
        'poin' => [$jadwal->kategori => $b['poin']],
        'izin' => (int) ($b['status'] === 'izin'),
        'sakit' => (int) ($b['status'] === 'sakit'),
    ])->values();
@endphp

@section('title', 'Poin ' . $jadwal->nama_pengajian)
@section('subtitle', $jadwal->labelKategori() . ' · ' . $jadwal->tanggal->translatedFormat('l, d F Y') . ' · ' . $jadwal->jam('jam_mulai') . '-' . $jadwal->jam('jam_selesai') . ' · ' . $jadwal->lokasi)
@section('icon', 'ti-trophy')

@section('aksi')
    <a href="{{ route('administrator.jadwal.show', $jadwal) }}" class="rfo-ghost-btn"><i class="ti ti-report-analytics"></i> Rekap</a>
    <a href="{{ route('administrator.jadwal.index') }}" class="rfo-ghost-btn"><i class="ti ti-arrow-left"></i> Kembali</a>
@endsection

@push('head-sebelum-tema')
    @include('partials.poin-aset')
@endpush

@section('content')
    <div class="rfo-page poin">
        <div class="card"><div class="card-body">
            <h3 class="text-lg font-bold">Poin Absensi Remaja Dan Remaji {{ $jadwal->tanggal->translatedFormat('d F Y') }}</h3>
            <div data-poin-peringkat="{{ $peringkat->toJson() }}"></div>
        </div></div>

        <div class="card"><div class="card-body">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div id="lengthArea"></div>
                <div class="rfo-search"><i class="ti ti-search"></i><input type="text" id="customSearch" placeholder="Cari jamaah..." aria-label="Cari jamaah" /></div>
            </div>
            <div class="table-scroll">
                <table id="poinJadwalTable" class="rfo-table display nowrap" style="width:100%" data-hp="scroll">
                    <thead>
                        <tr><th>No</th><th>Aksi</th><th>Kode</th><th>Nama</th><th>Diwakilkan Oleh</th><th>Jam Absensi</th><th>On Time</th><th>Terlambat</th><th>Izin</th><th>Sakit</th><th>Poin</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($baris as $b)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    @if ($b['user_id'] && $bolehGrafik)
                                        <div class="aksi"><a href="{{ route('administrator.poin.show', ['user' => $b['user_id'], 'tahun' => $jadwal->tanggal->year]) }}" class="btn btn-sm btn-info" title="Lihat grafik {{ $b['nama'] }}"><i class="ti ti-chart-line"></i> <span>Lihat</span></a></div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $b['kode'] }}</td>
                                <td class="font-semibold">{{ $b['nama'] }}</td>
                                <td>{{ $b['wakil'] ?? '-' }}</td>
                                <td>{{ $b['absensi']?->jam_absensi?->format('H:i') ?? '-' }}</td>
                                @foreach (array_keys(Poin::STATUS) as $status)
                                    <td><span @class(["poin-{$status}" => $b['status'] === $status])>{{ (int) ($b['status'] === $status) }}</span></td>
                                @endforeach
                                <td><b>{{ $b['poin'] }}</b></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            var table = $('#poinJadwalTable').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
                columnDefs: [{ targets: [0, 1], orderable: false, searchable: false }],
                order: [], // urutan dari server: poin tertinggi dulu
                language: {
                    lengthMenu: '_MENU_',
                    info: 'Menampilkan _START_-_END_ dari _TOTAL_ jamaah',
                    infoEmpty: 'Tidak ada jamaah',
                    infoFiltered: '(disaring dari _MAX_ total)',
                    emptyTable: 'Belum ada peserta pada jadwal ini',
                    zeroRecords: 'Tidak ada jamaah yang cocok dengan pencarian',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
                }
            });
            // penomoran ulang kolom No mengikuti urutan & halaman
            table.on('draw.dt', function() {
                var i = table.page.info().start;
                table.column(0, { page: 'current', search: 'applied', order: 'applied' }).nodes().each(function(sel) { sel.textContent = ++i; });
            });
            table.draw();
            $('#lengthArea').append($('.dataTables_length'));
            $('#customSearch').on('input', function() { table.search(this.value).draw(); });
        });
    </script>
@endpush
