<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Absensi Pengajian</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">

        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-slate-800">
                Buat Akun
            </h1>
            <p class="text-sm text-slate-500 mt-2">
                Daftar untuk menggunakan sistem absensi
            </p>
        </div>

        @if ($errors->any())
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('register.process') }}" method="POST">
            @csrf

            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">
                    Nama Lengkap
                </label>

                <input type="text" name="nama" value="{{ old('nama') }}" required
                    class="w-full border rounded-lg px-4 py-3" placeholder="Masukkan nama lengkap">
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">
                    Email
                </label>

                <input type="email" name="email" value="{{ old('email') }}" required
                    class="w-full border rounded-lg px-4 py-3" placeholder="Masukkan email">
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">
                    Password
                </label>

                <div class="relative">
                    <input type="password" name="password" id="password" required
                        class="w-full border rounded-lg px-4 py-3 pr-12" placeholder="Minimal 8 karakter">

                    <button type="button" onclick="togglePassword('password','eye1')" class="absolute right-4 top-3">
                        <span id="eye1">👁</span>
                    </button>
                </div>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-medium mb-2">
                    Konfirmasi Password
                </label>

                <div class="relative">
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                        class="w-full border rounded-lg px-4 py-3 pr-12" placeholder="Ulangi password">

                    <button type="button" onclick="togglePassword('password_confirmation','eye2')"
                        class="absolute right-4 top-3">
                        <span id="eye2">👁</span>
                    </button>
                </div>
            </div>

            <button type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-lg">
                Daftar Sekarang
            </button>
        </form>

        <p class="text-center text-sm mt-6">
            Sudah memiliki akun?
            <a href="{{ route('login') }}" class="text-blue-600 font-semibold">
                Login
            </a>
        </p>

    </div>

    <script>
        function togglePassword(id, iconId) {
            const input = document.getElementById(id);
            const icon = document.getElementById(iconId);

            if (input.type === 'password') {
                input.type = 'text';
                icon.textContent = '🙈';
            } else {
                input.type = 'password';
                icon.textContent = '👁';
            }
        }
    </script>

</body>

</html>
