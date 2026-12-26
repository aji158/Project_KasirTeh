@extends('layouts.app')
@section('judul', 'Kasir POS · 3 Berkah Esteh')

@section('konten')
<div x-data="pos()" @keydown.window="tanganiShortcut($event)">
{{-- lg: 144px = header 64 + pb-20 main 80; bottom nav tetap tidak menutup tombol Bayar --}}
<div class="struk-tanpa-cetak flex flex-col lg:flex-row gap-4 px-3 sm:px-4 py-3 pb-24 lg:h-[calc(100dvh-144px)] lg:min-h-0 lg:pb-0">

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

{{-- Floating Sticky Cart Bar khusus Mobile (< lg) --}}
<div x-show="keranjang.length > 0 && !modalBayar && !modalPromo && !modalSukses" x-cloak
  x-transition:enter="transition ease-out duration-180"
  x-transition:enter-start="opacity-0 translate-y-3"
  x-transition:enter-end="opacity-100 translate-y-0"
  x-transition:leave="transition ease-in duration-150"
  x-transition:leave-start="opacity-100 translate-y-0"
  x-transition:leave-end="opacity-0 translate-y-3"
  class="struk-tanpa-cetak lg:hidden fixed bottom-[64px] inset-x-3 z-40 bg-green-900 text-white border border-green-700 rounded-2xl shadow-lg px-3.5 py-2 flex items-center justify-between gap-2.5">
  <button type="button" @click="lihatPesananMobile()"
    class="min-h-11 flex-1 min-w-0 text-left flex items-center gap-2.5 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
    <span class="bg-aksen text-ink text-xs font-extrabold px-2.5 py-1 rounded-lg tabular-nums shrink-0"
      x-text="totalItemKeranjang() + ' item'"></span>
    <div class="min-w-0">
      <p class="text-[11px] text-green-200 leading-tight">Total Pesanan</p>
      <p class="text-sm font-extrabold text-white tabular-nums truncate" x-text="`Rp${fmt(total())}`"></p>
    </div>
  </button>
  <button type="button" @click="bukaModalBayar()"
    class="min-h-11 px-4 rounded-xl bg-primary hover:bg-primary-hover active:bg-green-800 text-white text-sm font-bold shrink-0 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
    Bayar
  </button>
</div>

{{-- Toast --}}
<div x-show="toast" x-cloak aria-live="polite"
  x-transition:enter="transition ease-out duration-180"
  x-transition:enter-start="opacity-0 translate-y-2"
  x-transition:enter-end="opacity-100 translate-y-0"
  x-transition:leave="transition ease-in duration-150"
  x-transition:leave-start="opacity-100 translate-y-0"
  x-transition:leave-end="opacity-0 translate-y-2"
  class="struk-tanpa-cetak fixed bottom-20 left-1/2 -translate-x-1/2 z-[60] flex items-center gap-2 rounded-xl pl-4 pr-1 py-1 shadow-lg max-w-[90vw] text-sm font-medium text-white"
  :class="toast?.jenis === 'gagal' ? 'bg-bahaya' : 'bg-green-900 border border-green-700'">
  <span x-text="toast?.pesan"></span>
  <button type="button" @click="toast = null" aria-label="Tutup notifikasi"
    class="w-11 h-11 rounded-lg hover:bg-white/10 flex items-center justify-center text-lg leading-none transition">&times;</button>
</div>
</div>{{-- tutup x-data root --}}
@if(config('services.midtrans.client_key'))
  <script defer src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
@endif
@include('kasir.pos._script')
@endsection
@section('bottom_nav')
  @include('layouts.bottom_nav_kasir')
@endsection
