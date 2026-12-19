<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>3 Berkah Esteh Desa dan Kletikan</title>
    <meta name="description" content="Kedai 3 Berkah Esteh Cabang Desa dan Cabang Kletikan. Lihat menu es teh, susu, kletikan, snack, promo aktif hari ini, dan jam operasional.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        html { scroll-behavior: smooth; }
        a[href], button:not(:disabled) { cursor: pointer; }
        button:disabled { cursor: not-allowed; }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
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
    $daftarKategori = [
        'semua' => 'Semua',
        'ES TEH' => 'ES TEH',
        'KLETIKAN' => 'KLETIKAN',
        'SUSU' => 'SUSU',
        'SNACK' => 'SNACK',
    ];
    $daftarFaq = [
        [
            'tanya' => 'Bagaimana cara mengumpulkan poin member?',
            'jawab' => 'Program poin member 3 Berkah Esteh sedang kami siapkan dan segera hadir. Setelah aktif, poin belanja akan tercatat langsung saat pembayaran di kasir Cabang Desa maupun Cabang Kletikan.',
        ],
        [
            'tanya' => 'Metode pembayaran apa saja yang diterima di kedai?',
            'jawab' => 'Kedua cabang melayani pembayaran Tunai dan QRIS secara langsung di meja kasir tanpa minimum transaksi untuk pembayaran tunai.',
        ],
        [
            'tanya' => 'Bagaimana syarat dan ketentuan penggunaan promo?',
            'jawab' => 'Promo yang tampil di halaman ini berlaku di kasir sesuai syarat minimum belanja atau jumlah item masing-masing promo. Berlaku satu promo per transaksi.',
        ],
        [
            'tanya' => 'Di mana lokasi cabang dan kapan jam operasionalnya?',
            'jawab' => 'Kami melayani pelanggan di dua lokasi, yaitu Cabang Desa dan Cabang Kletikan. Keduanya buka setiap hari pukul 09.00 – 21.00 WIB.',
        ],
    ];
    $kategoriMenuTersedia = $menu->pluck('kategori')->values()->all();
@endphp
<body
    x-data="landingPage(@js($kategoriMenuTersedia))"
    @keydown.escape.window="tutupModalMember(); menuMobileTerbuka = false"
    class="bg-halaman text-ink antialiased min-h-screen flex flex-col"
