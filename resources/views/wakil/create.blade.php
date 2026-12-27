@extends('layouts.app')

{{-- Form tambah & edit Absensi Diwakilkan (gaya halaman Register User) --}}
@php
    $edit = isset($item);
    $jadwalDipilih = $jadwal->firstWhere('id', old('jadwal_id', $item->jadwal_id ?? null));
    // status di form: Hadir & Terlambat sama-sama "Hadir" (terlambat dihitung otomatis)
    $statusAwal = old('status', $edit ? (in_array($item->status_kehadiran, ['hadir', 'terlambat']) ? 'hadir' : $item->status_kehadiran) : 'hadir');
@endphp

@section('title', $edit ? 'Edit Absensi Diwakilkan' : 'Tambah Absensi Diwakilkan')
@section('subtitle', $edit ? 'Ubah data ' . $item->kode_wakil . ' — kode wakil dan jadwal tidak dapat diubah' : 'Catat kehadiran akun lain yang belum absen')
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
                        <div>Kode wakil dibuat otomatis, contoh <b>WK-NA-001</b> (WK - singkatan nama yang diwakili - nomor urut). Kehadiran tercatat di riwayat absensi akun yang diwakili dengan keterangan <b>Diwakilkan oleh {{ auth()->user()->nama }}</b>.</div>
                    </div>
                    @endif

                    <div class="rf-group">
                        <label class="rf-label" for="kategori"><i class="ti ti-category"></i> Kategori Kegiatan</label>
                        <select id="kategori" class="rf-input" required @disabled($edit)>
                            <option value="">— Pilih kategori kegiatan —</option>
                            @foreach (\App\Models\JadwalPengajian::KATEGORI as $nilai => $label)
                                <option value="{{ $nilai }}" @selected($jadwalDipilih?->kategori === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="jadwal_id"><i class="ti ti-calendar-event"></i> Jadwal Pengajian</label>
                        {{-- saat tambah, pilihan disaring sesuai kategori oleh skrip di bawah --}}
                        <select id="jadwal_id" name="jadwal_id" class="rf-input" required @disabled($edit)>
                            @unless ($edit)
                                <option value="">— Pilih jadwal pengajian —</option>
                            @endunless
                            @foreach ($jadwal as $j)
                                <option value="{{ $j->id }}" data-kategori="{{ $j->kategori }}" @selected($jadwalDipilih?->id === $j->id)>
                                    {{ $j->nama_pengajian }} — {{ $j->tanggal->translatedFormat('d M Y') }} ({{ $j->jam('absensi_mulai') }}-{{ $j->jam('absensi_selesai') }})
                                </option>
                            @endforeach
                        </select>
                        @unless ($edit)
                            <p id="infoJadwal" class="mt-1 text-sm opacity-80" @if ($jadwal->isNotEmpty()) hidden @endif>Belum ada jadwal aktif yang waktu absensinya masih terbuka.</p>
                        @endunless
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="{{ $edit ? 'nama_lengkap' : 'user_id' }}"><i class="ti ti-user" style="color:#0ea5e9"></i> Nama Lengkap (yang diwakili)</label>
                        @if ($edit)
                            <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $item->nama_lengkap) }}" required minlength="3" maxlength="150"
                                class="rf-input" autocomplete="off" @readonly($item->absensi_id)>
                        @else
                            <select id="user_id" name="user_id" class="rf-input" required>
                                <option value="">— Pilih nama lengkap —</option>
                            </select>
                            <p id="infoAkun" class="mt-1 text-sm opacity-80">Pilih jadwal terlebih dahulu. Hanya akun yang belum absen yang ditampilkan.</p>
                        @endif
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="jamKehadiran"><i class="ti ti-clock"></i> Jam Kehadiran</label>
                        {{-- hanya tampilan; jam yang disimpan selalu jam server saat form dikirim --}}
                        <input type="text" id="jamKehadiran" class="rf-input" value="-" readonly
                            data-detik="{{ now()->secondsSinceMidnight() }}" data-tersimpan="{{ $edit ? $item->jam_absensi?->format('H:i:s') : '' }}">
                        <p class="mt-1 text-sm opacity-80">Terisi otomatis saat disimpan. Izin dan Sakit tidak memiliki jam kehadiran.</p>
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

            const jam = document.getElementById('jamKehadiran');
            let dialihkan = false; // Hadir diganti Izin karena absensi belum dibuka

            // jam berjalan mengikuti jam server, seperti Form Absensi; data yang sudah Hadir memakai jam tersimpan
            const detikAwal = Number(jam.dataset.detik), mulai = performance.now();
            function tampilkanJam() {
                if (status.value !== 'hadir') { jam.value = '-'; return; }
                if (jam.dataset.tersimpan) { jam.value = jam.dataset.tersimpan; return; }
                const detik = Math.floor(detikAwal + (performance.now() - mulai) / 1000) % 86400;
                jam.value = [detik / 3600, detik / 60 % 60, detik % 60].map((n) => String(Math.floor(n)).padStart(2, '0')).join(':');
            }

            // Hadir hanya bila waktu absensi dibuka; keterangan wajib untuk Izin / Sakit
            function aturStatus() {
                const dibuka = !jadwal.value || buka[jadwal.value];
                status.querySelector('option[value="hadir"]').disabled = !dibuka;
                if (!dibuka && status.value === 'hadir') { status.value = 'izin'; dialihkan = true; }
                else if (dibuka && dialihkan) { status.value = 'hadir'; dialihkan = false; }
                infoHadir.classList.toggle('hidden', dibuka);

                const wajib = status.value !== 'hadir';
                keterangan.required = wajib;
                wajibKet.classList.toggle('hidden', !wajib);
                tampilkanJam();
            }

            @unless ($edit)
            const akun = @json($akun);
            const kategori = document.getElementById('kategori');
            const nama = document.getElementById('user_id');
            const infoJadwal = document.getElementById('infoJadwal'), infoAkun = document.getElementById('infoAkun');
            const semuaJadwal = [...jadwal.querySelectorAll('option[data-kategori]')];

            // Nama Lengkap: akun yang belum absen pada jadwal terpilih
            function isiAkun(terpilih) {
                const daftar = akun[jadwal.value] || [];
                nama.length = 1;
                daftar.forEach((a) => nama.add(new Option(a.nama + ' (' + a.kode_pengguna + ')', a.id)));
                nama.value = daftar.some((a) => String(a.id) === terpilih) ? terpilih : '';
                infoAkun.textContent = !jadwal.value ? 'Pilih jadwal terlebih dahulu. Hanya akun yang belum absen yang ditampilkan.'
                    : daftar.length ? daftar.length + ' akun belum absen pada jadwal ini.'
                    : 'Semua akun pada jadwal ini sudah tercatat absen.';
            }

            // Kategori menyaring jadwal; bila hanya ada satu jadwal, langsung terpilih
            function saringJadwal(terpilih) {
                const cocok = semuaJadwal.filter((o) => o.dataset.kategori === kategori.value);
                jadwal.length = 1;
                cocok.forEach((o) => jadwal.add(o));
                jadwal.value = cocok.some((o) => o.value === terpilih) ? terpilih : (cocok.length === 1 ? cocok[0].value : '');
                if (semuaJadwal.length) {
                    infoJadwal.hidden = cocok.length > 0;
                    infoJadwal.textContent = kategori.value ? 'Tidak ada jadwal aktif untuk kategori ini.' : 'Pilih kategori kegiatan terlebih dahulu.';
                }
            }

            kategori.addEventListener('change', () => { saringJadwal(''); isiAkun(''); aturStatus(); });
            jadwal.addEventListener('change', () => isiAkun(nama.value));
            saringJadwal(jadwal.value);
            isiAkun(@json((string) old('user_id')));
            @endunless

            jadwal.addEventListener('change', aturStatus);
            status.addEventListener('change', () => { dialihkan = false; aturStatus(); });
            aturStatus();
            setInterval(tampilkanJam, 1000);
        })();
    </script>
@endpush
