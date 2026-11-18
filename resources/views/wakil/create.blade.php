@extends('layouts.app')

{{-- Form tambah & edit Absensi Diwakilkan (gaya halaman Register User) --}}
@php
    $edit = isset($item);
    // status di form: Hadir & Terlambat sama-sama "Hadir" (terlambat dihitung otomatis)
    $statusAwal = old('status', $edit ? (in_array($item->status_kehadiran, ['hadir', 'terlambat']) ? 'hadir' : $item->status_kehadiran) : 'hadir');
@endphp

@section('title', $edit ? 'Edit Absensi Diwakilkan' : 'Tambah Absensi Diwakilkan')
@section('subtitle', $edit ? 'Ubah data ' . $item->kode_wakil . ' — kode wakil dan jadwal tidak dapat diubah' : 'Catat kehadiran orang lain — kode wakil dibuat otomatis')
@section('icon', $edit ? 'ti-edit' : 'ti-users-plus')
@section('error-di-form', '1')

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    <style>
        .db-judul { max-width: 760px; margin-left: auto; margin-right: auto; }
    </style>
@endpush

@section('content')
    <div class="rfo-page">
        <div class="max-w-[760px] mx-auto">
            <form id="wakilForm" action="{{ $edit ? route($rute . 'update', $item) : route($rute . 'store') }}" method="post" class="rfo-form">
                @csrf
                @if ($edit)
                    @method('PUT')
                @endif

                <div class="rfo-panel">
                    @if ($errors->any())
                        <div class="mb-4 flex items-start gap-2 p-3 bg-red-50 border border-red-200 text-red-600 rounded-lg text-sm">
                            <i class="ti ti-alert-circle text-lg leading-5"></i>
                            <div>
                                @foreach ($errors->all() as $err)
                                    <div>{{ $err }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($edit)
                        <div class="rf-group">
                            <label class="rf-label"><i class="ti ti-id-badge-2"></i> Kode Wakil</label>
                            <input type="text" class="rf-input" value="{{ $item->kode_wakil }}" disabled>
                        </div>
                    @else
                    <div class="mb-4 flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
                        <i class="ti ti-id-badge-2 text-lg leading-5"></i>
                        <div>Kode wakil dibuat otomatis, contoh <b>WK-NA-001</b> (WK - singkatan nama yang diwakili - nomor urut). Data masuk ke riwayat & rekap absensi akun Anda sebagai yang mewakili.</div>
                    </div>
                    @endif

                    <div class="rf-group">
                        <label class="rf-label" for="jadwal_id"><i class="ti ti-calendar-event"></i> Jadwal Pengajian</label>
                        <select id="jadwal_id" name="jadwal_id" class="rf-input" required @disabled($edit)>
                            @unless ($edit)
                                <option value="">— Pilih jadwal pengajian —</option>
                            @endunless
                            @foreach ($jadwal as $j)
                                <option value="{{ $j->id }}" @selected(old('jadwal_id', $item->jadwal_id ?? null) == $j->id)>
                                    {{ $j->nama_pengajian }} — {{ $j->tanggal->translatedFormat('d M Y') }} ({{ $j->jam('absensi_mulai') }}-{{ $j->jam('absensi_selesai') }})
                                </option>
                            @endforeach
                        </select>
                        @if ($jadwal->isEmpty() && ! $edit)
                            <p class="mt-1 text-sm opacity-80">Belum ada jadwal aktif yang waktu absensinya masih terbuka.</p>
                        @endif
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="nama_lengkap"><i class="ti ti-user" style="color:#0ea5e9"></i> Nama Lengkap (yang diwakili)</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $item->nama_lengkap ?? '') }}" required minlength="3" maxlength="150"
                            class="rf-input" placeholder="Ketik nama lengkap orang yang diwakili" autocomplete="off">
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="status"><i class="ti ti-checklist" style="color:#16a34a"></i> Status Kehadiran</label>
                        <select id="status" name="status" class="rf-input" required>
                            <option value="hadir" @selected($statusAwal === 'hadir')>Hadir</option>
                            <option value="izin" @selected($statusAwal === 'izin')>Izin</option>
                            <option value="sakit" @selected($statusAwal === 'sakit')>Sakit</option>
                        </select>
                        <p id="infoHadir" class="mt-1 hidden text-sm text-amber-600">Hadir hanya bisa dicatat saat waktu absensi jadwal ini dibuka.</p>
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="keterangan"><i class="ti ti-notes" style="color:#d97706"></i> Keterangan <span id="wajibKet" class="text-red-500">*</span></label>
                        <textarea id="keterangan" name="keterangan" rows="4" maxlength="500" class="rf-input"
                            placeholder="Contoh: Sedang sakit, dititipkan absennya">{{ old('keterangan', $item->keterangan ?? '') }}</textarea>
                    </div>

                    <div class="rfo-actions">
                        <button type="submit" class="rfo-btn rfo-btn-blue"><i class="ti ti-device-floppy"></i> {{ $edit ? 'Simpan Perubahan' : 'Simpan' }}</button>
                        <button type="button" onclick="window.location.href='{{ route($rute . 'index') }}'" class="rfo-btn rfo-btn-gray"><i class="ti ti-arrow-left"></i> Kembali</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const buka = @json($buka);
            const jadwal = document.getElementById('jadwal_id');
            const status = document.getElementById('status');
            const infoHadir = document.getElementById('infoHadir');
            const keterangan = document.getElementById('keterangan');
            const wajibKet = document.getElementById('wajibKet');

            // Hadir hanya bila waktu absensi dibuka; keterangan wajib untuk Izin / Sakit
            function aturStatus() {
                const dibuka = !jadwal.value || buka[jadwal.value];
                status.querySelector('option[value="hadir"]').disabled = !dibuka;
                if (!dibuka && status.value === 'hadir') status.value = 'izin';
                infoHadir.classList.toggle('hidden', dibuka);

                const wajib = status.value !== 'hadir';
                keterangan.required = wajib;
                wajibKet.classList.toggle('hidden', !wajib);
            }

            jadwal.addEventListener('change', aturStatus);
            status.addEventListener('change', aturStatus);
            aturStatus();
        })();
    </script>
@endpush
