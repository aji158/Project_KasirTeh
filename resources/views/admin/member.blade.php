@extends('layouts.admin')

@section('judul', 'Kelola Member | 3 Berkah Esteh')
@section('judul_topbar', 'Pengguna & Loyalitas · Member')

@section('konten')
<div class="max-w-7xl mx-auto px-4 lg:px-6 py-5 sm:py-6 space-y-5"
    x-data="{
        modalKoreksi: false,
        koreksiMember: null,
        koreksiArah: 'tambah',
        koreksiJumlah: '',
        koreksiAlasan: '',
        modalEditHadiah: false,
        editHadiah: null,
        editPoin: '',
        konfirmasiHapusId: null,
        bukaKoreksi(m) {
            this.koreksiMember = m;
            this.koreksiArah = 'tambah';
            this.koreksiJumlah = '';
            this.koreksiAlasan = '';
            this.modalKoreksi = true;
        },
        tutupKoreksi() {
            this.modalKoreksi = false;
        },
        bukaEditHadiah(h) {
            this.editHadiah = h;
            this.editPoin = String(h.poin_dibutuhkan);
            this.modalEditHadiah = true;
        },
        tutupEditHadiah() {
            this.modalEditHadiah = false;
        }
    }"
    @keydown.escape.window="modalKoreksi = false; modalEditHadiah = false"
