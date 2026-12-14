@extends('layouts.app')

{{-- Tampilan mengikuti halaman Register User dev.jwi.id (portal-toko3 app/Views/auth/register.php) --}}

@section('title', 'Register User')
@section('subtitle', 'Tambahkan akun jamaah atau administrator baru untuk mengakses sistem')
@section('icon', 'ti-user-plus')
{{-- pesan error ditampilkan di dalam form, bukan di atas halaman --}}
@section('error-di-form', '1')

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    <style>
        /* judul halaman sejajar dengan form (lebar & posisi sama: 760px di tengah) */
        .db-judul {
            max-width: 760px;
            margin-left: auto;
            margin-right: auto;
        }
    </style>
@endpush

@section('content')
    <div class="rfo-page">
        <div class="max-w-[760px] mx-auto">
            <form id="registerForm" action="{{ route('administrator.users.store') }}" method="post" novalidate class="rfo-form">
                @csrf

                <div class="rfo-panel">
                    {{-- error dari server (mis. nama / nomor telepon sudah digunakan) --}}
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

                    <div class="mb-4 flex items-start gap-2 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
                        <i class="ti ti-id-badge-2 text-lg leading-5"></i>
                        <div>Kode pengguna dibuat otomatis, contoh <b>PG-NA-001</b> (PG - singkatan nama lengkap - nomor urut).</div>
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="nama"><i class="ti ti-user"></i> Nama Lengkap</label>
                        <input type="text" id="nama" name="nama" value="{{ old('nama') }}" placeholder="Masukkan nama lengkap" maxlength="150" class="rf-input">
                        <p class="error-msg text-red-500 text-sm mt-1 hidden" data-for="nama"></p>
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="no_hp"><i class="ti ti-phone" style="color:#0ea5e9"></i> Nomor Telepon</label>
                        <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" placeholder="Contoh: 081234567890" maxlength="20" inputmode="tel" class="rf-input">
                        <p class="error-msg text-red-500 text-sm mt-1 hidden" data-for="no_hp"></p>
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="role"><i class="ti ti-shield-lock" style="color:#7c3aed"></i> Daftar Sebagai</label>
                        @if ($roles->isNotEmpty())
                            {{-- role dari halaman Hak Akses; jenis login akun mengikuti role --}}
                            @php $roleAwal = old('role_id', $roles->firstWhere('peran', 'user')?->id); @endphp
                            <select id="role" name="role_id" class="rf-input">
                                @foreach ($roles as $r)
                                    <option value="{{ $r->id }}" @selected((int) $roleAwal === $r->id)>{{ $r->nama }}</option>
                                @endforeach
                            </select>
                        @else
                            <select id="role" name="role" class="rf-input">
                                <option value="user" @selected(old('role', 'user') === 'user')>Jamaah</option>
                                <option value="administrator" @selected(old('role') === 'administrator')>Administrator</option>
                            </select>
                        @endif
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="password"><i class="ti ti-lock" style="color:#d97706"></i> Password</label>
                        <div class="relative">
                            <input type="password" id="password" name="password" placeholder="Masukkan password (min. 8 karakter)" autocomplete="new-password" class="rf-input pr-12">
                            <button type="button" onclick="togglePassword('password','iconPassword')" class="pw-eye" title="Lihat / sembunyikan password">
                                <i id="iconPassword" class="ti ti-eye"></i>
                            </button>
                        </div>
                        <p class="error-msg text-red-500 text-sm mt-1 hidden" data-for="password"></p>
                    </div>

                    <div class="rf-group">
                        <label class="rf-label" for="password_confirmation"><i class="ti ti-lock-check" style="color:#16a34a"></i> Confirm Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password" autocomplete="new-password" class="rf-input">
                        <p class="error-msg text-red-500 text-sm mt-1 hidden" data-for="password_confirmation"></p>
                    </div>

                    <div class="rfo-actions">
                        <button type="submit" class="rfo-btn rfo-btn-blue"><i class="ti ti-user-plus"></i> Daftar</button>
                        <button type="button" onclick="window.location.href='{{ route('administrator.users.index') }}'" class="rfo-btn rfo-btn-gray"><i class="ti ti-arrow-left"></i> Kembali</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            icon.classList.toggle('ti-eye', !tampil);
            icon.classList.toggle('ti-eye-off', tampil);
        }

        function showError(field, message) {
            const input = document.getElementById(field);
            const msg = document.querySelector('.error-msg[data-for="' + field + '"]');
            if (msg) {
                msg.textContent = message;
                msg.classList.remove('hidden');
            }
            if (input) input.classList.add('border-red-500');
        }

        function clearError(field) {
            const input = document.getElementById(field);
            const msg = document.querySelector('.error-msg[data-for="' + field + '"]');
            if (msg) {
                msg.textContent = '';
                msg.classList.add('hidden');
            }
            if (input) input.classList.remove('border-red-500');
        }

        const kolom = ['nama', 'no_hp', 'password', 'password_confirmation'];

        document.getElementById('registerForm').addEventListener('submit', function(e) {
            let valid = true;
            const nama = document.getElementById('nama').value.trim();
            const noHp = document.getElementById('no_hp').value.replace(/[\s.\-()]/g, '');
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('password_confirmation').value;

            // reset semua error dulu
            kolom.forEach(clearError);

            // cek kosong
            if (nama === '') {
                showError('nama', 'Nama lengkap wajib diisi');
                valid = false;
            }
            if (noHp === '') {
                showError('no_hp', 'Nomor telepon wajib diisi');
                valid = false;
            } else if (!/^\+?[0-9]{8,15}$/.test(noHp)) {
                showError('no_hp', 'Nomor telepon hanya angka, 8-15 digit (boleh diawali +)');
                valid = false;
            }
            if (password === '') {
                showError('password', 'Password wajib diisi');
                valid = false;
            } else if (password.length < 8) {
                showError('password', 'Password minimal 8 karakter');
                valid = false;
            }
            if (confirm === '') {
                showError('password_confirmation', 'Konfirmasi password wajib diisi');
                valid = false;
            }

            // cek password cocok (hanya jika keduanya terisi)
            if (password !== '' && confirm !== '' && password !== confirm) {
                showError('password_confirmation', 'Konfirmasi password tidak cocok');
                valid = false;
            }

            // kalau ada yang tidak valid, batalkan submit
            if (!valid) e.preventDefault();
        });

        // hapus pesan error saat user mulai mengetik
        kolom.forEach(function(id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', () => clearError(id));
                el.addEventListener('change', () => clearError(id));
            }
        });
    </script>
@endpush
