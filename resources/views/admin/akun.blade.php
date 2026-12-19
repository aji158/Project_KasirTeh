@extends('layouts.app')

@section('judul', 'Akun · 3 Berkah Esteh')

@section('tombol_kembali')
    <a href="{{ route('admin.laporan') }}" class="text-white hover:text-green-100 transition">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
        </svg>
    </a>
@endsection

@section('konten')
<div x-data="akunAdmin()" class="max-w-2xl mx-auto px-4 pt-6">

    {{-- Tab --}}
    <div class="flex gap-2 mb-4">
        <button type="button" @click="tab='profil'"
            class="h-11 px-4 rounded-xl text-sm font-semibold transition"
            :class="tab === 'profil' ? 'bg-primary text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'">
            Profil saya
        </button>
        <button type="button" @click="tab='kasir'"
            class="h-11 px-4 rounded-xl text-sm font-semibold transition"
            :class="tab === 'kasir' ? 'bg-primary text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50'">
            Kasir
        </button>
        <a href="{{ route('admin.member') }}"
            class="h-11 px-4 inline-flex items-center rounded-xl text-sm font-semibold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition">
            Member
        </a>
    </div>

    @if (session('pesan_sukses'))
        <div class="mb-4 px-4 py-3 bg-primary-soft border border-green-200 text-green-700 text-sm rounded-2xl">
            {{ session('pesan_sukses') }}
        </div>
    @endif
    @if (session('pesan_error'))
        <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-bahaya text-sm rounded-2xl">
            {{ session('pesan_error') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-bahaya rounded-2xl text-sm">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tab: Profil saya --}}
    <div x-show="tab === 'profil'" x-cloak>
        <div class="bg-white rounded-3xl shadow-sm px-6 py-8">
            <div class="flex flex-col items-center mb-8">
                <div class="w-20 h-20 rounded-full bg-primary-soft flex items-center justify-center mb-4">
                    <span class="text-3xl font-bold text-primary">{{ strtoupper(substr($pengguna->nama, 0, 1)) }}</span>
                </div>
                <h2 class="text-lg font-bold text-gray-800">{{ $pengguna->nama }}</h2>
                <p class="text-sm text-gray-400 mt-0.5">{{ ucfirst($pengguna->peran) }} · {{ $pengguna->username }}</p>
            </div>

            <div x-data="{ buka: {{ $errors->has('password_lama') || $errors->has('password_baru') ? 'true' : 'false' }} }" class="mb-3">
                <button @click="buka = !buka" type="button"
                    class="w-full h-11 border border-gray-200 rounded-2xl text-sm font-semibold text-gray-700 hover:bg-gray-50 transition flex items-center justify-center gap-2">
                    Ganti Password
                    <svg class="w-4 h-4 transition-transform" :class="buka ? 'rotate-180' : ''"
                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="buka" x-transition class="mt-3 space-y-3">
                    <form method="POST" action="{{ route('admin.akun.password') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="block text-xs font-semibold text-primary mb-1.5">Password Lama</label>
                            <input type="password" name="password_lama"
                                class="w-full border rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-green-400
                                       {{ $errors->has('password_lama') ? 'border-red-400 bg-red-50' : 'border-gray-200' }}">
                            @error('password_lama')
                                <p class="text-xs text-bahaya mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="block text-xs font-semibold text-primary mb-1.5">Password Baru</label>
                            <input type="password" name="password_baru"
                                class="w-full border rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-green-400
                                       {{ $errors->has('password_baru') ? 'border-red-400 bg-red-50' : 'border-gray-200' }}">
                            @error('password_baru')
                                <p class="text-xs text-bahaya mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-semibold text-primary mb-1.5">Konfirmasi Password Baru</label>
                            <input type="password" name="password_baru_confirmation"
                                class="w-full border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-green-400">
                        </div>

                        <button type="submit"
                            class="w-full h-11 bg-primary hover:bg-primary-hover text-white font-bold rounded-2xl transition text-sm">
                            Simpan Password
                        </button>
                    </form>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="w-full h-11 bg-red-500 hover:bg-red-600 text-white font-bold rounded-2xl transition text-sm">
                    Keluar
                </button>
            </form>
        </div>
    </div>

    {{-- Tab: Kasir --}}
    <div x-show="tab === 'kasir'" x-cloak>
        <div class="flex items-center justify-between mb-3 flex-wrap gap-3">
            <h1 class="text-xl font-bold text-gray-800">Akun Kasir</h1>
            <button type="button" @click="bukaTambah()"
                class="bg-primary hover:bg-primary-hover text-white text-sm font-semibold px-4 h-11 rounded-xl transition">
                + Tambah Kasir
            </button>
        </div>

        <div class="bg-white rounded-2xl shadow-sm divide-y divide-gray-100">
            @forelse ($kasir as $k)
                <div class="p-4 flex flex-wrap items-center gap-3">
                    <div class="flex-1 min-w-32">
                        <p class="font-semibold text-gray-800">{{ $k->nama }}</p>
                        <p class="text-xs text-gray-500">{{ $k->username }}</p>
                    </div>
                    @if ($k->aktif)
                        <span class="bg-green-100 text-green-700 text-xs font-semibold px-2.5 py-0.5 rounded-full">Aktif</span>
                    @else
                        <span class="bg-gray-100 text-gray-500 text-xs font-semibold px-2.5 py-0.5 rounded-full">Nonaktif</span>
                    @endif
                    <div class="flex items-center gap-2">
                        <button type="button" @click="bukaEdit(@js(['id' => $k->id, 'nama' => $k->nama]))"
                            class="h-11 px-3 rounded-lg border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 transition">
                            Ubah
                        </button>
                        <button type="button" @click="bukaReset(@js(['id' => $k->id, 'nama' => $k->nama]))"
                            class="h-11 px-3 rounded-lg border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 transition">
                            Reset
                        </button>
                        <form method="POST" action="{{ route('admin.akun.kasir.toggle', $k) }}">
                            @csrf
                            <button type="submit"
                                class="h-11 px-3 rounded-lg border text-xs font-semibold transition {{ $k->aktif ? 'border-red-200 text-bahaya hover:bg-red-50' : 'border-gray-200 text-primary hover:bg-primary-soft' }}">
                                {{ $k->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-16">Belum ada akun kasir.</p>
            @endforelse
        </div>
    </div>

    {{-- Modal Tambah / Ubah Nama --}}
    <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/40" @click="modal=false"></div>
        <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 max-h-screen overflow-y-auto">
            <form :action="form.id ? '/admin/akun/kasir/' + form.id : '{{ route('admin.akun.kasir.store') }}'"
                method="POST" class="p-6">
                @csrf
                <template x-if="form.id">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <h3 class="font-bold text-xl mb-5" x-text="form.id ? 'Ubah Nama Kasir' : 'Tambah Kasir'"></h3>

                <div class="mb-3">
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Nama</label>
                    <input type="text" name="nama" x-model="form.nama" required maxlength="100"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                </div>

                <template x-if="!form.id">
                    <div class="mb-3">
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Username</label>
                        <input type="text" name="username" x-model="form.username" required maxlength="50"
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                </template>

                <template x-if="!form.id">
                    <div class="mb-5">
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Password Awal</label>
                        <input type="password" name="password" x-model="form.password" required minlength="8"
                            autocomplete="new-password"
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                </template>

                <div class="flex gap-3 mt-5">
                    <button type="button" @click="modal=false"
                        class="flex-1 h-11 border border-gray-200 rounded-xl font-semibold text-gray-700 hover:bg-gray-50">Batal</button>
                    <button type="submit"
                        class="flex-1 h-11 bg-primary text-white rounded-xl font-semibold hover:bg-primary-hover"
                        x-text="form.id ? 'Simpan' : 'Tambah'"></button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Reset Password --}}
    <template x-if="modalReset">
        <div class="fixed inset-0 z-50 flex items-center justify-center">
            <div class="absolute inset-0 bg-black/40" @click="modalReset=null"></div>
            <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 max-h-screen overflow-y-auto">
                <form :action="'/admin/akun/kasir/' + modalReset.id + '/reset'" method="POST" class="p-6">
                    @csrf
                    <h3 class="font-bold text-xl mb-1">Reset Password</h3>
                    <p class="text-sm text-gray-500 mb-5" x-text="modalReset.nama"></p>

                    <div class="mb-5">
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Password Baru</label>
                        <input type="password" name="password" required minlength="8" autocomplete="new-password"
                            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>

                    <div class="flex gap-3">
                        <button type="button" @click="modalReset=null"
                            class="flex-1 h-11 border border-gray-200 rounded-xl font-semibold text-gray-700 hover:bg-gray-50">Batal</button>
                        <button type="submit"
                            class="flex-1 h-11 bg-primary text-white rounded-xl font-semibold hover:bg-primary-hover">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>

<script>
function akunAdmin() {
  return {
    tab: 'profil',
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

@section('bottom_nav')
    @include('layouts.bottom_nav_admin')
@endsection
