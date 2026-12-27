<!DOCTYPE html>
<html lang="id" class="landing-snap">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>3 Berkah Esteh Desa dan Kletikan</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-icon.svg') }}">
    <meta name="description" content="Kedai 3 Berkah Esteh Desa dan Kletikan di Pendowoharjo, Sewon, Bantul. Lihat menu es teh, susu, kletikan, snack, promo aktif hari ini, dan jam operasional.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        html { scroll-behavior: smooth; }
        a[href], button:not(:disabled) { cursor: pointer; }
        button:disabled { cursor: not-allowed; }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .hero-showcase, .hero-showcase-glow { transition: none !important; }
            .hero-anim-exit-next, .hero-anim-enter-next, .hero-anim-exit-prev, .hero-anim-enter-prev, .hero-thumb-pop { animation: none !important; }
            .reveal-siap [data-reveal] { opacity: 1; transform: none; transition: none; }
        }
    </style>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
@php
    $pengguna = auth()->user();
    $urlDashboard = $pengguna
        ? route($pengguna->peran === 'admin' ? 'admin.laporan' : 'kasir.pos')
        : null;
    $adaHeroFoto = file_exists(public_path('images/hero-esteh.jpg'));
    $bulanId = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $fmtTanggal = fn ($t) => $t ? $t->day.' '.$bulanId[$t->month - 1].' '.$t->year : null;
    $daftarKategori = ['semua' => 'Semua Menu'] + \App\Models\Menu::KATEGORI;
    $deskripsiKategori = [
        'semua'        => 'Jelajahi seluruh menu kedai',
        'TEA SERIES'   => 'Racikan es teh segar & klasik',
        'SIGNATURE'    => 'Varian creamy pilihan kedai',
        'MACCHIATO'    => 'Foam lembut di atas minuman',
        'FRUIT SERIES' => 'Segar rasa buah tropis',
        'KLETIKAN'     => 'Camilan renyah kemasan praktis',
        'SNACK'        => 'Gorengan & jajanan hangat',
    ];
    $jumlahPerKategori = $menu->groupBy('kategori')->map->count();
    $daftarMenuJs = $menu->map(fn ($item) => [
        'id' => $item->id,
        'nama' => $item->nama,
        'kategori' => $item->kategori,
    ])->values();
    $grupMenu = \App\Models\Menu::kelompokkan($menu);
    $daftarFaq = [
        [
            'tanya' => 'Bagaimana cara mengumpulkan dan menukar poin member?',
            'jawab' => 'Setiap belanja Rp3.000 bernilai 1 poin member dan tercatat otomatis saat pembayaran di kasir kedai. Poin dapat dikumpulkan atau ditukar langsung di kasir sebagai potongan harga (kelipatan 10 poin = Rp3.000) maupun menu gratis pilihan sesuai katalog di halaman Cek Poin Member.',
        ],
        [
            'tanya' => 'Metode pembayaran apa saja yang diterima di kedai?',
            'jawab' => 'Kedai melayani pembayaran Tunai dan QRIS secara langsung di meja kasir tanpa minimum transaksi untuk pembayaran tunai.',
        ],
        [
            'tanya' => 'Bagaimana syarat dan ketentuan penggunaan promo?',
            'jawab' => 'Promo yang tampil di halaman ini berlaku di kasir sesuai syarat minimum belanja atau jumlah item masing-masing promo. Berlaku satu promo per transaksi.',
        ],
        [
            'tanya' => 'Di mana lokasi kedai dan kapan jam operasionalnya?',
            'jawab' => 'Kedai kami berlokasi di Baru, Banyon, Pendowoharjo, Kec. Sewon, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55185. Buka setiap hari pukul 09.00 - 21.00 WIB.',
        ],
    ];

    $konfigShowcase = [
        [
            'nama' => 'Teh Original',
            'kode' => 'Ori',
            'tema' => 'ori',
            'tagline' => 'Segar alami, harga bersahabat.',
        ],
        [
            'nama' => 'Signature Matcha',
            'kode' => 'Matcha',
            'tema' => 'matcha',
            'tagline' => 'Matcha creamy pekat, lembut di tiap tegukan.',
        ],
        [
            'nama' => 'Mango Fruit',
            'kode' => 'Mango',
            'tema' => 'mango',
            'tagline' => 'Manis segar mangga matang untuk hari terik.',
        ],
        [
            'nama' => 'Choco Macchiato',
            'kode' => 'Choco',
            'tema' => 'choco',
            'tagline' => 'Cokelat kental dengan foam krim lembut di atasnya.',
        ],
        [
            'nama' => 'Strawberry Fruit',
            'kode' => 'Berry',
            'tema' => 'berry',
            'tagline' => 'Segar asam manis stroberi yang langsung menyegarkan.',
        ],
    ];

    $menuByNama = $menu->keyBy(fn ($item) => mb_strtolower(trim($item->nama)));
    $varianShowcase = [];
    foreach ($konfigShowcase as $cfg) {
        $cocok = $menuByNama->get(mb_strtolower($cfg['nama']));
        if ($cocok && $cocok->gambar) {
            $varianShowcase[] = [
                'kode' => $cfg['kode'],
                'nama' => $cocok->nama,
                'seri' => \App\Models\Menu::KATEGORI[$cocok->kategori] ?? $cocok->kategori,
                'harga' => 'Rp'.number_format($cocok->harga, 0, ',', '.'),
                'gambar' => asset('storage/'.$cocok->gambar),
                'tagline' => $cfg['tagline'],
                'tema' => $cfg['tema'],
            ];
        }
    }
    if (empty($varianShowcase)) {
        $temaUrut = ['ori', 'matcha', 'mango', 'choco', 'berry'];
        foreach ($menu->whereNotNull('gambar')->take(5)->values() as $idx => $item) {
            $varianShowcase[] = [
                'kode' => explode(' ', trim($item->nama))[0] ?: 'Menu',
                'nama' => $item->nama,
                'seri' => \App\Models\Menu::KATEGORI[$item->kategori] ?? $item->kategori,
                'harga' => 'Rp'.number_format($item->harga, 0, ',', '.'),
                'gambar' => asset('storage/'.$item->gambar),
                'tagline' => 'Disajikan segar setiap hari di 3 Berkah Esteh.',
                'tema' => $temaUrut[$idx % count($temaUrut)],
            ];
        }
    }

    $heroUtama = $varianShowcase[0] ?? [
        'kode' => 'Ori',
        'nama' => '3 Berkah Esteh',
        'seri' => 'KEDAI ESTEH & KLETIKAN',
        'harga' => $menu->isNotEmpty() ? 'Mulai Rp'.number_format($menu->min('harga'), 0, ',', '.') : 'Harga Bersahabat',
        'gambar' => $adaHeroFoto ? asset('images/hero-esteh.jpg') : asset('images/logo-icon.svg'),
        'tagline' => 'Segar alami, harga bersahabat.',
        'tema' => 'ori',
    ];
    $heroBerikut = $varianShowcase[1] ?? null;
    $punyaMultiShowcase = count($varianShowcase) > 1;

    $daftarSeksi = [
        ['id' => 'top', 'label' => 'Unggulan'],
        ['id' => 'menu', 'label' => 'Menu'],
        ['id' => 'promo', 'label' => 'Promo & Lokasi'],
        ['id' => 'faq', 'label' => 'FAQ & Info'],
    ];