>
    {{-- Navigasi sub-bagian Pengguna & Loyalitas (mobile saja; desktop sudah di sidebar) --}}
    <nav aria-label="Sub-menu Pengguna dan Loyalitas" class="flex flex-wrap gap-2 lg:hidden">
        <a href="{{ route('admin.akun', ['tab' => 'kasir']) }}"
            class="h-11 px-4 inline-flex items-center rounded-xl bg-white border border-gray-200 text-gray-700 text-sm font-semibold hover:bg-gray-50 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
            Akun Kasir
        </a>
        <a href="{{ route('admin.member') }}" aria-current="page"
            class="h-11 px-4 inline-flex items-center rounded-xl bg-primary text-white text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
            Member
        </a>
        <a href="{{ route('admin.akun', ['tab' => 'profil']) }}"
            class="h-11 px-4 inline-flex items-center rounded-xl bg-white border border-gray-200 text-gray-700 text-sm font-semibold hover:bg-gray-50 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
            Profil Admin
        </a>
    </nav>

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-ink">Kelola Member &amp; Hadiah Poin</h1>
            <p class="text-sm text-gray-600 mt-0.5">Pantau member, koreksi saldo poin dengan alasan tercatat, dan atur katalog hadiah penukaran poin.</p>
        </div>
        <p class="text-xs sm:text-sm text-gray-700 tabular-nums">
            <span class="font-semibold text-ink">{{ number_format($totalAktif, 0, ',', '.') }}</span> aktif dari
            <span class="font-semibold text-ink">{{ number_format($totalMember, 0, ',', '.') }}</span> member
            · Total <span class="font-semibold text-primary">{{ number_format($totalPoin, 0, ',', '.') }} poin</span>
        </p>
    </div>

    {{-- Tab Daftar Member | Hadiah Poin --}}
    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Tab pengelolaan member">
        <a href="{{ route('admin.member', ['tab' => 'daftar']) }}"
            aria-current="{{ $tab === 'daftar' ? 'page' : 'false' }}"
            class="h-11 px-5 inline-flex items-center gap-2 rounded-xl text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $tab === 'daftar' ? 'bg-primary text-white' : 'bg-white border border-gray-200 text-ink hover:bg-gray-50' }}">
            <span>Daftar Member</span>
            <span class="text-xs px-2 py-0.5 rounded-md tabular-nums {{ $tab === 'daftar' ? 'bg-green-700 text-white' : 'bg-gray-100 text-gray-700' }}">{{ number_format($totalMember, 0, ',', '.') }}</span>
        </a>
        <a href="{{ route('admin.member', ['tab' => 'hadiah']) }}"
            aria-current="{{ $tab === 'hadiah' ? 'page' : 'false' }}"
            class="h-11 px-5 inline-flex items-center gap-2 rounded-xl text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $tab === 'hadiah' ? 'bg-primary text-white' : 'bg-white border border-gray-200 text-ink hover:bg-gray-50' }}">
            <span>Hadiah Poin</span>
            <span class="text-xs px-2 py-0.5 rounded-md tabular-nums {{ $tab === 'hadiah' ? 'bg-green-700 text-white' : 'bg-gray-100 text-gray-700' }}">{{ number_format($totalHadiahAktif, 0, ',', '.') }} aktif</span>
        </a>
    </div>

    @if ($errors->any())
        <div role="alert" class="bg-red-50 border border-red-200 text-bahaya rounded-2xl px-4 py-3 text-sm">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($tab === 'daftar')
        {{-- Pencarian --}}
        <form method="GET" action="{{ route('admin.member') }}" class="bg-white border border-gray-200 rounded-2xl shadow-xs p-4 flex flex-col sm:flex-row gap-2.5">
            <label for="cari-member" class="sr-only">Cari nama atau nomor HP member</label>
            <input
                id="cari-member"
                type="search"
                name="q"
                value="{{ $cari }}"
                placeholder="Cari nama atau nomor HP member"
                class="flex-1 h-11 px-4 rounded-xl border border-gray-300 bg-white text-sm text-ink placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary"
            >
            <div class="flex gap-2">
                <button type="submit"
                    class="flex-1 sm:flex-none h-11 px-5 rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                    Cari
                </button>
                @if ($cari !== '')
                    <a href="{{ route('admin.member') }}"
                        class="h-11 px-4 inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-ink text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Daftar Member --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-xs overflow-hidden">
            @if ($daftarMember->isEmpty())
                <div class="px-6 py-12 text-center">
                    @if ($cari !== '')
                        <p class="text-base font-semibold text-ink">Member tidak ditemukan</p>
                        <p class="mt-1 text-sm text-gray-600">Tidak ada member yang cocok dengan pencarian "{{ $cari }}".</p>
                        <a href="{{ route('admin.member') }}"
                            class="mt-4 h-11 px-5 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Tampilkan Semua Member
                        </a>
                    @else
                        <p class="text-base font-semibold text-ink">Belum ada member terdaftar</p>
                        <p class="mt-1 text-sm text-gray-600">Member baru dapat didaftarkan melalui halaman Cek Poin Member atau daftar kilat di POS kasir.</p>
                    @endif
                </div>
            @else
                <ul class="divide-y divide-gray-200">
                    @foreach ($daftarMember as $m)
                        <li class="px-4 sm:px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-primary-soft/40 transition">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-base font-bold text-ink break-words">{{ $m->nama }}</p>
                                    @if ($m->aktif)
                                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-md bg-primary-soft text-primary border border-green-200">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-md bg-red-50 text-bahaya border border-red-200">
                                            Nonaktif
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-600 tabular-nums">
                                    {{ $m->no_hp }} · {{ number_format($m->transaksi_count, 0, ',', '.') }} transaksi
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2.5 pt-2 sm:pt-0 border-t sm:border-t-0 border-gray-100 shrink-0">
                                <div class="sm:text-right mr-1">
                                    <p class="text-xs text-gray-600">Saldo Poin</p>
                                    <p class="text-base font-bold text-primary tabular-nums">
                                        {{ number_format($m->poin, 0, ',', '.') }} poin
                                    </p>
                                </div>

                                @php
                                    $dataKoreksiMember = [
                                        'id' => $m->id,
                                        'nama' => $m->nama,
                                        'poin' => $m->poin,
                                        'url' => route('admin.member.koreksi_poin', $m),
                                    ];
                                @endphp
                                <button type="button"
                                    @click="bukaKoreksi({{ \Illuminate\Support\Js::from($dataKoreksiMember) }})"
                                    class="h-11 px-3.5 rounded-xl border border-green-300 bg-primary-soft hover:bg-green-100 text-ink text-xs sm:text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                    Koreksi Poin
                                </button>

                                <form method="POST" action="{{ route('admin.member.toggle', $m) }}">
                                    @csrf
                                    <button type="submit"
                                        class="h-11 px-3.5 rounded-xl text-xs sm:text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $m->aktif
                                            ? 'border border-red-300 bg-white hover:bg-red-50 text-bahaya'
                                            : 'bg-primary hover:bg-primary-hover text-white' }}">
                                        {{ $m->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @else
        {{-- Tab Hadiah Poin: Tambah Hadiah --}}
        <section aria-label="Tambah hadiah poin" class="bg-white border border-gray-200 rounded-2xl shadow-xs p-5">
            <h2 class="text-base font-bold text-ink">Tambah Hadiah Poin</h2>
            <p class="text-xs sm:text-sm text-gray-600 mt-0.5">
                Pilih menu yang dapat ditukar gratis dengan poin member di kasir. Aturan potongan harga tetap aktif (kelipatan 10 poin = Rp3.000).
            </p>

            @if ($daftarMenuBaruHadiah->isEmpty())
                <p class="mt-4 text-sm text-gray-600">Semua menu yang ada sudah terdaftar di katalog hadiah poin.</p>
            @else
                <form method="POST" action="{{ route('admin.member.hadiah.store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-6">
                        <label for="hadiah-menu-id" class="block text-xs font-bold text-ink uppercase tracking-wide mb-1.5">Menu Hadiah</label>
                        <select id="hadiah-menu-id" name="menu_id" required
                            class="w-full h-11 px-3.5 rounded-xl border border-gray-300 bg-white text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                            <option value="">Pilih menu...</option>
                            @foreach ($daftarMenuBaruHadiah as $menuItem)
                                <option value="{{ $menuItem->id }}" @selected(old('menu_id') == $menuItem->id)>
                                    {{ $menuItem->nama }} (Rp{{ number_format($menuItem->harga, 0, ',', '.') }}){{ $menuItem->tersedia ? '' : ' · Habis' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label for="hadiah-poin-dibutuhkan" class="block text-xs font-bold text-ink uppercase tracking-wide mb-1.5">Poin Dibutuhkan</label>
                        <input id="hadiah-poin-dibutuhkan" type="number" name="poin_dibutuhkan" min="1" max="100000" required
                            value="{{ old('poin_dibutuhkan') }}"
                            placeholder="Contoh: 15"
                            class="w-full h-11 px-3.5 rounded-xl border border-gray-300 bg-white text-sm text-ink tabular-nums placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                    </div>
                    <div class="sm:col-span-3">
                        <button type="submit"
                            class="w-full h-11 px-5 rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Tambah Hadiah
                        </button>
                    </div>
                </form>
            @endif
        </section>

        {{-- Daftar Katalog Hadiah Poin --}}
        <div class="bg-white border border-gray-200 rounded-2xl shadow-xs overflow-hidden">
            @if ($daftarHadiah->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-base font-semibold text-ink">Belum ada katalog hadiah poin</p>
                    <p class="mt-1 text-sm text-gray-600">Tambahkan menu hadiah di atas agar member bisa menukar poinnya dengan menu gratis di kasir.</p>
                </div>
            @else
                <ul class="divide-y divide-gray-200">
                    @foreach ($daftarHadiah as $h)
                        <li class="px-4 sm:px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-primary-soft/40 transition">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-base font-bold text-ink break-words">{{ $h->menu?->nama ?? 'Menu terhapus' }}</p>
                                    @if ($h->aktif)
                                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-md bg-primary-soft text-primary border border-green-200">Aktif</span>
                                    @else
                                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-md bg-gray-100 text-gray-700 border border-gray-200">Nonaktif</span>
                                    @endif
                                    @if ($h->menu && ! $h->menu->tersedia)
                                        <span class="text-xs font-bold px-2.5 py-0.5 rounded-md bg-red-50 text-bahaya border border-red-200">Menu Habis</span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-600 tabular-nums">
                                    {{ $h->menu?->kategori ?? '-' }} · Harga normal Rp{{ number_format($h->menu?->harga ?? 0, 0, ',', '.') }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-gray-100 shrink-0">
                                <span class="bg-aksen/25 border border-amber-400/70 text-ink text-sm font-bold px-3 py-1.5 rounded-xl tabular-nums mr-1">
                                    {{ number_format($h->poin_dibutuhkan, 0, ',', '.') }} poin
                                </span>

                                @php
                                    $dataEditHadiah = [
                                        'id' => $h->id,
                                        'nama' => $h->menu?->nama ?? 'Hadiah',
                                        'poin_dibutuhkan' => $h->poin_dibutuhkan,
                                        'url' => route('admin.member.hadiah.update', $h),
                                    ];
                                @endphp
                                <button type="button"
                                    @click="bukaEditHadiah({{ \Illuminate\Support\Js::from($dataEditHadiah) }})"
                                    class="h-11 px-3.5 rounded-xl border border-green-300 bg-primary-soft hover:bg-green-100 text-ink text-xs sm:text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                    Ubah Poin
                                </button>

                                <form method="POST" action="{{ route('admin.member.hadiah.toggle', $h) }}">
                                    @csrf
                                    <button type="submit"
                                        class="h-11 px-3.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-ink text-xs sm:text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                        {{ $h->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.member.hadiah.destroy', $h) }}"
                                    @submit.prevent="if (konfirmasiHapusId === {{ $h->id }}) { $el.submit(); } else { konfirmasiHapusId = {{ $h->id }}; setTimeout(() => { if (konfirmasiHapusId === {{ $h->id }}) konfirmasiHapusId = null; }, 3500); }">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        :class="konfirmasiHapusId === {{ $h->id }} ? 'bg-bahaya text-white border-bahaya' : 'border-red-300 bg-white hover:bg-red-50 text-bahaya'"
                                        class="h-11 px-3.5 rounded-xl border text-xs sm:text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                                        x-text="konfirmasiHapusId === {{ $h->id }} ? 'Yakin Hapus?' : 'Hapus'">
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    {{-- Modal Koreksi Poin Manual --}}
    <div x-show="modalKoreksi" x-cloak role="dialog" aria-modal="true" aria-labelledby="judul-modal-koreksi"
        class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-green-900/60" @click="tutupKoreksi()" aria-hidden="true"></div>
        <div class="relative bg-white border border-green-200 rounded-2xl shadow-xl w-full max-w-md p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h2 id="judul-modal-koreksi" class="text-lg font-bold text-ink">Koreksi Poin Member</h2>
                <button type="button" @click="tutupKoreksi()" aria-label="Tutup modal koreksi poin"
                    class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
            </div>

            <div class="bg-primary-soft border border-green-200 rounded-xl px-4 py-3 mb-4">
                <p class="text-sm font-bold text-ink" x-text="koreksiMember?.nama ?? ''"></p>
                <p class="text-xs text-green-700 tabular-nums mt-0.5"
                    x-text="`Saldo saat ini: ${Number(koreksiMember?.poin ?? 0).toLocaleString('id-ID')} poin`"></p>
            </div>

            <form method="POST" :action="koreksiMember?.url ?? '#'" class="space-y-4">
                @csrf
                <div>
                    <p class="text-xs font-bold text-ink uppercase tracking-wide mb-2">Jenis Koreksi</p>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="min-h-11 px-3 rounded-xl border flex items-center justify-center gap-2 text-sm font-semibold cursor-pointer transition"
                            :class="koreksiArah === 'tambah' ? 'bg-primary-soft border-primary text-primary ring-1 ring-primary' : 'border-gray-300 text-ink hover:bg-gray-50'">
                            <input type="radio" name="arah" value="tambah" x-model="koreksiArah" class="sr-only">
                            <span>Tambah Poin (+)</span>
                        </label>
                        <label class="min-h-11 px-3 rounded-xl border flex items-center justify-center gap-2 text-sm font-semibold cursor-pointer transition"
                            :class="koreksiArah === 'kurangi' ? 'bg-red-50 border-bahaya text-bahaya ring-1 ring-bahaya' : 'border-gray-300 text-ink hover:bg-gray-50'">
                            <input type="radio" name="arah" value="kurangi" x-model="koreksiArah" class="sr-only">
                            <span>Kurangi Poin (-)</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="koreksi-jumlah-poin" class="block text-xs font-bold text-ink uppercase tracking-wide mb-1.5">Jumlah Poin</label>
                    <input id="koreksi-jumlah-poin" type="number" name="jumlah_poin" x-model="koreksiJumlah" min="1" max="100000" required
                        placeholder="Masukkan jumlah poin"
                        class="w-full h-11 px-3.5 rounded-xl border border-gray-300 bg-white text-sm text-ink tabular-nums placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                </div>

                <div>
                    <label for="koreksi-alasan" class="block text-xs font-bold text-ink uppercase tracking-wide mb-1.5">Alasan Koreksi (Wajib)</label>
                    <input id="koreksi-alasan" type="text" name="alasan" x-model="koreksiAlasan" minlength="3" maxlength="180" required
                        placeholder="Contoh: Koreksi salah input transaksi"
                        class="w-full h-11 px-3.5 rounded-xl border border-gray-300 bg-white text-sm text-ink placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                </div>

                <div class="flex gap-2.5 pt-1">
                    <button type="button" @click="tutupKoreksi()"
                        class="flex-1 h-11 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-ink text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        Batal
                    </button>
                    <button type="submit"
                        class="flex-1 h-11 rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        Simpan Koreksi
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Ubah Poin Hadiah --}}
    <div x-show="modalEditHadiah" x-cloak role="dialog" aria-modal="true" aria-labelledby="judul-modal-edit-hadiah"
        class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-green-900/60" @click="tutupEditHadiah()" aria-hidden="true"></div>
        <div class="relative bg-white border border-green-200 rounded-2xl shadow-xl w-full max-w-sm p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h2 id="judul-modal-edit-hadiah" class="text-lg font-bold text-ink">Ubah Poin Hadiah</h2>
                <button type="button" @click="tutupEditHadiah()" aria-label="Tutup modal ubah hadiah"
                    class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
            </div>

            <p class="text-sm font-bold text-ink mb-3" x-text="editHadiah?.nama ?? ''"></p>

            <form method="POST" :action="editHadiah?.url ?? '#'" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="edit-poin-dibutuhkan" class="block text-xs font-bold text-ink uppercase tracking-wide mb-1.5">Poin Dibutuhkan</label>
                    <input id="edit-poin-dibutuhkan" type="number" name="poin_dibutuhkan" x-model="editPoin" min="1" max="100000" required
                        class="w-full h-11 px-3.5 rounded-xl border border-gray-300 bg-white text-sm text-ink tabular-nums focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                </div>
                <div class="flex gap-2.5">
                    <button type="button" @click="tutupEditHadiah()"
                        class="flex-1 h-11 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-ink text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        Batal
                    </button>
                    <button type="submit"
                        class="flex-1 h-11 rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
