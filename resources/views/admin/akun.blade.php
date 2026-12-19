@extends('layouts.admin')

@section('judul', ($tab === 'profil' ? 'Profil Admin' : 'Akun Kasir') . ' | 3 Berkah Esteh')
@section('judul_topbar', 'Pengguna & Loyalitas · ' . ($tab === 'profil' ? 'Profil Admin' : 'Akun Kasir'))

@section('konten')
<div x-data="akunAdmin()" class="max-w-5xl mx-auto px-4 lg:px-6 pt-6 pb-8 space-y-5">

    {{-- Navigasi sub-bagian Pengguna & Loyalitas --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.akun', ['tab' => 'kasir']) }}"
            class="h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold transition {{ $tab === 'kasir'
                ? 'bg-primary text-white'
                : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            Akun Kasir
        </a>
        <a href="{{ route('admin.member') }}"
            class="h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold bg-white text-gray-700 border border-gray-200 hover:bg-gray-50 transition">
            Member
        </a>
        <a href="{{ route('admin.akun', ['tab' => 'profil']) }}"
            class="h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold transition {{ $tab === 'profil'
                ? 'bg-primary text-white'
                : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            Profil Admin
        </a>
    </div>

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
        {{-- Bagian Profil Admin (terpisah dari daftar kasir) --}}
        <div class="max-w-xl bg-white border border-gray-200 rounded-2xl shadow-xs p-6 sm:p-8 space-y-6">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-full bg-primary-soft border border-green-200 flex items-center justify-center shrink-0">
                    <span class="text-2xl font-bold text-primary">{{ strtoupper(substr($pengguna->nama, 0, 1)) }}</span>
                </div>
                <div class="min-w-0">
                    <h1 class="text-xl font-bold text-ink truncate">{{ $pengguna->nama }}</h1>
                    <p class="text-sm text-gray-600 mt-0.5">{{ ucfirst($pengguna->peran) }} · {{ $pengguna->username }}</p>
                </div>
            </div>

            <div x-data="{ buka: {{ $errors->has('password_lama') || $errors->has('password_baru') ? 'true' : 'false' }} }" class="pt-4 border-t border-gray-100">
                <button @click="buka = !buka" type="button"
                    :aria-expanded="buka.toString()"
                    class="w-full h-11 border border-gray-300 rounded-xl text-sm font-semibold text-ink hover:bg-gray-50 transition flex items-center justify-center gap-2">
                    <span>Ganti Password</span>
                    <svg class="w-4 h-4 transition-transform" :class="buka ? 'rotate-180' : ''"
                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="buka" x-cloak class="mt-4">
                    <form method="POST" action="{{ route('admin.akun.password') }}" class="space-y-3">
                        @csrf

                        <div>
                            <label for="password_lama" class="block text-xs font-semibold text-ink mb-1.5">Password Lama</label>
                            <input id="password_lama" type="password" name="password_lama"
                                class="w-full min-h-11 border rounded-xl px-4 text-sm focus:border-primary focus:outline-none {{ $errors->has('password_lama') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}">
                            @error('password_lama')
                                <p class="text-xs text-bahaya mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_baru" class="block text-xs font-semibold text-ink mb-1.5">Password Baru</label>
                            <input id="password_baru" type="password" name="password_baru"
                                class="w-full min-h-11 border rounded-xl px-4 text-sm focus:border-primary focus:outline-none {{ $errors->has('password_baru') ? 'border-red-400 bg-red-50' : 'border-gray-300' }}">
                            @error('password_baru')
                                <p class="text-xs text-bahaya mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_baru_confirmation" class="block text-xs font-semibold text-ink mb-1.5">Konfirmasi Password Baru</label>
                            <input id="password_baru_confirmation" type="password" name="password_baru_confirmation"
                                class="w-full min-h-11 border border-gray-300 rounded-xl px-4 text-sm focus:border-primary focus:outline-none">
                        </div>

                        <button type="submit"
                            class="w-full h-11 bg-primary hover:bg-primary-hover text-white font-semibold rounded-xl transition text-sm">
                            Simpan Password
                        </button>
                    </form>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-gray-100">
                @csrf
                <button type="submit"
                    class="w-full h-11 bg-bahaya hover:bg-red-600 text-white font-semibold rounded-xl transition text-sm">
                    Keluar dari Panel Admin
                </button>
            </form>
        </div>
    @else
        {{-- Bagian Kelola Akun Kasir --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-ink">Akun Kasir</h1>
                <p class="text-sm text-gray-600 mt-0.5">Tambah akun kasir baru, ubah nama, reset password, atau atur status aktif.</p>
            </div>
            <button type="button" @click="bukaTambah()"
                class="bg-primary hover:bg-primary-hover text-white text-sm font-semibold px-4 h-11 rounded-xl transition shrink-0">
                + Tambah Kasir
            </button>
        </div>

        <div class="bg-white border border-gray-200 rounded-2xl shadow-xs divide-y divide-gray-200 overflow-hidden">
            @forelse ($kasir as $k)
                <div class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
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
                            class="h-11 px-3.5 rounded-xl border border-gray-300 text-xs sm:text-sm font-semibold text-ink hover:bg-gray-50 transition">
                            Ubah
                        </button>
                        <button type="button" @click="bukaReset(@js(['id' => $k->id, 'nama' => $k->nama]))"
                            class="h-11 px-3.5 rounded-xl border border-gray-300 text-xs sm:text-sm font-semibold text-ink hover:bg-gray-50 transition">
                            Reset
                        </button>
                        <form method="POST" action="{{ route('admin.akun.kasir.toggle', $k) }}">
                            @csrf
                            <button type="submit"
                                class="h-11 px-3.5 rounded-xl border text-xs sm:text-sm font-semibold transition {{ $k->aktif ? 'border-red-300 text-bahaya hover:bg-red-50' : 'border-green-300 text-primary hover:bg-primary-soft' }}">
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
        <div x-show="modal" x-cloak @keydown.escape.window="modal=false" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-green-900/70" @click="modal=false" aria-hidden="true"></div>
            <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md max-h-[90dvh] overflow-y-auto">
                <form :action="form.id ? '/admin/akun/kasir/' + form.id : '{{ route('admin.akun.kasir.store') }}'"
                    method="POST" class="p-6">
                    @csrf
                    <template x-if="form.id">
                        <input type="hidden" name="_method" value="PUT">
                    </template>
                    <div class="flex items-center justify-between gap-2 mb-5">
                        <h2 class="font-bold text-xl text-ink" x-text="form.id ? 'Ubah Nama Kasir' : 'Tambah Kasir'"></h2>
                        <button type="button" @click="modal=false" aria-label="Tutup dialog"
                            class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none">&times;</button>
                    </div>

                    <div class="mb-3">
                        <label for="kasir_nama" class="block text-xs font-semibold text-ink uppercase mb-1.5">Nama</label>
                        <input id="kasir_nama" type="text" name="nama" x-model="form.nama" required maxlength="100"
                            class="w-full min-h-11 border border-gray-300 rounded-xl px-4 text-sm focus:border-primary focus:outline-none">
                    </div>

                    <template x-if="!form.id">
                        <div class="mb-3">
                            <label for="kasir_username" class="block text-xs font-semibold text-ink uppercase mb-1.5">Username</label>
                            <input id="kasir_username" type="text" name="username" x-model="form.username" required maxlength="50"
                                class="w-full min-h-11 border border-gray-300 rounded-xl px-4 text-sm focus:border-primary focus:outline-none">
                        </div>
                    </template>

                    <template x-if="!form.id">
                        <div class="mb-5">
                            <label for="kasir_password" class="block text-xs font-semibold text-ink uppercase mb-1.5">Password Awal</label>
                            <input id="kasir_password" type="password" name="password" x-model="form.password" required minlength="8"
                                autocomplete="new-password"
                                class="w-full min-h-11 border border-gray-300 rounded-xl px-4 text-sm focus:border-primary focus:outline-none">
                        </div>
                    </template>

                    <div class="flex gap-3 mt-5">
                        <button type="button" @click="modal=false"
                            class="flex-1 h-11 border border-gray-300 rounded-xl font-semibold text-ink hover:bg-gray-50">Batal</button>
                        <button type="submit"
                            class="flex-1 h-11 bg-primary text-white rounded-xl font-semibold hover:bg-primary-hover"
                            x-text="form.id ? 'Simpan' : 'Tambah'"></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Reset Password --}}
        <template x-if="modalReset">
            <div @keydown.escape.window="modalReset=null" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div class="absolute inset-0 bg-green-900/70" @click="modalReset=null" aria-hidden="true"></div>
                <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md max-h-[90dvh] overflow-y-auto">
                    <form :action="'/admin/akun/kasir/' + modalReset.id + '/reset'" method="POST" class="p-6">
                        @csrf
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <h2 class="font-bold text-xl text-ink">Reset Password</h2>
                            <button type="button" @click="modalReset=null" aria-label="Tutup dialog"
                                class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none">&times;</button>
                        </div>
                        <p class="text-sm text-gray-600 mb-5" x-text="modalReset.nama"></p>

                        <div class="mb-5">
                            <label for="reset_password_kasir" class="block text-xs font-semibold text-ink uppercase mb-1.5">Password Baru</label>
                            <input id="reset_password_kasir" type="password" name="password" required minlength="8" autocomplete="new-password"
                                class="w-full min-h-11 border border-gray-300 rounded-xl px-4 text-sm focus:border-primary focus:outline-none">
                        </div>

                        <div class="flex gap-3">
                            <button type="button" @click="modalReset=null"
                                class="flex-1 h-11 border border-gray-300 rounded-xl font-semibold text-ink hover:bg-gray-50">Batal</button>
                            <button type="submit"
                                class="flex-1 h-11 bg-primary text-white rounded-xl font-semibold hover:bg-primary-hover">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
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
