@extends('layouts.app')
@section('judul', 'Menu · 3 Berkah Esteh')

@section('tombol_kembali')
<a href="{{ route('login') }}" class="w-8 h-8 flex items-center justify-center rounded-full bg-white/20 hover:bg-white/30 transition">
  <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
  </svg>
</a>
@endsection

@section('konten')
<div x-data="pos()">
{{-- lg: 136px = header 56 + pb-20 main 80; bottom nav 65 tetap tidak menutup tombol Bayar --}}
<div class="flex flex-col lg:flex-row gap-4 px-4 py-3 pb-16 lg:h-[calc(100dvh-136px)] lg:min-h-0 lg:pb-0">

  {{-- Kiri: Filter + Grid Menu --}}
  <div class="flex-1 min-w-0 lg:min-h-0 lg:overflow-y-auto">
    @include('kasir.pos._filter_menu')
    @include('kasir.pos._grid_menu')
  </div>
  {{-- Kanan: Panel Pesanan --}}
  @include('kasir.pos._panel_pesanan')
</div>
@include('kasir.pos._modal_promo')
@include('kasir.pos._modal_bayar')
@include('kasir.pos._modal_sukses')
</div>{{-- tutup x-data root --}}
@include('kasir.pos._script')
@endsection
@section('bottom_nav')
  @include('layouts.bottom_nav_kasir')
@endsection
