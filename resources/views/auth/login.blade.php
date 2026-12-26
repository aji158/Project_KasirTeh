<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Karyawan | 3 Berkah Esteh</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-icon.svg') }}">
    <meta name="description" content="Halaman masuk sistem kasir dan admin kedai 3 Berkah Esteh Desa dan Kletikan.">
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
<body class="min-h-screen lg:h-screen lg:overflow-hidden bg-halaman text-ink antialiased flex items-center justify-center p-3 sm:p-4 lg:p-5">
    <main class="w-full max-w-7xl mx-auto lg:h-full">
        <div
            data-hero-tema="ori"
            class="hero-showcase relative w-full lg:h-full rounded-[28px] overflow-hidden shadow-xl grid grid-cols-1 lg:grid-cols-12 border border-green-900/10"
        >
            {{-- Sisi Kiri: Panel Putih Berbasis Teks + Logo Tanpa Kotak + Kurva Pemisah --}}
            <section aria-label="Identitas 3 Berkah Esteh" class="relative bg-white text-ink lg:col-span-7 p-6 sm:p-8 lg:pl-12 lg:pr-24 lg:py-9 flex flex-col justify-between">
                {{-- Header Brand --}}
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('landing') }}"
                        class="min-h-11 inline-flex items-center gap-3.5 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        <img
                            src="{{ asset('images/logo-icon.svg') }}"
                            alt="Logo 3 Berkah Esteh"
                            width="56"
                            height="60"
                            class="w-12 h-13 sm:w-14 sm:h-15 object-contain shrink-0"
                        >
                        <span class="leading-tight">
                            <span class="block font-extrabold text-lg sm:text-xl tracking-tight text-ink">3 Berkah <span class="text-primary">Esteh</span></span>
                            <span class="block text-xs font-semibold tracking-wide text-green-700">Desa dan Kletikan</span>
                        </span>
                    </a>

                    <a href="{{ route('landing') }}"
                        class="lg:hidden min-h-11 px-4 inline-flex items-center justify-center rounded-full border border-green-200 bg-primary-soft text-xs font-bold text-primary hover:bg-green-100 transition">
                        Beranda
                    </a>
                </div>

                {{-- Konten Teks Utama (tanpa gambar, fokus tipografi & informasi kedai) --}}
                <div class="hidden lg:block my-auto max-w-xl py-4">
                    <p class="text-xs font-bold uppercase tracking-widest text-primary">
                        Portal Internal Kedai
                    </p>
                    <h2 class="mt-3 text-4xl xl:text-5xl font-extrabold tracking-tight leading-[1.12] text-ink">
                        Operasional Harian Kedai dalam Satu Tempat
                    </h2>
                    <p class="mt-4 text-base text-gray-600 leading-relaxed max-w-lg">
                        Layani transaksi kasir lebih cepat, pantau stok bahan baku, kelola katalog menu serta promo, dan cek laporan omzet harian secara langsung.
                    </p>

                    <dl class="mt-8 pt-6 border-t border-gray-200 grid grid-cols-2 gap-6 text-sm">
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-primary">Lokasi Kedai</dt>
                            <dd class="mt-1.5 font-semibold text-ink leading-snug">Baru, Banyon, Pendowoharjo, Sewon, Bantul</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-primary">Jam Operasional</dt>
                            <dd class="mt-1.5 font-semibold text-ink leading-snug">Setiap hari, 09.00 - 21.00 WIB</dd>
                        </div>
                    </dl>
                </div>

                {{-- Footer Kiri (Desktop) --}}
                <p class="hidden lg:block text-xs text-gray-500">
                    &copy; {{ date('Y') }} 3 Berkah Esteh Desa dan Kletikan.
                </p>

                {{-- Kurva Organik Pemisah Sisi Putih & Hijau Zaitun Gelap (Desktop) --}}
                <svg
                    aria-hidden="true"
                    viewBox="0 0 110 700"
                    preserveAspectRatio="none"
                    class="hidden lg:block absolute top-0 -right-px h-full w-20 pointer-events-none z-10"
                >
                    <path d="M 24 0 C 4 175, 96 285, 88 425 C 82 545, 28 625, 8 700 L 110 700 L 110 0 Z" class="fill-green-900"/>
                </svg>
            </section>

            {{-- Sisi Kanan: Form Login di atas Latar Hijau Zaitun Hero --}}
            <section aria-label="Form masuk karyawan" class="relative bg-green-900 text-white lg:col-span-5 p-6 sm:p-8 lg:px-10 lg:py-9 flex flex-col justify-between overflow-hidden">
                <div aria-hidden="true" class="hero-showcase-glow absolute inset-0 pointer-events-none opacity-70"></div>

                {{-- Tautan Cepat Atas (Desktop, selaras header landing page) --}}
                <div class="relative z-10 hidden lg:flex items-center justify-end gap-2">
                    <a href="{{ route('member.index') }}"
                        class="min-h-11 px-4 inline-flex items-center justify-center rounded-full border border-white/25 text-xs font-semibold text-white hover:bg-white/15 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        Cek Poin
                    </a>
                    <a href="{{ route('landing') }}"
                        class="min-h-11 px-4 inline-flex items-center justify-center rounded-full bg-white text-ink hover:bg-primary-soft text-xs font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        Beranda
                    </a>
                </div>

                {{-- Form Inti --}}
                <div class="relative z-10 w-full max-w-sm mx-auto my-auto py-2">
                    <div class="mb-6">
                        <p class="text-xs font-semibold uppercase tracking-widest text-aksen mb-1.5">Akses Karyawan</p>
                        <h1 class="text-2xl sm:text-3xl font-bold text-white tracking-tight">Masuk ke Sistem</h1>
                        <p class="mt-1.5 text-sm text-green-200">
                            Masukkan username dan password akun kasir atau admin Anda.
                        </p>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-bahaya text-sm font-medium rounded-xl">
                            {{ $errors->first() }}
                        </div>
                    @endif
                    @if (session('pesan_error'))
                        <div role="alert" class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-bahaya text-sm font-medium rounded-xl">
                            {{ session('pesan_error') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" x-data="{ lihatPassword: false, sedangMasuk: false }" @submit="sedangMasuk = true" class="space-y-4">
                        @csrf

                        <div>
                            <label for="username" class="block text-xs font-semibold text-green-100 mb-1.5">
                                Username
                            </label>
                            <input
                                id="username"
                                type="text"
                                name="username"
                                value="{{ old('username') }}"
                                autocomplete="username"
                                placeholder="Masukkan username"
                                required
                                autofocus
                                class="w-full min-h-11 px-4 rounded-xl border bg-green-800/75 text-sm text-white placeholder:text-green-200/70 focus:border-aksen focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-aksen {{ $errors->has('username') ? 'border-red-400' : 'border-green-700' }}"
                            >
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-semibold text-green-100 mb-1.5">
                                Password
                            </label>
                            <div class="relative">
                                <input
                                    id="password"
                                    :type="lihatPassword ? 'text' : 'password'"
                                    name="password"
                                    autocomplete="current-password"
                                    placeholder="Masukkan password"
                                    required
                                    class="w-full min-h-11 pl-4 pr-12 rounded-xl border bg-green-800/75 text-sm text-white placeholder:text-green-200/70 focus:border-aksen focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-aksen {{ $errors->has('password') ? 'border-red-400' : 'border-green-700' }}"
                                >
                                <button
                                    type="button"
                                    @click="lihatPassword = !lihatPassword"
                                    :aria-pressed="lihatPassword.toString()"
                                    :aria-label="lihatPassword ? 'Sembunyikan password' : 'Lihat password'"
                                    class="absolute right-0 top-0 h-11 w-11 inline-flex items-center justify-center rounded-r-xl text-green-200 hover:text-white transition focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-aksen"
                                >
                                    <svg x-show="!lihatPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg x-show="lihatPassword" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="sedangMasuk"
                            :aria-busy="sedangMasuk.toString()"
                            class="w-full min-h-12 mt-1 bg-primary hover:bg-green-500 active:bg-green-800 disabled:opacity-60 border border-green-400/30 text-white font-bold rounded-full shadow-md transition text-sm sm:text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen"
                        >
                            <span x-show="!sedangMasuk">Masuk</span>
                            <span x-show="sedangMasuk" x-cloak>Memproses...</span>
                        </button>
                    </form>

                    <div class="mt-5 text-center space-y-1.5">
                        <p class="text-xs text-green-200">
                            Lupa password? Hubungi Admin kedai untuk reset akun.
                        </p>
                        <a href="{{ route('landing') }}"
                            class="min-h-11 px-3 inline-flex items-center justify-center rounded-lg text-xs font-semibold text-aksen hover:underline underline-offset-4 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                            Kembali ke halaman utama
                        </a>
                    </div>
                </div>

                {{-- Footer Kanan --}}
                <p class="relative z-10 lg:hidden text-center text-xs text-green-200 pt-3 border-t border-white/10">
                    Baru, Banyon, Pendowoharjo, Sewon, Bantul · 09.00 - 21.00 WIB
                </p>
                <div class="relative z-10 hidden lg:block text-right text-xs text-green-200">
                    <a href="{{ route('member.index') }}" class="hover:text-white underline-offset-4 hover:underline">Portal Cek Poin Member</a>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
