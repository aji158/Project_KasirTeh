@extends('layouts.app')

@section('judul', 'Kelola Member · 3 Berkah Esteh')

@section('tombol_kembali')
    <a href="{{ route('admin.laporan') }}" aria-label="Kembali ke laporan" class="text-white hover:text-green-100 transition">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
        </svg>
    </a>
@endsection

@section('konten')
<div class="max-w-4xl mx-auto px-4 pt-6 pb-8 space-y-5">
    {{-- Tab Navigasi --}}
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.akun') }}"
            class="h-11 px-4 inline-flex items-center rounded-xl bg-white border border-gray-200 text-gray-700 text-sm font-semibold hover:bg-gray-50 transition">
            Akun &amp; Kasir
        </a>
        <a href="{{ route('admin.member') }}"
            class="h-11 px-4 inline-flex items-center rounded-xl bg-primary text-white text-sm font-semibold">
            Member
        </a>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-ink">Kelola Member</h1>
            <p class="text-sm text-gray-600 mt-0.5">Pantau daftar member terdaftar, saldo poin, dan status keanggotaan.</p>
        </div>
        <p class="text-xs sm:text-sm text-gray-700 tabular-nums">
            <span class="font-semibold text-ink">{{ number_format($totalAktif, 0, ',', '.') }}</span> aktif dari
            <span class="font-semibold text-ink">{{ number_format($totalMember, 0, ',', '.') }}</span> member
            · Total <span class="font-semibold text-primary">{{ number_format($totalPoin, 0, ',', '.') }} poin</span>
        </p>
    </div>

    {{-- Pencarian --}}
    <form method="GET" action="{{ route('admin.member') }}" class="bg-white border border-gray-200 rounded-2xl p-4 flex flex-col sm:flex-row gap-2.5">
        <label for="cari-member" class="sr-only">Cari nama atau nomor HP member</label>
        <input
            id="cari-member"
            type="search"
            name="q"
            value="{{ $cari }}"
            placeholder="Cari nama atau nomor HP member"
            class="flex-1 h-11 px-4 rounded-xl border border-gray-300 bg-white text-sm text-ink placeholder:text-gray-500 focus:border-primary focus:outline-none"
        >
        <div class="flex gap-2">
            <button type="submit"
                class="flex-1 sm:flex-none h-11 px-5 rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold transition">
                Cari
            </button>
            @if ($cari !== '')
                <a href="{{ route('admin.member') }}"
                    class="h-11 px-4 inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-ink text-sm font-semibold transition">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Daftar Member --}}
    <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden">
        @if ($daftarMember->isEmpty())
            <div class="px-6 py-12 text-center">
                @if ($cari !== '')
                    <p class="text-base font-semibold text-ink">Member tidak ditemukan</p>
                    <p class="mt-1 text-sm text-gray-600">Tidak ada member yang cocok dengan pencarian "{{ $cari }}".</p>
                    <a href="{{ route('admin.member') }}"
                        class="mt-4 h-11 px-5 inline-flex items-center justify-center rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold transition">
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
                    <li class="px-4 sm:px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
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

                        <div class="flex items-center justify-between sm:justify-end gap-4 pt-2 sm:pt-0 border-t sm:border-t-0 border-gray-100 shrink-0">
                            <div class="sm:text-right">
                                <p class="text-xs text-gray-600">Saldo Poin</p>
                                <p class="text-base font-bold text-primary tabular-nums">
                                    {{ number_format($m->poin, 0, ',', '.') }} poin
                                </p>
                            </div>

                            <form method="POST" action="{{ route('admin.member.toggle', $m) }}">
                                @csrf
                                <button type="submit"
                                    class="h-11 px-4 rounded-xl text-xs sm:text-sm font-semibold transition {{ $m->aktif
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
</div>
@endsection

@section('bottom_nav')
    @include('layouts.bottom_nav_admin')
@endsection
