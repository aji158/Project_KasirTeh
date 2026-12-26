<!DOCTYPE html>
<html lang="id">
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
    $daftarKategori = ['semua' => 'Semua'] + \App\Models\Menu::KATEGORI;
    $daftarFaq = [
        [
            'tanya' => 'Bagaimana cara mengumpulkan poin member?',
            'jawab' => 'Setiap belanja Rp3.000 bernilai 1 poin member dan tercatat otomatis saat pembayaran di kasir kedai. Anda dapat mengecek saldo poin atau mendaftar member baru di halaman Cek Poin Member memakai nomor HP.',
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
    $kategoriMenuTersedia = $menu->pluck('kategori')->values()->all();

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

    if (count($varianShowcase) === 0) {
        $temaUrut = ['ori', 'matcha', 'mango', 'choco', 'berry'];
        foreach ($menu->whereNotNull('gambar')->take(5)->values() as $idx => $item) {
            $varianShowcase[] = [
                'kode' => \Illuminate\Support\Str::words($item->nama, 1, ''),
                'nama' => $item->nama,
                'seri' => \App\Models\Menu::KATEGORI[$item->kategori] ?? $item->kategori,
                'harga' => 'Rp'.number_format($item->harga, 0, ',', '.'),
                'gambar' => asset('storage/'.$item->gambar),
                'tagline' => 'Segar setiap hari di kedai 3 Berkah Esteh.',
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
@endphp
<body
    x-data="landingPage(@js($kategoriMenuTersedia), @js($varianShowcase))"
    @keydown.escape.window="menuMobileTerbuka = false"
    @keydown.arrow-right.window="navigasiKeyboardShowcase('next', $event)"
    @keydown.arrow-left.window="navigasiKeyboardShowcase('prev', $event)"
    @scroll.window="perbaruiNavSticky()"
    class="bg-halaman text-ink antialiased min-h-screen flex flex-col"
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
                    width="32"
                    height="32"
                    class="w-8 h-8 rounded-lg object-contain shrink-0 ring-1 ring-white/20"
                >
                <span>3 Berkah Esteh</span>
            </a>

            <nav aria-label="Navigasi cepat" class="hidden md:flex items-center gap-1">
                <a href="#menu" class="min-h-10 px-3.5 inline-flex items-center text-sm font-medium text-green-100 hover:text-aksen rounded-full transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">Menu</a>
                <a href="#promo" class="min-h-10 px-3.5 inline-flex items-center text-sm font-medium text-green-100 hover:text-aksen rounded-full transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">Promo</a>
                <a href="#lokasi" class="min-h-10 px-3.5 inline-flex items-center text-sm font-medium text-green-100 hover:text-aksen rounded-full transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">Lokasi</a>
                <a href="#faq" class="min-h-10 px-3.5 inline-flex items-center text-sm font-medium text-green-100 hover:text-aksen rounded-full transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">FAQ</a>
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
                <a href="#top" @click="menuMobileTerbuka = false" class="min-h-11 px-3 flex items-center rounded-xl text-sm font-medium text-green-100 hover:bg-white/10 hover:text-white">Unggulan</a>
                <a href="#menu" @click="menuMobileTerbuka = false" class="min-h-11 px-3 flex items-center rounded-xl text-sm font-medium text-green-100 hover:bg-white/10 hover:text-white">Menu</a>
                <a href="#promo" @click="menuMobileTerbuka = false" class="min-h-11 px-3 flex items-center rounded-xl text-sm font-medium text-green-100 hover:bg-white/10 hover:text-white">Promo</a>
                <a href="#lokasi" @click="menuMobileTerbuka = false" class="min-h-11 px-3 flex items-center rounded-xl text-sm font-medium text-green-100 hover:bg-white/10 hover:text-white">Lokasi</a>
                <a href="#faq" @click="menuMobileTerbuka = false" class="min-h-11 px-3 flex items-center rounded-xl text-sm font-medium text-green-100 hover:bg-white/10 hover:text-white">FAQ</a>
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

    <main id="top" class="flex-1">
        {{-- ===== HERO SHOWCASE (Curved-Arc Choreography + Integrated Topbar) ===== --}}
        <div class="px-3 pt-3 sm:px-5 sm:pt-4 lg:px-6 lg:pt-5">
            <section
                id="heroShowcase"
                data-hero-tema="{{ $heroUtama['tema'] }}"
                :data-hero-tema="temaAktif"
                aria-label="Showcase Menu Unggulan 3 Berkah Esteh"
                class="hero-showcase relative w-full max-w-7xl mx-auto lg:min-h-[min(680px,calc(100svh-32px))] rounded-[28px] overflow-hidden text-white shadow-xl flex flex-col justify-between p-5 sm:p-7 lg:px-9 lg:py-7"
            >
                <div class="hero-showcase-glow absolute inset-0 pointer-events-none" aria-hidden="true"></div>

                {{-- Integrated Header Bar --}}
                <header class="relative z-20 grid grid-cols-[1fr_auto] lg:grid-cols-[1fr_auto_1fr] items-center gap-3">
                    <a href="#top" class="min-h-11 inline-flex items-center gap-2.5 text-white font-bold text-sm sm:text-base tracking-tight justify-self-start whitespace-nowrap rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        <img
                            src="{{ asset('images/logo-icon.svg') }}"
                            alt="Logo 3 Berkah Esteh"
                            width="36"
                            height="36"
                            class="w-9 h-9 rounded-xl object-contain shrink-0 ring-1 ring-white/25"
                        >
                        <span>3 Berkah Esteh</span>
                    </a>

                    <nav aria-label="Navigasi utama" class="hidden lg:inline-flex items-center gap-1 p-1.5 rounded-full bg-black/25 border border-white/15 backdrop-blur-sm">
                        <a href="#top" class="min-h-10 px-4 rounded-full inline-flex items-center text-xs font-semibold bg-white text-ink transition">Unggulan</a>
                        <a href="#menu" class="min-h-10 px-4 rounded-full inline-flex items-center text-xs font-semibold text-white/90 hover:bg-white/15 hover:text-white transition">Menu</a>
                        <a href="#promo" class="min-h-10 px-4 rounded-full inline-flex items-center text-xs font-semibold text-white/90 hover:bg-white/15 hover:text-white transition">Promo</a>
                        <a href="#lokasi" class="min-h-10 px-4 rounded-full inline-flex items-center text-xs font-semibold text-white/90 hover:bg-white/15 hover:text-white transition">Lokasi</a>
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
                <div class="relative z-10 flex-1 grid grid-cols-1 lg:grid-cols-[minmax(265px,1fr)_minmax(290px,1.05fr)_minmax(315px,1fr)] items-center gap-5 lg:gap-6 py-5 lg:py-4">
                    {{-- Left Column: Arrows + Headline + Copy + CTAs --}}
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

                    {{-- Center Column: Curved-Arc Product Showcase Stage --}}
                    <div
                        class="order-1 lg:order-2 relative h-[255px] lg:h-[400px] flex items-center justify-center select-none"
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

                    {{-- Right Column: Live Price + Variant Pills --}}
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

                {{-- Hero Footer Row: Location + Tagline + Next Preview --}}
                <div class="relative z-20 grid grid-cols-1 lg:grid-cols-3 items-center lg:items-end gap-3.5 pt-2">
                    <p class="text-xs text-white/80 leading-relaxed text-center lg:text-left">
                        Pendowoharjo, Sewon, Bantul<br>
                        Buka setiap hari, 09.00 - 21.00 WIB
                    </p>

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
                            <div x-ref="nextThumb" class="w-16 h-16 rounded-xl overflow-hidden border border-white/25 shadow-md shrink-0">
                                <img
                                    src="{{ $heroBerikut['gambar'] }}"
                                    :src="berikutItem.gambar"
                                    alt=""
                                    width="64"
                                    height="64"
                                    class="w-full h-full object-cover object-[50%_62%] block"
                                >
                            </div>
                        </button>
                    @else
                        <div></div>
                    @endif
                </div>
            </section>
        </div>

        {{-- ===== QUICK INFO BAR (Menjembatani Hero ke Katalog) ===== --}}
        <div class="px-3 sm:px-5 lg:px-6 mt-4">
            <div class="max-w-7xl mx-auto rounded-2xl bg-white border border-green-200/80 px-5 py-4">
                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-0 sm:divide-x sm:divide-green-200/80 text-sm">
                    <div class="sm:pr-6 flex items-center justify-between sm:block">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-primary">Jam Buka</dt>
                        <dd class="font-bold text-ink sm:mt-0.5">Setiap hari, 09.00 - 21.00 WIB</dd>
                    </div>
                    <div class="sm:px-6 flex items-center justify-between sm:block border-t sm:border-t-0 border-green-100 pt-3 sm:pt-0">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-primary">Pembayaran Kasir</dt>
                        <dd class="font-bold text-ink sm:mt-0.5">Tunai &amp; QRIS</dd>
                    </div>
                    <div class="sm:pl-6 flex items-center justify-between sm:block border-t sm:border-t-0 border-green-100 pt-3 sm:pt-0">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-primary">Tersedia Hari Ini</dt>
                        <dd class="font-bold text-ink tabular-nums sm:mt-0.5">{{ $menu->count() }} menu · {{ $promoAktif->count() }} promo aktif</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- ===== SEKSI MENU FAVORIT (Editorial White Rounded Surface) ===== --}}
        <section id="menu" class="scroll-mt-20 px-3 sm:px-5 lg:px-6 pt-5 sm:pt-7">
            <div class="max-w-7xl mx-auto rounded-[28px] bg-white border border-green-200/80 p-5 sm:p-8 lg:p-10">
                <div data-reveal class="mb-7 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Daftar Menu</p>
                            <h2 class="text-2xl sm:text-3xl font-bold text-ink tracking-tight mt-1">Menu Favorit Kedai</h2>
                            <p class="text-sm sm:text-base text-gray-700 mt-1.5">
                                Menu yang tersedia hari ini, dikelompokkan per seri dengan pilihan terlaris di urutan awal.
                            </p>
                        </div>
                        <p class="text-xs sm:text-sm font-semibold text-green-800 bg-primary-soft border border-green-200/80 px-3.5 py-1.5 rounded-full tabular-nums self-start sm:self-auto shrink-0">
                            {{ $menu->count() }} menu tersedia
                        </p>
                    </div>

                    <div role="tablist" aria-label="Filter kategori menu"
                        class="no-scrollbar flex flex-nowrap sm:flex-wrap gap-1.5 overflow-x-auto pb-1 -mx-5 px-5 sm:mx-0 sm:px-1.5 sm:py-1.5 sm:rounded-2xl sm:bg-primary-soft sm:border sm:border-green-200/80">
                        @foreach ($daftarKategori as $kode => $label)
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="(kategoriAktif === '{{ $kode }}').toString()"
                                @click="pilihKategori('{{ $kode }}')"
                                :class="kategoriAktif === '{{ $kode }}'
                                    ? 'bg-green-900 text-white border-green-900'
                                    : 'bg-primary-soft sm:bg-transparent text-ink border-green-200 sm:border-transparent hover:bg-green-100'"
                                class="min-h-11 px-4 rounded-xl border text-sm font-semibold whitespace-nowrap shrink-0 active:scale-95 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($menu->isEmpty())
                    <div class="bg-primary-soft border border-green-200 rounded-2xl p-8 text-center">
                        <h3 class="text-base font-bold text-ink">Daftar menu belum tersedia</h3>
                        <p class="text-sm text-gray-700 mt-1">Silakan tanyakan pilihan minuman dan camilan yang tersedia langsung kepada kasir.</p>
                    </div>
                @else
                    @php
                        $kelompokMenu = \App\Models\Menu::kelompokkan($menu);
                        $seriTerlipat = $kelompokMenu->slice(2)->pluck('label')->values()->all();
                    @endphp
                    <div class="space-y-8">
                        @foreach ($kelompokMenu as $grup)
                            <div
                                x-show="(kategoriAktif === 'semua' && (tampilkanSemua || {{ $loop->index < 2 ? 'true' : 'false' }})) || kategoriAktif === '{{ $grup['kode'] }}'"
                                @if ($loop->index >= 2) x-cloak @endif
                            >
                                <div class="flex items-center gap-3 mb-4">
                                    <span class="flex-1 h-px bg-green-200" aria-hidden="true"></span>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-green-800 whitespace-nowrap">
                                        {{ $grup['label'] }}
                                        <span class="font-medium text-green-700 normal-case tracking-normal">({{ $grup['items']->count() }})</span>
                                    </h3>
                                    <span class="flex-1 h-px bg-green-200" aria-hidden="true"></span>
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-5">
                                    @foreach ($grup['items'] as $m)
                                        <article
                                            data-reveal
                                            data-reveal-delay="{{ $loop->index % 4 }}"
                                            class="group bg-primary-soft/60 hover:bg-primary-soft border border-green-200/80 hover:border-green-400/70 rounded-2xl overflow-hidden flex flex-col transition"
                                        >
                                            <div class="relative aspect-[4/3] bg-green-100/70 flex items-center justify-center overflow-hidden">
                                                @if ($m->gambar)
                                                    <img
                                                        src="{{ asset('storage/'.$m->gambar) }}"
                                                        alt="{{ $m->nama }}"
                                                        width="400"
                                                        height="300"
                                                        loading="lazy"
                                                        class="w-full h-full object-cover object-[50%_68%] motion-safe:group-hover:scale-[1.03] transition-transform duration-300"
                                                    >
                                                @elseif (in_array($m->kategori, ['SNACK', 'KLETIKAN'], true))
                                                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-white border border-green-200 flex items-center justify-center" aria-hidden="true">
                                                        <svg class="w-6 h-6 sm:w-7 sm:h-7 text-primary" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l-1 12a2 2 0 01-2 2H9a2 2 0 01-2-2L6 7zm3-3h6l1 3H8l1-3zm1 7h4m-4 4h4"/>
                                                        </svg>
                                                    </div>
                                                @else
                                                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-full bg-white border border-green-200 flex items-center justify-center" aria-hidden="true">
                                                        <svg class="w-6 h-6 sm:w-7 sm:h-7 text-primary" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10l-1 11a2 2 0 01-2 2H10a2 2 0 01-2-2L7 7zm2-4h6m-3 0v4"/>
                                                        </svg>
                                                    </div>
                                                @endif

                                                @if ($m->terlaris)
                                                    <span class="absolute top-2 right-2 sm:top-3 sm:right-3 bg-aksen text-ink text-[11px] sm:text-xs font-bold px-2.5 py-0.5 sm:py-1 rounded-full">
                                                        Terlaris
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="p-3 sm:p-4 flex-1 flex flex-col justify-between gap-1.5">
                                                <h4 class="text-sm sm:text-base font-bold text-ink leading-snug">{{ $m->nama }}</h4>
                                                <p class="text-sm sm:text-base font-extrabold text-primary tabular-nums">
                                                    Rp{{ number_format($m->harga, 0, ',', '.') }}
                                                </p>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if (count($seriTerlipat) > 0)
                        <div x-show="kategoriAktif === 'semua'" class="mt-8 pt-2 text-center">
                            <template x-if="!tampilkanSemua">
                                <div class="inline-flex flex-col items-center gap-2">
                                    <button type="button" @click="bukaSemuaMenu()"
                                        class="min-h-12 px-7 inline-flex items-center justify-center gap-2 rounded-full bg-green-900 hover:bg-primary active:scale-95 text-white text-sm sm:text-base font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                        <span>Lihat Semua {{ $menu->count() }} Menu</span>
                                    </button>
                                    <p class="text-xs text-gray-600">
                                        Termasuk {{ implode(', ', $seriTerlipat) }}
                                    </p>
                                </div>
                            </template>
                            <template x-if="tampilkanSemua">
                                <button type="button" @click="tutupSemuaMenu()"
                                    class="min-h-11 px-6 inline-flex items-center justify-center rounded-full border border-green-300 bg-primary-soft hover:bg-green-100 active:scale-95 text-ink text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                    Tampilkan Lebih Ringkas
                                </button>
                            </template>
                        </div>
                    @endif

                    <div
                        x-show="jumlahTerlihat() === 0"
                        x-cloak
                        class="bg-primary-soft border border-green-200 rounded-2xl p-8 text-center"
                    >
                        <p class="text-base font-semibold text-ink">Belum ada menu tersedia di kategori ini.</p>
                        <button type="button" @click="pilihKategori('semua')"
                            class="mt-4 min-h-11 px-6 inline-flex items-center justify-center rounded-full bg-green-900 hover:bg-primary text-white text-sm font-semibold transition">
                            Tampilkan Semua Menu
                        </button>
                    </div>
                @endif
            </div>
        </section>

        {{-- ===== SEKSI PROMO AKTIF (Warm Olive-Tinted Rounded Panel) ===== --}}
        <section id="promo" class="scroll-mt-20 px-3 sm:px-5 lg:px-6 pt-5 sm:pt-7">
            <div class="max-w-7xl mx-auto rounded-[28px] bg-primary-soft border border-green-200 p-5 sm:p-8 lg:p-10">
                <div data-reveal class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-7">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Penawaran Hari Ini</p>
                        <h2 class="text-2xl sm:text-3xl font-bold text-ink tracking-tight mt-1">Promo Aktif di Kasir</h2>
                    </div>
                    <p class="text-sm text-green-800">
                        @if ($promoAktif->isNotEmpty())
                            {{ $promoAktif->count() }} promo berlaku hari ini · Satu promo per transaksi
                        @else
                            Berlaku langsung saat transaksi di kasir
                        @endif
                    </p>
                </div>

                @if ($promoAktif->isEmpty())
                    <div class="bg-white border border-green-200 rounded-2xl p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h3 class="text-base font-bold text-ink">Belum ada promo aktif hari ini</h3>
                            <p class="text-sm text-gray-700 mt-1">
                                Penawaran terbaru akan langsung tampil di sini dan dapat digunakan langsung di kasir kedai.
                            </p>
                        </div>
                        <a href="#menu"
                            class="min-h-11 px-6 inline-flex items-center justify-center rounded-full bg-green-900 hover:bg-primary text-white text-sm font-semibold shrink-0 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Lihat Menu Tersedia
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 {{ $promoAktif->count() >= 3 ? 'lg:grid-cols-3' : '' }} gap-4 sm:gap-5">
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
                            <article data-reveal data-reveal-delay="{{ min($loop->index, 3) }}" class="bg-white border border-green-200 hover:border-green-400/80 rounded-2xl p-5 sm:p-6 flex flex-col justify-between gap-4 transition">
                                <div>
                                    <div class="flex items-center justify-between gap-2 flex-wrap">
                                        <span class="bg-aksen text-ink text-xs font-bold px-2.5 py-1 rounded-full">
                                            {{ $labelJenis }}
                                        </span>
                                        <span class="text-xs font-medium text-gray-600">{{ $teksPeriode }}</span>
                                    </div>
                                    <p class="mt-4 text-xl sm:text-2xl font-extrabold text-primary leading-snug">
                                        {{ $nilaiPromo }}
                                    </p>
                                    <h3 class="mt-1 text-base font-bold text-ink">{{ $p->nama }}</h3>
                                </div>
                                <p class="pt-3.5 border-t border-dashed border-green-200 text-xs sm:text-sm text-gray-700">
                                    {{ $teksSyarat }}
                                </p>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- ===== SEKSI LOKASI KEDAI (Dark Olive Bookend Card, Echoing Hero Showcase) ===== --}}
        <section id="lokasi" class="scroll-mt-20 px-3 sm:px-5 lg:px-6 pt-5 sm:pt-7">
            <article data-reveal class="max-w-7xl mx-auto rounded-[28px] bg-green-900 text-white p-6 sm:p-9 lg:p-11">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 lg:gap-10 items-center">
                    <div class="lg:col-span-7">
                        <p class="text-xs font-semibold uppercase tracking-wider text-aksen">Lokasi Kedai</p>
                        <h2 class="text-2xl sm:text-3xl font-bold text-white tracking-tight mt-1.5">
                            Kunjungi 3 Berkah Esteh Desa dan Kletikan
                        </h2>
                        <address class="not-italic text-sm sm:text-base text-green-100 mt-3 leading-relaxed max-w-xl">
                            Baru, Banyon, Pendowoharjo, Kec. Sewon, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55185
                        </address>

                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode('Baru, Banyon, Pendowoharjo, Kec. Sewon, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55185') }}"
                                target="_blank" rel="noopener noreferrer"
                                class="min-h-12 px-6 inline-flex items-center justify-center gap-2 rounded-full bg-white hover:bg-primary-soft active:scale-95 text-ink text-sm font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1112 0c0 4.314-6 10-6 10z"/>
                                    <circle cx="12" cy="11" r="2.5"/>
                                </svg>
                                <span>Buka di Google Maps</span>
                            </a>
                            <a href="{{ route('member.index') }}"
                                class="min-h-12 px-5 inline-flex items-center justify-center rounded-full border border-white/30 bg-white/10 hover:bg-white/20 active:scale-95 text-white text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                Cek Poin Member
                            </a>
                        </div>
                    </div>

                    <dl class="lg:col-span-5 rounded-2xl bg-white/8 border border-white/15 p-5 sm:p-6 divide-y divide-white/15 text-sm">
                        <div class="pb-3.5 flex items-start justify-between gap-4">
                            <dt class="text-green-200 shrink-0">Jam Operasional</dt>
                            <dd class="font-semibold text-white text-right">Setiap hari, 09.00 - 21.00 WIB</dd>
                        </div>
                        <div class="py-3.5 flex items-start justify-between gap-4">
                            <dt class="text-green-200 shrink-0">Pembayaran</dt>
                            <dd class="font-semibold text-white text-right">Tunai &amp; QRIS</dd>
                        </div>
                        <div class="pt-3.5 flex items-start justify-between gap-4">
                            <dt class="text-green-200 shrink-0">Poin Member</dt>
                            <dd class="font-semibold text-white text-right">Rp3.000 belanja = 1 poin</dd>
                        </div>
                    </dl>
                </div>
            </article>
        </section>

        {{-- ===== SEKSI FAQ (Open Editorial 2-Column Layout on Canvas) ===== --}}
        <section id="faq" class="scroll-mt-20 px-3 sm:px-5 lg:px-6 py-10 sm:py-14">
            <div class="max-w-7xl mx-auto px-1 sm:px-2">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 lg:gap-12 items-start">
                    <div data-reveal class="lg:col-span-4 lg:sticky lg:top-24">
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Pertanyaan Umum</p>
                        <h2 class="text-2xl sm:text-3xl font-bold text-ink tracking-tight mt-1">Info Pelanggan</h2>
                        <p class="text-sm sm:text-base text-gray-700 mt-2 leading-relaxed">
                            Jawaban singkat seputar poin member, pembayaran di kasir, ketentuan promo, dan lokasi kedai.
                        </p>
                    </div>

                    <div data-reveal data-reveal-delay="1" class="lg:col-span-8 space-y-3">
                        @foreach ($daftarFaq as $idx => $item)
                            <div class="bg-white border border-green-200/80 rounded-2xl overflow-hidden">
                                <h3>
                                    <button
                                        type="button"
                                        @click="toggleFaq({{ $idx }})"
                                        :aria-expanded="(faqTerbuka === {{ $idx }}).toString()"
                                        aria-controls="faq-panel-{{ $idx }}"
                                        class="w-full min-h-14 px-5 py-4 flex items-center justify-between gap-4 text-left font-semibold text-sm sm:text-base text-ink hover:bg-primary-soft/60 transition focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary"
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
                                    class="px-5 pb-5 pt-2 text-sm sm:text-base text-gray-700 leading-relaxed border-t border-green-100"
                                >
                                    {{ $item['jawab'] }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- ===== FOOTER (Compact Rounded Card, Synced With Hero) ===== --}}
    <footer class="px-3 pb-3 sm:px-5 sm:pb-5 lg:px-6 lg:pb-6">
        <div class="max-w-7xl mx-auto rounded-[28px] bg-green-900 text-green-100 px-6 py-9 sm:px-9 sm:py-12">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 lg:gap-10">
                <div class="md:col-span-5">
                    <a href="#top" class="inline-flex items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        <img
                            src="{{ asset('images/logo-icon.svg') }}"
                            alt="Logo 3 Berkah Esteh Desa dan Kletikan"
                            width="40"
                            height="40"
                            class="w-10 h-10 rounded-xl object-contain shrink-0 ring-1 ring-white/20"
                        >
                        <div>
                            <p class="font-bold text-base text-white leading-tight">3 Berkah Esteh</p>
                            <p class="text-xs text-green-200">Desa dan Kletikan</p>
                        </div>
                    </a>
                    <p class="mt-3 text-sm text-green-200 leading-relaxed max-w-sm">
                        Kedai es teh racikan, susu, kletikan, dan snack harian di Baru, Banyon, Pendowoharjo, Sewon, Bantul.
                    </p>
                </div>

                <div class="md:col-span-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-aksen">Navigasi</p>
                    <ul class="mt-3 space-y-1 text-sm">
                        <li><a href="#menu" class="min-h-11 inline-flex items-center text-green-100 hover:text-aksen transition">Menu</a></li>
                        <li><a href="#promo" class="min-h-11 inline-flex items-center text-green-100 hover:text-aksen transition">Promo</a></li>
                        <li><a href="#lokasi" class="min-h-11 inline-flex items-center text-green-100 hover:text-aksen transition">Lokasi</a></li>
                        <li><a href="#faq" class="min-h-11 inline-flex items-center text-green-100 hover:text-aksen transition">FAQ</a></li>
                        <li><a href="{{ route('member.index') }}" class="min-h-11 inline-flex items-center text-green-100 hover:text-aksen transition">Cek Poin Member</a></li>
                    </ul>
                </div>

                <div class="md:col-span-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-aksen">Akses Karyawan</p>
                    <p class="mt-3 text-sm text-green-200 leading-relaxed">
                        Portal kasir dan administrasi kedai untuk karyawan 3 Berkah Esteh.
                    </p>
                    <div class="mt-4">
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

            <div class="mt-8 pt-6 border-t border-white/15 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-green-200">
                <p>&copy; {{ date('Y') }} 3 Berkah Esteh Desa dan Kletikan.</p>
                <p>Pendowoharjo, Sewon, Bantul, DI Yogyakarta.</p>
            </div>
        </div>
    </footer>

    <script>
        function landingPage(daftarKategori, daftarVarian) {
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
                kategoriAktif: 'semua',
                tampilkanSemua: false,
                faqTerbuka: 0,
                daftarKategori: daftarKategori || [],
                varian,
                indeksAktif: 0,
                sedangTransisi: false,
                infoMemudar: false,
                temaAktif: (varian[0] || fallbackItem).tema,
                aktifItem: varian[0] || fallbackItem,
                berikutItem: varian[1] || varian[0] || fallbackItem,
                sentuhAwalX: 0,

                init() {
                    // Preload foto showcase agar transisi mulus tanpa jeda
                    this.varian.forEach((v) => {
                        const img = new Image();
                        img.src = v.gambar;
                    });

                    this.perbaruiNavSticky();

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
                    this.navStickyMuncul = window.scrollY > 460;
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

                tampilkanKartuMenu() {
                    this.$nextTick(() => {
                        document.querySelectorAll('#menu [data-reveal]').forEach((el) => {
                            el.classList.add('sudah-tampil');
                        });
                    });
                },

                pilihKategori(kode) {
                    this.kategoriAktif = kode;
                    this.tampilkanKartuMenu();
                },

                bukaSemuaMenu() {
                    this.tampilkanSemua = true;
                    this.tampilkanKartuMenu();
                },

                tutupSemuaMenu() {
                    this.tampilkanSemua = false;
                    document.getElementById('menu')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                },

                jumlahTerlihat() {
                    if (this.kategoriAktif === 'semua') {
                        return this.daftarKategori.length;
                    }
                    return this.daftarKategori.filter((k) => k === this.kategoriAktif).length;
                },

                toggleFaq(idx) {
                    this.faqTerbuka = this.faqTerbuka === idx ? null : idx;
                },
            };
        }
    </script>
</body>
</html>
