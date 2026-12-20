@extends('layouts.app')

@section('title', 'Absensi')
@section('subtitle', 'Jadwal pengajian Anda dan pengisian absensi')
@section('icon', 'ti-clipboard-check')

@section('content')
    <div class="space-y-4">
        @forelse ($jadwal as $item)
            @include('user.partials.kartu-jadwal', ['item' => $item, 'absen' => $absensiUser->get($item->id)])
        @empty
            <div class="rounded-xl bg-white p-8 text-center text-slate-500 shadow-sm">
                Belum ada jadwal pengajian untuk Anda.
            </div>
        @endforelse
    </div>
@endsection
