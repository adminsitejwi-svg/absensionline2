@extends('layouts.app')

@section('title', 'Scan Absensi')
@section('subtitle', 'Pilih status kehadiran: Hadir dengan Face ID, atau Izin / Sakit dengan keterangan')
@section('icon', 'ti-face-id')

@push('head')
    @if ($punyaWajah)
        <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/dist/face-api.js"></script>
    @endif
    @vite('resources/js/scan.js')
@endpush

@php
    // status awal: Hadir (Face ID) bila wajah sudah terdaftar, selain itu Izin
    $statusAwal = old('status', $punyaWajah ? 'hadir' : 'izin');
    $input = 'w-full rounded-lg border px-3 py-2.5 text-sm';
@endphp

@section('content')
    <div id="scanAbsensi" data-url="{{ route($rute . 'store', $jadwal) }}" data-punya-wajah="{{ $punyaWajah ? 1 : 0 }}"
        class="grid gap-6 lg:grid-cols-5">

        {{-- ===== Kiri: kamera (Hadir) atau form keterangan (Izin / Sakit) ===== --}}
        <section class="rounded-xl bg-white p-5 shadow-sm lg:col-span-3">
            <div data-mode="hadir" @class(['hidden' => $statusAwal !== 'hadir'])>
                @include('user.partials.kamera')
                <div id="status" class="mx-auto mt-4 max-w-xl rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-700">
                    Menyalakan kamera... Izinkan akses kamera bila diminta browser.
                </div>
            </div>

            <form data-mode="izin" method="POST" action="{{ route($rute . 'izin', $jadwal) }}"
                @class(['space-y-4', 'hidden' => $statusAwal === 'hadir'])>
                @csrf
                <input type="hidden" name="status" value="{{ $statusAwal === 'hadir' ? 'izin' : $statusAwal }}" id="statusIzin">

                <div class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    <i class="ti ti-info-circle text-lg leading-5"></i>
                    <div>
                        <p class="font-semibold">Pengajuan <span data-label-status>{{ $statusAwal === 'sakit' ? 'Sakit' : 'Izin' }}</span> tanpa Face ID</p>
                        <p>Isi keterangan, lalu tekan Kirim. Data tercatat sebagai <b data-label-status>{{ $statusAwal === 'sakit' ? 'Sakit' : 'Izin' }}</b> dengan metode Manual.</p>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold" for="keterangan">Keterangan <span class="text-red-500">*</span></label>
                    <textarea id="keterangan" name="keterangan" rows="5" required maxlength="500" class="{{ $input }}"
                        placeholder="Contoh: Sedang demam / ada keperluan keluarga ke luar kota">{{ old('keterangan') }}</textarea>
                    @error('keterangan')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full rounded-lg bg-blue-600 py-3 font-semibold text-white hover:bg-blue-700">
                    <i class="ti ti-send"></i> Kirim <span data-label-status>{{ $statusAwal === 'sakit' ? 'Sakit' : 'Izin' }}</span>
                </button>
            </form>
        </section>

        {{-- ===== Kanan: info jadwal + pilihan status ===== --}}
        <section class="rounded-xl bg-white p-6 shadow-sm lg:col-span-2">
            <p class="text-sm text-slate-500">Absensi untuk</p>
            <h2 class="text-lg font-bold">{{ $jadwal->nama_pengajian }}</h2>
            <p class="text-sm text-slate-600">{{ $jadwal->tanggal->translatedFormat('l, d F Y') }} · {{ $jadwal->lokasi }}</p>

            <dl class="mt-4 grid grid-cols-3 gap-2 text-center text-sm">
                <div class="rounded-lg bg-slate-50 p-2"><dt class="text-xs text-slate-500">Dibuka</dt><dd class="font-semibold">{{ $jadwal->jam('absensi_mulai') }}</dd></div>
                <div class="rounded-lg bg-amber-50 p-2"><dt class="text-xs text-amber-700">Terlambat &gt;</dt><dd class="font-semibold">{{ $jadwal->jam('batas_terlambat') }}</dd></div>
                <div class="rounded-lg bg-slate-50 p-2"><dt class="text-xs text-slate-500">Ditutup</dt><dd class="font-semibold">{{ $jadwal->jam('absensi_selesai') }}</dd></div>
            </dl>

            <div class="mt-5">
                <label class="mb-1 block text-sm font-semibold" for="pilihStatus">Status Kehadiran</label>
                <select id="pilihStatus" class="{{ $input }}">
                    <option value="hadir" @selected($statusAwal === 'hadir') @disabled(! $punyaWajah)>Hadir (Face ID){{ $punyaWajah ? '' : ' — daftarkan wajah dulu' }}</option>
                    <option value="izin" @selected($statusAwal === 'izin')>Izin</option>
                    <option value="sakit" @selected($statusAwal === 'sakit')>Sakit</option>
                </select>
                @unless ($punyaWajah)
                    <p class="mt-1 text-xs text-slate-500">Untuk absensi Hadir, daftarkan wajah terlebih dahulu di halaman <a href="{{ route('profile.index') }}" class="font-semibold underline">Profile</a>.</p>
                @endunless
            </div>

            <div data-mode="hadir" @class(['hidden' => $statusAwal !== 'hadir'])>
                <ol class="mt-5 space-y-2 text-sm">
                    @foreach (['Posisikan wajah tepat di dalam oval dan tetap diam sejenak', 'Data wajah diambil otomatis', 'Wajah dicocokkan & absensi tersimpan'] as $i => $teks)
                        <li class="flex items-center gap-3">
                            <span data-langkah="{{ $i + 1 }}" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-200 text-xs font-bold">{{ $i + 1 }}</span>
                            {{ $teks }}
                        </li>
                    @endforeach
                </ol>

                <button id="btnMulai" type="button"
                    class="mt-6 w-full rounded-lg bg-blue-600 py-3 font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
                    Coba Lagi
                </button>
            </div>

            <a href="{{ route($rute . 'index') }}" class="mt-3 block text-center text-sm text-slate-500 hover:underline">Kembali</a>
        </section>
    </div>
@endsection
