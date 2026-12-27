<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Poin Member | 3 Berkah Esteh</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-icon.svg') }}">
    <meta name="description" content="Cek saldo dan riwayat poin member 3 Berkah Esteh Desa dan Kletikan menggunakan nomor HP terdaftar.">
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
    $pengguna = auth()->user();
    $urlDashboard = $pengguna
        ? route($pengguna->peran === 'admin' ? 'admin.laporan' : 'kasir.pos')
        : null;
    $bulanId = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $fmtWaktu = fn ($t) => $t
        ? $t->day.' '.$bulanId[$t->month - 1].' '.$t->year.', '.$t->format('H:i').' WIB'
        : '-';
@endphp
<body class="bg-halaman text-ink antialiased min-h-screen flex flex-col">
    <header class="bg-green-900 text-white border-b border-green-800 sticky top-0 z-40 shadow-sm">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('landing') }}"
                class="min-h-11 inline-flex items-center gap-2.5 font-bold text-base tracking-tight text-white rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                <img
                    src="{{ asset('images/logo-icon.svg') }}"
                    alt="Logo 3 Berkah Esteh"
                    width="44"
                    height="48"
                    class="w-11 h-12 object-contain shrink-0"
                >
                <span class="leading-tight">
                    <span class="block text-base font-bold text-white">3 Berkah Esteh</span>
                    <span class="hidden sm:block text-xs font-medium text-green-200">Desa dan Kletikan</span>
                </span>
            </a>

            <nav aria-label="Navigasi portal member" class="flex items-center gap-2">
                <a href="{{ route('landing') }}"
                    class="min-h-11 px-3 inline-flex items-center rounded-lg text-sm font-medium text-green-100 hover:text-aksen transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                    Beranda
                </a>
                @if ($urlDashboard)
                    <a href="{{ $urlDashboard }}"
                        class="min-h-11 px-3.5 inline-flex items-center justify-center rounded-xl border border-green-300 text-sm font-semibold text-white hover:bg-green-800 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="min-h-11 px-3.5 inline-flex items-center justify-center rounded-xl border border-green-300 text-sm font-semibold text-white hover:bg-green-800 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
                        Login Karyawan
                    </a>
                @endif
            </nav>
        </div>
    </header>

    <main class="flex-1 w-full">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
            @if (session('pesan_sukses'))
                <div role="status" class="bg-primary-soft border border-green-300 text-green-800 rounded-2xl px-5 py-4 text-sm font-medium">
                    {{ session('pesan_sukses') }}
                </div>
            @endif

            {{-- Baris Atas Full-Width: Judul & Form Pencarian Nomor HP Sejajar --}}
            <section aria-label="Pencarian nomor HP member" class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
                    <div class="lg:col-span-5">
                        <h1 class="text-2xl sm:text-3xl font-bold text-ink tracking-tight">
                            Cek Poin Member
                        </h1>
                        <p class="mt-1.5 text-sm text-gray-700 leading-relaxed">
                            Masukkan nomor HP terdaftar di 3 Berkah Esteh untuk melihat saldo poin, katalog hadiah siap tukar, dan riwayat transaksi Anda.
                        </p>
                    </div>

                    <div class="lg:col-span-7">
                        <form
                            method="GET"
                            action="{{ route('member.index') }}"
                            x-data="{ sedangCari: false }"
                            @submit="sedangCari = true"
                            class="space-y-2.5"
                        >
                            <label for="no_hp" class="block text-xs font-bold text-ink uppercase tracking-wide">
                                Nomor HP Member
                            </label>
                            <div class="flex flex-col sm:flex-row gap-2.5">
                                <input
                                    id="no_hp"
                                    name="no_hp"
                                    type="tel"
                                    inputmode="tel"
                                    autocomplete="tel"
                                    value="{{ $noHpInput }}"
                                    aria-describedby="bantuan-no-hp"
                                    placeholder="Masukkan nomor HP Anda, mis. 08xxxxxxxxxx"
                                    class="flex-1 min-h-11 px-4 rounded-xl border border-gray-300 bg-white text-base text-ink placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary"
                                >
                                <button
                                    type="submit"
                                    :disabled="sedangCari"
                                    :aria-busy="sedangCari.toString()"
                                    class="min-h-11 px-6 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover active:bg-green-800 disabled:opacity-60 text-white text-sm font-semibold transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                >
                                    <span x-show="!sedangCari">Cek Poin</span>
                                    <span x-show="sedangCari" x-cloak>Mencari...</span>
                                </button>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p id="bantuan-no-hp" class="text-xs text-gray-600">
                                    Spasi, tanda strip (-), serta awalan +62/62 akan dirapikan otomatis saat pencarian.
                                </p>
                                @if ($statusPencarian !== 'belum_cari')
                                    <a href="{{ route('member.index') }}"
                                        class="min-h-11 inline-flex items-center text-xs sm:text-sm font-semibold text-primary hover:text-primary-hover underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary rounded">
                                        Cari nomor lain
                                    </a>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>
            </section>

            {{-- Konten Utama Berdasarkan Status Pencarian --}}
            @if ($statusPencarian === 'ditemukan' && $member)
                @php
                    $bisaPotongan = $member->poin >= $kelipatanTukarPoin;
                    $maksPotonganPoin = intdiv($member->poin, $kelipatanTukarPoin) * $kelipatanTukarPoin;
                    $kurangPotongan = max(0, $kelipatanTukarPoin - $member->poin);
                    $jumlahHadiahSiap = $daftarHadiah->filter(fn ($h) => $member->poin >= $h->poin_dibutuhkan)->count();
                @endphp

                {{-- Banner Ringkasan Member Full-Width --}}
                <section aria-label="Ringkasan poin member" class="bg-primary text-white rounded-2xl p-5 sm:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center bg-aksen text-ink text-xs font-bold px-2.5 py-0.5 rounded-md">
                                    Member Aktif
                                </span>
                                <span class="text-xs sm:text-sm text-green-100 tabular-nums">
                                    {{ $member->no_hp }}
                                </span>
                            </div>
                            <h2 class="text-2xl sm:text-3xl font-bold text-white leading-snug">
                                {{ $member->nama }}
                            </h2>
                            <p class="text-xs sm:text-sm text-green-100">
                                @if ($bisaPotongan || $jumlahHadiahSiap > 0)
                                    @if ($bisaPotongan)
                                        Siap tukar potongan s.d. Rp{{ number_format($maksPotonganPoin * $nilaiTukarPoin, 0, ',', '.') }}
                                    @endif
                                    @if ($bisaPotongan && $jumlahHadiahSiap > 0)
                                        atau
                                    @endif
                                    @if ($jumlahHadiahSiap > 0)
                                        pilih {{ $jumlahHadiahSiap }} hadiah menu gratis di kasir.
                                    @else
                                        langsung di kasir.
                                    @endif
                                @else
                                    Terus kumpulkan poin setiap belanja kelipatan Rp{{ number_format($rupiahPerPoin, 0, ',', '.') }} di kasir kedai.
                                @endif
                            </p>
                        </div>

                        <div class="sm:text-right border-t border-green-500/40 pt-4 sm:border-t-0 sm:pt-0 shrink-0">
                            <p class="text-xs font-semibold uppercase tracking-wider text-green-100">
                                Saldo Poin Saat Ini
                            </p>
                            <p class="mt-0.5 text-4xl font-extrabold text-white tabular-nums">
                                {{ number_format($member->poin, 0, ',', '.') }}
                                <span class="text-base font-semibold text-green-100">poin</span>
                            </p>
                        </div>
                    </div>
                </section>

                {{-- Grid 2 Kolom Sejajar: Kiri Penukaran & Katalog (5 col), Kanan Riwayat (7 col) --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <section aria-label="Pilihan penukaran poin" class="lg:col-span-5 bg-white border border-gray-200 rounded-2xl p-5 space-y-4">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-ink">Pilihan Penukaran Poin di Kasir</h2>
                            <p class="text-xs sm:text-sm text-gray-600 mt-0.5">
                                Saat bertransaksi, Anda bebas memilih mengumpulkan poin dulu, memakai potongan harga, atau menukar 1 menu gratis.
                            </p>
                        </div>

                        <div class="rounded-xl border border-green-200 bg-primary-soft p-4 space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-bold text-ink">Potongan Harga Langsung</p>
                                @if ($bisaPotongan)
                                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-lg bg-primary text-white tabular-nums shrink-0">
                                        Siap ditukar s.d. Rp{{ number_format($maksPotonganPoin * $nilaiTukarPoin, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-lg bg-white border border-gray-300 text-gray-700 tabular-nums shrink-0">
                                        Kurang {{ $kurangPotongan }} poin lagi
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-700 tabular-nums">
                                Kelipatan {{ $kelipatanTukarPoin }} poin = potongan Rp{{ number_format($kelipatanTukarPoin * $nilaiTukarPoin, 0, ',', '.') }} (1 poin = Rp{{ number_format($nilaiTukarPoin, 0, ',', '.') }}).
                            </p>
                        </div>

                        @if ($daftarHadiah->isNotEmpty())
                            <div class="space-y-2.5">
                                <h3 class="text-xs font-bold uppercase tracking-wide text-gray-600">Katalog Menu Gratis</h3>
                                @foreach ($daftarHadiah as $h)
                                    @php
                                        $cukupHadiah = $member->poin >= $h->poin_dibutuhkan;
                                        $kurangHadiah = max(0, $h->poin_dibutuhkan - $member->poin);
                                    @endphp
                                    <div class="rounded-xl border p-3.5 flex items-center justify-between gap-3 {{ $cukupHadiah ? 'border-green-300 bg-white' : 'border-gray-200 bg-gray-50' }}">
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-ink truncate">{{ $h->menu->nama }}</p>
                                            <p class="text-xs text-gray-600 tabular-nums mt-0.5">
                                                Nilai Rp{{ number_format($h->menu->harga, 0, ',', '.') }} · {{ number_format($h->poin_dibutuhkan, 0, ',', '.') }} poin
                                            </p>
                                        </div>
                                        @if ($cukupHadiah)
                                            <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-aksen text-ink shrink-0">
                                                Siap ditukar
                                            </span>
                                        @else
                                            <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-white border border-gray-300 text-gray-700 tabular-nums shrink-0">
                                                Kurang {{ number_format($kurangHadiah, 0, ',', '.') }} poin
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-gray-600">Belum ada katalog hadiah menu gratis aktif saat ini.</p>
                        @endif
                    </section>

                    <section aria-label="Riwayat poin terakhir" class="lg:col-span-7 bg-white border border-gray-200 rounded-2xl overflow-hidden">
                        <div class="px-5 sm:px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-3">
                            <h2 class="text-base sm:text-lg font-bold text-ink">
                                Riwayat Poin Terakhir
                            </h2>
                            <span class="text-xs sm:text-sm text-gray-600 tabular-nums">
                                {{ $riwayatPoin->count() }} catatan
                            </span>
                        </div>

                        @if ($riwayatPoin->isEmpty())
                            <div class="p-6 sm:p-8 text-center">
                                <p class="text-base font-semibold text-ink">Belum ada riwayat poin</p>
                                <p class="mt-1 text-sm text-gray-600 max-w-md mx-auto leading-relaxed">
                                    Catatan penambahan, penukaran, atau penyesuaian poin Anda akan tampil di sini setelah transaksi member dicatat di kasir.
                                </p>
                            </div>
                        @else
                            <ul class="divide-y divide-gray-200">
                                @foreach ($riwayatPoin as $item)
                                    @php
                                        $labelJenis = match ($item->jenis) {
                                            'masuk' => 'Poin Masuk',
                                            'keluar' => 'Poin Keluar',
                                            default => 'Koreksi',
                                        };
                                        $kelasBadge = match ($item->jenis) {
                                            'masuk' => 'bg-primary-soft text-primary border border-green-200',
                                            'keluar' => 'bg-red-50 text-bahaya border border-red-200',
                                            default => 'bg-aksen text-ink',
                                        };
                                        $tanda = match ($item->jenis) {
                                            'masuk' => '+',
                                            'keluar' => '-',
                                            default => $item->jumlah_poin >= 0 ? '+' : '-',
                                        };
                                        $kelasNominal = match ($item->jenis) {
                                            'masuk' => 'text-primary',
                                            'keluar' => 'text-bahaya',
                                            default => 'text-ink',
                                        };
                                        $keterangan = $item->keterangan ?: $labelJenis;
                                    @endphp
                                    <li class="px-5 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="min-w-0 space-y-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-xs font-bold px-2.5 py-0.5 rounded-md {{ $kelasBadge }}">
                                                    {{ $labelJenis }}
                                                </span>
                                                @if ($item->transaksi)
                                                    <span class="text-xs font-medium text-gray-600 tabular-nums">
                                                        {{ $item->transaksi->nomor_invoice }}
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-sm font-semibold text-ink break-words">
                                                {{ $keterangan }}
                                            </p>
                                            <p class="text-xs text-gray-600 tabular-nums">
                                                {{ $fmtWaktu($item->created_at) }}
                                            </p>
                                        </div>

                                        <div class="sm:text-right shrink-0 flex sm:flex-col items-baseline sm:items-end justify-between gap-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-gray-100">
                                            <p class="text-base font-bold tabular-nums {{ $kelasNominal }}">
                                                {{ $tanda }}{{ number_format(abs($item->jumlah_poin), 0, ',', '.') }} poin
                                            </p>
                                            <p class="text-xs text-gray-600 tabular-nums">
                                                Saldo: {{ number_format($item->poin_sebelum, 0, ',', '.') }} jadi {{ number_format($item->poin_sesudah, 0, ',', '.') }}
                                            </p>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                </div>
            @else
                {{-- Grid 2 Kolom Full-Width: Kiri Status/Info & Daftar (7 col), Kanan Katalog Hadiah (5 col) --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <div class="lg:col-span-7 space-y-4">
                        @if ($statusPencarian === 'belum_cari')
                            <section aria-label="Informasi program poin" x-data="{ bukaDaftar: {{ $errors->any() ? 'true' : 'false' }} }" class="space-y-4">
                                <div class="bg-primary-soft border border-green-200 rounded-2xl p-5 sm:p-6">
                                    <h2 class="text-base sm:text-lg font-bold text-ink">Cara Mengumpulkan &amp; Menukar Poin</h2>
                                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div class="bg-white border border-green-200 rounded-xl p-3.5">
                                            <p class="text-xs font-bold text-primary uppercase">1. Belanja</p>
                                            <p class="mt-1 text-sm font-bold text-ink tabular-nums">Rp{{ number_format($rupiahPerPoin, 0, ',', '.') }} = 1 poin</p>
                                            <p class="mt-0.5 text-xs text-gray-600">Otomatis masuk saat pembayaran di kasir kedai.</p>
                                        </div>
                                        <div class="bg-white border border-green-200 rounded-xl p-3.5">
                                            <p class="text-xs font-bold text-primary uppercase">2. Potongan Harga</p>
                                            <p class="mt-1 text-sm font-bold text-ink tabular-nums">{{ $kelipatanTukarPoin }} poin = Rp{{ number_format($kelipatanTukarPoin * $nilaiTukarPoin, 0, ',', '.') }}</p>
                                            <p class="mt-0.5 text-xs text-gray-600">Kelipatan {{ $kelipatanTukarPoin }} poin langsung potong tagihan.</p>
                                        </div>
                                        <div class="bg-white border border-green-200 rounded-xl p-3.5">
                                            <p class="text-xs font-bold text-primary uppercase">3. Menu Gratis</p>
                                            <p class="mt-1 text-sm font-bold text-ink">Bebas Pilih</p>
                                            <p class="mt-0.5 text-xs text-gray-600">Tukar 1 menu hadiah atau kumpulkan dulu.</p>
                                        </div>
                                    </div>
                                    <div class="mt-5 pt-4 border-t border-green-200 flex flex-wrap items-center justify-between gap-3">
                                        <p class="text-sm text-gray-700">Belum jadi member? Daftar sekarang atau lewat kasir.</p>
                                        <button
                                            type="button"
                                            @click="bukaDaftar = !bukaDaftar"
                                            :aria-expanded="bukaDaftar.toString()"
                                            aria-controls="form-daftar-mandiri"
                                            class="min-h-11 px-5 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                        >
                                            <span x-text="bukaDaftar ? 'Tutup Form Pendaftaran' : 'Daftar Member Baru'"></span>
                                        </button>
                                    </div>
                                </div>

                                <div id="form-daftar-mandiri" x-show="bukaDaftar" x-cloak class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6">
                                    <h2 class="text-lg font-bold text-ink">Daftar Member Baru</h2>
                                    <p class="mt-1 text-sm text-gray-600">
                                        Isi nama dan nomor HP aktif Anda. Saldo awal dimulai dari 0 poin dan langsung aktif digunakan di kasir.
                                    </p>
                                    @if ($errors->any())
                                        <div role="alert" class="mt-4 px-4 py-3 bg-red-50 border border-red-200 text-bahaya rounded-xl text-sm">
                                            <ul class="list-disc list-inside space-y-0.5">
                                                @foreach ($errors->all() as $pesan)
                                                    <li>{{ $pesan }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                    <form method="POST" action="{{ route('member.daftar') }}" x-data="{ sedangDaftar: false }" @submit="sedangDaftar = true" class="mt-4 space-y-4">
                                        @csrf
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                            <div>
                                                <label for="daftar_nama_awal" class="block text-sm font-semibold text-ink">Nama Lengkap</label>
                                                <input
                                                    id="daftar_nama_awal"
                                                    name="nama"
                                                    type="text"
                                                    required
                                                    maxlength="100"
                                                    value="{{ old('nama') }}"
                                                    placeholder="Masukkan nama Anda"
                                                    class="mt-1.5 w-full min-h-11 px-4 rounded-xl border bg-white text-base text-ink placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary {{ $errors->has('nama') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}"
                                                >
                                            </div>
                                            <div>
                                                <label for="daftar_no_hp_awal" class="block text-sm font-semibold text-ink">Nomor HP</label>
                                                <input
                                                    id="daftar_no_hp_awal"
                                                    name="no_hp"
                                                    type="tel"
                                                    inputmode="tel"
                                                    required
                                                    value="{{ old('no_hp') }}"
                                                    placeholder="Masukkan nomor HP Anda, mis. 08xxxxxxxxxx"
                                                    class="mt-1.5 w-full min-h-11 px-4 rounded-xl border bg-white text-base text-ink placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary {{ $errors->has('no_hp') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}"
                                                >
                                            </div>
                                        </div>
                                        <button
                                            type="submit"
                                            :disabled="sedangDaftar"
                                            :aria-busy="sedangDaftar.toString()"
                                            class="min-h-11 px-6 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover active:bg-green-800 disabled:opacity-60 text-white text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                        >
                                            <span x-show="!sedangDaftar">Daftar Member</span>
                                            <span x-show="sedangDaftar" x-cloak>Mendaftarkan...</span>
                                        </button>
                                    </form>
                                </div>
                            </section>
                        @elseif ($statusPencarian === 'kosong')
                            <section role="alert" class="bg-white border border-red-200 rounded-2xl p-5 sm:p-6">
                                <div class="flex items-start gap-3">
                                    <span class="w-9 h-9 rounded-lg bg-red-50 text-bahaya flex items-center justify-center shrink-0" aria-hidden="true">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <h2 class="text-base font-bold text-bahaya">Nomor HP belum diisi</h2>
                                        <p class="mt-1 text-sm text-gray-700 leading-relaxed">
                                            Masukkan nomor HP member yang terdaftar pada kolom di atas, lalu tekan tombol Cek Poin.
                                        </p>
                                    </div>
                                </div>
                            </section>
                        @elseif ($statusPencarian === 'tidak_ditemukan')
                            <section role="status" x-data="{ bukaDaftar: {{ $errors->any() ? 'true' : 'false' }} }" class="space-y-4">
                                <div class="bg-white border border-gray-200 rounded-2xl p-5 sm:p-6">
                                    <div class="flex items-start gap-3">
                                        <span class="w-9 h-9 rounded-lg bg-primary-soft text-primary flex items-center justify-center shrink-0" aria-hidden="true">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                                            </svg>
                                        </span>
                                        <div class="flex-1">
                                            <h2 class="text-base font-bold text-ink">Nomor belum terdaftar</h2>
                                            <p class="mt-1 text-sm text-gray-700 leading-relaxed">
                                                Nomor <span class="font-semibold text-ink tabular-nums">{{ $noHpNormal }}</span> belum terdaftar sebagai member 3 Berkah Esteh. Anda bisa memeriksa nomor lain atau mendaftar langsung sekarang.
                                            </p>
                                            <div class="mt-4 flex flex-wrap gap-3">
                                                <button
                                                    type="button"
                                                    @click="bukaDaftar = !bukaDaftar"
                                                    :aria-expanded="bukaDaftar.toString()"
                                                    aria-controls="form-daftar-member"
                                                    class="min-h-11 px-5 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                                >
                                                    <span x-text="bukaDaftar ? 'Tutup Form Daftar' : 'Daftar Member'"></span>
                                                </button>
                                                <a href="{{ route('member.index') }}"
                                                    class="min-h-11 px-5 inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-ink text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                                    Cari nomor lain
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="form-daftar-member" x-show="bukaDaftar" x-cloak class="bg-white border border-green-200 rounded-2xl p-5 sm:p-6">
                                    <h2 class="text-lg font-bold text-ink">Daftar Member</h2>
                                    <p class="mt-1 text-sm text-gray-600">
                                        Lengkapi nama dan nomor HP Anda. Keanggotaan langsung aktif dengan saldo awal 0 poin.
                                    </p>
                                    @if ($errors->any())
                                        <div role="alert" class="mt-4 px-4 py-3 bg-red-50 border border-red-200 text-bahaya rounded-xl text-sm">
                                            <ul class="list-disc list-inside space-y-0.5">
                                                @foreach ($errors->all() as $pesan)
                                                    <li>{{ $pesan }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                    <form method="POST" action="{{ route('member.daftar') }}" x-data="{ sedangDaftar: false }" @submit="sedangDaftar = true" class="mt-4 space-y-4">
                                        @csrf
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                            <div>
                                                <label for="daftar_nama" class="block text-sm font-semibold text-ink">Nama Lengkap</label>
                                                <input
                                                    id="daftar_nama"
                                                    name="nama"
                                                    type="text"
                                                    required
                                                    maxlength="100"
                                                    value="{{ old('nama') }}"
                                                    placeholder="Masukkan nama Anda"
                                                    class="mt-1.5 w-full min-h-11 px-4 rounded-xl border bg-white text-base text-ink placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary {{ $errors->has('nama') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}"
                                                >
                                            </div>
                                            <div>
                                                <label for="daftar_no_hp" class="block text-sm font-semibold text-ink">Nomor HP</label>
                                                <input
                                                    id="daftar_no_hp"
                                                    name="no_hp"
                                                    type="tel"
                                                    inputmode="tel"
                                                    required
                                                    value="{{ old('no_hp', $noHpNormal) }}"
                                                    placeholder="Masukkan nomor HP Anda, mis. 08xxxxxxxxxx"
                                                    class="mt-1.5 w-full min-h-11 px-4 rounded-xl border bg-white text-base text-ink placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary {{ $errors->has('no_hp') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}"
                                                >
                                            </div>
                                        </div>
                                        <button
                                            type="submit"
                                            :disabled="sedangDaftar"
                                            :aria-busy="sedangDaftar.toString()"
                                            class="min-h-11 px-6 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover active:bg-green-800 disabled:opacity-60 text-white text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                        >
                                            <span x-show="!sedangDaftar">Simpan &amp; Daftar Member</span>
                                            <span x-show="sedangDaftar" x-cloak>Mendaftarkan...</span>
                                        </button>
                                    </form>
                                </div>
                            </section>
                        @elseif ($statusPencarian === 'nonaktif')
                            <section role="status" class="bg-white border border-red-200 rounded-2xl p-5 sm:p-6">
                                <div class="flex items-start gap-3">
                                    <span class="w-9 h-9 rounded-lg bg-red-50 text-bahaya flex items-center justify-center shrink-0" aria-hidden="true">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636l-12.728 12.728M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <h2 class="text-base font-bold text-bahaya">Keanggotaan sedang nonaktif</h2>
                                        <p class="mt-1 text-sm text-gray-700 leading-relaxed">
                                            Nomor <span class="font-semibold text-ink tabular-nums">{{ $noHpNormal }}</span> tercatat nonaktif sehingga saldo poin aktif tidak ditampilkan. Hubungi kasir atau admin kedai jika Anda ingin mengaktifkan kembali keanggotaan ini.
                                        </p>
                                    </div>
                                </div>
                            </section>
                        @endif
                    </div>

                    {{-- Kolom Kanan: Katalog Hadiah Menu Gratis langsung terlihat di layar pertama --}}
                    <aside aria-label="Katalog hadiah poin" class="lg:col-span-5 bg-white border border-gray-200 rounded-2xl p-5 sm:p-6 space-y-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-base sm:text-lg font-bold text-ink">Katalog Hadiah Menu Gratis</h2>
                                <p class="text-xs sm:text-sm text-gray-600 mt-0.5">
                                    Langsung bisa ditukar saat bertransaksi di kasir kedai.
                                </p>
                            </div>
                            @if ($daftarHadiah->isNotEmpty())
                                <span class="bg-aksen/25 border border-amber-400/70 text-ink text-xs font-bold px-2.5 py-1 rounded-lg tabular-nums shrink-0">
                                    {{ $daftarHadiah->count() }} Menu
                                </span>
                            @endif
                        </div>

                        @if ($daftarHadiah->isEmpty())
                            <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 p-4 text-xs sm:text-sm text-gray-600 leading-relaxed">
                                Belum ada menu hadiah gratis aktif saat ini. Poin tetap bisa ditukar potongan harga kelipatan {{ $kelipatanTukarPoin }} poin = Rp{{ number_format($kelipatanTukarPoin * $nilaiTukarPoin, 0, ',', '.') }}.
                            </div>
                        @else
                            <div class="space-y-2.5">
                                @foreach ($daftarHadiah as $h)
                                    <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-ink truncate">{{ $h->menu->nama }}</p>
                                            <p class="text-xs text-gray-600 tabular-nums mt-0.5">
                                                Harga normal Rp{{ number_format($h->menu->harga, 0, ',', '.') }}
                                            </p>
                                        </div>
                                        <span class="bg-aksen text-ink text-xs font-bold px-3 py-1 rounded-lg tabular-nums shrink-0">
                                            {{ number_format($h->poin_dibutuhkan, 0, ',', '.') }} poin
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </aside>
                </div>
            @endif
        </div>
    </main>

    <footer class="bg-green-900 text-green-100 mt-auto">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs sm:text-sm">
            <p class="text-green-200">&copy; {{ date('Y') }} 3 Berkah Esteh Desa dan Kletikan.</p>
            <a href="{{ route('landing') }}"
                class="min-h-11 inline-flex items-center text-green-100 hover:text-aksen font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen rounded">
                Kembali ke Halaman Utama
            </a>
        </div>
    </footer>
</body>
</html>
