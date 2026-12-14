@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', "Assalamu'alaikum, " . $user->nama)
@section('icon', 'ti-home')

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
@endpush

@section('content')
    {{-- kartu Waktu Sholat (jam, adzan otomatis), lalu tabel Jadwal Pengajian Mendatang terpisah --}}
    @include('partials.waktu-sholat')
    @include('partials.jadwal-mendatang-tabel', ['semuaUrl' => route('user.absensi.index'), 'peran' => 'user'])
@endsection
