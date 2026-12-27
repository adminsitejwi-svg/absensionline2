@php
    $jendela = $item->statusJendelaAbsensi();
    // tombol absen tampil selama absensi dibuka
    $bisaAbsen = ! $absen && $jendela === 'dibuka';
@endphp
<div class="flex flex-col gap-4 rounded-xl bg-white p-5 shadow-sm md:flex-row md:items-center md:justify-between">
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="font-semibold">{{ $item->nama_pengajian }}</h3>
            @if ($absen)
                @include('partials.badge', ['status' => $absen->statusTampil()])
            @else
                @include('partials.badge', ['status' => $jendela])
            @endif
        </div>
        <p class="mt-1 text-sm text-slate-600">
            {{ $item->labelKategori() }} · {{ $item->tanggal->isToday() ? 'Hari ini' : $item->tanggal->translatedFormat('l, d F Y') }}
            · Kajian {{ $item->jam('jam_mulai') }} - {{ $item->jam('jam_selesai') }} · {{ $item->lokasi }}
        </p>
        <p class="mt-1 text-xs text-slate-500">
            Absensi {{ $item->jam('absensi_mulai') }} - {{ $item->jam('absensi_selesai') }}, terlambat setelah {{ $item->jam('batas_terlambat') }}
        </p>
    </div>

    <div class="shrink-0">
        @if ($absen)
            <p class="text-sm text-emerald-700">Tercatat {{ $absen->jam_absensi?->format('H:i') ?? $absen->labelStatus() }}{{ $absen->ketepatan() ? ' · ' . $absen->ketepatan() : '' }}</p>
        @elseif ($bisaAbsen)
            <a href="{{ route(($rute ?? 'user.absensi.') . 'form', $item) }}"
                class="inline-block rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Absensi Sekarang</a>
        @elseif ($jendela === 'belum_dibuka')
            <p class="text-sm text-slate-500">Dibuka {{ $item->tanggal->isToday() ? 'pukul ' . $item->jam('absensi_mulai') : $item->tanggal->translatedFormat('d M') . ' ' . $item->jam('absensi_mulai') }}</p>
        @elseif ($jendela === 'ditutup')
            <p class="text-sm text-red-600">Tidak melakukan absensi</p>
        @endif
    </div>
</div>
