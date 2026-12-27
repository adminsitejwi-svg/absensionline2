@extends('layouts.app')

{{-- Peningkatan Poin satu akun: milik sendiri, atau milik jamaah yang dibuka administrator --}}
@php
    use App\Support\Poin;
    $totalPoin = Poin::poin($total);
@endphp

@section('title', $milikSendiri ? 'Peningkatan Poin' : 'Poin ' . $nama)
@section('subtitle', (isset($diwakili) ? "Diwakilkan oleh {$diwakili}. " : '') . Poin::aturan())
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
                <b>{{ $totalPoin }}</b>
                <small>{{ Poin::hadir($total) }} kali hadir</small>
            </div>
            @foreach (Poin::JENIS as $kunci => $label)
                <div class="card">
                    <span>Pengajian {{ $label }}</span>
                    <b>{{ Poin::poin($perJenis[$kunci]) }}</b>
                    <small>{{ Poin::hadir($perJenis[$kunci]) }} kali hadir</small>
                </div>
            @endforeach
            @foreach (['izin', 'sakit'] as $status)
                <div class="card">
                    <span>{{ Poin::STATUS[$status] }}</span>
                    <b><span class="poin-{{ $status }}">{{ $total[$status] }}</span></b>
                    <small>kali, tanpa poin</small>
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
            <div class="card"><div class="card-body">
                <h3 class="text-lg font-bold">Absensi per Bulan (On Time, Terlambat, Izin, Sakit)</h3>
                <div data-poin-kolom="{{ json_encode(Poin::seriStatus($perBulan)) }}" data-satuan="kali"></div>
            </div></div>
        </div>

        <div class="card"><div class="card-body">
            <h3 class="text-lg font-bold mb-4">Riwayat poin</h3>
            @if (array_sum($total))
                <div class="poin-gulir">
                    <table class="rfo-table dataTable poin-tabel" data-hp="scroll">
                        <thead><tr><th>Bulan</th><th>Pengajian</th>@foreach (Poin::STATUS as $label)<th class="angka">{{ $label }}</th>@endforeach<th class="angka">Poin</th><th class="angka">Total</th></tr></thead>
                        <tbody>
                            @php $berjalan = 0; @endphp
                            @foreach ($perBulan as $bulan => $isi)
                                @foreach (array_intersect_key(Poin::JENIS, $isi) as $kunci => $label)
                                    @php $poin = Poin::poin($isi[$kunci]); $berjalan += $poin; @endphp
                                    <tr>
                                        <td>{{ Poin::BULAN[$bulan] }}</td>
                                        <td>{{ $label }}</td>
                                        @foreach (Poin::gabung([$isi[$kunci]]) as $status => $n)
                                            <td class="angka"><span @class(["poin-{$status}" => $n])>{{ $n }}</span></td>
                                        @endforeach
                                        <td class="angka">+{{ $poin }}</td>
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
