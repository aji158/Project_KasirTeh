@extends('layouts.app')
@section('judul', 'Kasir POS · 3 Berkah Esteh')

@section('konten')
<div x-data="pos()">
{{-- lg: 144px = header 64 + pb-20 main 80; bottom nav tetap tidak menutup tombol Bayar --}}
<div class="struk-tanpa-cetak flex flex-col lg:flex-row gap-4 px-3 sm:px-4 py-3 pb-16 lg:h-[calc(100dvh-144px)] lg:min-h-0 lg:pb-0">

  {{-- Kiri: Filter + Grid Menu --}}
  <div class="flex-1 min-w-0 lg:min-h-0 lg:overflow-y-auto lg:pr-1">
    @include('kasir.pos._filter_menu')
    @include('kasir.pos._grid_menu')
  </div>

  {{-- Kanan: Panel Pesanan --}}
  @include('kasir.pos._panel_pesanan')
</div>
@include('kasir.pos._modal_promo')
@include('kasir.pos._modal_bayar')
@include('kasir.pos._modal_sukses')

{{-- Toast --}}
<div x-show="toast" x-cloak aria-live="polite"
  class="struk-tanpa-cetak fixed bottom-20 left-1/2 -translate-x-1/2 z-[60] flex items-center gap-2 rounded-xl pl-4 pr-1 py-1 shadow-lg max-w-[90vw] text-sm font-medium text-white"
  :class="toast?.jenis === 'gagal' ? 'bg-bahaya' : 'bg-green-900 border border-green-700'">
  <span x-text="toast?.pesan"></span>
  <button type="button" @click="toast = null" aria-label="Tutup notifikasi"
    class="w-11 h-11 rounded-lg hover:bg-white/10 flex items-center justify-center text-lg leading-none transition">&times;</button>
</div>
</div>{{-- tutup x-data root --}}
@include('kasir.pos._script')
@endsection
@section('bottom_nav')
  @include('layouts.bottom_nav_kasir')
@endsection
