@extends('layouts.app')

@section('title', $jadwal->exists ? 'Ubah Jadwal' : 'Tambah Jadwal')
@section('subtitle', 'Atur waktu kajian, waktu absensi Face ID, dan peserta')
@section('icon', 'ti-calendar-plus')

@php
    $nilaiJam = fn ($kolom, $default) => old($kolom, $jadwal->{$kolom} ? $jadwal->jam($kolom) : $default);
    $terpilih = collect(old('peserta', $pesertaTerpilih))->map(fn ($id) => (int) $id)->all();
    $input = 'w-full rounded-lg border px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-500';
@endphp

@section('content')
    <form method="POST"
        action="{{ $jadwal->exists ? route('administrator.jadwal.update', $jadwal) : route('administrator.jadwal.store') }}"
        class="grid gap-6 xl:grid-cols-3">
        @csrf
        @if ($jadwal->exists)
            @method('PUT')
        @endif

        <section class="space-y-4 rounded-xl bg-white p-6 shadow-sm xl:col-span-2">
            <h2 class="font-semibold">Informasi Pengajian</h2>

            <div>
                <label class="mb-1 block text-sm font-medium">Nama Pengajian</label>
                <input type="text" name="nama_pengajian" required maxlength="150" class="{{ $input }}"
                    value="{{ old('nama_pengajian', $jadwal->nama_pengajian) }}" placeholder="cth. Kajian Rutin Malam Jumat">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Tanggal</label>
                    <input type="date" name="tanggal" required class="{{ $input }}"
                        value="{{ old('tanggal', $jadwal->tanggal?->format('Y-m-d')) }}">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Status</label>
                    <select name="status" class="{{ $input }}">
                        @foreach (\App\Models\JadwalPengajian::STATUS as $s)
                            <option value="{{ $s }}" @selected(old('status', $jadwal->status) === $s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Jamaah hanya bisa absen jika status <b>Aktif</b>.</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium">Jam Mulai Kajian</label>
                    <input type="time" name="jam_mulai" required class="{{ $input }}" value="{{ $nilaiJam('jam_mulai', '19:30') }}">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Jam Selesai Kajian</label>
                    <input type="time" name="jam_selesai" required class="{{ $input }}" value="{{ $nilaiJam('jam_selesai', '21:00') }}">
                </div>
            </div>

            <div class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-4">
                <p class="mb-3 text-sm font-semibold text-emerald-800">Waktu Absensi Face ID</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Absensi Dibuka</label>
                        <input type="time" name="absensi_mulai" required class="{{ $input }} bg-white" value="{{ $nilaiJam('absensi_mulai', '19:00') }}">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Batas Terlambat</label>
                        <input type="time" name="batas_terlambat" required class="{{ $input }} bg-white" value="{{ $nilaiJam('batas_terlambat', '19:45') }}">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Absensi Ditutup</label>
                        <input type="time" name="absensi_selesai" required class="{{ $input }} bg-white" value="{{ $nilaiJam('absensi_selesai', '21:00') }}">
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-600">Absen sampai batas terlambat = <b>Hadir</b>, setelahnya sampai absensi ditutup = <b>Terlambat</b>.</p>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Lokasi</label>
                <input type="text" name="lokasi" required maxlength="255" class="{{ $input }}"
                    value="{{ old('lokasi', $jadwal->lokasi) }}" placeholder="cth. Masjid Al-Ikhlas">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Keterangan (opsional)</label>
                <textarea name="keterangan" rows="3" class="{{ $input }}" placeholder="Pemateri, tema, dll.">{{ old('keterangan', $jadwal->keterangan) }}</textarea>
            </div>
        </section>

        <section class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="font-semibold">Peserta</h2>
            <p class="mb-3 text-sm text-slate-500">Hanya peserta terpilih yang dapat absen di jadwal ini.</p>

            <label class="mb-3 flex items-center gap-2 rounded-lg bg-slate-50 p-3 text-sm font-medium">
                <input type="checkbox" name="semua_peserta" value="1" id="semuaPeserta" @checked(old('semua_peserta', ! $jadwal->exists))>
                Semua jamaah aktif ({{ $users->count() }})
            </label>

            <input type="search" id="cariPeserta" placeholder="Cari jamaah..."
                class="mb-2 w-full rounded-lg border px-3 py-2 text-sm">

            <div id="daftarPeserta" class="max-h-96 space-y-1 overflow-y-auto pr-1">
                @forelse ($users as $u)
                    <label class="peserta-item flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50"
                        data-nama="{{ strtolower($u->kode_pengguna . ' ' . $u->nama . ' ' . $u->no_hp) }}">
                        <span class="flex items-center gap-2">
                            <input type="checkbox" name="peserta[]" value="{{ $u->id }}" @checked(in_array($u->id, $terpilih))>
                            {{ $u->nama }} <span class="text-xs opacity-70">({{ $u->kode_pengguna }})</span>
                        </span>
                        @if ($u->faceTemplate?->status)
                            <span class="text-xs text-emerald-600">Wajah ✓</span>
                        @else
                            <span class="text-xs text-amber-600">Belum wajah</span>
                        @endif
                    </label>
                @empty
                    <p class="text-sm text-slate-500">Belum ada jamaah terdaftar.</p>
                @endforelse
            </div>
        </section>

        <div class="flex gap-3 xl:col-span-3">
            <button type="submit" class="rounded-lg bg-blue-600 px-6 py-2.5 font-medium text-white hover:bg-blue-700">Simpan Jadwal</button>
            <a href="{{ route('administrator.jadwal.index') }}" class="rounded-lg border bg-white px-6 py-2.5 font-medium hover:bg-slate-50">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (() => {
            const semua = document.getElementById('semuaPeserta');
            const daftar = document.getElementById('daftarPeserta');
            const sinkron = () => daftar.classList.toggle('opacity-40', semua.checked);
            semua.addEventListener('change', sinkron);
            sinkron();

            document.getElementById('cariPeserta').addEventListener('input', (e) => {
                const q = e.target.value.toLowerCase();
                daftar.querySelectorAll('.peserta-item').forEach((el) => {
                    el.classList.toggle('hidden', !el.dataset.nama.includes(q));
                });
            });
        })();
    </script>
@endpush
