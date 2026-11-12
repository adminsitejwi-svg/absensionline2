<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">

    <div class="bg-white shadow-xl rounded-2xl p-8 w-full max-w-md">

        <h1 class="text-2xl font-bold text-center">
            Lupa Password?
        </h1>

        <p class="text-center text-slate-500 text-sm mt-2 mb-6">
            Masukkan email untuk menerima tautan reset password.
        </p>

        @if (session('success'))
            <div class="bg-green-100 text-green-700 p-3 rounded-lg mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST">
            @csrf

            <label class="block text-sm font-medium mb-2">
                Email Terdaftar
            </label>

            <input type="email" name="email" required value="{{ old('email') }}" placeholder="Masukkan email"
                class="w-full border rounded-lg px-4 py-3 mb-5">

            <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700">
                Kirim Link Reset
            </button>
        </form>

        <a href="{{ route('login') }}" class="block text-center text-blue-600 mt-5 text-sm">
            Kembali ke Login
        </a>

    </div>

</body>

</html>
