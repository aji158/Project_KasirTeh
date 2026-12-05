@extends('layouts.app')
@section('judul', 'Menu · 3 Berkah Esteh')

@section('tombol_kembali')
<a href="{{ route('kasir.pos') }}" class="w-8 h-8 flex items-center justify-center rounded-full bg-white/20 hover:bg-white/30 transition">
  <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
  </svg>
</a>
@endsection

@section('konten')
<div class="p-4 max-w-2xl mx-auto">
  <h1 class="text-xl font-bold text-gray-800 mb-4">Daftar Menu</h1>

  <div class="space-y-3">
    @foreach($menu as $m)
    <div class="bg-white rounded-2xl shadow-sm flex items-center gap-4 px-4 py-4">
      {{-- Ikon placeholder --}}
      <div class="w-12 h-12 rounded-xl bg-green-50 flex items-center justify-center shrink-0">
        @if($m->gambar)
          <img src="{{ asset('storage/'.$m->gambar) }}" class="w-10 h-10 object-contain rounded-lg">
        @else
          <svg class="w-7 h-7 text-green-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 3h6l1 4H8L9 3zM5 7h14l-1 11H6L5 7zm9 4v4m-4-4v4"/>
          </svg>
        @endif
      </div>

      <div class="flex-1 min-w-0">
        <p class="font-semibold text-gray-800 text-sm leading-tight">{{ $m->nama }}</p>
        <p class="text-xs text-gray-400 mt-0.5">{{ $m->kategori }} · Rp{{ number_format($m->harga, 0, ',', '.') }}</p>
      </div>

      @if($m->tersedia)
        <span class="bg-green-100 text-green-700 text-xs font-semibold px-3 py-1 rounded-full shrink-0">Tersedia</span>
      @else
        <span class="bg-red-100 text-red-500 text-xs font-semibold px-3 py-1 rounded-full shrink-0">Habis</span>
      @endif
    </div>
    @endforeach
  </div>
</div>
@endsection

@section('bottom_nav')
  @include('layouts.bottom_nav_kasir')
@endsection
