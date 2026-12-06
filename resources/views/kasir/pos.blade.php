@extends('layouts.app')
@section('judul', 'Kasir · 3 Berkah Esteh')

@section('konten')
<div x-data="pos()">
<div class="flex flex-col lg:flex-row gap-4 px-4 py-3 pb-16 lg:h-[calc(100dvh-108px)] lg:min-h-0 lg:pb-0">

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
