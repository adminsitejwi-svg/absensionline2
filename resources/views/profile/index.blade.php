@extends('layouts.app')

@section('title', 'Profile')
@section('subtitle', 'Data akun Anda dan pendaftaran wajah (Face ID)')
@section('icon', 'ti-user-circle')

@push('head')
    @unless ($faceTemplate)
        <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/dist/face-api.js"></script>
        @vite('resources/js/wajah.js')
    @endunless
@endpush

@php
    $inisial = collect(explode(' ', trim($user->nama)))->filter()->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
    $input = 'w-full rounded-lg border px-3 py-2.5 text-sm';
    $btnMata = "const i=this.previousElementSibling;const t=i.type==='password';i.type=t?'text':'password';this.firstElementChild.className='ti '+(t?'ti-eye':'ti-eye-off');";
@endphp

@section('content')
    @php
        // pop up dibuka lagi bila simpan gagal; tab mengikuti form yang error
        $errorPassword = $errors->hasAny(['password_lama', 'password']);
        $errorData = $errors->hasAny(['nama', 'no_hp']);
        $tabAwal = $errorPassword ? 'password' : 'data';
        $info = [
            ['ti-id-badge-2', 'Kode pengguna', $user->kode_pengguna ?? '-'],
            ['ti-circle-check', 'Status akun', $user->status ? 'Aktif' : 'Nonaktif'],
            ['ti-calendar-plus', 'Bergabung', $user->created_at?->translatedFormat('d F Y') ?? '-'],
        ];
        if (! $user->isAdministrator()) {
            $info[] = ['ti-calendar-event', 'Jadwal diikuti', $jumlahJadwal];
            $info[] = ['ti-clipboard-check', 'Total kehadiran', $user->absensi_count];
            $info[] = ['ti-clock-check', 'Hadir / Terlambat', ($rekap['hadir'] ?? 0) . ' / ' . ($rekap['terlambat'] ?? 0)];
            $info[] = ['ti-notes', 'Izin / Sakit', ($rekap['izin'] ?? 0) . ' / ' . ($rekap['sakit'] ?? 0)];
        }
        $info[] = ['ti-face-id', 'Wajah didaftarkan', $faceTemplate?->registered_at?->translatedFormat('d M Y, H:i') ?? '-'];
    @endphp

    {{-- ===== Kartu profil (memanjang) ===== --}}
    <section class="db-card pf-kartu overflow-hidden">
        <div class="pf-sampul pf-sampul-lebar">
            <button type="button" class="pf-edit" onclick="bukaEditProfile('data')" title="Edit profile & ganti password" aria-label="Edit profile & ganti password">
                <i class="ti ti-user-edit"></i>
            </button>
        </div>

        <div class="pf-isi">
            <div class="pf-identitas">
                <div class="pf-avatar">{{ $inisial }}</div>
                <div class="min-w-0">
                    <h2 class="truncate text-xl font-bold">{{ $user->nama }}</h2>
                    <p class="truncate text-sm text-slate-500"><i class="ti ti-phone"></i> {{ $user->no_hp ?? 'Nomor telepon belum diisi' }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <span class="db-badge is-aktif"><i class="ti {{ $user->isAdministrator() ? 'ti-shield-lock' : 'ti-user' }}"></i> {{ $user->isAdministrator() ? 'Administrator' : 'Jamaah' }}</span>
                        @if ($faceTemplate?->status)
                            <span class="db-badge is-aktif"><i class="ti ti-face-id"></i> Face ID aktif</span>
                        @else
                            <span class="db-badge is-merah"><i class="ti ti-face-id-error"></i> Face ID belum terdaftar</span>
                        @endif
                    </div>
                </div>
            </div>

            <dl class="pf-stat">
                @foreach ($info as [$ikon, $label, $nilai])
                    <div>
                        <dt><i class="ti {{ $ikon }}"></i> {{ $label }}</dt>
                        <dd>{{ $nilai }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ===== Face ID ===== --}}
    <section id="face-id" class="db-card mt-6 scroll-mt-24 p-6">
        <h3 class="mb-1 flex items-center gap-2 font-bold"><i class="ti ti-face-id text-xl"></i> Face ID</h3>

        @if ($faceTemplate)
            <div class="mt-4 flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-3xl text-emerald-700"><i class="ti ti-circle-check"></i></div>
                <div class="flex-1">
                    <p class="font-semibold">Wajah Anda sudah terdaftar</p>
                    <p class="text-sm text-slate-500">Didaftarkan pada {{ $faceTemplate->registered_at->translatedFormat('d F Y, H:i') }}. Jika wajah sulit dikenali, hapus Face ID lalu daftarkan wajah Anda kembali.</p>
                </div>
                <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                    <a href="{{ route(\App\Http\Controllers\User\AbsensiController::rute($user) . 'index') }}" class="flex-1 whitespace-nowrap rounded-lg bg-blue-600 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-700"><i class="ti ti-scan"></i> Ke Halaman Absensi</a>
                    <form method="POST" action="{{ route('profile.wajah.destroy') }}" class="flex-1"
                        onsubmit="return confirm('Hapus Face ID Anda?\n\nSetelah dihapus Anda harus mendaftarkan wajah kembali sebelum bisa absen. Data absensi yang sudah tercatat tidak ikut terhapus.')">
                        @csrf @method('DELETE')
                        <button class="w-full whitespace-nowrap rounded-lg bg-red-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-red-700"><i class="ti ti-trash"></i> Hapus Face ID</button>
                    </form>
                </div>
            </div>
        @else
            <p class="mb-4 text-sm text-slate-500">Daftarkan wajah satu kali agar dapat melakukan absensi dengan Face ID.</p>
            <div id="daftarWajah" data-url="{{ route('profile.wajah.store') }}" data-sampel="{{ $jumlahSampel }}"
                class="grid gap-6 lg:grid-cols-5">
                <div class="lg:col-span-3">
                    @include('user.partials.kamera')
                    <div class="mx-auto mt-4 h-2 max-w-xl overflow-hidden rounded-full bg-slate-200">
                        <div id="progress" class="h-full w-0 bg-emerald-500 transition-all"></div>
                    </div>
                    <div id="status" class="mx-auto mt-4 max-w-xl rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-700">
                        Centang persetujuan lalu tekan "Mulai Pendaftaran Wajah".
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <ol class="list-inside list-decimal space-y-1 text-sm text-slate-600">
                        <li>Pastikan ruangan cukup terang dan wajah tidak tertutup (masker/kacamata hitam).</li>
                        <li>Posisikan wajah tepat di dalam oval (oval berubah hijau), lalu tetap diam sejenak.</li>
                        <li>Sistem mengambil {{ $jumlahSampel }} sampel wajah secara otomatis lalu menyimpannya.</li>
                    </ol>

                    <label class="mt-5 flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm">
                        <input type="checkbox" id="persetujuan" class="mt-1">
                        <span>Saya menyetujui data biometrik wajah saya (berupa kode angka, bukan foto) disimpan dan digunakan hanya untuk keperluan absensi pengajian.</span>
                    </label>

                    <button id="btnMulai" type="button" disabled
                        class="mt-5 w-full rounded-lg bg-blue-600 py-3 font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Mulai Pendaftaran Wajah
                    </button>
                </div>
            </div>
        @endif
    </section>

    {{-- ===== Pop up Edit Profile & Ganti Password ===== --}}
    <div id="modalProfile" class="fixed inset-0 z-[2000] {{ $errorData || $errorPassword ? 'flex' : 'hidden' }} items-center justify-center bg-black/50 p-4"
        data-tab="{{ $tabAwal }}">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-hidden flex flex-col">
            <div class="flex items-center justify-between px-5 py-4 bg-primary-500 text-white">
                <h3 class="font-semibold flex items-center gap-2" style="color:#fff !important"><i class="ti ti-user-edit"></i> Edit Profile</h3>
                <button type="button" onclick="tutupEditProfile()" class="hover:opacity-80" aria-label="Tutup"><i class="ti ti-x text-xl"></i></button>
            </div>

            <div class="pf-tab" role="tablist">
                <button type="button" data-tab-btn="data" onclick="pilihTabProfile('data')"><i class="ti ti-user"></i> Data Akun</button>
                <button type="button" data-tab-btn="password" onclick="pilihTabProfile('password')"><i class="ti ti-lock"></i> Ganti Password</button>
            </div>

            <div class="overflow-y-auto custom-scroll p-5">
                @if ($errorData || $errorPassword)
                    <div class="mb-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <i class="ti ti-alert-circle text-lg leading-5"></i>
                        <div>{{ $errors->first() }}</div>
                    </div>
                @endif

                {{-- tab Data Akun --}}
                <form method="POST" action="{{ route('profile.update') }}" class="space-y-3" data-tab-isi="data">
                    @csrf @method('PUT')
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Nama Lengkap</label>
                        <input type="text" name="nama" value="{{ old('nama', $user->nama) }}" required maxlength="150" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Nomor Telepon</label>
                        <input type="tel" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" required maxlength="20" inputmode="tel" placeholder="Contoh: 081234567890" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Role</label>
                        <input type="text" value="{{ $user->isAdministrator() ? 'Administrator' : 'Jamaah' }}" disabled class="{{ $input }} opacity-70">
                    </div>
                    <button class="w-full rounded-lg bg-blue-600 py-2.5 text-sm font-medium text-white hover:bg-blue-700"><i class="ti ti-device-floppy"></i> Simpan Perubahan</button>
                </form>

                {{-- tab Ganti Password --}}
                <form method="POST" action="{{ route('profile.password') }}" class="hidden space-y-3" data-tab-isi="password">
                    @csrf @method('PUT')
                    @foreach (['password_lama' => ['Password Lama', 'current-password'], 'password' => ['Password Baru (min. 8 karakter)', 'new-password'], 'password_confirmation' => ['Konfirmasi Password Baru', 'new-password']] as $nama => [$label, $auto])
                        <div>
                            <label class="mb-1 block text-xs font-semibold">{{ $label }}</label>
                            <div class="relative">
                                <input type="password" name="{{ $nama }}" required autocomplete="{{ $auto }}" class="{{ $input }} pr-11">
                                <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-lg opacity-70 hover:opacity-100"
                                    onclick="{{ $btnMata }}" aria-label="Tampilkan / sembunyikan password"><i class="ti ti-eye-off"></i></button>
                            </div>
                        </div>
                    @endforeach
                    <button class="w-full rounded-lg bg-blue-600 py-2.5 text-sm font-medium text-white hover:bg-blue-700"><i class="ti ti-key"></i> Ganti Password</button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function pilihTabProfile(tab) {
            document.querySelectorAll('#modalProfile [data-tab-isi]').forEach(el => el.classList.toggle('hidden', el.dataset.tabIsi !== tab));
            document.querySelectorAll('#modalProfile [data-tab-btn]').forEach(el => el.classList.toggle('aktif', el.dataset.tabBtn === tab));
        }

        function bukaEditProfile(tab) {
            const m = document.getElementById('modalProfile');
            pilihTabProfile(tab || 'data');
            m.classList.remove('hidden');
            m.classList.add('flex');
        }

        function tutupEditProfile() {
            const m = document.getElementById('modalProfile');
            m.classList.add('hidden');
            m.classList.remove('flex');
        }

        document.getElementById('modalProfile').addEventListener('click', function(e) {
            if (e.target === this) tutupEditProfile();
        });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupEditProfile(); });

        // tab awal (setelah simpan gagal, tab yang error langsung terbuka)
        pilihTabProfile(document.getElementById('modalProfile').dataset.tab);
    </script>
@endpush
