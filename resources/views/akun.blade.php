@extends('layouts.app')

@section('judul', 'Akun · 3 Berkah Esteh')

@section('tombol_kembali')
    <a href="{{ $pengguna->peran === 'admin' ? route('admin.laporan') : route('kasir.pos') }}"
        aria-label="Kembali"
        class="w-11 h-11 rounded-xl bg-green-800 border border-green-700 hover:bg-green-700 flex items-center justify-center text-white transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
        </svg>
    </a>
@endsection

@section('konten')
<div class="max-w-4xl mx-auto px-4 pt-6 pb-8 space-y-5">
    @if ($errors->any())
        <div role="alert" class="px-4 py-3 bg-red-50 border border-red-200 text-bahaya rounded-2xl text-sm">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        {{-- Kiri: Kartu Identitas Akun --}}
        <section aria-labelledby="judul-identitas-kasir" class="lg:col-span-5 bg-white border border-green-200/80 rounded-2xl shadow-xs p-6 flex flex-col justify-between gap-6">
            <div class="space-y-6">
                <div class="flex items-center gap-4">
                    <div class="w-20 h-20 rounded-full bg-primary-soft border border-green-200 flex items-center justify-center shrink-0" aria-hidden="true">
                        <span class="text-3xl font-bold text-primary">
                            {{ strtoupper(substr($pengguna->nama, 0, 1)) }}
                        </span>
                    </div>
                    <div class="min-w-0">
                        <h1 id="judul-identitas-kasir" class="text-xl font-bold text-ink truncate">{{ $pengguna->nama }}</h1>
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
                    class="w-full min-h-11 px-4 rounded-xl border border-gray-300 bg-white text-sm font-semibold text-ink hover:border-red-300 hover:bg-red-50 hover:text-bahaya active:bg-red-100 transition inline-flex items-center justify-center gap-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </section>

        {{-- Kanan: Kartu Keamanan / Ganti Password (tampil langsung) --}}
        <section aria-labelledby="judul-keamanan-kasir" class="lg:col-span-7 bg-white border border-green-200/80 rounded-2xl shadow-xs p-6">
            <div class="mb-5 pb-4 border-b border-gray-100">
                <h2 id="judul-keamanan-kasir" class="text-lg font-bold text-ink">Ganti Password</h2>
                <p class="text-sm text-gray-600 mt-1">Perbarui password akun secara berkala untuk menjaga keamanan akses kasir.</p>
            </div>

            <form method="POST"
                action="{{ $pengguna->peran === 'admin' ? route('admin.akun.password') : route('kasir.akun.password') }}"
                class="space-y-4">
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
                        class="w-full sm:w-auto min-h-11 px-6 bg-primary hover:bg-primary-hover active:bg-green-800 text-white font-semibold rounded-xl transition text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        Simpan Password
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection

@section('bottom_nav')
    @if ($pengguna->peran === 'kasir')
        @include('layouts.bottom_nav_kasir')
    @else
        @include('layouts.bottom_nav_admin')
    @endif
@endsection
