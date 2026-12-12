<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', '3 Berkah Esteh')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="bg-[#E8E8E8] min-h-screen flex flex-col">

    {{-- Topbar --}}
    <header class="bg-green-600 text-white px-4 py-3 flex items-center justify-between sticky top-0 z-50 shadow">
        <div class="flex items-center gap-3">
            @hasSection('tombol_kembali')
                @yield('tombol_kembali')
            @else
                <div class="w-8"></div>
            @endif
        </div>

        <span class="font-bold text-sm sm:text-base tracking-wide">3 Berkah Esteh Desa dan Kletikan</span>

        <div class="flex items-center gap-2">
            <span class="text-xs text-green-100 hidden sm:inline">
                {{ auth()->user()->nama }} · {{ ucfirst(auth()->user()->peran) }}
            </span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="bg-white/20 hover:bg-white/30 text-white text-xs font-semibold px-3 py-1.5 rounded-full transition">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    {{-- Konten --}}
    <main class="{{ View::hasSection('main_class') ? View::yieldContent('main_class') : 'flex-1 overflow-auto pb-20' }}">
        @if (session('pesan_sukses'))
            <div class="mx-4 mt-3 px-4 py-3 bg-green-50 border border-green-200 text-green-700 rounded-xl text-sm">
                {{ session('pesan_sukses') }}
            </div>
        @endif
        @if (session('pesan_error'))
            <div class="mx-4 mt-3 px-4 py-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
                {{ session('pesan_error') }}
            </div>
        @endif

        @yield('konten')
    </main>

    {{-- Bottom Nav --}}
    <nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 flex z-50">
        @yield('bottom_nav')
    </nav>

</body>
</html>
