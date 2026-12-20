@extends('layouts.app')

@php
    use App\Support\Poin;
    $periode = ($bulan ? Poin::BULAN[$bulan] . ' ' : '') . $tahun;
    $teratas = $rekap->where('poin', '>', 0)->take(10)->map(fn ($r) => [
        'nama' => $r['nama'] . ($r['wakil'] ? ' (diwakilkan)' : ''),
        'poin' => array_map(fn ($n) => $n * Poin::nilai(), $r['perJenis']),
    ])->values();
@endphp

@section('title', 'Data Peningkatan Poin')
@section('subtitle', 'Setiap kehadiran mendapat ' . Poin::nilai() . ' poin, dihitung ulang dari 0 setiap awal tahun')
@section('icon', 'ti-chart-bar')

@push('head-sebelum-tema')
    @include('partials.poin-aset')
@endpush

@section('aksi')
    <a href="{{ route('administrator.poin.isi', array_filter(['tahun' => $tahun, 'bulan' => $bulan])) }}" class="rfo-btn rfo-btn-green"><i class="ti ti-pencil"></i> Isi Kehadiran</a>
@endsection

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

        <div class="{{ $bulan ? '' : 'poin-dua' }}">
            @unless ($bulan)
                <div class="card"><div class="card-body">
                    <h3 class="text-lg font-bold">Poin semua jamaah per bulan</h3>
                    <div data-poin-kolom="{{ json_encode(Poin::seriBulanan($gabungan)) }}"></div>
                </div></div>
            @endunless
            <div class="card"><div class="card-body">
                <h3 class="text-lg font-bold">10 poin tertinggi, {{ $periode }}</h3>
                <div data-poin-peringkat="{{ $teratas->toJson() }}"></div>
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
                        <tr><th>No</th><th>Aksi</th><th>Kode</th><th>Nama</th><th>Diwakilkan Oleh</th><th>Daerah</th><th>Desa</th><th>Kelompok</th><th>Total Hadir</th><th>Poin</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($rekap as $r)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><div class="aksi"><a href="{{ route('administrator.poin.show', array_filter(['user' => $r['user']->id, 'tahun' => $tahun, 'wakil' => $r['wakil']])) }}" class="btn btn-sm btn-info" title="Lihat grafik {{ $r['nama'] }}"><i class="ti ti-chart-line"></i> <span>Lihat</span></a></div></td>
                                <td>{{ $r['wakil'] ? '-' : $r['user']->kode_pengguna }}</td>
                                <td class="font-semibold">{{ $r['nama'] }}</td>
                                <td>{{ $r['wakil'] ? $r['user']->nama : '-' }}</td>
                                @foreach ($r['perJenis'] as $n)
                                    <td>{{ $n }}</td>
                                @endforeach
                                <td>{{ $r['hadir'] }}</td>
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
                order: [[9, 'desc']],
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
