<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">

    <div class="bg-white shadow-xl rounded-2xl p-8 w-full max-w-md">

        <h1 class="text-2xl font-bold text-center mb-6">
            Buat Password Baru
        </h1>

        @if ($errors->any())
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <label class="block text-sm font-medium mb-2">
                Email
            </label>

            <input type="email" name="email" value="{{ old('email', $email) }}" required
                class="w-full border rounded-lg px-4 py-3 mb-4">

            <label class="block text-sm font-medium mb-2">
                Password Baru
            </label>

            <input type="password" name="password" required class="w-full border rounded-lg px-4 py-3 mb-4">

            <label class="block text-sm font-medium mb-2">
                Konfirmasi Password
            </label>

            <input type="password" name="password_confirmation" required
                class="w-full border rounded-lg px-4 py-3 mb-6">

            <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg">
                Simpan Password Baru
            </button>
        </form>

    </div>

</body>

</html>
