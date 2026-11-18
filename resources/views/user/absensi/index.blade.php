@extends('layouts.app')

@section('title', 'Absensi')
@section('subtitle', 'Jadwal pengajian Anda dan absensi dengan Face ID')
@section('icon', 'ti-scan')

@section('content')
    @unless ($punyaWajah)
        <div class="mb-5 flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-amber-800">Anda belum mendaftarkan wajah. Daftarkan wajah agar bisa absen Hadir dengan Face ID (Izin / Sakit tetap bisa diajukan).</p>
            <a href="{{ route('profile.index') }}" class="rounded-lg bg-amber-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-amber-700">Daftar Wajah</a>
        </div>
    @endunless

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
