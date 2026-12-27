@extends('layouts.app')

{{-- Form absensi: nama dari akun yang login, acara & kategori dari jadwal, jam kehadiran dari server (gaya form Absensi Diwakilkan) --}}
@php
    $statusAwal = old('status', 'hadir');
    $perluDeskripsi = in_array($statusAwal, ['izin', 'sakit'], true);
@endphp

@section('title', 'Form Absensi')
@section('subtitle', 'Data sudah terisi otomatis. Tekan Simpan Absensi jika Anda hadir')
@section('icon', 'ti-clipboard-check')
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
            <form id="absensiForm" action="{{ route($rute . 'store', $jadwal) }}" method="post" class="rfo-form">
                @csrf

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

                    <div class="rf-group">
                        <label class="rf-label" for="nama"><i class="ti ti-user"></i> Nama</label>
                        <input type="text" id="nama" class="rf-input" value="{{ $user->nama }}" readonly>
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="acara"><i class="ti ti-calendar-event"></i> Acara</label>
                        <input type="text" id="acara" class="rf-input" value="{{ $jadwal->nama_pengajian }}" readonly>
                        <p class="mt-1 text-sm opacity-80">{{ $jadwal->tanggal->translatedFormat('l, d F Y') }} · {{ $jadwal->lokasi }}</p>
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="kategori"><i class="ti ti-category"></i> Kategori Kegiatan</label>
                        <input type="text" id="kategori" class="rf-input" value="{{ $jadwal->labelKategori() }}" readonly>
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="jamKehadiran"><i class="ti ti-clock"></i> Jam Kehadiran</label>
                        {{-- hanya tampilan; jam yang disimpan selalu jam server saat form dikirim --}}
                        <input type="text" id="jamKehadiran" class="rf-input" value="{{ $perluDeskripsi ? '-' : now()->format('H:i:s') }}" readonly
                            data-detik="{{ now()->secondsSinceMidnight() }}">
                        <p class="mt-1 text-sm opacity-80">Terisi otomatis saat disimpan. Setelah pukul {{ $jadwal->jam('batas_terlambat') }}, Hadir tercatat dengan keterangan Terlambat.</p>
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="status"><i class="ti ti-checklist"></i> Status Kehadiran <span class="text-red-500">*</span></label>
                        <select id="status" name="status" class="rf-input" required>
                            <option value="hadir" @selected($statusAwal === 'hadir')>Hadir</option>
                            <option value="izin" @selected($statusAwal === 'izin')>Izin</option>
                            <option value="sakit" @selected($statusAwal === 'sakit')>Sakit</option>
                        </select>
                    </div>

                    <div id="grupDeskripsi" @class(['rf-group', 'hidden' => ! $perluDeskripsi])>
                        <label class="rf-label" for="keterangan"><i class="ti ti-notes"></i> Deskripsi <span class="text-red-500">*</span></label>
                        <textarea id="keterangan" name="keterangan" rows="4" maxlength="500" class="rf-input" @required($perluDeskripsi) @disabled(! $perluDeskripsi)
                            placeholder="Tuliskan alasan izin atau sakit">{{ old('keterangan') }}</textarea>
                    </div>

                    <div class="rfo-actions">
                        <button type="submit" id="btnSimpan" class="rfo-btn rfo-btn-blue"><i class="ti ti-device-floppy"></i> Simpan Absensi</button>
                        <a href="{{ route($rute . 'index') }}" class="rfo-btn rfo-btn-gray"><i class="ti ti-arrow-left"></i> Kembali</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const form = document.getElementById('absensiForm');
            const status = document.getElementById('status');
            const jam = document.getElementById('jamKehadiran');
            const grup = document.getElementById('grupDeskripsi');
            const keterangan = document.getElementById('keterangan');
            const tombol = document.getElementById('btnSimpan');
            const detikAwal = Number(jam.dataset.detik);
            const mulai = performance.now();

            function tampilkanJam() {
                if (status.value !== 'hadir') {
                    jam.value = '-';
                    return;
                }
                const detik = Math.floor(detikAwal + (performance.now() - mulai) / 1000) % 86400;
                jam.value = [detik / 3600, detik / 60 % 60, detik % 60]
                    .map((n) => String(Math.floor(n)).padStart(2, '0')).join(':');
            }

            // Izin / Sakit: deskripsi muncul dan wajib diisi
            function aturStatus() {
                const perlu = status.value !== 'hadir';
                grup.classList.toggle('hidden', !perlu);
                keterangan.required = perlu;
                keterangan.disabled = !perlu;
                tampilkanJam();
            }

            status.addEventListener('change', aturStatus);
            form.addEventListener('submit', () => { tombol.disabled = true; });
            // kembali lewat tombol Back browser: tombol aktif lagi
            window.addEventListener('pageshow', () => {
                tombol.disabled = false;
                aturStatus();
            });
            aturStatus();
            setInterval(tampilkanJam, 1000);
        })();
    </script>
@endpush
