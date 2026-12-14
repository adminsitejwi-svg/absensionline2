@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', "Assalamu'alaikum, " . $user->nama)
@section('icon', 'ti-home')

@php
    $warnaKehadiran = ['hadir' => 'is-aktif', 'terlambat' => 'is-kuning', 'izin' => 'is-biru', 'sakit' => 'is-ungu'];
    $hadirTepat = max(0, $totalAbsensi - $totalTerlambat);
    $kartu = [
        [
            'nama' => 'Face ID', 'url' => route('profile.index'), 'ikon' => 'ti-face-id', 'warna' => $punyaWajah ? 'is-teal' : 'is-oranye',
            'angka' => $punyaWajah ? 'Aktif' : 'Belum', 'badge' => $punyaWajah ? ['Terdaftar', 'is-aktif'] : ['Belum daftar', 'is-merah'],
            'bawah' => $punyaWajah ? 'Siap digunakan untuk absensi' : 'Klik untuk mendaftarkan wajah',
        ],
        [
            'nama' => 'Jadwal Saya', 'url' => route('user.absensi.index'), 'ikon' => 'ti-calendar-event', 'warna' => 'is-ungu',
            'angka' => $totalJadwal, 'badge' => ['Total', 'is-abu'],
            'bawah' => 'Hari ini : ' . $jadwalHariIni->count() . ' jadwal',
        ],
        [
            'nama' => 'Terlambat', 'url' => route('user.absensi.riwayat'), 'ikon' => 'ti-clock-exclamation', 'warna' => 'is-oranye',
            'angka' => $totalTerlambat, 'badge' => ['Kali', $totalTerlambat > 0 ? 'is-kuning' : 'is-abu'],
            'bawah' => 'Tepat waktu : ' . $hadirTepat . ' kali',
        ],
    ];
@endphp

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
@endpush

