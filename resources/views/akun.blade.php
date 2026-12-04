@extends('layouts.app')

@section('judul', 'Akun · 3 Berkah Esteh')

@section('tombol_kembali')
    <a href="{{ $pengguna->peran === 'admin' ? route('admin.laporan') : route('kasir.pos') }}"
        class="text-white hover:text-green-100 transition">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
        </svg>
    </a>
@endsection

@section('konten')
<div class="max-w-md mx-auto px-4 pt-6">
    <div class="bg-white rounded-3xl shadow-sm px-6 py-8">

        {{-- Avatar + Info --}}
        <div class="flex flex-col items-center mb-8">
            <div class="w-20 h-20 rounded-full bg-green-100 flex items-center justify-center mb-4">
                <span class="text-3xl font-bold text-green-600">
                    {{ strtoupper(substr($pengguna->nama, 0, 1)) }}
                </span>
            </div>
            <h2 class="text-lg font-bold text-gray-800">{{ $pengguna->nama }}</h2>
            <p class="text-sm text-gray-400 mt-0.5">
                {{ ucfirst($pengguna->peran) }} · {{ $pengguna->username }}
            </p>
        </div>

        {{-- Pesan sukses/error --}}
        @if (session('pesan_sukses'))
            <div class="mb-4 px-4 py-3 bg-green-50 border border-green-200 text-green-700 text-sm rounded-2xl">
                {{ session('pesan_sukses') }}
            </div>
        @endif

        {{-- Tombol Ganti Password (expand inline) --}}
        <div x-data="{ buka: {{ $errors->any() ? 'true' : 'false' }} }" class="mb-3">
            <button @click="buka = !buka" type="button"
                class="w-full border border-gray-200 rounded-2xl py-3 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition flex items-center justify-center gap-2">
                Ganti Password
                <svg class="w-4 h-4 transition-transform" :class="buka ? 'rotate-180' : ''"
                    fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <div x-show="buka" x-transition class="mt-3 space-y-3">
                <form method="POST"
                    action="{{ $pengguna->peran === 'admin' ? route('admin.akun.password') : route('kasir.akun.password') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="block text-xs font-semibold text-green-600 mb-1.5">Password Lama</label>
                        <input type="password" name="password_lama"
                            class="w-full border rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-green-400
                                   {{ $errors->has('password_lama') ? 'border-red-400 bg-red-50' : 'border-gray-200' }}">
                        @error('password_lama')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="block text-xs font-semibold text-green-600 mb-1.5">Password Baru</label>
                        <input type="password" name="password_baru"
                            class="w-full border rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-green-400
                                   {{ $errors->has('password_baru') ? 'border-red-400 bg-red-50' : 'border-gray-200' }}">
                        @error('password_baru')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-green-600 mb-1.5">Konfirmasi Password Baru</label>
                        <input type="password" name="password_baru_confirmation"
                            class="w-full border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-green-400">
                    </div>

                    <button type="submit"
                        class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded-2xl transition text-sm">
                        Simpan Password
                    </button>
                </form>
            </div>
        </div>

        {{-- Tombol Keluar --}}
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="w-full bg-red-500 hover:bg-red-600 text-white font-bold py-4 rounded-2xl transition text-sm">
                Keluar
            </button>
        </form>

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
