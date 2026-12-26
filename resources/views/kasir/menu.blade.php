@extends('layouts.app')
@section('judul', 'Menu · 3 Berkah Esteh')

@section('tombol_kembali')
<a href="{{ route('kasir.pos') }}" aria-label="Kembali ke POS Kasir"
  class="w-11 h-11 rounded-xl bg-green-800 border border-green-700 hover:bg-green-700 flex items-center justify-center text-white transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
  </svg>
</a>
@endsection

@section('konten')
@php
    $totalMenu = $menu->count();
    $menuTersedia = $menu->where('tersedia', true)->count();
    $menuHabis = $totalMenu - $menuTersedia;
    $kategoriList = ['semua' => 'Semua'] + \App\Models\Menu::KATEGORI;
@endphp

<div x-data="{ kategori: 'semua' }" class="max-w-4xl mx-auto px-4 pt-5 pb-8 space-y-5">
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
    <div>
      <h1 class="text-xl sm:text-2xl font-bold text-ink">Daftar Menu</h1>
      <p class="text-sm text-gray-600 mt-0.5">Cek ketersediaan dan harga menu yang aktif di kasir.</p>
    </div>
    <div class="flex items-center gap-2 flex-wrap">
      <span class="px-3 py-1.5 rounded-xl bg-white border border-green-200 text-xs font-semibold text-ink tabular-nums">
        Total {{ $totalMenu }}
      </span>
      <span class="px-3 py-1.5 rounded-xl bg-primary-soft border border-green-200 text-xs font-semibold text-primary tabular-nums">
        Tersedia {{ $menuTersedia }}
      </span>
      @if ($menuHabis > 0)
        <span class="px-3 py-1.5 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-bahaya tabular-nums">
          Habis {{ $menuHabis }}
        </span>
      @endif
    </div>
  </div>

  {{-- Filter Kategori --}}
  <div class="flex gap-2 flex-wrap">
    @foreach($kategoriList as $key => $label)
      <button type="button" @click="kategori = '{{ $key }}'"
        :aria-pressed="(kategori === '{{ $key }}').toString()"
        :class="kategori === '{{ $key }}'
          ? 'bg-primary text-white border-primary shadow-xs'
          : 'bg-white text-ink border-green-200 hover:border-primary hover:bg-primary-soft'"
        class="px-4 min-h-11 rounded-xl border text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
        {{ $label }}
      </button>
    @endforeach
  </div>

  @if($menu->isEmpty())
    <div class="bg-white border border-green-200 rounded-2xl shadow-xs px-6 py-12 text-center">
      <p class="text-base font-semibold text-ink">Belum ada menu terdaftar</p>
      <p class="text-sm text-gray-600 mt-1">Menu yang ditambahkan admin akan muncul otomatis di sini.</p>
    </div>
  @else
    @php
      $kelompokMenu = \App\Models\Menu::kelompokkan($menu);
    @endphp
    <div class="space-y-6">
      @foreach($kelompokMenu as $grup)
      <section x-show="kategori === 'semua' || kategori === '{{ $grup['kode'] }}'">
        <div class="flex items-center gap-3 mb-3">
          <span class="flex-1 h-px bg-green-300/90" aria-hidden="true"></span>
          <h2 class="text-xs font-bold uppercase tracking-wider text-green-800 whitespace-nowrap">
            {{ $grup['label'] }}
            <span class="font-medium text-green-700/80 normal-case tracking-normal">({{ $grup['items']->count() }})</span>
          </h2>
          <span class="flex-1 h-px bg-green-300/90" aria-hidden="true"></span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
          @foreach($grup['items'] as $m)
          <article class="bg-white border rounded-2xl shadow-xs flex items-center gap-3.5 p-3.5 transition {{ $m->tersedia ? 'border-green-200/80' : 'border-red-200/80 opacity-80' }}">
        <div class="w-16 h-16 rounded-xl {{ $m->tersedia ? 'bg-primary-soft border border-green-100' : 'bg-gray-100 border border-gray-200' }} overflow-hidden flex items-center justify-center shrink-0">
          @if($m->gambar)
            <img src="{{ asset('storage/'.$m->gambar) }}" alt="{{ $m->nama }}" width="64" height="64" loading="lazy"
              class="w-full h-full object-cover">
          @else
            <svg class="w-7 h-7 {{ $m->tersedia ? 'text-primary' : 'text-gray-400' }}" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h10l-1 11a2 2 0 01-2 2H10a2 2 0 01-2-2L7 7zm2-4h6m-3 0v4"/>
            </svg>
          @endif
        </div>

        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-1.5 flex-wrap">
            <h2 class="font-bold text-ink text-sm leading-snug truncate">{{ $m->nama }}</h2>
            @if($m->terlaris && $m->tersedia)
              <span class="bg-aksen text-ink text-[11px] font-bold px-2 py-0.5 rounded-md shrink-0">Terlaris</span>
            @endif
          </div>
          <p class="text-xs font-medium text-green-700 uppercase tracking-wide mt-0.5">{{ $m->kategori }}</p>
          <p class="text-sm font-extrabold text-primary mt-1 tabular-nums">Rp{{ number_format($m->harga, 0, ',', '.') }}</p>
        </div>

        <div class="shrink-0">
          @if($m->tersedia)
            <span class="inline-flex items-center bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-1 rounded-md">Tersedia</span>
          @else
            <span class="inline-flex items-center bg-red-50 text-bahaya border border-red-200 text-xs font-semibold px-2.5 py-1 rounded-md">Habis</span>
          @endif
        </div>
          </article>
          @endforeach
        </div>
      </section>
      @endforeach
    </div>
  @endif
</div>
@endsection

@section('bottom_nav')
  @include('layouts.bottom_nav_kasir')
@endsection