@section('content')
    {{-- kartu Waktu Sholat (jam, adzan otomatis), lalu tabel Jadwal Pengajian Mendatang terpisah --}}
    @include('partials.waktu-sholat')
    @include('partials.jadwal-mendatang-tabel', ['semuaUrl' => route('user.absensi.index'), 'peran' => 'user'])

    <!-- ===== KARTU UTAMA ===== -->
    <div class="db-hero-grid">
        <a href="{{ route('user.absensi.index') }}" class="db-hero is-blue" title="Buka halaman Absensi">
            <span class="db-hero-ic"><i class="ti ti-scan"></i></span>
            <div class="db-hero-isi">
                <div class="db-hero-label">Jadwal Hari Ini</div>
                <div class="db-hero-angka">{{ $jadwalHariIni->count() }}</div>
                <div class="db-hero-note"><i class="ti ti-arrow-right"></i> {{ $jadwalHariIni->contains(fn ($j) => $j->absensiDibuka() && ! $sudahAbsen->has($j->id)) ? 'Absensi sedang dibuka, silakan melakukan absensi.' : 'Lihat jadwal dan lakukan absensi dengan Face ID' }}</div>
            </div>
            <svg class="db-hero-hias" viewBox="0 0 300 120" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0 105 C40 100 60 70 95 78 S150 110 185 70 S240 20 300 30" fill="none" stroke="rgba(255,255,255,.55)" stroke-width="3" stroke-linecap="round" />
                <path d="M0 120 L0 105 C40 100 60 70 95 78 S150 110 185 70 S240 20 300 30 L300 120 Z" fill="rgba(255,255,255,.08)" />
            </svg>
            <span class="db-hero-go"><i class="ti ti-arrow-right"></i></span>
        </a>

        <a href="{{ route('user.absensi.riwayat') }}" class="db-hero is-green" title="Buka Riwayat Absensi">
            <span class="db-hero-ic"><i class="ti ti-shield-check-filled"></i></span>
            <div class="db-hero-isi">
                <div class="db-hero-label">Total Kehadiran</div>
                <div class="db-hero-angka">{{ number_format($totalAbsensi) }}</div>
                <div class="db-hero-note">Dari {{ $totalJadwal }} jadwal pengajian Anda</div>
            </div>
            <svg class="db-hero-hias" viewBox="0 0 300 120" preserveAspectRatio="xMaxYMax meet" aria-hidden="true">
                @foreach ([[150, 70], [180, 50], [210, 85], [240, 35], [270, 60]] as [$x, $y])
                    <rect x="{{ $x }}" y="{{ $y }}" width="16" height="{{ 120 - $y }}" rx="5" fill="rgba(255,255,255,.22)" />
                @endforeach
            </svg>
            <span class="db-hero-go"><i class="ti ti-arrow-right"></i></span>
        </a>
    </div>

    <!-- ===== KARTU RINGKAS ===== -->
    <div class="db-toko-grid">
        @foreach ($kartu as $k)
            <a href="{{ $k['url'] }}" class="db-card db-toko" title="Buka {{ $k['nama'] }}">
                <div class="db-toko-atas">
                    <span class="db-toko-ic {{ $k['warna'] }}"><i class="ti {{ $k['ikon'] }}"></i></span>
                    <div>
                        <div class="db-toko-nama">{{ $k['nama'] }}</div>
                        <div class="flex items-center gap-3 mt-1">
                            <span class="db-toko-angka">{{ is_numeric($k['angka']) ? number_format($k['angka']) : $k['angka'] }}</span>
                            <span class="db-badge {{ $k['badge'][1] }}">{{ $k['badge'][0] }}</span>
                        </div>
                    </div>
                    <i class="ti {{ $k['ikon'] }} db-toko-hias" aria-hidden="true"></i>
                </div>
                <div class="db-toko-bawah"><span>{{ $k['bawah'] }}</span></div>
            </a>
        @endforeach
    </div>

    <!-- ===== DAFTAR ===== -->
    <div class="db-list-grid is-2">
        <!-- Jadwal hari ini -->
        <div class="db-card db-list">
            <div class="db-list-head">
                <a href="{{ route('user.absensi.index') }}" class="db-list-judul"><i class="ti ti-calendar-event is-blue"></i> Jadwal Hari Ini</a>
            </div>
            <div class="db-list-isi custom-scroll">
                @foreach ($jadwalHariIni as $j)
                    @php
                        $absen = $sudahAbsen->get($j->id);
                        $jendela = $j->statusJendelaAbsensi();
                    @endphp
                    <div class="db-row">
                        <span class="db-avatar"><i class="ti ti-building-mosque"></i></span>
                        <div class="db-row-teks">
                            <b>{{ $j->nama_pengajian }}</b>
                            <small>Absen {{ $j->jam('absensi_mulai') }}-{{ $j->jam('absensi_selesai') }} · {{ $j->lokasi }}</small>
                        </div>
                        @if ($absen)
                            <span class="db-badge-solid {{ $warnaKehadiran[$absen->status_kehadiran] ?? 'is-abu' }}">{{ ucfirst($absen->status_kehadiran) }}</span>
                        @elseif ($jendela === 'dibuka')
                            <a href="{{ route('user.absensi.scan', $j) }}" class="db-unit is-hijau">Absen</a>
                        @elseif ($jendela === 'belum_dibuka')
                            <span class="db-badge-solid is-abu">{{ $j->jam('absensi_mulai') }}</span>
                        @else
                            <span class="db-badge-solid is-non">{{ $jendela === 'ditutup' ? 'Ditutup' : 'Tidak aktif' }}</span>
                        @endif
                    </div>
                @endforeach
                <div class="db-kosong {{ $jadwalHariIni->isEmpty() ? '' : 'hidden' }}">Tidak ada jadwal pengajian hari ini</div>
            </div>
        </div>

        <!-- Absensi terakhir -->
        <div class="db-card db-list">
            <div class="db-list-head">
                <a href="{{ route('user.absensi.riwayat') }}" class="db-list-judul"><i class="ti ti-clock-check is-blue"></i> Absensi Terakhir</a>
            </div>
            <div class="db-list-isi custom-scroll">
                @foreach ($riwayatAbsensi as $a)
                    <div class="db-row">
                        <span class="db-avatar is-kecil"><i class="ti ti-calendar"></i></span>
                        <div class="db-row-teks">
                            <b>{{ $a->jadwal?->nama_pengajian }}</b>
                            <small>{{ $a->jadwal?->lokasi }}</small>
                        </div>
                        <span class="db-tgl"><i class="{{ in_array($a->status_kehadiran, ['hadir', 'terlambat']) ? 'is-aktif' : 'is-non' }}"></i>{{ $a->jam_absensi?->format('d-m-Y H:i') ?? $a->tanggal_absensi->format('d-m-Y') }}</span>
                        <span class="db-badge-solid {{ $warnaKehadiran[$a->status_kehadiran] ?? 'is-abu' }}">{{ ucfirst($a->status_kehadiran) }}</span>
                    </div>
                @endforeach
                <div class="db-kosong {{ $riwayatAbsensi->isEmpty() ? '' : 'hidden' }}">Belum ada absensi</div>
            </div>
        </div>
    </div>
@endsection
