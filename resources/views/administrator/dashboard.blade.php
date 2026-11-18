@extends('layouts.app')

{{-- Dashboard administrator: waktu sholat (jam perangkat + titik lokasi, adzan otomatis)
     dan jadwal pengajian mendatang. Kartu ringkasan & daftar lama dihapus atas permintaan pengguna. --}}

@section('title', 'Dashboard')
@section('subtitle', 'Waktu sholat sesuai lokasi Anda dan jadwal pengajian mendatang')
@section('icon', 'ti-home')

@section('content')
    {{-- satu kartu: waktu sholat (jam, adzan otomatis) + jadwal pengajian mendatang lewat tombol "Lihat Jadwal" --}}
    @include('partials.waktu-sholat', [
        'semuaUrl' => route('administrator.jadwal.index'),
        'barisUrl' => fn ($j) => route('administrator.jadwal.show', $j),
    ])
@endsection
