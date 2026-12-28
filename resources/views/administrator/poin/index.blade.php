@extends('layouts.app')

@php
    use App\Support\Poin;
    $periode = ($bulan ? Poin::BULAN[$bulan] : 'Januari - Desember') . ' ' . $tahun;
    // semua yang sudah memiliki absensi (izin & sakit hanya dihitung jumlahnya, tanpa poin), poin tertinggi dulu
    $peringkat = $rekap->filter(fn ($r) => array_sum($r['total']))->map(fn ($r) => [
        'nama' => $r['nama'] . ($r['wakil'] ? ' (diwakilkan)' : ''),
        'poin' => array_map(Poin::poin(...), $r['perJenis']),
        'izin' => $r['total']['izin'],
        'sakit' => $r['total']['sakit'],
    ])->values();
    // setiap grafik dapat ditampilkan per bulan (tahun terpilih) atau per tahun
    $daftarTahun = array_keys($perTahun);
    $grafik = [
        ['judul' => 'Poin Semua Jamaah', 'isi' => implode(', ', Poin::JENIS), 'satuan' => 'poin',
            'bulan' => Poin::seriJenis($perBulan), 'tahun' => Poin::seriJenis($perTahun, $daftarTahun)],
        ['judul' => 'Absensi Semua Jamaah', 'isi' => implode(', ', Poin::STATUS), 'satuan' => 'kali',
            'bulan' => Poin::seriStatus($perBulan), 'tahun' => Poin::seriStatus($perTahun, $daftarTahun)],
    ];
@endphp

@section('title', 'Data Peningkatan Poin')
@section('subtitle', Poin::aturan())
@section('icon', 'ti-chart-bar')

@push('head-sebelum-tema')
    @include('partials.poin-aset')
@endpush

@section('content')
    <div class="rfo-page poin">
        <form method="GET" class="poin-filter">
            <label>Tahun
                <select name="tahun" class="filter-select" onchange="this.form.submit()">
                    @foreach (Poin::daftarTahun() as $t)
                        <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                    @endforeach
                </select>
            </label>
            <label>Bulan
                <select name="bulan" class="filter-select" onchange="this.form.submit()">
                    <option value="">Semua Bulan</option>
                    @foreach (Poin::BULAN as $b => $label)
                        <option value="{{ $b }}" @selected($b === $bulan)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Pengajian
                <select name="jenis" class="filter-select" onchange="this.form.submit()">
                    <option value="">Semua Pengajian</option>
                    @foreach (Poin::JENIS as $k => $label)
                        <option value="{{ $k }}" @selected($k === $jenis)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </form>

        <div class="poin-dua">
            @foreach ($grafik as $g)
                <div class="card"><div class="card-body">
                    <div class="poin-kepala">
                        <h3 class="text-lg font-bold">{{ $g['judul'] }} <span data-poin-judul>per Bulan</span> ({{ $g['isi'] }})</h3>
                        <div class="poin-mode" role="group" aria-label="Tampilan grafik {{ $g['judul'] }}">
                            <button type="button" data-poin-mode="bulan" aria-pressed="true">Per Bulan</button>
                            <button type="button" data-poin-mode="tahun" aria-pressed="false">Per Tahun</button>
                        </div>
                    </div>
                    <div data-poin-kolom="{{ json_encode($g['bulan']) }}" data-poin-tahunan="{{ json_encode($g['tahun']) }}" data-tahun="{{ json_encode($daftarTahun) }}"
                        data-sorot="{{ $bulan }}" data-satuan="{{ $g['satuan'] }}"></div>
                </div></div>
            @endforeach
            <div class="card"><div class="card-body">
                <h3 class="text-lg font-bold">Poin Absensi Remaja Dan Remaji {{ $periode }}</h3>
                <div data-poin-peringkat="{{ $peringkat->toJson() }}"></div>
            </div></div>
        </div>

        <div class="card"><div class="card-body">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div id="lengthArea"></div>
                <div class="rfo-search"><i class="ti ti-search"></i><input type="text" id="customSearch" placeholder="Cari jamaah..." aria-label="Cari jamaah" /></div>
            </div>
            <div class="table-scroll">
                <table id="poinTable" class="rfo-table display nowrap" style="width:100%" data-hp="scroll">
                    <thead>
                        <tr><th>No</th><th>Aksi</th><th>Kode</th><th>Nama</th><th>Diwakilkan Oleh</th><th>Daerah</th><th>Desa</th><th>Kelompok</th><th>On Time</th><th>Terlambat</th><th>Izin</th><th>Sakit</th><th>Poin</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($rekap as $r)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><div class="aksi"><a href="{{ route('administrator.poin.show', array_filter(['user' => $r['user']->id, 'tahun' => $tahun, 'wakil' => $r['wakil']])) }}" class="btn btn-sm btn-info" title="Lihat grafik {{ $r['nama'] }}"><i class="ti ti-chart-line"></i> <span>Lihat</span></a></div></td>
                                <td>{{ $r['wakil'] ? '-' : $r['user']->kode_pengguna }}</td>
                                <td class="font-semibold">{{ $r['nama'] }}</td>
                                <td>{{ $r['wakil'] ? $r['user']->nama : '-' }}</td>
                                @foreach ($r['perJenis'] as $sel)
                                    <td>{{ Poin::hadir($sel) }}</td>
                                @endforeach
                                @foreach ($r['total'] as $status => $n)
                                    <td><span @class(["poin-{$status}" => $n])>{{ $n }}</span></td>
                                @endforeach
                                <td><b>{{ $r['poin'] }}</b></td>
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
            var table = $('#poinTable').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
                columnDefs: [{ targets: [0, 1], orderable: false, searchable: false }],
                order: [[12, 'desc']],
                language: {
                    lengthMenu: '_MENU_',
                    info: 'Menampilkan _START_-_END_ dari _TOTAL_ jamaah',
                    infoEmpty: 'Tidak ada jamaah',
                    infoFiltered: '(disaring dari _MAX_ total)',
                    emptyTable: 'Belum ada jamaah',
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
