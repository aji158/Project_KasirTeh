<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Admin | 3 Berkah Esteh')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-icon.svg') }}">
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
@php
    $penggunaAdmin = auth()->user();
    $tabAkunAktif = ($errors->has('password_lama') || $errors->has('password_baru') || request('tab') === 'profil')
        ? 'profil'
        : 'kasir';

    $grupNav = [
        [
            'label' => 'OPERASIONAL',
            'items' => [
                [
                    'label' => 'Laporan',
                    'href' => route('admin.laporan'),
                    'aktif' => request()->routeIs('admin.laporan'),
                    'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
                ],
                [
                    'label' => 'Transaksi',
                    'href' => route('admin.transaksi'),
                    'aktif' => request()->routeIs('admin.transaksi'),
                    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
                ],
                [
                    'label' => 'Stok',
                    'href' => route('admin.stok'),
                    'aktif' => request()->routeIs('admin.stok'),
                    'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                ],
            ],
        ],
        [
            'label' => 'KATALOG',
            'items' => [
                [
                    'label' => 'Menu & Resep',
                    'href' => route('admin.menu'),
                    'aktif' => request()->routeIs('admin.menu'),
                    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                ],
                [
                    'label' => 'Promo',
                    'href' => route('admin.promo'),
                    'aktif' => request()->routeIs('admin.promo'),
                    'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
                ],
            ],
        ],
        [
            'label' => 'PENGGUNA & LOYALITAS',
            'items' => [
                [
                    'label' => 'Akun Kasir',
                    'href' => route('admin.akun', ['tab' => 'kasir']),
                    'aktif' => request()->routeIs('admin.akun') && $tabAkunAktif === 'kasir',
                    'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                ],
                [
                    'label' => 'Member',
                    'href' => route('admin.member'),
                    'aktif' => request()->routeIs('admin.member'),
                    'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'label' => 'Profil Admin',
                    'href' => route('admin.akun', ['tab' => 'profil']),
                    'aktif' => request()->routeIs('admin.akun') && $tabAkunAktif === 'profil',
                    'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                ],
            ],
        ],
    ];

    $navBawahMobile = [
        ['label' => 'Laporan', 'href' => route('admin.laporan'), 'aktif' => request()->routeIs('admin.laporan'), 'icon' => $grupNav[0]['items'][0]['icon']],
        ['label' => 'Transaksi', 'href' => route('admin.transaksi'), 'aktif' => request()->routeIs('admin.transaksi'), 'icon' => $grupNav[0]['items'][1]['icon']],
        ['label' => 'Stok', 'href' => route('admin.stok'), 'aktif' => request()->routeIs('admin.stok'), 'icon' => $grupNav[0]['items'][2]['icon']],
        ['label' => 'Menu', 'href' => route('admin.menu'), 'aktif' => request()->routeIs('admin.menu', 'admin.promo'), 'icon' => $grupNav[1]['items'][0]['icon']],
        ['label' => 'Member', 'href' => route('admin.member'), 'aktif' => request()->routeIs('admin.member'), 'icon' => $grupNav[2]['items'][1]['icon']],
    ];
@endphp
<body
    x-data="{ drawerTerbuka: false }"
    @keydown.escape.window="drawerTerbuka = false"
    class="bg-halaman text-ink antialiased min-h-screen flex flex-col"
>
    {{-- Sidebar Desktop (lg+) --}}
    <aside aria-label="Navigasi samping admin" class="hidden lg:flex lg:flex-col lg:w-64 lg:fixed lg:inset-y-0 lg:left-0 bg-green-900 text-white border-r border-green-800 z-40">
        <div class="h-16 px-5 border-b border-green-800 flex items-center gap-3 shrink-0">
            <img
                src="{{ asset('images/logo-icon.svg') }}"
                alt="Logo 3 Berkah Esteh"
                width="36"
                height="36"
                class="w-9 h-9 rounded-xl shrink-0 object-contain ring-1 ring-green-700/70"
            >
            <div class="min-w-0">
                <p class="font-bold text-sm leading-tight text-white truncate">3 Berkah Esteh</p>
                <p class="text-xs text-green-300 truncate">Panel Admin</p>
            </div>
        </div>

        <nav aria-label="Menu utama admin" class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
            @foreach ($grupNav as $grup)
                <div>
                    <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-green-300">
                        {{ $grup['label'] }}
                    </p>
                    <ul class="space-y-1">
                        @foreach ($grup['items'] as $item)
                            <li>
                                <a href="{{ $item['href'] }}"
                                    @if ($item['aktif']) aria-current="page" @endif
                                    class="min-h-11 px-3 rounded-xl flex items-center gap-3 text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen {{ $item['aktif']
                                        ? 'bg-primary text-white font-semibold shadow-xs'
                                        : 'text-green-100 hover:bg-green-800 hover:text-white font-medium' }}">
                                    <svg class="w-5 h-5 shrink-0 {{ $item['aktif'] ? 'text-aksen' : 'text-green-300' }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                                    </svg>
                                    <span class="flex-1 truncate">{{ $item['label'] }}</span>
                                    @if ($item['aktif'])
                                        <span class="w-1.5 h-4 rounded-full bg-aksen shrink-0" aria-hidden="true"></span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="p-3 border-t border-green-800 space-y-2 shrink-0">
            <div class="px-3 py-2 rounded-xl bg-green-800/70 flex items-center gap-3">
                <span class="w-9 h-9 rounded-full bg-primary text-white text-sm font-bold flex items-center justify-center shrink-0" aria-hidden="true">
                    {{ strtoupper(substr($penggunaAdmin->nama, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-white truncate">{{ $penggunaAdmin->nama }}</p>
                    <p class="text-xs text-green-300 truncate">{{ $penggunaAdmin->username }}</p>
                </div>
            </div>

            <div class="flex gap-2">
                <a href="{{ route('landing') }}"
                    class="flex-1 min-h-11 px-3 inline-flex items-center justify-center rounded-xl border border-green-700 text-xs font-semibold text-green-100 hover:bg-green-800 hover:text-white transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                    Halaman Publik
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="min-h-11 px-3.5 inline-flex items-center justify-center rounded-xl bg-green-800 hover:bg-bahaya text-xs font-semibold text-white transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Drawer Mobile (< lg) --}}
    <div id="admin-drawer" x-show="drawerTerbuka" x-cloak class="lg:hidden fixed inset-0 z-50 flex" role="dialog" aria-modal="true" aria-label="Menu navigasi admin">
        <div class="fixed inset-0 bg-green-900/70" @click="drawerTerbuka = false" aria-hidden="true"></div>
        <div class="relative w-72 max-w-[85vw] bg-green-900 text-white h-full flex flex-col shadow-xl">
            <div class="h-14 px-4 border-b border-green-800 flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <img
                        src="{{ asset('images/logo-icon.svg') }}"
                        alt="Logo 3 Berkah Esteh"
                        width="32"
                        height="32"
                        class="w-8 h-8 rounded-lg shrink-0 object-contain ring-1 ring-green-700/70"
                    >
                    <div class="min-w-0">
                        <p class="font-bold text-sm text-white truncate">3 Berkah Esteh</p>
                        <p class="text-xs text-green-300 truncate">{{ $penggunaAdmin->nama }} · Admin</p>
                    </div>
                </div>
                <button type="button" @click="drawerTerbuka = false" aria-label="Tutup menu navigasi"
                    class="w-11 h-11 rounded-xl text-green-100 hover:bg-green-800 inline-flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                    &times;
                </button>
            </div>

            <nav aria-label="Navigasi mobile admin" class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                @foreach ($grupNav as $grup)
                    <div>
                        <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-green-300">
                            {{ $grup['label'] }}
                        </p>
                        <ul class="space-y-1">
                            @foreach ($grup['items'] as $item)
                                <li>
                                    <a href="{{ $item['href'] }}" @click="drawerTerbuka = false"
                                        @if ($item['aktif']) aria-current="page" @endif
                                        class="min-h-11 px-3 rounded-xl flex items-center gap-3 text-sm transition {{ $item['aktif']
                                            ? 'bg-primary text-white font-semibold'
                                            : 'text-green-100 hover:bg-green-800 hover:text-white font-medium' }}">
                                        <svg class="w-5 h-5 shrink-0 {{ $item['aktif'] ? 'text-aksen' : 'text-green-300' }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                                        </svg>
                                        <span class="flex-1 truncate">{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            <div class="p-3 border-t border-green-800 flex gap-2 shrink-0">
                <a href="{{ route('landing') }}"
                    class="flex-1 min-h-11 px-3 inline-flex items-center justify-center rounded-xl border border-green-700 text-xs font-semibold text-green-100 hover:bg-green-800 transition">
                    Halaman Publik
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="min-h-11 px-4 inline-flex items-center justify-center rounded-xl bg-bahaya hover:bg-red-600 text-xs font-semibold text-white transition">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Wrapper Konten Utama --}}
    <div class="lg:pl-64 flex-1 flex flex-col min-w-0">
        {{-- Topbar Mobile (< lg) --}}
        <header class="lg:hidden sticky top-0 z-40 h-14 bg-green-900 text-white border-b border-green-800 px-3 flex items-center justify-between gap-2 shadow-sm">
            <button
                type="button"
                @click="drawerTerbuka = true"
                :aria-expanded="drawerTerbuka.toString()"
                aria-controls="admin-drawer"
                class="min-h-11 px-3 inline-flex items-center gap-2 rounded-xl hover:bg-green-800 text-sm font-semibold text-white transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen"
            >
                <svg class="w-5 h-5 text-aksen" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
                <span>Menu</span>
            </button>

            <span class="inline-flex items-center gap-2 min-w-0">
                <img
                    src="{{ asset('images/logo-icon.svg') }}"
                    alt="Logo 3 Berkah Esteh"
                    width="28"
                    height="28"
                    class="w-7 h-7 rounded-lg shrink-0 object-contain ring-1 ring-green-700/70"
                >
                <span class="font-bold text-sm tracking-tight text-white truncate">3 Berkah Esteh</span>
            </span>

            <a href="{{ route('admin.akun', ['tab' => 'profil']) }}"
                class="min-h-11 px-3 inline-flex items-center justify-center rounded-xl hover:bg-green-800 text-xs font-semibold text-green-100 transition">
                Profil
            </a>
        </header>

        {{-- Topbar Desktop (lg+) --}}
        <header class="hidden lg:flex sticky top-0 z-30 h-14 bg-white border-b border-gray-200 px-6 items-center justify-between gap-4">
            <p class="text-sm font-semibold text-ink truncate">
                @yield('judul_topbar', 'Panel Admin 3 Berkah Esteh')
            </p>
            <div class="flex items-center gap-3 text-xs text-gray-600">
                <span>Sewon, Bantul</span>
                <span aria-hidden="true" class="text-gray-300">|</span>
                <span class="font-semibold text-ink">{{ $penggunaAdmin->nama }}</span>
            </div>
        </header>

        {{-- Konten --}}
        <main class="flex-1 min-w-0 pb-24 lg:pb-8">
            @if (session('pesan_sukses'))
                <div role="status" class="max-w-7xl mx-auto px-4 lg:px-6 pt-4">
                    <div class="px-4 py-3 bg-primary-soft border border-green-200 text-green-800 rounded-xl text-sm font-medium">
                        {{ session('pesan_sukses') }}
                    </div>
                </div>
            @endif
            @if (session('pesan_error'))
                <div role="alert" class="max-w-7xl mx-auto px-4 lg:px-6 pt-4">
                    <div class="px-4 py-3 bg-red-50 border border-red-200 text-bahaya rounded-xl text-sm font-medium">
                        {{ session('pesan_error') }}
                    </div>
                </div>
            @endif

            @yield('konten')
        </main>
    </div>

    {{-- Bottom Nav Mobile (< lg) --}}
    <nav aria-label="Navigasi cepat admin" class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-gray-200 flex">
        @foreach ($navBawahMobile as $item)
            <a href="{{ $item['href'] }}"
                @if ($item['aktif']) aria-current="page" @endif
                class="flex-1 min-h-14 py-1.5 flex flex-col items-center justify-center gap-0.5 text-xs font-semibold transition {{ $item['aktif'] ? 'text-primary' : 'text-gray-600 hover:text-ink' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                </svg>
                <span>{{ $item['label'] }}</span>
                @if ($item['aktif'])
                    <span class="w-5 h-0.5 bg-primary rounded-full" aria-hidden="true"></span>
                @endif
            </a>
        @endforeach
    </nav>
</body>
</html>
