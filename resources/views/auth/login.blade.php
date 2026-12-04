<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login · 3 Berkah Esteh</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center bg-green-50 px-4">

    <div class="bg-white rounded-3xl shadow-sm w-full max-w-sm px-8 py-10">

        {{-- Logo & Nama --}}
        <div class="flex flex-col items-center mb-8">
            <div class="w-20 h-20 rounded-full bg-green-100 flex items-center justify-center mb-4 text-4xl">
                ☕
            </div>
            <h1 class="text-xl font-bold text-gray-800">3 Berkah Esteh</h1>
            <p class="text-sm text-gray-400 mt-0.5">Desa dan Kletikan · Sistem Kasir</p>
        </div>

        {{-- Error --}}
        @if ($errors->any())
            <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-red-600 text-sm rounded-2xl">
                {{ $errors->first() }}
            </div>
        @endif
        @if (session('pesan_error'))
            <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-red-600 text-sm rounded-2xl">
                {{ session('pesan_error') }}
            </div>
        @endif

        {{-- Form --}}
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-green-600 mb-1.5">Username</label>
                <input
                    type="text"
                    name="username"
                    value="{{ old('username') }}"
                    autocomplete="username"
                    class="w-full border border-gray-200 rounded-2xl px-4 py-3 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder-gray-300"
                    placeholder="Masukkan username"
                    required autofocus>
            </div>

            <div>
                <label class="block text-xs font-semibold text-green-600 mb-1.5">Password</label>
                <input
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    class="w-full border border-gray-200 rounded-2xl px-4 py-3 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-transparent"
                    placeholder="••••••••"
                    required>
            </div>

            <button
                type="submit"
                class="w-full bg-green-600 hover:bg-green-700 active:bg-green-800 text-white font-bold py-4 rounded-2xl transition text-sm mt-2">
                Masuk
            </button>
        </form>

    </div>

</body>
</html>
