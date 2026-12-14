@extends('layouts.app')

{{-- Tampilan & fitur mengikuti halaman Pengguna dev.jwi.id (portal-toko3 app/Views/settings/index.php) --}}

@section('title', 'Data Jamaah')
@section('subtitle', 'Akun jamaah, status akun, dan data Face ID')
@section('icon', 'ti-users')

{{-- tambah & hapus akun khusus role Administrator (lihat Hak Akses) --}}
@php $bolehKelola = \App\Support\HakAkses::boleh(auth()->user(), 'administrator.users.store'); @endphp

@if ($bolehKelola)
@section('aksi')
    <a href="{{ route('administrator.users.create') }}" class="rfo-btn rfo-btn-blue">
        <i class="ti ti-plus"></i> Tambah Akun
    </a>
@endsection
@endif

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    <style>
        /* kolom lebih rapat agar semua kolom (termasuk Aksi) muat tanpa digeser */
        #userTable.dataTable thead th { padding-left: 10px !important; padding-right: 22px !important; }
        #userTable.dataTable tbody td { padding-left: 8px !important; padding-right: 8px !important; }
        #userTable.dataTable thead th { padding-left: 8px !important; }
        .rfo-page .badge-aktif { color: #16a34a !important; background: #e6f8ee !important; }
        .rfo-page .badge-non { color: #ef4444 !important; background: #feecec !important; }
        .rfo-page .badge-belum { color: #d97706 !important; background: #fff4e0 !important; }
        html.dark .rfo-page .badge-aktif { color: #86efac !important; background: rgba(34, 197, 94, .16) !important; }
        html.dark .rfo-page .badge-non { color: #fca5a5 !important; background: rgba(239, 68, 68, .16) !important; }
        html.dark .rfo-page .badge-belum { color: #fcd34d !important; background: rgba(245, 158, 11, .16) !important; }
    </style>
@endpush

@section('content')
    <div class="rfo-page">
        <div class="card">
            <div class="card-body">
                <!-- TOOLBAR: dropdown Show (kiri) + Search & Reset (kanan) -->
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div id="lengthArea"></div>
                    <div class="flex items-center gap-3 flex-wrap">
                        <div class="rfo-search">
                            <i class="ti ti-search"></i>
                            <input type="text" id="customSearch" placeholder="Cari data..." />
                        </div>
                        <button type="button" class="rfo-ghost-btn rfo-reset"><i class="ti ti-refresh"></i> Reset</button>
                    </div>
                </div>

                <!-- TABLE (bisa digeser kiri-kanan saat layar sempit) -->
                <div class="table-scroll">
                    <table id="userTable" class="rfo-table display nowrap" style="width:100%" data-hp="scroll">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>No. Telepon</th>
                                <th>Role</th>
                                <th>Face ID</th>
                                <th>Absensi</th>
                                <th>Status Akun</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $u)
                                @php $diriSendiri = $u->is(auth()->user()); @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td data-order="{{ (int) substr(strrchr((string) $u->kode_pengguna, '-'), 1) }}"><span class="table-chip">{{ $u->kode_pengguna ?? '-' }}</span></td>
                                    <td class="font-medium">{{ $u->nama }}</td>
                                    <td>{{ $u->no_hp ?? '-' }}</td>
                                    <td>{{ $u->roleAkses?->nama ?? ($u->isAdministrator() ? 'Administrator' : 'Jamaah') }}</td>
                                    <td>
                                        @if ($u->faceTemplate?->status)
                                            <span class="badge badge-aktif"><i class="ti ti-face-id"></i> Terdaftar</span>
                                        @else
                                            <span class="badge badge-belum"><i class="ti ti-face-id-error"></i> Belum</span>
                                        @endif
                                    </td>
                                    <td>{{ $u->absensi_count }}</td>
                                    <td>
                                        @if ($u->status)
                                            <span class="badge badge-aktif">Aktif</span>
                                        @else
                                            <span class="badge badge-non">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td data-order="{{ $u->created_at?->timestamp }}">{{ $u->created_at?->format('d-m-Y') ?? '-' }}</td>
                                    <td>
                                        <div class="aksi">
                                            @if ($u->faceTemplate)
                                                <button type="button" class="btn btn-sm btn-info" title="Reset Wajah"
                                                    onclick="konfirmasiAksi(this, 'Reset Face ID?', @js('Data wajah ' . $u->nama . ' dihapus. User harus mendaftarkan wajah ulang.'), 'Ya, Reset!')"
                                                    data-url="{{ route('administrator.users.reset-face', $u) }}" data-method="DELETE">
                                                    <i class="ti ti-face-id-error"></i> <span>Reset Wajah</span>
                                                </button>
                                            @endif
                                            @unless ($diriSendiri)
                                                <button type="button" class="btn btn-sm {{ $u->status ? 'btn-warning' : 'btn-success' }}" title="{{ $u->status ? 'Nonaktifkan' : 'Aktifkan' }}"
                                                    onclick="konfirmasiAksi(this, @js(($u->status ? 'Nonaktifkan' : 'Aktifkan') . ' Akun?'), @js('Akun ' . $u->nama . ($u->status ? ' tidak bisa login setelah dinonaktifkan.' : ' bisa login kembali.')), @js($u->status ? 'Ya, Nonaktifkan!' : 'Ya, Aktifkan!'))"
                                                    data-url="{{ route('administrator.users.status', $u) }}" data-method="PATCH">
                                                    <i class="ti {{ $u->status ? 'ti-user-off' : 'ti-user-check' }}"></i> <span>{{ $u->status ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                                </button>
                                                @if ($bolehKelola)
                                                <button type="button" class="btn btn-sm btn-danger" title="Hapus"
                                                    onclick="konfirmasiAksi(this, 'Hapus Pengguna?', @js('Akun ' . $u->nama . ' beserta ' . $u->absensi_count . ' data absensi & data wajahnya akan dihapus dan tidak dapat dikembalikan.'), 'Ya, Hapus!')"
                                                    data-url="{{ route('administrator.users.destroy', $u) }}" data-method="DELETE">
                                                    <i class="ti ti-trash"></i> <span>Hapus</span>
                                                </button>
                                                @endif
                                            @endunless
                                            @if ($diriSendiri && ! $u->faceTemplate)
                                                -
                                            @endif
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

    {{-- form tersembunyi untuk aksi (Reset Wajah / Status / Hapus) setelah dikonfirmasi --}}
    <form id="formAksi" method="POST" class="hidden">
        @csrf
        <input type="hidden" name="_method" value="POST">
    </form>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            const table = $('#userTable').DataTable({
                pageLength: 10,
                lengthMenu: [
                    [10, 15, 25, 50, -1],
                    [10, 15, 25, 50, "Semua"]
                ],
                order: [
                    [1, 'asc'] // urut kode pengguna (001, 002, ...)
                ],
                columnDefs: [{
                    targets: [0, 9], // kolom No & Aksi
                    orderable: false, // tidak bisa di-sort
                    searchable: false // tidak ikut pencarian
                }],
                dom: "lfrtip",
                language: {
                    lengthMenu: "_MENU_",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 - 0 dari 0 data",
                    infoFiltered: "(disaring dari _MAX_ data)",
                    emptyTable: "Data pengguna belum tersedia",
                    zeroRecords: "Tidak ada data yang cocok dengan pencarian",
                    paginate: {
                        previous: "Sebelumnya",
                        next: "Selanjutnya"
                    }
                }
            });

            table.on('draw.dt order.dt search.dt', function() {
                let i = table.page.info().start;
                table.column(0, {
                    page: 'current',
                    search: 'applied',
                    order: 'applied'
                }).nodes().each(function(cell) {
                    cell.innerHTML = ++i;
                });
            });
            table.draw();

            // pindahkan dropdown Show ke toolbar custom
            $('#lengthArea').append($('.dataTables_length'));

            // custom search
            $('#customSearch').on('keyup', function() {
                table.search(this.value).draw();
            });
            $('#customSearch').on('keypress', function(e) {
                if (e.which === 13) table.search(this.value).draw();
            });
        });

        // konfirmasi SweetAlert (seperti dev.jwi.id) lalu kirim form aksi
        function konfirmasiAksi(tombol, judul, teks, label) {
            Swal.fire({
                title: judul,
                text: teks,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: tombol.classList.contains('btn-danger') ? '#dc2626' : '#059669',
                cancelButtonColor: '#6b7280',
                confirmButtonText: label,
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (!result.isConfirmed) return;
                const form = document.getElementById('formAksi');
                form.action = tombol.dataset.url;
                form.querySelector('[name="_method"]').value = tombol.dataset.method;
                form.submit();
            });
        }
    </script>
@endpush
