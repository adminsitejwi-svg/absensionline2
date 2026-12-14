@extends('layouts.app')

{{-- Dashboard administrator: waktu sholat (jam perangkat + titik lokasi, adzan otomatis)
     dan jadwal pengajian mendatang. Kartu ringkasan & daftar lama dihapus atas permintaan pengguna. --}}

@section('title', 'Dashboard')
@section('subtitle', 'Waktu sholat sesuai lokasi Anda dan jadwal pengajian mendatang')
@section('icon', 'ti-home')

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
@endpush

@section('content')
    {{-- kartu Waktu Sholat (jam, adzan otomatis), lalu tabel Jadwal Pengajian Mendatang terpisah --}}
    @include('partials.waktu-sholat')
    @include('partials.jadwal-mendatang-tabel', ['semuaUrl' => route('administrator.jadwal.index'), 'peran' => 'administrator'])
@endsection