>
    {{-- Navbar Sticky --}}
    <header class="bg-green-900 text-white border-b border-green-800 sticky top-0 z-40 shadow-sm">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="#top" class="min-h-11 inline-flex items-center gap-2.5 font-bold text-base sm:text-lg tracking-tight text-white rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                <span class="w-9 h-9 rounded-lg bg-green-800 border border-green-700 flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-5 h-5 text-aksen" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10l-1 11a2 2 0 01-2 2H10a2 2 0 01-2-2L7 7zm2-4h6m-3 0v4"/>
                    </svg>
                </span>
                <span>3 Berkah Esteh</span>
            </a>

            <nav aria-label="Navigasi utama" class="hidden md:flex items-center gap-1">
                <a href="#menu" class="min-h-11 px-3 inline-flex items-center text-sm font-medium text-green-100 hover:text-aksen rounded-lg transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">Menu</a>
                <a href="#promo" class="min-h-11 px-3 inline-flex items-center text-sm font-medium text-green-100 hover:text-aksen rounded-lg transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">Promo</a>
                <a href="#cabang" class="min-h-11 px-3 inline-flex items-center text-sm font-medium text-green-100 hover:text-aksen rounded-lg transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">Cabang</a>
                <a href="#faq" class="min-h-11 px-3 inline-flex items-center text-sm font-medium text-green-100 hover:text-aksen rounded-lg transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">FAQ</a>
            </nav>

            <div class="hidden md:flex items-center gap-2.5 shrink-0">
                @if ($urlDashboard)
                    <a href="{{ $urlDashboard }}"
                        class="min-h-11 px-4 inline-flex items-center justify-center rounded-xl border border-green-300 text-sm font-semibold text-white hover:bg-green-800 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="min-h-11 px-4 inline-flex items-center justify-center rounded-xl border border-green-300 text-sm font-semibold text-white hover:bg-green-800 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        Login Karyawan
                    </a>
                @endif
                {{-- TODO: Arahkan ke halaman cek poin member saat Bagian 15 selesai --}}
                <button type="button" @click="bukaModalMember()"
                    class="min-h-11 px-4 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover text-sm font-semibold text-white transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                    Cek Poin Member
                </button>
            </div>

            <div class="flex md:hidden items-center gap-2">
                <button type="button" @click="bukaModalMember()"
                    class="min-h-11 px-3 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover text-xs font-semibold text-white transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                    Cek Poin
                </button>
                <button type="button"
                    @click="menuMobileTerbuka = !menuMobileTerbuka"
                    :aria-expanded="menuMobileTerbuka.toString()"
                    aria-controls="nav-mobile"
                    aria-label="Buka atau tutup menu navigasi"
                    class="w-11 h-11 inline-flex items-center justify-center rounded-xl border border-green-400 text-white hover:bg-green-800 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                    <svg x-show="!menuMobileTerbuka" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                    </svg>
                    <svg x-show="menuMobileTerbuka" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Menu Mobile --}}
        <div id="nav-mobile" x-show="menuMobileTerbuka" x-cloak class="md:hidden bg-green-900 border-t border-green-800 px-4 py-4">
            <nav aria-label="Navigasi mobile" class="flex flex-col gap-1">
                <a href="#menu" @click="menuMobileTerbuka = false" class="min-h-11 px-3 flex items-center rounded-lg text-sm font-medium text-green-100 hover:bg-green-800 hover:text-white">Menu</a>
                <a href="#promo" @click="menuMobileTerbuka = false" class="min-h-11 px-3 flex items-center rounded-lg text-sm font-medium text-green-100 hover:bg-green-800 hover:text-white">Promo</a>
                <a href="#cabang" @click="menuMobileTerbuka = false" class="min-h-11 px-3 flex items-center rounded-lg text-sm font-medium text-green-100 hover:bg-green-800 hover:text-white">Cabang</a>
                <a href="#faq" @click="menuMobileTerbuka = false" class="min-h-11 px-3 flex items-center rounded-lg text-sm font-medium text-green-100 hover:bg-green-800 hover:text-white">FAQ</a>
            </nav>
            <div class="mt-3 pt-3 border-t border-green-800 flex flex-col gap-2">
                @if ($urlDashboard)
                    <a href="{{ $urlDashboard }}"
                        class="min-h-11 px-4 flex items-center justify-center rounded-xl border border-green-300 text-sm font-semibold text-white hover:bg-green-800 transition">
                        Kembali ke Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="min-h-11 px-4 flex items-center justify-center rounded-xl border border-green-300 text-sm font-semibold text-white hover:bg-green-800 transition">
                        Login Karyawan
                    </a>
                @endif
                <button type="button" @click="bukaModalMember()"
                    class="min-h-11 px-4 flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover text-sm font-semibold text-white transition">
                    Cek Poin Member
                </button>
            </div>
        </div>
    </header>

    <main id="top" class="flex-1">
        {{-- Hero Full-Bleed --}}
        <section class="relative bg-green-900 text-white overflow-hidden">
            @if ($adaHeroFoto)
                <img
                    src="{{ asset('images/hero-esteh.jpg') }}"
                    alt="Sajian es teh segar dan kletikan di 3 Berkah Esteh"
                    width="1920"
                    height="1080"
                    fetchpriority="high"
                    class="absolute inset-0 w-full h-full object-cover"
                >
                <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-r from-green-900/95 via-green-900/80 to-green-900/40"></div>
            @endif

            <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 lg:py-24">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                    <div class="{{ $adaHeroFoto ? 'lg:col-span-8' : 'lg:col-span-7' }}">
                        <p class="inline-flex items-center px-3 py-1 rounded-lg bg-green-800 border border-green-700 text-aksen text-xs sm:text-sm font-semibold tracking-wide">
                            Kedai Es Teh &amp; Kletikan · 2 Cabang
                        </p>

                        <h1 class="mt-5 text-3xl sm:text-5xl font-bold tracking-tight leading-tight text-white">
                            Segarnya Es Teh Racikan
                            <span class="block text-aksen mt-1">dan Kletikan Setiap Hari</span>
                        </h1>

                        <p class="mt-5 text-base sm:text-lg text-green-100 max-w-xl leading-relaxed">
                            Kedai minuman dan camilan harian di Cabang Desa dan Cabang Kletikan. Pilihan es teh, susu, kletikan, dan snack dengan harga bersahabat.
                        </p>

                        <div class="mt-8 flex flex-col sm:flex-row gap-3">
                            <a href="#menu"
                                class="min-h-12 px-6 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover text-white font-semibold text-base transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                Lihat Menu
                            </a>
                            <button type="button" @click="bukaModalMember()"
                                class="min-h-12 px-6 inline-flex items-center justify-center rounded-xl border border-green-300 text-white hover:bg-green-800 font-semibold text-base transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                Cek Poin Member
                            </button>
                        </div>

                        <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2.5 text-sm text-green-100">
                            <li class="inline-flex items-center gap-2">
                                <svg class="w-4 h-4 text-aksen shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Teh Racikan Segar</span>
                            </li>
                            <li class="inline-flex items-center gap-2">
                                <svg class="w-4 h-4 text-aksen shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Promo Menarik di Kasir</span>
                            </li>
                            <li class="inline-flex items-center gap-2">
                                <svg class="w-4 h-4 text-aksen shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Poin Member Setiap Transaksi</span>
                            </li>
                        </ul>
                    </div>

                    @if (! $adaHeroFoto)
                        <aside class="lg:col-span-5 bg-green-800 border border-green-700 rounded-2xl p-6 sm:p-7">
                            <p class="text-xs font-semibold uppercase tracking-wider text-aksen">Info Kedai Hari Ini</p>
                            <h2 class="text-xl font-bold text-white mt-1.5">3 Berkah Esteh Desa &amp; Kletikan</h2>
                            <dl class="mt-5 divide-y divide-green-700 text-sm">
                                <div class="py-3 flex items-start justify-between gap-4">
                                    <dt class="text-green-200">Cabang</dt>
                                    <dd class="text-white font-semibold text-right">Desa &amp; Kletikan</dd>
                                </div>
                                <div class="py-3 flex items-start justify-between gap-4">
                                    <dt class="text-green-200">Jam Buka</dt>
                                    <dd class="text-white font-semibold text-right">Setiap hari, 09.00 – 21.00 WIB</dd>
                                </div>
                                <div class="py-3 flex items-start justify-between gap-4">
                                    <dt class="text-green-200">Pembayaran</dt>
                                    <dd class="text-white font-semibold text-right">Tunai &amp; QRIS</dd>
                                </div>
                                <div class="py-3 flex items-start justify-between gap-4">
                                    <dt class="text-green-200">Katalog Hari Ini</dt>
                                    <dd class="text-white font-semibold text-right tabular-nums">
                                        {{ $menu->count() }} menu · {{ $promoAktif->count() }} promo
                                    </dd>
                                </div>
                            </dl>
                        </aside>
                    @endif
                </div>
            </div>
        </section>

        {{-- Seksi Promo Aktif --}}
        <section id="promo" class="bg-primary-soft border-b border-green-200 py-12 sm:py-16">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-8">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Penawaran Hari Ini</p>
                        <h2 class="text-2xl sm:text-3xl font-bold text-ink mt-1">Promo Aktif di Kasir</h2>
                    </div>
                    <p class="text-sm text-green-700">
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
                            <p class="text-sm text-gray-600 mt-1">
                                Penawaran terbaru akan langsung tampil di sini dan dapat digunakan di kasir Cabang Desa maupun Cabang Kletikan.
                            </p>
                        </div>
                        <a href="#menu"
                            class="min-h-11 px-5 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold shrink-0 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Lihat Menu Tersedia
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 {{ $promoAktif->count() >= 3 ? 'lg:grid-cols-3' : '' }} gap-5">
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
                                    : ($fmtTanggal($p->berlaku_dari) ?? 'Sejak awal').' – '.($fmtTanggal($p->berlaku_hingga) ?? 'tanpa batas');
                            @endphp
                            <article class="bg-white border border-green-200 rounded-2xl p-5 sm:p-6 flex flex-col justify-between gap-4">
                                <div>
                                    <div class="flex items-center justify-between gap-2 flex-wrap">
                                        <span class="bg-aksen text-ink text-xs font-bold px-2.5 py-1 rounded-md">
                                            {{ $labelJenis }}
                                        </span>
                                        <span class="text-xs text-gray-600">{{ $teksPeriode }}</span>
                                    </div>
                                    <p class="mt-4 text-xl sm:text-2xl font-bold text-primary leading-snug">
                                        {{ $nilaiPromo }}
                                    </p>
                                    <h3 class="mt-1 text-base font-semibold text-ink">{{ $p->nama }}</h3>
                                </div>
                                <p class="pt-3 border-t border-gray-100 text-xs sm:text-sm text-gray-600">
                                    {{ $teksSyarat }}
                                </p>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Seksi Menu Favorit --}}
        <section id="menu" class="bg-halaman py-14 sm:py-20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-5 mb-8">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Daftar Menu</p>
                        <h2 class="text-2xl sm:text-3xl font-bold text-ink mt-1">Menu Favorit Kedai</h2>
                        <p class="text-sm sm:text-base text-gray-700 mt-1.5">
                            Menu yang tersedia hari ini, dengan pilihan terlaris di urutan awal.
                        </p>
                    </div>

                    <div role="tablist" aria-label="Filter kategori menu" class="flex flex-wrap gap-2">
                        @foreach ($daftarKategori as $kode => $label)
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="(kategoriAktif === '{{ $kode }}').toString()"
                                @click="kategoriAktif = '{{ $kode }}'"
                                :class="kategoriAktif === '{{ $kode }}'
                                    ? 'bg-primary text-white border-primary'
                                    : 'bg-white text-ink border-gray-300 hover:border-primary'"
                                class="min-h-11 px-4 rounded-lg border text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($menu->isEmpty())
                    <div class="bg-white border border-gray-200 rounded-2xl p-8 text-center">
                        <h3 class="text-base font-bold text-ink">Daftar menu belum tersedia</h3>
                        <p class="text-sm text-gray-600 mt-1">Silakan tanyakan pilihan minuman dan camilan yang tersedia langsung kepada kasir.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @foreach ($menu as $m)
                            <article
                                x-show="kategoriAktif === 'semua' || kategoriAktif === '{{ $m->kategori }}'"
                                class="bg-white border border-gray-200 rounded-2xl overflow-hidden flex flex-col"
                            >
                                <div class="relative aspect-[4/3] bg-primary-soft flex items-center justify-center overflow-hidden">
                                    @if ($m->gambar)
                                        <img
                                            src="{{ asset('storage/'.$m->gambar) }}"
                                            alt="{{ $m->nama }}"
                                            width="400"
                                            height="300"
                                            loading="lazy"
                                            class="w-full h-full object-cover"
                                        >
                                    @else
                                        <div class="w-14 h-14 rounded-full bg-green-100 border border-green-200 flex items-center justify-center" aria-hidden="true">
                                            <svg class="w-7 h-7 text-primary" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10l-1 11a2 2 0 01-2 2H10a2 2 0 01-2-2L7 7zm2-4h6m-3 0v4"/>
                                            </svg>
                                        </div>
                                    @endif

                                    @if ($m->terlaris)
                                        <span class="absolute top-3 right-3 bg-aksen text-ink text-xs font-bold px-2.5 py-1 rounded-full">
                                            Terlaris
                                        </span>
                                    @endif
                                </div>

                                <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-semibold text-green-700 tracking-wide">{{ $m->kategori }}</p>
                                        <h3 class="text-base font-bold text-ink leading-snug mt-0.5">{{ $m->nama }}</h3>
                                    </div>
                                    <p class="text-base font-bold text-primary tabular-nums">
                                        Rp{{ number_format($m->harga, 0, ',', '.') }}
                                    </p>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div
                        x-show="jumlahTerlihat() === 0"
                        x-cloak
                        class="bg-white border border-gray-200 rounded-2xl p-8 text-center"
                    >
                        <p class="text-base font-semibold text-ink">Belum ada menu tersedia di kategori ini.</p>
                        <button type="button" @click="kategoriAktif = 'semua'"
                            class="mt-4 min-h-11 px-5 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold transition">
                            Tampilkan Semua Menu
                        </button>
                    </div>
                @endif
            </div>
        </section>

        {{-- Seksi Lokasi & Cabang --}}
        <section id="cabang" class="bg-white border-y border-gray-200 py-14 sm:py-20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl mb-10">
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary">Lokasi Kedai</p>
                    <h2 class="text-2xl sm:text-3xl font-bold text-ink mt-1">Dua Cabang Siap Melayani</h2>
                    <p class="text-sm sm:text-base text-gray-600 mt-2">
                        Kunjungi cabang terdekat dari lokasi Anda. Kedua cabang menyajikan menu yang sama dengan layanan pembayaran Tunai dan QRIS.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <article class="bg-primary-soft border border-green-200 rounded-2xl p-6 sm:p-8">
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Cabang 01</p>
                        <h3 class="text-xl font-bold text-ink mt-1">Cabang Desa</h3>
                        <p class="text-sm text-gray-700 mt-2">
                            Melayani pembelian langsung di kedai untuk minuman es teh, susu, kletikan, dan snack.
                        </p>
                        <dl class="mt-6 pt-5 border-t border-green-200 space-y-3 text-sm">
                            <div class="flex flex-col sm:flex-row sm:justify-between gap-1">
                                <dt class="text-green-700 font-medium">Jam Operasional</dt>
                                <dd class="font-semibold text-ink">Setiap hari, 09.00 – 21.00 WIB</dd>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:justify-between gap-1">
                                <dt class="text-green-700 font-medium">Metode Pembayaran</dt>
                                <dd class="font-semibold text-ink">Tunai &amp; QRIS</dd>
                            </div>
                        </dl>
                    </article>

                    <article class="bg-primary-soft border border-green-200 rounded-2xl p-6 sm:p-8">
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Cabang 02</p>
                        <h3 class="text-xl font-bold text-ink mt-1">Cabang Kletikan</h3>
                        <p class="text-sm text-gray-700 mt-2">
                            Pilihan lengkap es teh racikan dan aneka kletikan untuk menemani aktivitas siang hingga malam.
                        </p>
                        <dl class="mt-6 pt-5 border-t border-green-200 space-y-3 text-sm">
                            <div class="flex flex-col sm:flex-row sm:justify-between gap-1">
                                <dt class="text-green-700 font-medium">Jam Operasional</dt>
                                <dd class="font-semibold text-ink">Setiap hari, 09.00 – 21.00 WIB</dd>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:justify-between gap-1">
                                <dt class="text-green-700 font-medium">Metode Pembayaran</dt>
                                <dd class="font-semibold text-ink">Tunai &amp; QRIS</dd>
                            </div>
                        </dl>
                    </article>
                </div>
            </div>
        </section>

        {{-- Seksi FAQ Accordion --}}
        <section id="faq" class="bg-primary-soft py-14 sm:py-20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                    <div class="lg:col-span-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-primary">Pertanyaan Umum</p>
                        <h2 class="text-2xl sm:text-3xl font-bold text-ink mt-1">Info Pelanggan</h2>
                        <p class="text-sm sm:text-base text-gray-700 mt-2 leading-relaxed">
                            Jawaban singkat seputar poin member, pembayaran di kasir, ketentuan promo, dan lokasi cabang.
                        </p>
                    </div>

                    <div class="lg:col-span-8 space-y-3">
                        @foreach ($daftarFaq as $idx => $item)
                            <div class="bg-white border border-green-200 rounded-2xl overflow-hidden">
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
                                            class="w-8 h-8 rounded-lg bg-primary-soft text-primary flex items-center justify-center shrink-0 text-xl font-bold leading-none"
                                            aria-hidden="true"
                                            x-text="faqTerbuka === {{ $idx }} ? '×' : '+'"
                                        >+</span>
                                    </button>
                                </h3>
                                <div
                                    id="faq-panel-{{ $idx }}"
                                    x-show="faqTerbuka === {{ $idx }}"
                                    x-cloak
                                    class="px-5 pb-5 pt-1 text-sm sm:text-base text-gray-700 leading-relaxed border-t border-green-100"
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

    {{-- Footer Multi-Kolom --}}
    <footer class="bg-green-900 text-green-100">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-8 lg:gap-10">
                <div class="lg:col-span-4">
                    <p class="text-lg font-bold text-white">3 Berkah Esteh Desa dan Kletikan</p>
                    <p class="mt-2.5 text-sm text-green-200 leading-relaxed max-w-sm">
                        Kedai es teh racikan, susu, kletikan, dan snack harian yang melayani pelanggan di Cabang Desa dan Cabang Kletikan.
                    </p>
                </div>

                <div class="lg:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-aksen">Navigasi</p>
                    <ul class="mt-3 space-y-1 text-sm">
                        <li><a href="#menu" class="min-h-11 inline-flex items-center text-green-100 hover:text-aksen transition">Menu</a></li>
                        <li><a href="#promo" class="min-h-11 inline-flex items-center text-green-100 hover:text-aksen transition">Promo</a></li>
                        <li><a href="#cabang" class="min-h-11 inline-flex items-center text-green-100 hover:text-aksen transition">Cabang</a></li>
                        <li><a href="#faq" class="min-h-11 inline-flex items-center text-green-100 hover:text-aksen transition">FAQ</a></li>
                    </ul>
                </div>

                <div class="lg:col-span-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-aksen">Cabang &amp; Jam Buka</p>
                    <ul class="mt-3 space-y-2 text-sm text-green-100">
                        <li>Cabang Desa</li>
                        <li>Cabang Kletikan</li>
                        <li class="text-green-200">Setiap hari, 09.00 – 21.00 WIB</li>
                        <li class="text-green-200">Pembayaran: Tunai &amp; QRIS</li>
                    </ul>
                </div>

                <div class="lg:col-span-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-aksen">Akses Internal</p>
                    <p class="mt-3 text-sm text-green-200">
                        Portal kasir dan administrasi kedai untuk karyawan 3 Berkah Esteh.
                    </p>
                    <div class="mt-4">
                        @if ($urlDashboard)
                            <a href="{{ $urlDashboard }}"
                                class="min-h-11 px-4 inline-flex items-center justify-center rounded-xl border border-green-300 text-sm font-semibold text-white hover:bg-green-800 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                Kembali ke Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                                class="min-h-11 px-4 inline-flex items-center justify-center rounded-xl border border-green-300 text-sm font-semibold text-white hover:bg-green-800 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                                Login Karyawan
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-10 pt-6 border-t border-green-800 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-green-200">
                <p>&copy; {{ date('Y') }} 3 Berkah Esteh Desa dan Kletikan.</p>
                <p>Melayani di Cabang Desa &amp; Cabang Kletikan.</p>
            </div>
        </div>
    </footer>

    {{-- Modal Info Cek Poin Member (Segera Hadir sampai Bagian 15) --}}
    <div
        x-show="modalMemberTerbuka"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-member-judul"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
    >
        <div class="absolute inset-0 bg-green-900/70" @click="tutupModalMember()" aria-hidden="true"></div>
        <div class="relative bg-white rounded-2xl shadow-lg w-full max-w-md p-6 sm:p-7">
            <div class="flex items-start justify-between gap-4">
                <span class="bg-aksen text-ink text-xs font-bold px-2.5 py-1 rounded-md">
                    Segera Hadir
                </span>
                <button
                    type="button"
                    @click="tutupModalMember()"
                    aria-label="Tutup dialog"
                    class="w-11 h-11 -mt-2 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                >
                    &times;
                </button>
            </div>

            <h2 id="modal-member-judul" class="text-xl font-bold text-ink mt-3">
                Cek Poin Member
            </h2>
            <p class="text-sm text-gray-700 mt-2 leading-relaxed">
                Layanan pengecekan poin member secara online sedang dalam tahap pengembangan dan akan segera hadir. Nantinya pelanggan dapat memantau poin belanja dari Cabang Desa dan Cabang Kletikan langsung melalui halaman ini.
            </p>

            <button
                type="button"
                @click="tutupModalMember()"
                class="mt-6 w-full min-h-11 px-5 rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            >
                Mengerti
            </button>
        </div>
    </div>

    <script>
        function landingPage(daftarKategori) {
            return {
                menuMobileTerbuka: false,
                modalMemberTerbuka: false,
                kategoriAktif: 'semua',
                faqTerbuka: 0,
                daftarKategori: daftarKategori || [],
                jumlahTerlihat() {
                    if (this.kategoriAktif === 'semua') {
                        return this.daftarKategori.length;
                    }
                    return this.daftarKategori.filter((k) => k === this.kategoriAktif).length;
                },
                bukaModalMember() {
                    this.menuMobileTerbuka = false;
                    this.modalMemberTerbuka = true;
                },
                tutupModalMember() {
                    this.modalMemberTerbuka = false;
                },
                toggleFaq(idx) {
                    this.faqTerbuka = this.faqTerbuka === idx ? null : idx;
                },
            };
        }
    </script>
</body>
</html>
