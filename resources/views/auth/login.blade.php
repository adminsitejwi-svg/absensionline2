<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Absensi Pengajian</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">

        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-slate-800">
                Absensi Pengajian
            </h1>
            <p class="text-sm text-slate-500 mt-2">
                Silakan masuk ke akun Anda
            </p>
        </div>

        @if (session('success'))
            <div class="bg-green-100 text-green-700 p-3 rounded-lg mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.process') }}" method="POST">
            @csrf

            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">
                    Email
                </label>

                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full border rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 outline-none"
                    placeholder="Masukkan email">
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">
                    Password
                </label>

                <div class="relative">
                    <input type="password" name="password" id="password" required
                        class="w-full border rounded-lg px-4 py-3 pr-12 focus:ring-2 focus:ring-blue-500 outline-none"
                        placeholder="Masukkan password">

                    <button type="button" onclick="togglePassword()" class="absolute right-4 top-3 text-slate-500"
                        aria-label="Tampilkan password">
                        <span id="eyeIcon">👁</span>
                    </button>
                </div>
            </div>

            <div class="flex justify-between items-center mb-6 text-sm">
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="remember" value="1">
                    Ingat saya
                </label>

                <a href="{{ route('password.request') }}" class="text-blue-600 hover:underline">
                    Lupa Password?
                </a>
            </div>

            <button type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-lg">
                Login
            </button>
        </form>

        <p class="text-center text-sm mt-6 text-slate-600">
            Belum mempunyai akun?
            <a href="{{ route('register') }}" class="text-blue-600 font-semibold">
                Register
            </a>
        </p>

    </div>

    <script>
        function togglePassword() {
            const password = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');

            if (password.type === 'password') {
                password.type = 'text';
                icon.textContent = '🙈';
            } else {
                password.type = 'password';
                icon.textContent = '👁';
            }
        }
    </script>

</body>

</html>
