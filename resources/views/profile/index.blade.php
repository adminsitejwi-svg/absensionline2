@extends('layouts.app')

@section('title', 'Profile')
@section('subtitle', 'Data akun dan password Anda')
@section('icon', 'ti-user-circle')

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
            $info[] = ['ti-clock-check', 'On Time / Terlambat', ($rekap['hadir'] ?? 0) . ' / ' . ($rekap['terlambat'] ?? 0)];
            $info[] = ['ti-notes', 'Izin / Sakit', ($rekap['izin'] ?? 0) . ' / ' . ($rekap['sakit'] ?? 0)];
        }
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
