<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', '3 Berkah Esteh')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        a[href], button:not(:disabled) { cursor: pointer; }
        button:disabled { cursor: not-allowed; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="bg-halaman text-ink antialiased min-h-screen flex flex-col">

    {{-- Topbar --}}
    <header class="bg-green-900 text-white border-b border-green-800 px-3 sm:px-5 h-16 flex items-center justify-between gap-2 sticky top-0 z-50 shadow-xs">
        <div class="flex items-center gap-2.5 min-w-0">
            @hasSection('tombol_kembali')
                @yield('tombol_kembali')
            @endif
            <span class="w-9 h-9 rounded-xl bg-green-800 border border-green-700 flex items-center justify-center shrink-0" aria-hidden="true">
                <svg class="w-5 h-5 text-aksen" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10l-1 11a2 2 0 01-2 2H10a2 2 0 01-2-2L7 7zm2-4h6m-3 0v4"/>
                </svg>
            </span>
            <div class="min-w-0">
                <p class="font-bold text-sm sm:text-base leading-tight text-white truncate">3 Berkah Esteh Desa dan Kletikan</p>
                <p class="text-xs text-green-300 hidden sm:block truncate">Mode Kasir · Sewon, Bantul</p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <div class="hidden md:flex items-center gap-2.5 px-3 py-1.5 rounded-xl bg-green-800/80 border border-green-700">
                <span class="w-7 h-7 rounded-full bg-primary text-white text-xs font-bold flex items-center justify-center shrink-0" aria-hidden="true">
                    {{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}
                </span>
                <div class="leading-tight">
                    <p class="text-xs font-semibold text-white truncate max-w-[140px]">{{ auth()->user()->nama }}</p>
                    <p class="text-[11px] text-green-300">{{ ucfirst(auth()->user()->peran) }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="min-h-11 px-3.5 rounded-xl border border-green-700 bg-green-800/60 hover:bg-bahaya hover:border-bahaya text-green-100 hover:text-white text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    {{-- Konten --}}
    <main class="{{ View::hasSection('main_class') ? View::yieldContent('main_class') : 'flex-1 overflow-auto pb-20' }}">
        @if (session('pesan_sukses'))
            <div role="status" class="max-w-5xl mx-auto px-4 mt-3">
                <div class="px-4 py-3 bg-primary-soft border border-green-200 text-ink rounded-2xl text-sm font-medium">
                    {{ session('pesan_sukses') }}
                </div>
            </div>
        @endif
        @if (session('pesan_error'))
            <div role="alert" class="max-w-5xl mx-auto px-4 mt-3">
                <div class="px-4 py-3 bg-red-50 border border-red-200 text-bahaya rounded-2xl text-sm font-medium">
                    {{ session('pesan_error') }}
                </div>
            </div>
        @endif

        @yield('konten')
    </main>

    {{-- Bottom Nav --}}
    <nav aria-label="Navigasi utama kasir" class="fixed bottom-0 left-0 right-0 bg-white border-t border-green-200 flex z-50">
        @yield('bottom_nav')
    </nav>

</body>
</html>
