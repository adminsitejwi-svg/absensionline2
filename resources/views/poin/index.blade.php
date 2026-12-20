@extends('layouts.app')

{{-- Peningkatan Poin satu akun: milik sendiri, atau milik jamaah yang dibuka administrator --}}
@php
    use App\Support\Poin;
    $nilai = Poin::nilai();
    $total = array_sum($perJenis) * $nilai;
@endphp

@section('title', $milikSendiri ? 'Peningkatan Poin' : 'Poin ' . $nama)
@section('subtitle', (isset($diwakili) ? "Diwakilkan oleh {$diwakili}. " : '') . "Setiap kehadiran mendapat {$nilai} poin, dihitung ulang dari 0 setiap awal tahun")
@section('icon', 'ti-trending-up')

@push('head-sebelum-tema')
    @include('partials.poin-aset')
@endpush

@unless ($milikSendiri)
    @section('aksi')
        <a href="{{ route('administrator.poin.index', ['tahun' => $tahun]) }}" class="rfo-ghost-btn"><i class="ti ti-arrow-left"></i> Kembali</a>
    @endsection
@endunless

@section('content')
    <div class="rfo-page poin">
        <form method="GET" class="poin-filter">
            @isset ($diwakili)
                <input type="hidden" name="wakil" value="{{ Poin::kunci($nama) }}">
            @endisset
            <label>Tahun
                <select name="tahun" class="filter-select" onchange="this.form.submit()">
                    @foreach (Poin::daftarTahun() as $t)
                        <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                    @endforeach
                </select>
            </label>
        </form>

        <div class="poin-ringkas">
            <div class="card poin-total">
                <span>Total poin {{ $tahun }}</span>
                <b>{{ $total }}</b>
                <small>{{ array_sum($perJenis) }} kali hadir</small>
            </div>
            @foreach (Poin::JENIS as $kunci => $label)
                <div class="card">
                    <span>Pengajian {{ $label }}</span>
                    <b>{{ $perJenis[$kunci] * $nilai }}</b>
                    <small>{{ $perJenis[$kunci] }} kali hadir</small>
                </div>
            @endforeach
        </div>

        <div class="poin-dua">
            <div class="card"><div class="card-body">
                <h3 class="text-lg font-bold">Total poin berjalan</h3>
                <div data-poin-garis="{{ json_encode(Poin::kumulatif($perBulan, $tahun)) }}"></div>
            </div></div>
            <div class="card"><div class="card-body">
                <h3 class="text-lg font-bold">Poin yang didapat per bulan</h3>
                <div data-poin-kolom="{{ json_encode(Poin::seriBulanan($perBulan)) }}"></div>
            </div></div>
        </div>

        <div class="card"><div class="card-body">
            <h3 class="text-lg font-bold mb-4">Riwayat poin</h3>
            @if ($total)
                <div class="poin-gulir">
                    <table class="rfo-table dataTable poin-tabel" data-hp="scroll">
                        <thead><tr><th>Bulan</th><th>Pengajian</th><th class="angka">Kehadiran</th><th class="angka">Poin</th><th class="angka">Total</th></tr></thead>
                        <tbody>
                            @php $berjalan = 0; @endphp
                            @foreach ($perBulan as $bulan => $isi)
                                @foreach (array_intersect_key(Poin::JENIS, $isi) as $kunci => $label)
                                    @php $berjalan += $isi[$kunci] * $nilai; @endphp
                                    <tr>
                                        <td>{{ Poin::BULAN[$bulan] }}</td>
                                        <td>{{ $label }}</td>
                                        <td class="angka">{{ $isi[$kunci] }} kali</td>
                                        <td class="angka">+{{ $isi[$kunci] * $nilai }}</td>
                                        <td class="angka"><b>{{ $berjalan }}</b></td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p>Belum ada poin pada tahun {{ $tahun }}. Poin muncul setelah kehadiran tercatat.</p>
            @endif
        </div></div>
    </div>
@endsection
