@extends('layouts.app')

@php use App\Support\Poin; @endphp

@section('title', 'Isi Kehadiran')
@section('subtitle', 'Kehadiran Pengajian Daerah dan Desa bulan ' . Poin::BULAN[$bulan] . ' ' . $tahun)
@section('icon', 'ti-pencil')

@push('head-sebelum-tema')
    @include('partials.poin-aset')
@endpush

@section('aksi')
    <a href="{{ route('administrator.poin.index', ['tahun' => $tahun]) }}" class="rfo-ghost-btn"><i class="ti ti-arrow-left"></i> Kembali</a>
@endsection

@section('content')
    <div class="rfo-page poin">
        <div class="poin-atas">
            <form method="GET" class="poin-filter" id="pilihPeriode">
                <label>Tahun
                    <select name="tahun" class="filter-select">
                        @foreach (Poin::daftarTahun() as $t)
                            <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Bulan
                    <select name="bulan" class="filter-select">
                        @foreach (Poin::BULAN as $b => $label)
                            <option value="{{ $b }}" @selected($b === $bulan)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
            <div class="rfo-search poin-cari"><i class="ti ti-search"></i><input type="search" id="cariNama" autocomplete="off" placeholder="Cari nama..." aria-label="Cari nama jamaah atau orang yang diwakilkan" /></div>
        </div>

        <div class="card"><div class="card-body">
            <p class="mb-4">Isi jumlah kehadiran setiap jamaah. Satu kehadiran bernilai {{ Poin::nilai() }} poin. Pengajian Kelompok dihitung otomatis dari absensi. Untuk orang yang diwakilkan, pilih namanya di kolom Diwakilkan. Poinnya terpisah dan tidak menambah poin akun yang mewakili.</p>
            <form method="POST" action="{{ route('administrator.poin.simpan') }}" id="formKehadiran" data-nilai="{{ Poin::nilai() }}">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <div class="poin-gulir">
                    <table class="rfo-table dataTable poin-tabel" data-hp="scroll">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Diwakilkan</th>
                                @foreach (Poin::DIISI as $jenis)
                                    <th>{{ Poin::JENIS[$jenis] }} <button type="button" class="poin-semua" data-semua="{{ $jenis }}" title="Tambah 1 kehadiran {{ Poin::JENIS[$jenis] }} untuk semua akun yang tampil">+1 semua</button></th>
                                @endforeach
                                <th class="angka">Kelompok</th>
                                <th class="angka">Poin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($jamaah as $j)
                                @php
                                    // baris pertama = akun, berikutnya = orang yang diwakilkan akun ini (ditampilkan lewat dropdown)
                                    $diwakilkan = $wakil[$j->id] ?? collect();
                                    $baris = collect([['nama' => $j->nama, 'isi' => $kehadiran[$j->id][$bulan] ?? [], 'input' => "jumlah[{$j->id}]", 'old' => "jumlah.{$j->id}"]])
                                        ->concat($diwakilkan->map(fn ($w) => ['nama' => $w['nama'], 'isi' => $w['perBulan'][$bulan] ?? [], 'input' => "wakil[{$w['nomor']}]", 'old' => "wakil.{$w['nomor']}"]));
                                @endphp
                                @foreach ($baris as $urut => $b)
                                    <tr data-kelompok="{{ $b['isi']['kelompok'] ?? 0 }}" data-akun="{{ $j->id }}" data-urut="{{ $urut }}" data-nama="{{ Poin::kunci($b['nama']) }}" @if ($urut) hidden @endif>
                                        <td class="font-semibold">
                                            {{ $b['nama'] }}
                                            @if ($urut)
                                                <small class="poin-oleh">Diwakilkan oleh {{ $j->nama }}</small>
                                                <input type="hidden" name="{{ $b['input'] }}[akun]" value="{{ $j->id }}">
                                                <input type="hidden" name="{{ $b['input'] }}[nama]" value="{{ $b['nama'] }}">
                                            @endif
                                        </td>
                                        <td>
                                            @if ($diwakilkan->isEmpty())
                                                -
                                            @else
                                                <select class="poin-isian poin-wakil" aria-label="Akun {{ $j->nama }} atau orang yang diwakilkan">
                                                    @foreach ($baris as $n => $pilihan)
                                                        <option value="{{ $n }}" @selected($n === $urut)>{{ $n ? $pilihan['nama'] : 'Akun sendiri' }}</option>
                                                    @endforeach
                                                </select>
                                            @endif
                                        </td>
                                        @foreach (Poin::DIISI as $jenis)
                                            <td><input type="number" inputmode="numeric" min="0" max="31" step="1" class="poin-isian" data-jenis="{{ $jenis }}"
                                                name="{{ $b['input'] }}[{{ $jenis }}]" value="{{ old($b['old'] . '.' . $jenis, $b['isi'][$jenis] ?? 0) }}"
                                                aria-label="Kehadiran {{ Poin::JENIS[$jenis] }} {{ $b['nama'] }}"></td>
                                        @endforeach
                                        <td class="angka">{{ $b['isi']['kelompok'] ?? 0 }}</td>
                                        <td class="angka"><b data-poin></b></td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="poin-kosong" id="cariKosong" role="status" hidden>Tidak ada nama yang cocok dengan pencarian</p>
                <div class="poin-simpan"><button type="submit" class="rfo-btn rfo-btn-green"><i class="ti ti-device-floppy"></i> Simpan</button></div>
            </form>
        </div></div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            var form = document.getElementById('formKehadiran'), pilih = document.getElementById('pilihPeriode');
            var nilai = Number(form.dataset.nilai), berubah = false;

            function hitung() {
                form.querySelectorAll('tbody tr').forEach(function(tr) {
                    var hadir = Number(tr.dataset.kelompok);
                    tr.querySelectorAll('[data-jenis]').forEach(function(i) { hadir += Number(i.value) || 0; });
                    tr.querySelector('[data-poin]').textContent = hadir * nilai;
                });
            }
            form.addEventListener('input', function(e) {
                if (!e.target.dataset.jenis) return; // dropdown Diwakilkan hanya mengganti baris yang tampil
                berubah = true;
                hitung();
            });

            // kolom Diwakilkan: tampilkan baris akun atau orang yang diwakilkan, semua isian tetap ikut tersimpan
            function tampilkan(akun, urut) {
                form.querySelectorAll('tr[data-akun="' + akun + '"]').forEach(function(tr) {
                    tr.hidden = tr.dataset.urut !== urut;
                    var pilihan = tr.querySelector('.poin-wakil');
                    if (pilihan) pilihan.value = tr.dataset.urut;
                });
            }
            form.addEventListener('change', function(e) {
                if (!e.target.matches('.poin-wakil')) return;
                var akun = e.target.closest('tr').dataset.akun, urut = e.target.value;
                tampilkan(akun, urut);
                delete dialihkan[akun]; // dipilih sendiri: tidak dikembalikan oleh pencarian
                form.querySelector('tr[data-akun="' + akun + '"][data-urut="' + urut + '"] .poin-wakil').focus();
            });
            // pencarian langsung saat mengetik: cocok dengan awal setiap kata pada nama ("a" = Afnan, Siti Aminah)
            var cari = document.getElementById('cariNama'), dialihkan = {};
            function saring() {
                var kata = cari.value.trim().toLowerCase().replace(/\s+/g, ' '), ada = false, grup = {};
                // baris yang tadi dialihkan oleh pencarian dikembalikan ke akunnya
                Object.keys(dialihkan).forEach(function(akun) { tampilkan(akun, '0'); });
                dialihkan = {};
                form.querySelectorAll('tr[data-akun]').forEach(function(tr) {
                    (grup[tr.dataset.akun] = grup[tr.dataset.akun] || []).push(tr);
                });
                Object.keys(grup).forEach(function(akun) {
                    var cocok = grup[akun].filter(function(tr) { return (' ' + tr.dataset.nama).indexOf(' ' + kata) !== -1; });
                    grup[akun].forEach(function(tr) { tr.classList.toggle('poin-tersaring', !cocok.length); });
                    if (!cocok.length) return;
                    ada = true;
                    // yang cocok orang yang diwakilkan: langsung tampilkan barisnya
                    if (kata && cocok.every(function(tr) { return tr.hidden; })) {
                        tampilkan(akun, cocok[0].dataset.urut);
                        dialihkan[akun] = true;
                    }
                });
                document.getElementById('cariKosong').hidden = ada;
            }
            cari.addEventListener('input', saring);
            // isian tidak sah di baris yang sedang tersembunyi dimunculkan agar bisa diperbaiki
            form.addEventListener('invalid', function(e) {
                var tr = e.target.closest('tr');
                if (!tr) return;
                if (tr.classList.contains('poin-tersaring')) { cari.value = ''; saring(); }
                if (tr.hidden) tampilkan(tr.dataset.akun, tr.dataset.urut);
            }, true);
            form.querySelectorAll('[data-semua]').forEach(function(b) {
                b.addEventListener('click', function() {
                    form.querySelectorAll('[data-urut="0"]:not(.poin-tersaring) [data-jenis="' + b.dataset.semua + '"]').forEach(function(i) {
                        i.value = Math.min(31, (Number(i.value) || 0) + 1);
                    });
                    berubah = true;
                    hitung();
                });
            });

            // isian yang belum disimpan tidak hilang tanpa pemberitahuan saat bulan diganti
            var awal = new FormData(pilih);
            pilih.addEventListener('change', function() {
                if (!berubah) return pilih.submit();
                Swal.fire({
                    title: 'Isian belum disimpan', text: 'Ganti bulan tanpa menyimpan perubahan?', icon: 'warning',
                    showCancelButton: true, confirmButtonText: 'Ganti Bulan', cancelButtonText: 'Batal', confirmButtonColor: '#078148'
                }).then(function(r) {
                    if (r.isConfirmed) return pilih.submit();
                    awal.forEach(function(v, k) { pilih.elements[k].value = v; });
                });
            });
            hitung();
        })();
    </script>
@endpush