@endphp
<body
    x-data="landingPage(@js($daftarMenuJs), @js($varianShowcase))"
    @keydown.escape.window="menuMobileTerbuka = false"
    @keydown.arrow-right.window="navigasiKeyboardShowcase('next', $event)"
    @keydown.arrow-left.window="navigasiKeyboardShowcase('prev', $event)"
    @scroll.window="perbaruiNavSticky()"
    class="bg-white text-ink antialiased min-h-screen flex flex-col"
>
    {{-- Floating Sticky Nav (muncul halus saat scroll melewati hero) --}}
    <div
        x-show="navStickyMuncul"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-3"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-3"
        class="fixed top-3 inset-x-0 z-40 px-3 sm:px-6 pointer-events-none"
    >
        <div class="max-w-6xl mx-auto pointer-events-auto rounded-full bg-green-900/95 backdrop-blur-md text-white border border-white/15 shadow-lg px-3 sm:px-4 h-14 flex items-center justify-between gap-3">
            <a href="#top" class="min-h-11 inline-flex items-center gap-2 font-bold text-sm sm:text-base tracking-tight text-white rounded-full px-1.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                <img
                    src="{{ asset('images/logo-icon.svg') }}"
                    alt="Logo 3 Berkah Esteh"
                    width="40"
                    height="44"
                    class="w-10 h-11 object-contain shrink-0 drop-shadow-xs"
                >
                <span>3 Berkah Esteh</span>
            </a>

            <nav aria-label="Navigasi cepat" class="hidden md:flex items-center gap-1">
                @foreach ($daftarSeksi as $s)
                    <a
                        href="#{{ $s['id'] }}"
                        :class="seksiAktif === '{{ $s['id'] }}' ? 'bg-white text-ink font-semibold' : 'text-green-100 hover:text-aksen font-medium'"
                        class="min-h-10 px-3.5 inline-flex items-center text-sm rounded-full transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen"
                    >
                        {{ $s['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('member.index') }}"
                    class="min-h-10 px-3.5 sm:px-4 inline-flex items-center justify-center rounded-full bg-white hover:bg-primary-soft text-ink text-xs sm:text-sm font-bold whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                    Cek Poin
                </a>
                @if ($urlDashboard)
                    <a href="{{ $urlDashboard }}"
                        class="hidden sm:inline-flex min-h-10 px-3.5 items-center justify-center rounded-full border border-white/25 text-xs sm:text-sm font-semibold text-white hover:bg-white/15 whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="hidden sm:inline-flex min-h-10 px-3.5 items-center justify-center rounded-full border border-white/25 text-xs sm:text-sm font-semibold text-white hover:bg-white/15 whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        Login Karyawan
                    </a>
                @endif
                <button type="button"
                    @click="menuMobileTerbuka = !menuMobileTerbuka"
                    :aria-expanded="menuMobileTerbuka.toString()"
                    aria-controls="nav-mobile-drawer"
                    aria-label="Buka menu navigasi"
                    class="md:hidden min-h-11 px-3 inline-flex items-center justify-center gap-1.5 rounded-full border border-white/25 text-xs font-semibold text-white hover:bg-white/15 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                    <span>Menu</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Indikator Dot Navigasi Vertikal di Sisi Kanan (Desktop lg+) --}}
    <nav
        aria-label="Indikator halaman"
        class="hidden lg:flex fixed right-4 top-1/2 -translate-y-1/2 z-40 flex-col items-center gap-2 py-2.5 px-1.5 rounded-full bg-white/90 backdrop-blur-sm border border-gray-200/90 shadow-md"
    >
        @foreach ($daftarSeksi as $s)
            <a
                href="#{{ $s['id'] }}"
                aria-label="Ke bagian {{ $s['label'] }}"
                title="{{ $s['label'] }}"
                :aria-current="seksiAktif === '{{ $s['id'] }}' ? 'true' : null"
                class="group relative w-6 h-6 flex items-center justify-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            >
                <span
                    :class="seksiAktif === '{{ $s['id'] }}' ? 'h-5 w-2 bg-primary' : 'h-2 w-2 bg-gray-300 group-hover:bg-primary/60'"
                    class="rounded-full transition-all duration-200"
                    aria-hidden="true"
                ></span>
                <span class="pointer-events-none opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100 absolute right-8 px-2.5 py-1 rounded-lg bg-ink text-white text-xs font-semibold whitespace-nowrap shadow-sm transition-opacity duration-150">
                    {{ $s['label'] }}
                </span>
            </a>
        @endforeach
    </nav>

    {{-- Tombol Cepat Kembali ke Atas (Desktop, muncul saat bukan di Hero) --}}
    <a
        href="#top"
        x-show="navStickyMuncul"
        x-cloak
        aria-label="Kembali ke paling atas"
        class="hidden lg:inline-flex fixed right-4 bottom-5 z-40 w-11 h-11 rounded-full bg-primary hover:bg-primary-hover text-white shadow-lg items-center justify-center transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen"
    >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/>
        </svg>
    </a>

    {{-- Mobile Drawer Overlay --}}
    <div
        id="nav-mobile-drawer"
        x-show="menuMobileTerbuka"
        x-cloak
        class="fixed inset-0 z-50 md:hidden"
        role="dialog"
        aria-modal="true"
        aria-label="Menu navigasi mobile"
    >
        <div
            @click="menuMobileTerbuka = false"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-ink/60"
        ></div>
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-4"
            class="relative mx-3 mt-3 rounded-3xl bg-green-900 text-white border border-white/15 p-5 shadow-2xl"
        >
            <div class="flex items-center justify-between gap-3 pb-4 border-b border-white/15">
                <span class="font-bold text-base text-white">3 Berkah Esteh</span>
                <button type="button"
                    @click="menuMobileTerbuka = false"
                    aria-label="Tutup menu navigasi"
                    class="w-11 h-11 inline-flex items-center justify-center rounded-full border border-white/25 text-white hover:bg-white/15 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
            <nav aria-label="Navigasi mobile" class="mt-3 flex flex-col gap-1">
                @foreach ($daftarSeksi as $s)
                    <a href="#{{ $s['id'] }}" @click="menuMobileTerbuka = false" class="min-h-11 px-3 flex items-center rounded-xl text-sm font-medium text-green-100 hover:bg-white/10 hover:text-white">{{ $s['label'] }}</a>
                @endforeach
            </nav>
            <div class="mt-4 pt-4 border-t border-white/15 flex flex-col gap-2.5">
                <a href="{{ route('member.index') }}"
                    class="min-h-11 px-4 flex items-center justify-center rounded-full bg-white text-ink text-sm font-bold hover:bg-primary-soft transition">
                    Cek Poin Member
                </a>
                @if ($urlDashboard)
                    <a href="{{ $urlDashboard }}"
                        class="min-h-11 px-4 flex items-center justify-center rounded-full border border-white/30 text-sm font-semibold text-white hover:bg-white/15 transition">
                        Kembali ke Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="min-h-11 px-4 flex items-center justify-center rounded-full border border-white/30 text-sm font-semibold text-white hover:bg-white/15 transition">
                        Login Karyawan
                    </a>
                @endif
            </div>
        </div>
    </div>

    <main class="flex-1">
        {{-- ===== LAYAR 1: HERO SHOWCASE (Full-Bleed 100vh) ===== --}}
        <section
            id="top"
            data-snap-section="top"
            data-hero-tema="{{ $heroUtama['tema'] }}"
            :data-hero-tema="temaAktif"
            aria-label="Showcase Menu Unggulan 3 Berkah Esteh"
            class="hero-showcase relative w-full min-h-[100svh] lg:h-screen lg:snap-start overflow-hidden text-white flex flex-col"
        >
            <div class="hero-showcase-glow absolute inset-0 pointer-events-none" aria-hidden="true"></div>

            <div class="relative z-10 w-full max-w-7xl mx-auto flex-1 flex flex-col justify-between px-5 sm:px-8 lg:pl-10 lg:pr-16 py-5 sm:py-7 lg:py-7">
                {{-- Integrated Header Bar --}}
                <header class="relative z-20 grid grid-cols-[1fr_auto] lg:grid-cols-[1fr_auto_1fr] items-center gap-3">
                    <a href="#top" class="min-h-11 inline-flex items-center gap-2.5 text-white font-bold text-sm sm:text-base tracking-tight justify-self-start whitespace-nowrap rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        <img
                            src="{{ asset('images/logo-icon.svg') }}"
                            alt="Logo 3 Berkah Esteh"
                            width="52"
                            height="56"
                            class="w-12 h-13 sm:w-14 sm:h-15 object-contain shrink-0 drop-shadow-sm"
                        >
                        <span>3 Berkah Esteh</span>
                    </a>

                    <nav aria-label="Navigasi utama" class="hidden lg:inline-flex items-center gap-1 p-1.5 rounded-full bg-black/25 border border-white/15 backdrop-blur-sm">
                        <a href="#top" class="min-h-10 px-4 rounded-full inline-flex items-center text-xs font-semibold bg-white text-ink transition">Unggulan</a>
                        <a href="#menu" class="min-h-10 px-4 rounded-full inline-flex items-center text-xs font-semibold text-white/90 hover:bg-white/15 hover:text-white transition">Menu</a>
                        <a href="#promo" class="min-h-10 px-4 rounded-full inline-flex items-center text-xs font-semibold text-white/90 hover:bg-white/15 hover:text-white transition">Promo &amp; Lokasi</a>
                        <a href="#faq" class="min-h-10 px-4 rounded-full inline-flex items-center text-xs font-semibold text-white/90 hover:bg-white/15 hover:text-white transition">FAQ</a>
                    </nav>

                    <div class="justify-self-end flex items-center gap-2">
                        @if ($urlDashboard)
                            <a href="{{ $urlDashboard }}"
                                class="hidden sm:inline-flex min-h-11 px-4 items-center justify-center rounded-xl border border-white/30 bg-white/10 hover:bg-white/20 text-xs sm:text-sm font-semibold text-white whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                                class="hidden sm:inline-flex min-h-11 px-4 items-center justify-center rounded-xl border border-white/30 bg-white/10 hover:bg-white/20 text-xs sm:text-sm font-semibold text-white whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                Login Karyawan
                            </a>
                        @endif
                        <button type="button"
                            @click="menuMobileTerbuka = !menuMobileTerbuka"
                            :aria-expanded="menuMobileTerbuka.toString()"
                            aria-controls="nav-mobile-drawer"
                            aria-label="Buka menu navigasi"
                            class="lg:hidden min-h-11 px-3.5 inline-flex items-center justify-center gap-1.5 rounded-xl border border-white/30 bg-white/10 hover:bg-white/20 text-xs sm:text-sm font-semibold text-white whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                            </svg>
                            <span>Menu</span>
                        </button>
                    </div>
                </header>

                {{-- 3-Column Showcase Body --}}
                <div class="relative z-10 flex-1 grid grid-cols-1 lg:grid-cols-[minmax(265px,1fr)_minmax(290px,1.05fr)_minmax(315px,1fr)] items-center gap-5 lg:gap-6 py-4">
                    {{-- Left Column --}}
                    <div class="order-2 lg:order-1 flex flex-col items-center lg:items-start text-center lg:text-left gap-3.5 lg:gap-4 relative z-15">
                        @if ($punyaMultiShowcase)
                            <div class="inline-flex items-center gap-2.5">
                                <button type="button"
                                    @click="prevShowcase()"
                                    aria-label="Minuman sebelumnya"
                                    class="w-11 h-11 rounded-full border border-white/30 bg-black/25 hover:bg-white/20 active:scale-95 text-white inline-flex items-center justify-center transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                                    </svg>
                                </button>
                                <button type="button"
                                    @click="nextShowcase()"
                                    aria-label="Minuman berikutnya"
                                    class="w-11 h-11 rounded-full border border-white/30 bg-black/25 hover:bg-white/20 active:scale-95 text-white inline-flex items-center justify-center transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </button>
                            </div>
                        @endif

                        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-[1.08] text-white">
                            Segarnya Es Teh
                            <span class="block text-aksen mt-1">Racikan Setiap Hari</span>
                        </h1>

                        <p class="text-sm sm:text-base leading-relaxed text-white/85 max-w-sm">
                            Teh racikan khas desa yang diseduh segar setiap pagi bersama aneka kletikan dan snack harian di Pendowoharjo, Sewon, Bantul.
                        </p>

                        <div class="flex flex-wrap items-center justify-center lg:justify-start gap-2.5 pt-1">
                            <a href="#menu"
                                class="min-h-12 px-6 inline-flex items-center justify-center gap-2 rounded-full bg-white hover:bg-primary-soft active:scale-95 text-ink text-sm font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                <span>Lihat {{ $menu->count() > 0 ? $menu->count().' ' : '' }}Menu</span>
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </a>
                            <a href="{{ route('member.index') }}"
                                class="min-h-12 px-5 inline-flex items-center justify-center rounded-full border border-white/30 bg-white/10 hover:bg-white/20 active:scale-95 text-white text-sm font-semibold whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                Cek Poin Member
                            </a>
                        </div>
                    </div>

                    {{-- Center Column: Curved-Arc Product Showcase --}}
                    <div
                        class="order-1 lg:order-2 relative h-[255px] lg:h-[390px] flex items-center justify-center select-none"
                        @touchstart.passive="mulaiGeser($event)"
                        @touchend.passive="selesaiGeser($event)"
                        aria-live="polite"
                    >
                        <div class="hero-ground-shadow absolute bottom-2 lg:bottom-6 left-1/2 -translate-x-1/2 w-40 lg:w-56 h-6 rounded-full pointer-events-none z-1" aria-hidden="true"></div>
                        <div x-ref="slotOut" class="absolute inset-0 flex items-center justify-center pointer-events-none z-5"></div>
                        <div x-ref="slotIn" class="absolute inset-0 flex items-center justify-center pointer-events-none z-5">
                            <div class="hero-drink-figure">
                                <img
                                    src="{{ $heroUtama['gambar'] }}"
                                    alt="{{ $heroUtama['nama'] }}"
                                    width="300"
                                    height="300"
                                    fetchpriority="high"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- Right Column --}}
                    <div class="order-3 flex flex-col items-center lg:items-end text-center lg:text-right gap-4 relative z-15">
                        <div
                            :class="infoMemudar ? 'opacity-25' : 'opacity-100'"
                            class="flex flex-col items-center lg:items-end gap-1 transition-opacity duration-200"
                        >
                            <span class="text-xs font-bold uppercase tracking-wider text-aksen" x-text="aktifItem.seri">
                                {{ $heroUtama['seri'] }}
                            </span>
                            <p class="text-xl font-bold text-white leading-snug" x-text="aktifItem.nama">
                                {{ $heroUtama['nama'] }}
                            </p>
                            <p class="text-3xl sm:text-4xl font-extrabold text-white tabular-nums leading-none mt-0.5" x-text="aktifItem.harga">
                                {{ $heroUtama['harga'] }}
                            </p>
                            <p class="text-xs text-white/75 mt-1">
                                Tersedia di kasir · Tunai &amp; QRIS
                            </p>
                        </div>

                        @if ($punyaMultiShowcase)
                            <div class="flex flex-col items-center lg:items-end gap-2">
                                <span class="text-xs font-medium text-white/80">Pilih varian unggulan:</span>
                                <div role="tablist" aria-label="Pilih varian minuman unggulan" class="flex flex-wrap lg:flex-nowrap items-center justify-center lg:justify-end gap-1.5">
                                    @foreach ($varianShowcase as $idx => $v)
                                        <button
                                            type="button"
                                            role="tab"
                                            @click="pilihVarian({{ $idx }})"
                                            :aria-selected="(indeksAktif === {{ $idx }}).toString()"
                                            :class="indeksAktif === {{ $idx }}
                                                ? 'bg-white text-ink border-white'
                                                : 'bg-black/25 text-white border-white/30 hover:bg-white/15'"
                                            class="min-w-11 h-11 px-2.5 sm:px-3 rounded-full border text-xs font-bold whitespace-nowrap active:scale-95 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen"
                                        >
                                            {{ $v['kode'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Hero Footer Row (Quick Info + Tagline + Next Preview) --}}
                <div class="relative z-20 pt-3 border-t border-white/15 grid grid-cols-1 lg:grid-cols-3 items-center lg:items-end gap-3.5">
                    <div class="text-xs text-white/85 leading-relaxed text-center lg:text-left">
                        <span class="font-semibold text-white">Buka setiap hari, 09.00 - 21.00 WIB</span>
                        <span class="block text-white/75">{{ $menu->count() }} menu · {{ $promoAktif->count() }} promo aktif · Tunai &amp; QRIS</span>
                    </div>

                    <p class="text-sm font-medium text-white/90 text-center leading-snug" x-text="aktifItem.tagline">
                        {{ $heroUtama['tagline'] }}
                    </p>

                    @if ($punyaMultiShowcase && $heroBerikut)
                        <button
                            type="button"
                            @click="nextShowcase()"
                            aria-label="Lihat varian minuman berikutnya"
                            class="justify-self-center lg:justify-self-end inline-flex items-center gap-3 py-2 pr-2.5 pl-4 rounded-2xl border border-white/20 bg-black/25 hover:bg-white/15 hover:border-white/40 active:scale-95 text-white text-right transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen"
                        >
                            <div>
                                <span class="block text-[11px] font-semibold text-aksen">Berikutnya</span>
                                <strong class="block text-xs sm:text-sm font-bold text-white mt-0.5" x-text="berikutItem.nama">
                                    {{ $heroBerikut['nama'] }}
                                </strong>
                            </div>
                            <div x-ref="nextThumb" class="w-14 h-14 rounded-xl overflow-hidden border border-white/25 shadow-md shrink-0">
                                <img
                                    src="{{ $heroBerikut['gambar'] }}"
                                    :src="berikutItem.gambar"
                                    alt=""
                                    width="56"
                                    height="56"
                                    class="w-full h-full object-cover object-[50%_62%] block"
                                >
                            </div>
                        </button>
                    @else
                        <div></div>
                    @endif
                </div>
            </div>
        </section>

        {{-- ===== LAYAR 2: KATALOG MENU (Full-Screen Terkunci · Sidebar Kategori Kiri + Scroll Menu Kanan) ===== --}}
        <section
            id="menu"
            data-snap-section="menu"
            aria-label="Menu Favorit Kedai"
            class="w-full bg-white lg:h-screen lg:snap-start flex flex-col lg:overflow-hidden border-b border-gray-100"
        >
            <div class="w-full max-w-7xl mx-auto lg:h-full flex flex-col px-5 sm:px-8 lg:pl-10 lg:pr-16 py-8 lg:pt-20 lg:pb-5 min-h-0">
                {{-- Header & Search Bar (kompak agar 2 baris kartu menu tampil utuh) --}}
                <div class="shrink-0 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-primary">Daftar Menu</p>
                            <h2 class="text-xl sm:text-2xl font-bold text-ink tracking-tight">Menu &amp; Kategori Kedai</h2>
                        </div>
                        <p class="text-xs font-semibold text-primary bg-primary-soft border border-green-200 px-3 py-1 rounded-full tabular-nums self-start sm:self-auto shrink-0"
                            x-text="`${jumlahTerlihat()} menu ditampilkan`">
                            {{ $menu->count() }} menu ditampilkan
                        </p>
                    </div>

                    {{-- Search Bar Penuh ala Referensi --}}
                    <div class="relative">
                        <label for="cari-menu-landing" class="sr-only">Cari nama menu kedai</label>
                        <svg class="w-4 h-4 text-gray-500 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                        <input
                            id="cari-menu-landing"
                            type="search"
                            x-model="cariMenu"
                            placeholder="Cari menu es teh, matcha, macchiato, basreng, gorengan..."
                            class="w-full min-h-11 pl-11 pr-11 rounded-full border border-gray-300 bg-white text-sm text-ink placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary transition"
                        >
                        <button
                            type="button"
                            x-show="cariMenu.trim() !== ''"
                            x-cloak
                            @click="cariMenu = ''"
                            aria-label="Hapus pencarian"
                            class="absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full text-gray-500 hover:bg-gray-100 hover:text-ink inline-flex items-center justify-center text-lg leading-none transition"
                        >&times;</button>
                    </div>

                    {{-- Strip Kategori Mobile (< lg) --}}
                    <div role="tablist" aria-label="Filter kategori menu mobile"
                        class="lg:hidden no-scrollbar flex flex-nowrap gap-1.5 overflow-x-auto pb-1">
                        @foreach ($daftarKategori as $kode => $label)
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="(kategoriAktif === '{{ $kode }}').toString()"
                                @click="pilihKategori('{{ $kode }}')"
                                :class="kategoriAktif === '{{ $kode }}'
                                    ? 'bg-green-900 text-white border-green-900'
                                    : 'bg-primary-soft text-ink border-green-200 hover:bg-green-100'"
                                class="min-h-11 px-4 rounded-full border text-xs font-semibold whitespace-nowrap shrink-0 transition"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Area 2 Kolom: Sidebar Kategori Kiri (Diam) + Grid 4 Kolom Kompak Kanan (Scroll Mandiri) --}}
                <div class="flex-1 min-h-0 mt-4 flex flex-col lg:flex-row gap-5 lg:gap-0">
                    {{-- Sidebar Kategori Kiri (Desktop lg+) --}}
                    <aside aria-label="Kategori menu" class="hidden lg:flex lg:w-60 xl:w-64 shrink-0 flex-col border-r border-gray-200 pr-3.5 overflow-y-auto landing-scroll-panel">
                        <div role="tablist" aria-orientation="vertical" class="space-y-1">
                            @foreach ($daftarKategori as $kode => $label)
                                @php
                                    $jml = $kode === 'semua' ? $menu->count() : (int) ($jumlahPerKategori[$kode] ?? 0);
                                @endphp
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="(kategoriAktif === '{{ $kode }}').toString()"
                                    @click="pilihKategori('{{ $kode }}')"
                                    :class="kategoriAktif === '{{ $kode }}'
                                        ? 'border-l-4 border-primary bg-primary-soft text-ink'
                                        : 'border-l-4 border-transparent text-gray-700 hover:bg-gray-50 hover:text-ink'"
                                    class="w-full min-h-11 px-3.5 py-2 rounded-r-xl text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-bold leading-snug">{{ $label }}</span>
                                        <span
                                            :class="kategoriAktif === '{{ $kode }}' ? 'bg-primary text-white' : 'bg-gray-100 text-gray-600'"
                                            class="text-[11px] font-bold px-2 py-0.5 rounded-full tabular-nums shrink-0"
                                        >{{ $jml }}</span>
                                    </div>
                                    <p
                                        x-show="kategoriAktif === '{{ $kode }}'"
                                        class="text-xs text-gray-600 italic mt-0.5 leading-snug"
                                    >{{ $deskripsiKategori[$kode] ?? 'Pilihan menu kedai' }}</p>
                                </button>
                            @endforeach
                        </div>
                    </aside>

                    {{-- Panel Kanan: Daftar 35 Menu Kompak dengan Scroll Mandiri --}}
                    <div class="relative flex-1 min-h-0 flex flex-col">
                        <div
                            x-ref="panelScrollMenu"
                            class="flex-1 min-h-0 lg:overflow-y-auto lg:pl-6 lg:pr-2 landing-scroll-panel"
                        >
                            @if ($menu->isEmpty())
                                <div class="bg-primary-soft border border-green-200 rounded-2xl p-8 text-center">
                                    <h3 class="text-base font-bold text-ink">Daftar menu belum tersedia</h3>
                                    <p class="text-sm text-gray-700 mt-1">Silakan tanyakan pilihan minuman dan camilan yang tersedia langsung kepada kasir.</p>
                                </div>
                            @else
                                <div class="space-y-4 pb-6">
                                    @foreach ($grupMenu as $grup)
                                        <div x-show="grupTerlihat('{{ $grup['kode'] }}')" class="space-y-2.5">
                                            <div class="flex items-center gap-3">
                                                <span class="text-[11px] font-bold tracking-widest uppercase text-primary whitespace-nowrap">
                                                    {{ $grup['label'] }}
                                                </span>
                                                <div class="flex-1 h-px bg-green-200/80" aria-hidden="true"></div>
                                                <span class="text-[11px] text-gray-500 tabular-nums">{{ $grup['items']->count() }} menu</span>
                                            </div>

                                            <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                                                @foreach ($grup['items'] as $m)
                                                    <article
                                                        x-show="menuCocok({{ $m->id }})"
                                                        class="group bg-white hover:bg-primary-soft/50 border border-gray-200 hover:border-green-300 rounded-2xl overflow-hidden flex flex-col transition"
                                                    >
                                                        <div class="relative h-28 sm:h-32 xl:h-34 bg-primary-soft overflow-hidden">
                                                            @if ($m->gambar)
                                                                <img
                                                                    src="{{ asset('storage/'.$m->gambar) }}"
                                                                    alt="{{ $m->nama }}"
                                                                    width="240"
                                                                    height="136"
                                                                    loading="lazy"
                                                                    class="w-full h-full object-cover object-[50%_62%] motion-safe:group-hover:scale-105 transition-transform duration-300"
                                                                >
                                                            @else
                                                                <div class="w-full h-full flex items-center justify-center text-green-300" aria-hidden="true">
                                                                    <svg class="w-9 h-9" fill="currentColor" viewBox="0 0 24 24">
                                                                        <path d="M5 4h14l-1.5 16h-11L5 4zm2.2 2l1.1 12h7.4l1.1-12H7.2z"/>
                                                                    </svg>
                                                                </div>
                                                            @endif

                                                            @if ($m->terlaris)
                                                                <span class="absolute top-2 left-2 bg-aksen text-ink text-[10px] font-bold px-2 py-0.5 rounded-full shadow-xs">
                                                                    Terlaris
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <div class="px-3 py-2.5 flex-1 flex flex-col justify-between gap-1">
                                                            <h3 class="font-bold text-xs sm:text-sm text-ink leading-snug line-clamp-1" title="{{ $m->nama }}">{{ $m->nama }}</h3>
                                                            <p class="font-extrabold text-primary text-xs sm:text-sm tabular-nums">
                                                                Rp{{ number_format($m->harga, 0, ',', '.') }}
                                                            </p>
                                                        </div>
                                                    </article>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div
                                    x-show="jumlahTerlihat() === 0"
                                    x-cloak
                                    class="bg-primary-soft border border-green-200 rounded-2xl p-8 text-center"
                                >
                                    <h3 class="text-base font-bold text-ink">Menu tidak ditemukan</h3>
                                    <p class="text-sm text-gray-700 mt-1">Coba kata kunci lain atau pilih kategori lainnya.</p>
                                    <button
                                        type="button"
                                        @click="cariMenu = ''; pilihKategori('semua')"
                                        class="mt-4 min-h-11 px-5 rounded-full bg-green-900 hover:bg-primary text-white text-sm font-semibold transition"
                                    >
                                        Tampilkan Semua Menu
                                    </button>
                                </div>
                            @endif
                        </div>
                        <div aria-hidden="true" class="hidden lg:block pointer-events-none absolute inset-x-0 bottom-0 h-7 bg-gradient-to-t from-white via-white/80 to-transparent"></div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== LAYAR 3: PROMO AKTIF & LOKASI MAPS GABUNG 1 LAYAR PENUH ===== --}}
        <section
            id="promo"
            data-snap-section="promo"
            aria-label="Promo Aktif dan Lokasi Kedai"
            class="w-full bg-primary-soft min-h-[85svh] lg:h-screen lg:snap-start flex flex-col justify-center lg:overflow-hidden"
        >
            <div class="w-full max-w-7xl mx-auto px-5 sm:px-8 lg:pl-10 lg:pr-16 py-12 lg:pt-20 lg:pb-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-stretch">
                    {{-- Kiri: Promo Aktif --}}
                    <div class="lg:col-span-7 flex flex-col justify-center min-h-0">
                        <div data-reveal class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-primary">Penawaran Hari Ini</p>
                                <h2 class="text-2xl sm:text-3xl font-bold text-ink tracking-tight mt-0.5">Promo Aktif di Kasir</h2>
                            </div>
                            <p class="text-xs sm:text-sm text-green-800">
                                @if ($promoAktif->isNotEmpty())
                                    {{ $promoAktif->count() }} promo · 1 promo/transaksi
                                @else
                                    Berlaku langsung di kasir
                                @endif
                            </p>
                        </div>

                        @if ($promoAktif->isEmpty())
                            <div class="bg-white border border-green-200 rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <h3 class="text-base font-bold text-ink">Belum ada promo aktif hari ini</h3>
                                    <p class="text-sm text-gray-700 mt-1">
                                        Penawaran terbaru akan langsung tampil di sini dan bisa dipakai langsung saat transaksi di kasir.
                                    </p>
                                </div>
                                <a href="#menu"
                                    class="min-h-11 px-5 inline-flex items-center justify-center rounded-full bg-green-900 hover:bg-primary text-white text-sm font-semibold shrink-0 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                    Lihat Menu
                                </a>
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 max-h-[56vh] overflow-y-auto landing-scroll-panel pr-1">
                                @foreach ($promoAktif as $p)
                                    @php
                                        $labelJenis = match ($p->jenis) {
                                            'persentase' => 'Diskon Persen',
                                            'nominal' => 'Potongan Harga',
                                            default => 'Gratis Menu',
                                        };
                                        $nilaiPromo = match ($p->jenis) {
                                            'persentase' => 'Diskon '.rtrim(rtrim(number_format((float) $p->nilai, 2, ',', '.'), '0'), ',').'%',
                                            'nominal' => 'Potongan Rp'.number_format((float) $p->nilai, 0, ',', '.'),
                                            default => 'Gratis '.($p->menuGratis->nama ?? 'Menu Pilihan'),
                                        };
                                        $syaratBagian = [];
                                        if ($p->min_total_belanja) {
                                            $syaratBagian[] = 'Min. belanja Rp'.number_format($p->min_total_belanja, 0, ',', '.');
                                        }
                                        if ($p->min_jumlah_item) {
                                            $syaratBagian[] = 'Min. '.$p->min_jumlah_item.' item';
                                        }
                                        $teksSyarat = $syaratBagian ? implode(' · ', $syaratBagian) : 'Tanpa syarat minimum';
                                        $teksPeriode = (! $p->berlaku_dari && ! $p->berlaku_hingga)
                                            ? 'Tanpa batas waktu'
                                            : ($fmtTanggal($p->berlaku_dari) ?? 'Sejak awal').' - '.($fmtTanggal($p->berlaku_hingga) ?? 'tanpa batas');
                                    @endphp
                                    <article data-reveal data-reveal-delay="{{ min($loop->index, 3) }}" class="bg-white border border-green-200 hover:border-green-400/80 rounded-2xl p-4 sm:p-5 flex flex-col justify-between gap-3 transition">
                                        <div>
                                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                                <span class="bg-aksen text-ink text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                                                    {{ $labelJenis }}
                                                </span>
                                                <span class="text-[11px] font-medium text-gray-600">{{ $teksPeriode }}</span>
                                            </div>
                                            <p class="mt-3 text-lg sm:text-xl font-extrabold text-primary leading-snug">
                                                {{ $nilaiPromo }}
                                            </p>
                                            <h3 class="mt-0.5 text-sm font-bold text-ink">{{ $p->nama }}</h3>
                                        </div>
                                        <p class="pt-2.5 border-t border-dashed border-green-200 text-xs text-gray-700">
                                            {{ $teksSyarat }}
                                        </p>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Kanan: Lokasi Kedai & Google Maps --}}
                    <article id="lokasi" data-reveal class="lg:col-span-5 rounded-3xl bg-green-900 text-white p-5 sm:p-6 flex flex-col justify-between gap-4 shadow-md">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-aksen">Lokasi &amp; Maps</p>
                            <h2 class="text-xl sm:text-2xl font-bold text-white tracking-tight mt-1 leading-snug">
                                Kunjungi 3 Berkah Esteh
                            </h2>
                            <address class="not-italic text-xs sm:text-sm text-green-100 mt-1.5 leading-relaxed">
                                Baru, Banyon, Pendowoharjo, Kec. Sewon, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55185
                            </address>
                        </div>

                        {{-- Peta Google Maps --}}
                        <div class="rounded-2xl overflow-hidden border border-white/15 bg-green-800">
                            <iframe
                                title="Peta Lokasi 3 Berkah Esteh Desa dan Kletikan"
                                src="https://maps.google.com/maps?q={{ urlencode('Baru, Banyon, Pendowoharjo, Kec. Sewon, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55185') }}&t=&z=15&ie=UTF8&iwloc=&output=embed"
                                width="480"
                                height="180"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                class="w-full h-40 sm:h-44 block border-0"
                            ></iframe>
                        </div>

                        <dl class="rounded-2xl bg-white/10 border border-white/15 px-4 py-3 divide-y divide-white/15 text-xs sm:text-sm">
                            <div class="pb-2 flex items-center justify-between gap-3">
                                <dt class="text-green-200">Jam Buka</dt>
                                <dd class="font-semibold text-white">Setiap hari, 09.00 - 21.00 WIB</dd>
                            </div>
                            <div class="py-2 flex items-center justify-between gap-3">
                                <dt class="text-green-200">Pembayaran</dt>
                                <dd class="font-semibold text-white">Tunai &amp; QRIS</dd>
                            </div>
                            <div class="pt-2 flex items-center justify-between gap-3">
                                <dt class="text-green-200">Poin Member</dt>
                                <dd class="font-semibold text-white">Rp3.000 = 1 poin</dd>
                            </div>
                        </dl>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode('Baru, Banyon, Pendowoharjo, Kec. Sewon, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55185') }}"
                                target="_blank" rel="noopener noreferrer"
                                class="flex-1 min-h-11 px-4 inline-flex items-center justify-center gap-2 rounded-full bg-white hover:bg-primary-soft active:scale-95 text-ink text-xs sm:text-sm font-bold whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1112 0c0 4.314-6 10-6 10z"/>
                                    <circle cx="12" cy="11" r="2.5"/>
                                </svg>
                                <span>Buka di Google Maps</span>
                            </a>
                            <a href="{{ route('member.index') }}"
                                class="min-h-11 px-4 inline-flex items-center justify-center rounded-full border border-white/30 bg-white/10 hover:bg-white/20 active:scale-95 text-white text-xs sm:text-sm font-semibold whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                Cek Poin
                            </a>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        {{-- ===== LAYAR 5: FAQ & FOOTER GABUNG 1 LAYAR PENUH ===== --}}
        <div
            id="faq"
            data-snap-section="faq"
            class="w-full bg-white lg:min-h-screen lg:snap-start flex flex-col justify-between"
        >
            <section aria-label="Pertanyaan Umum" class="flex-1 flex items-center">
                <div class="w-full max-w-7xl mx-auto px-5 sm:px-8 lg:pl-10 lg:pr-16 py-12 lg:pt-24 lg:pb-10">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 lg:gap-12 items-start">
                        <div data-reveal class="lg:col-span-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Pertanyaan Umum</p>
                            <h2 class="text-2xl sm:text-3xl font-bold text-ink tracking-tight mt-1">Info Pelanggan</h2>
                            <p class="text-sm sm:text-base text-gray-700 mt-2 leading-relaxed">
                                Jawaban singkat seputar poin member, pembayaran di kasir, ketentuan promo, dan lokasi kedai.
                            </p>
                        </div>

                        <div data-reveal data-reveal-delay="1" class="lg:col-span-8 space-y-2.5">
                            @foreach ($daftarFaq as $idx => $item)
                                <div class="bg-white border border-green-200/90 rounded-2xl overflow-hidden">
                                    <h3>
                                        <button
                                            type="button"
                                            @click="toggleFaq({{ $idx }})"
                                            :aria-expanded="(faqTerbuka === {{ $idx }}).toString()"
                                            aria-controls="faq-panel-{{ $idx }}"
                                            class="w-full min-h-13 px-5 py-3.5 flex items-center justify-between gap-4 text-left font-semibold text-sm sm:text-base text-ink hover:bg-primary-soft/60 transition focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary"
                                        >
                                            <span>{{ $item['tanya'] }}</span>
                                            <span
                                                :class="faqTerbuka === {{ $idx }} ? 'rotate-45 bg-green-900 text-white' : 'bg-primary-soft text-primary'"
                                                class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 text-lg font-bold leading-none transition duration-200"
                                                aria-hidden="true"
                                            >+</span>
                                        </button>
                                    </h3>
                                    <div
                                        id="faq-panel-{{ $idx }}"
                                        x-show="faqTerbuka === {{ $idx }}"
                                        x-cloak
                                        x-transition:enter="transition ease-out duration-200"
                                        x-transition:enter-start="opacity-0 -translate-y-1"
                                        x-transition:enter-end="opacity-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-150"
                                        x-transition:leave-start="opacity-100"
                                        x-transition:leave-end="opacity-0"
                                        class="px-5 pb-4 pt-2 text-sm text-gray-700 leading-relaxed border-t border-green-100"
                                    >
                                        {{ $item['jawab'] }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            {{-- Footer Full-Bleed Menutup Layar Terakhir --}}
            <footer class="w-full bg-green-900 text-green-100">
                <div class="w-full max-w-7xl mx-auto px-5 sm:px-8 lg:pl-10 lg:pr-16 py-8 sm:py-10">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-7 lg:gap-10 items-start">
                        <div class="md:col-span-5">
                            <a href="#top" class="inline-flex items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                <img
                                    src="{{ asset('images/logo-icon.svg') }}"
                                    alt="Logo 3 Berkah Esteh Desa dan Kletikan"
                                    width="56"
                                    height="60"
                                    class="w-14 h-15 object-contain shrink-0 drop-shadow-sm"
                                >
                                <div>
                                    <p class="font-bold text-base text-white leading-tight">3 Berkah Esteh</p>
                                    <p class="text-xs text-green-200">Desa dan Kletikan</p>
                                </div>
                            </a>
                            <p class="mt-2.5 text-xs sm:text-sm text-green-200 leading-relaxed max-w-sm">
                                Kedai es teh racikan, susu, kletikan, dan snack harian di Baru, Banyon, Pendowoharjo, Sewon, Bantul.
                            </p>
                        </div>

                        <div class="md:col-span-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-aksen">Navigasi</p>
                            <ul class="mt-2.5 flex flex-wrap md:flex-col gap-x-4 gap-y-0.5 text-sm">
                                <li><a href="#menu" class="min-h-10 inline-flex items-center text-green-100 hover:text-aksen transition">Menu</a></li>
                                <li><a href="#promo" class="min-h-10 inline-flex items-center text-green-100 hover:text-aksen transition">Promo</a></li>
                                <li><a href="#lokasi" class="min-h-10 inline-flex items-center text-green-100 hover:text-aksen transition">Lokasi</a></li>
                                <li><a href="{{ route('member.index') }}" class="min-h-10 inline-flex items-center text-green-100 hover:text-aksen transition">Cek Poin Member</a></li>
                            </ul>
                        </div>

                        <div class="md:col-span-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-aksen">Akses Karyawan</p>
                            <p class="mt-2.5 text-xs sm:text-sm text-green-200 leading-relaxed">
                                Portal kasir dan administrasi kedai untuk karyawan 3 Berkah Esteh.
                            </p>
                            <div class="mt-3.5">
                                @if ($urlDashboard)
                                    <a href="{{ $urlDashboard }}"
                                        class="min-h-11 px-5 inline-flex items-center justify-center rounded-full border border-white/30 bg-white/10 hover:bg-white/20 text-sm font-semibold text-white transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                        Kembali ke Dashboard
                                    </a>
                                @else
                                    <a href="{{ route('login') }}"
                                        class="min-h-11 px-5 inline-flex items-center justify-center rounded-full border border-white/30 bg-white/10 hover:bg-white/20 text-sm font-semibold text-white transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                        Login Karyawan
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-5 border-t border-white/15 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-green-200">
                        <p>&copy; {{ date('Y') }} 3 Berkah Esteh Desa dan Kletikan.</p>
                        <p>Pendowoharjo, Sewon, Bantul, DI Yogyakarta.</p>
                    </div>
                </div>
            </footer>
        </div>
    </main>

    <script>
        function landingPage(daftarMenu, daftarVarian) {
            const varian = Array.isArray(daftarVarian) ? daftarVarian : [];
            const fallbackItem = {
                kode: 'Ori',
                nama: @js($heroUtama['nama']),
                seri: @js($heroUtama['seri']),
                harga: @js($heroUtama['harga']),
                gambar: @js($heroUtama['gambar']),
                tagline: @js($heroUtama['tagline']),
                tema: @js($heroUtama['tema']),
            };

            return {
                menuMobileTerbuka: false,
                navStickyMuncul: false,
                seksiAktif: 'top',
                kategoriAktif: 'semua',
                cariMenu: '',
                faqTerbuka: 0,
                daftarMenu: Array.isArray(daftarMenu) ? daftarMenu : [],
                varian,
                indeksAktif: 0,
                sedangTransisi: false,
                infoMemudar: false,
                temaAktif: (varian[0] || fallbackItem).tema,
                aktifItem: varian[0] || fallbackItem,
                berikutItem: varian[1] || varian[0] || fallbackItem,
                sentuhAwalX: 0,

                init() {
                    this.varian.forEach((v) => {
                        const img = new Image();
                        img.src = v.gambar;
                    });

                    this.perbaruiNavSticky();

                    if ('IntersectionObserver' in window) {
                        const seksiEls = document.querySelectorAll('[data-snap-section]');
                        const seksiObs = new IntersectionObserver((entries) => {
                            entries.forEach((entry) => {
                                if (entry.isIntersecting) {
                                    this.seksiAktif = entry.target.dataset.snapSection;
                                }
                            });
                        }, { threshold: 0.45 });
                        seksiEls.forEach((el) => seksiObs.observe(el));
                    }

                    if (
                        !('IntersectionObserver' in window)
                        || window.matchMedia('(prefers-reduced-motion: reduce)').matches
                    ) {
                        return;
                    }
                    document.documentElement.classList.add('reveal-siap');
                    const elemen = document.querySelectorAll('[data-reveal]');
                    const observer = new IntersectionObserver((entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting) {
                                entry.target.classList.add('sudah-tampil');
                                observer.unobserve(entry.target);
                            }
                        });
                    }, { threshold: 0.05, rootMargin: '0px 0px 80px 0px' });
                    elemen.forEach((el) => observer.observe(el));
                },

                perbaruiNavSticky() {
                    this.navStickyMuncul = window.scrollY > 420;
                },

                buatFigureHtml(item) {
                    const img = document.createElement('img');
                    img.src = item.gambar;
                    img.alt = item.nama;
                    img.width = 300;
                    img.height = 300;

                    const fig = document.createElement('div');
                    fig.className = 'hero-drink-figure';
                    fig.appendChild(img);
                    return fig;
                },

                pindahShowcase(targetIdx, arah) {
                    if (this.varian.length <= 1 || this.sedangTransisi || targetIdx === this.indeksAktif) {
                        return;
                    }
                    this.sedangTransisi = true;

                    const lama = this.varian[this.indeksAktif];
                    const baru = this.varian[targetIdx];
                    this.indeksAktif = targetIdx;
                    this.temaAktif = baru.tema;
                    this.berikutItem = this.varian[(targetIdx + 1) % this.varian.length];

                    this.infoMemudar = true;
                    setTimeout(() => {
                        this.aktifItem = baru;
                        this.infoMemudar = false;
                    }, 120);

                    if (this.$refs.nextThumb) {
                        this.$refs.nextThumb.classList.remove('hero-thumb-pop');
                        void this.$refs.nextThumb.offsetWidth;
                        this.$refs.nextThumb.classList.add('hero-thumb-pop');
                    }

                    const slotOut = this.$refs.slotOut;
                    const slotIn = this.$refs.slotIn;
                    const kurangGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                    if (!slotOut || !slotIn || kurangGerak) {
                        if (slotOut) slotOut.innerHTML = '';
                        if (slotIn) {
                            slotIn.innerHTML = '';
                            slotIn.appendChild(this.buatFigureHtml(baru));
                        }
                        this.sedangTransisi = false;
                        return;
                    }

                    slotOut.innerHTML = '';
                    slotIn.innerHTML = '';

                    const elOut = this.buatFigureHtml(lama);
                    const elIn = this.buatFigureHtml(baru);
                    elOut.classList.add(arah === 'next' ? 'hero-anim-exit-next' : 'hero-anim-exit-prev');
                    elIn.classList.add(arah === 'next' ? 'hero-anim-enter-next' : 'hero-anim-enter-prev');

                    slotOut.appendChild(elOut);
                    slotIn.appendChild(elIn);

                    setTimeout(() => {
                        slotOut.innerHTML = '';
                        elIn.classList.remove('hero-anim-enter-next', 'hero-anim-enter-prev');
                        this.sedangTransisi = false;
                    }, 540);
                },

                nextShowcase() {
                    if (this.varian.length <= 1) return;
                    this.pindahShowcase((this.indeksAktif + 1) % this.varian.length, 'next');
                },

                prevShowcase() {
                    if (this.varian.length <= 1) return;
                    this.pindahShowcase((this.indeksAktif - 1 + this.varian.length) % this.varian.length, 'prev');
                },

                pilihVarian(idx) {
                    if (idx === this.indeksAktif) return;
                    this.pindahShowcase(idx, idx > this.indeksAktif ? 'next' : 'prev');
                },

                navigasiKeyboardShowcase(arah, event) {
                    const tag = event.target?.tagName;
                    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
                    if (window.scrollY > 520) return;
                    if (arah === 'next') this.nextShowcase();
                    else this.prevShowcase();
                },

                mulaiGeser(event) {
                    this.sentuhAwalX = event.changedTouches[0]?.screenX || 0;
                },

                selesaiGeser(event) {
                    const akhirX = event.changedTouches[0]?.screenX || 0;
                    const selisih = akhirX - this.sentuhAwalX;
                    if (Math.abs(selisih) > 40) {
                        if (selisih < 0) this.nextShowcase();
                        else this.prevShowcase();
                    }
                },

                pilihKategori(kode) {
                    this.kategoriAktif = kode;
                    if (this.$refs.panelScrollMenu) {
                        this.$refs.panelScrollMenu.scrollTop = 0;
                    }
                },

                menuCocok(id) {
                    const m = this.daftarMenu.find((item) => item.id === id);
                    if (!m) return false;
                    if (this.kategoriAktif !== 'semua' && m.kategori !== this.kategoriAktif) return false;
                    const q = (this.cariMenu || '').trim().toLowerCase();
                    return q === '' || m.nama.toLowerCase().includes(q);
                },

                grupTerlihat(kodeKategori) {
                    if (this.kategoriAktif !== 'semua' && this.kategoriAktif !== kodeKategori) return false;
                    const q = (this.cariMenu || '').trim().toLowerCase();
                    return this.daftarMenu.some((m) =>
                        m.kategori === kodeKategori
                        && (q === '' || m.nama.toLowerCase().includes(q))
                    );
                },

                jumlahTerlihat() {
                    const q = (this.cariMenu || '').trim().toLowerCase();
                    return this.daftarMenu.filter((m) =>
                        (this.kategoriAktif === 'semua' || m.kategori === this.kategoriAktif)
                        && (q === '' || m.nama.toLowerCase().includes(q))
                    ).length;
                },

                toggleFaq(idx) {
                    this.faqTerbuka = this.faqTerbuka === idx ? null : idx;
                },
            };
        }
    </script>
</body>
</html>
