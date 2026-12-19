<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Karyawan | 3 Berkah Esteh</title>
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
@php
    $adaHeroFoto = file_exists(public_path('images/hero-esteh.jpg'));
@endphp
<body class="min-h-screen bg-halaman text-ink antialiased">
    <main class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        {{-- Panel Visual Kiri (Desktop) / Info Bawah (Mobile) --}}
        <section aria-label="Tentang 3 Berkah Esteh" class="order-2 lg:order-1 lg:col-span-6 xl:col-span-7 relative bg-green-900 text-white overflow-hidden flex flex-col justify-between p-6 sm:p-10 lg:p-14">
            @if ($adaHeroFoto)
                <img
                    src="{{ asset('images/hero-esteh.jpg') }}"
                    alt="Sajian es teh racikan dan kletikan 3 Berkah Esteh"
                    width="1920"
                    height="1080"
                    fetchpriority="high"
                    class="absolute inset-0 w-full h-full object-cover"
                >
                <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-tr from-green-900/95 via-green-900/85 to-green-900/60"></div>
            @endif

            <div class="relative z-10 flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-green-800 border border-green-700 flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-5 h-5 text-aksen" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10l-1 11a2 2 0 01-2 2H10a2 2 0 01-2-2L7 7zm2-4h6m-3 0v4"/>
                    </svg>
                </span>
                <div>
                    <p class="font-bold text-base sm:text-lg leading-tight text-white">3 Berkah Esteh</p>
                    <p class="text-xs sm:text-sm text-green-200">Cabang Desa dan Cabang Kletikan</p>
                </div>
            </div>

            <div class="relative z-10 my-8 lg:my-0 max-w-lg">
                <p class="text-xs font-semibold uppercase tracking-wider text-aksen">
                    Portal Internal Kedai
                </p>
                <h2 class="mt-2.5 text-2xl sm:text-3xl lg:text-4xl font-bold tracking-tight leading-tight text-white">
                    Operasional Harian Kasir, Stok, dan Laporan Kedai
                </h2>
                <p class="mt-4 text-sm sm:text-base text-green-100 leading-relaxed">
                    Satu tempat untuk melayani transaksi harian di meja kasir, menjaga ketersediaan bahan baku, mengatur promo, serta memantau omzet dan poin member.
                </p>

                <dl class="mt-8 pt-6 border-t border-green-800 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-green-300 text-xs font-semibold uppercase tracking-wider">Lokasi Layanan</dt>
                        <dd class="mt-1 font-semibold text-white">Cabang Desa &amp; Kletikan</dd>
                    </div>
                    <div>
                        <dt class="text-green-300 text-xs font-semibold uppercase tracking-wider">Jam Operasional</dt>
                        <dd class="mt-1 font-semibold text-white">Setiap hari, 09.00 - 21.00 WIB</dd>
                    </div>
                </dl>
            </div>

            <p class="relative z-10 text-xs text-green-200">
                &copy; {{ date('Y') }} 3 Berkah Esteh Desa dan Kletikan.
            </p>
        </section>

        {{-- Panel Form Login Kanan (Desktop) / Utama di Atas (Mobile) --}}
        <section aria-label="Form masuk karyawan" class="order-1 lg:order-2 lg:col-span-6 xl:col-span-5 flex flex-col items-center justify-center px-4 sm:px-8 py-8 sm:py-12">
            <div class="w-full max-w-md">
                {{-- Header brand ringkas khusus mobile agar konteks langsung jelas --}}
                <div class="flex lg:hidden items-center justify-center gap-2.5 mb-6">
                    <span class="w-9 h-9 rounded-xl bg-green-900 flex items-center justify-center shrink-0" aria-hidden="true">
                        <svg class="w-5 h-5 text-aksen" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10l-1 11a2 2 0 01-2 2H10a2 2 0 01-2-2L7 7zm2-4h6m-3 0v4"/>
                        </svg>
                    </span>
                    <span class="font-bold text-lg text-ink">3 Berkah Esteh</span>
                </div>

                <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-6 sm:p-8">
                    <div class="mb-6">
                        <h1 class="text-2xl font-bold text-ink tracking-tight">Masuk ke Sistem</h1>
                        <p class="mt-1.5 text-sm text-gray-600">
                            Masukkan username dan password akun kasir atau admin Anda.
                        </p>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="mb-5 px-4 py-3 bg-red-50 border border-red-200 text-bahaya text-sm rounded-xl">
                            {{ $errors->first() }}
                        </div>
                    @endif
                    @if (session('pesan_error'))
                        <div role="alert" class="mb-5 px-4 py-3 bg-red-50 border border-red-200 text-bahaya text-sm rounded-xl">
                            {{ session('pesan_error') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" x-data="{ lihatPassword: false, sedangMasuk: false }" @submit="sedangMasuk = true" class="space-y-4">
                        @csrf

                        <div>
                            <label for="username" class="block text-sm font-semibold text-ink mb-1.5">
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
                                class="w-full min-h-11 px-4 rounded-xl border bg-white text-base text-ink placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary {{ $errors->has('username') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}"
                            >
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-semibold text-ink mb-1.5">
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
                                    class="w-full min-h-11 pl-4 pr-12 rounded-xl border bg-white text-base text-ink placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary {{ $errors->has('password') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}"
                                >
                                <button
                                    type="button"
                                    @click="lihatPassword = !lihatPassword"
                                    :aria-pressed="lihatPassword.toString()"
                                    :aria-label="lihatPassword ? 'Sembunyikan password' : 'Lihat password'"
                                    class="absolute right-0 top-0 h-11 w-11 inline-flex items-center justify-center rounded-r-xl text-gray-600 hover:text-ink transition focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary"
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
                            class="w-full min-h-12 mt-2 bg-primary hover:bg-primary-hover active:bg-green-800 disabled:opacity-60 text-white font-semibold rounded-xl transition text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                        >
                            <span x-show="!sedangMasuk">Masuk</span>
                            <span x-show="sedangMasuk" x-cloak>Memproses...</span>
                        </button>
                    </form>

                    <div class="mt-6 pt-5 border-t border-gray-100 text-center">
                        <a href="{{ route('landing') }}"
                            class="min-h-11 px-3 inline-flex items-center justify-center rounded-lg text-sm font-medium text-primary hover:text-primary-hover hover:underline underline-offset-4 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Kembali ke halaman utama
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
