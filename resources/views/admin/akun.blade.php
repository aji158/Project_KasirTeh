@extends('layouts.admin')

@section('judul', ($tab === 'profil' ? 'Profil Admin' : 'Akun Kasir') . ' | 3 Berkah Esteh')
@section('judul_topbar', 'Pengguna & Loyalitas · ' . ($tab === 'profil' ? 'Profil Admin' : 'Akun Kasir'))

@section('konten')
<div x-data="akunAdmin()" class="max-w-7xl mx-auto px-4 lg:px-6 py-5 sm:py-6 space-y-5">

    {{-- Navigasi sub-bagian Pengguna & Loyalitas (mobile saja; desktop sudah di sidebar) --}}
    <nav aria-label="Sub-menu Pengguna dan Loyalitas" class="flex flex-wrap gap-2 lg:hidden">
        <a href="{{ route('admin.akun', ['tab' => 'kasir']) }}"
            @if ($tab === 'kasir') aria-current="page" @endif
            class="h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $tab === 'kasir'
                ? 'bg-primary text-white'
                : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            Akun Kasir
        </a>
        <a href="{{ route('admin.member') }}"
            class="h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold bg-white text-gray-700 border border-gray-200 hover:bg-gray-50 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
            Member
        </a>
        <a href="{{ route('admin.akun', ['tab' => 'profil']) }}"
            @if ($tab === 'profil') aria-current="page" @endif
            class="h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $tab === 'profil'
                ? 'bg-primary text-white'
                : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            Profil Admin
        </a>
    </nav>

    @if ($errors->any())
        <div role="alert" class="px-4 py-3 bg-red-50 border border-red-200 text-bahaya rounded-2xl text-sm">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($tab === 'profil')
        {{-- Bagian Profil Admin (grid 2 kolom responsif) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            {{-- Kiri: Kartu Identitas Akun --}}
            <section aria-labelledby="judul-identitas-admin" class="lg:col-span-5 bg-white border border-gray-200 rounded-2xl shadow-xs p-6 flex flex-col justify-between gap-6">
                <div class="space-y-6">
                    <div class="flex items-center gap-4">
                        <div class="w-20 h-20 rounded-full bg-primary-soft border border-green-200 flex items-center justify-center shrink-0" aria-hidden="true">
                            <span class="text-3xl font-bold text-primary">{{ strtoupper(substr($pengguna->nama, 0, 1)) }}</span>
                        </div>
                        <div class="min-w-0">
                            <h1 id="judul-identitas-admin" class="text-xl font-bold text-ink truncate">{{ $pengguna->nama }}</h1>
                            <p class="text-sm text-gray-600 mt-0.5 truncate">{{ $pengguna->username }}</p>
                            <div class="mt-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-primary-soft text-primary border border-green-200">
                                    {{ ucfirst($pengguna->peran) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <dl class="pt-5 border-t border-gray-100 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-gray-600">Lokasi</dt>
                            <dd class="font-semibold text-ink text-right">Sewon, Bantul</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-gray-600">Status</dt>
                            <dd>
                                @if ($pengguna->aktif)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-primary-soft text-primary border border-green-200">Aktif</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-red-50 text-bahaya border border-red-200">Nonaktif</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-gray-600">Username</dt>
                            <dd class="font-semibold text-ink text-right truncate">{{ $pengguna->username }}</dd>
                        </div>
                    </dl>
                </div>

                <form method="POST" action="{{ route('logout') }}" class="pt-5 border-t border-gray-100">
                    @csrf
                    <button type="submit"
                        class="w-full min-h-11 px-4 rounded-xl border border-gray-300 bg-white text-sm font-semibold text-ink hover:border-red-300 hover:bg-red-50 hover:text-bahaya active:bg-red-100 motion-safe:active:scale-[0.98] transition inline-flex items-center justify-center gap-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar dari Panel Admin</span>
                    </button>
                </form>
            </section>

            {{-- Kanan: Kartu Keamanan / Ganti Password (tampil langsung) --}}
            <section aria-labelledby="judul-keamanan-admin" class="lg:col-span-7 bg-white border border-gray-200 rounded-2xl shadow-xs p-6">
                <div class="mb-5 pb-4 border-b border-gray-100">
                    <h2 id="judul-keamanan-admin" class="text-lg font-bold text-ink">Ganti Password</h2>
                    <p class="text-sm text-gray-600 mt-1">Perbarui password akun admin secara berkala untuk menjaga keamanan akses.</p>
                </div>

                <form method="POST" action="{{ route('admin.akun.password') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="password_lama" class="block text-xs font-semibold text-ink mb-1.5">Password Lama</label>
                        <input id="password_lama" type="password" name="password_lama" autocomplete="current-password"
                            class="w-full min-h-11 border rounded-xl px-4 text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none {{ $errors->has('password_lama') ? 'border-red-400 bg-red-50' : 'border-gray-300 bg-white' }}">
                        @error('password_lama')
                            <p class="text-xs text-bahaya mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_baru" class="block text-xs font-semibold text-ink mb-1.5">Password Baru</label>
                        <input id="password_baru" type="password" name="password_baru" autocomplete="new-password"
                            class="w-full min-h-11 border rounded-xl px-4 text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none {{ $errors->has('password_baru') ? 'border-red-400 bg-red-50' : 'border-gray-300 bg-white' }}">
                        @error('password_baru')
                            <p class="text-xs text-bahaya mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_baru_confirmation" class="block text-xs font-semibold text-ink mb-1.5">Konfirmasi Password Baru</label>
                        <input id="password_baru_confirmation" type="password" name="password_baru_confirmation" autocomplete="new-password"
                            class="w-full min-h-11 border border-gray-300 bg-white rounded-xl px-4 text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none">
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                            class="w-full sm:w-auto min-h-11 px-6 bg-primary hover:bg-primary-hover active:bg-green-800 text-white font-semibold rounded-xl motion-safe:active:scale-[0.98] transition text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Simpan Password
                        </button>
                    </div>
                </form>
            </section>
        </div>
    @else
        {{-- Bagian Kelola Akun Kasir --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-ink">Akun Kasir</h1>
                <p class="text-sm text-gray-600 mt-0.5">Tambah akun kasir baru, ubah nama, reset password, atau atur status aktif.</p>
            </div>
            <button type="button" @click="bukaTambah()"
                class="bg-primary hover:bg-primary-hover text-white text-sm font-semibold px-4 h-11 rounded-xl motion-safe:active:scale-[0.98] transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                + Tambah Kasir
            </button>
        </div>

        <div class="bg-white border border-gray-200 rounded-2xl shadow-xs divide-y divide-gray-200 overflow-hidden">
            @forelse ($kasir as $k)
                <div class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-primary-soft/40 transition">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="font-bold text-ink">{{ $k->nama }}</p>
                            @if ($k->aktif)
                                <span class="bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-0.5 rounded-md">Aktif</span>
                            @else
                                <span class="bg-red-50 text-bahaya border border-red-200 text-xs font-semibold px-2.5 py-0.5 rounded-md">Nonaktif</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-600 mt-0.5">{{ $k->username }}</p>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap shrink-0">
                        <button type="button" @click="bukaEdit(@js(['id' => $k->id, 'nama' => $k->nama]))"
                            class="h-11 px-3.5 rounded-xl border border-gray-300 bg-white text-xs sm:text-sm font-semibold text-ink hover:bg-gray-50 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Ubah
                        </button>
                        <button type="button" @click="bukaReset(@js(['id' => $k->id, 'nama' => $k->nama]))"
                            class="h-11 px-3.5 rounded-xl border border-gray-300 bg-white text-xs sm:text-sm font-semibold text-ink hover:bg-gray-50 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                            Reset
                        </button>
                        <form method="POST" action="{{ route('admin.akun.kasir.toggle', $k) }}">
                            @csrf
                            <button type="submit"
                                class="h-11 px-3.5 rounded-xl border bg-white text-xs sm:text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $k->aktif ? 'border-red-300 text-bahaya hover:bg-red-50' : 'border-green-300 text-primary hover:bg-primary-soft' }}">
                                {{ $k->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="px-6 py-12 text-center">
                    <p class="text-base font-semibold text-ink">Belum ada akun kasir</p>
                    <p class="mt-1 text-sm text-gray-600">Tekan tombol Tambah Kasir untuk membuat akun kasir pertama.</p>
                </div>
            @endforelse
        </div>

        {{-- Modal Tambah / Ubah Nama --}}
        <div x-show="modal" x-cloak @keydown.escape.window="modal=false" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-modal-kasir">
            <div x-show="modal"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-120"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="absolute inset-0 bg-green-900/60" @click="modal=false" aria-hidden="true"></div>
            <div x-show="modal"
                 x-transition:enter="transition ease-out duration-180"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-120"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                 class="relative bg-white border border-gray-200 rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                <form :action="form.id ? '/admin/akun/kasir/' + form.id : '{{ route('admin.akun.kasir.store') }}'"
                    method="POST" class="max-h-[90dvh] overflow-y-auto p-6">
                    @csrf
                    <template x-if="form.id">
                        <input type="hidden" name="_method" value="PUT">
                    </template>
                    <div class="flex items-center justify-between gap-2 mb-5">
                        <h2 id="judul-modal-kasir" class="font-bold text-xl text-ink" x-text="form.id ? 'Ubah Nama Kasir' : 'Tambah Kasir'"></h2>
                        <button type="button" @click="modal=false" aria-label="Tutup dialog"
                            class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
                    </div>

                    <div class="mb-3">
                        <label for="kasir_nama" class="block text-xs font-semibold text-ink uppercase mb-1.5">Nama</label>
                        <input id="kasir_nama" type="text" name="nama" x-model="form.nama" required maxlength="100"
                            class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                    </div>

                    <template x-if="!form.id">
                        <div class="mb-3">
                            <label for="kasir_username" class="block text-xs font-semibold text-ink uppercase mb-1.5">Username</label>
                            <input id="kasir_username" type="text" name="username" x-model="form.username" required maxlength="50"
                                class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                        </div>
                    </template>

                    <template x-if="!form.id">
                        <div class="mb-5">
                            <label for="kasir_password" class="block text-xs font-semibold text-ink uppercase mb-1.5">Password Awal</label>
                            <input id="kasir_password" type="password" name="password" x-model="form.password" required minlength="8"
                                autocomplete="new-password"
                                class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                        </div>
                    </template>

                    <div class="flex gap-3 mt-5">
                        <button type="button" @click="modal=false"
                            class="flex-1 h-11 border border-gray-300 rounded-xl font-semibold text-ink hover:bg-gray-50 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Batal</button>
                        <button type="submit"
                            class="flex-1 h-11 bg-primary text-white rounded-xl font-semibold hover:bg-primary-hover motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                            x-text="form.id ? 'Simpan' : 'Tambah'"></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Reset Password --}}
        <div x-show="Boolean(modalReset)" x-cloak @keydown.escape.window="modalReset=null" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="judul-modal-reset">
            <div x-show="Boolean(modalReset)"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-120"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="absolute inset-0 bg-green-900/60" @click="modalReset=null" aria-hidden="true"></div>
            <div x-show="Boolean(modalReset)"
                 x-transition:enter="transition ease-out duration-180"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-120"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                 class="relative bg-white border border-gray-200 rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                <form :action="modalReset ? '/admin/akun/kasir/' + modalReset.id + '/reset' : '#'" method="POST" class="max-h-[90dvh] overflow-y-auto p-6">
                    @csrf
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <h2 id="judul-modal-reset" class="font-bold text-xl text-ink">Reset Password</h2>
                        <button type="button" @click="modalReset=null" aria-label="Tutup dialog"
                            class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
                    </div>
                    <p class="text-sm text-gray-600 mb-5" x-text="modalReset ? modalReset.nama : ''"></p>

                    <div class="mb-5">
                        <label for="reset_password_kasir" class="block text-xs font-semibold text-ink uppercase mb-1.5">Password Baru</label>
                        <input id="reset_password_kasir" type="password" name="password" required minlength="8" autocomplete="new-password"
                            class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                    </div>

                    <div class="flex gap-3">
                        <button type="button" @click="modalReset=null"
                            class="flex-1 h-11 border border-gray-300 rounded-xl font-semibold text-ink hover:bg-gray-50 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Batal</button>
                        <button type="submit"
                            class="flex-1 h-11 bg-primary text-white rounded-xl font-semibold hover:bg-primary-hover motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
function akunAdmin() {
  return {
    modal: false,
    modalReset: null,
    form: {},
    bukaTambah() {
      this.form = { id: null, nama: '', username: '', password: '' };
      this.modal = true;
    },
    bukaEdit(k) {
      this.form = { id: k.id, nama: k.nama, username: '', password: '' };
      this.modal = true;
    },
    bukaReset(k) {
      this.modalReset = k;
    },
  };
}
</script>
@endsection
