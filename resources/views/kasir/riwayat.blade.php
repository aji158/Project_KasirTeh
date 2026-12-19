@extends('layouts.app')
@section('judul', 'Riwayat · 3 Berkah Esteh')

@section('tombol_kembali')
<a href="{{ route('kasir.pos') }}" class="w-8 h-8 flex items-center justify-center rounded-full bg-white/20 hover:bg-white/30 transition">
  <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
  </svg>
</a>
@endsection

@section('konten')
<div x-data="{ pilihan: null }" class="p-4 max-w-5xl mx-auto">
  <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-4">
    <div>
      <h1 class="text-xl font-bold text-gray-800">Riwayat Transaksi Saya</h1>
      <p class="text-xs text-gray-600 mt-0.5">
        {{ $adalah_hari_ini ? 'Menampilkan transaksi hari ini (' . $tanggal_label . ')' : 'Menampilkan transaksi tanggal ' . $tanggal_label }}
      </p>
    </div>

    <form method="GET" action="{{ route('kasir.riwayat') }}" class="flex flex-wrap items-end gap-2">
      <div class="flex flex-col">
        <label for="filter-tanggal" class="text-xs font-semibold text-gray-600 mb-1">Tanggal</label>
        <input id="filter-tanggal" type="date" name="tanggal" value="{{ $tanggal }}" max="{{ now()->toDateString() }}"
          onchange="this.form.submit()"
          class="h-11 rounded-xl border border-gray-300 bg-white px-3 text-sm text-gray-800 cursor-pointer focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
      </div>
      @if(!$adalah_hari_ini)
        <a href="{{ route('kasir.riwayat') }}"
          class="h-11 inline-flex items-center px-3.5 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
          Hari Ini
        </a>
      @endif
    </form>
  </div>

  {{-- Stat cards --}}
  <div class="grid grid-cols-2 gap-3 mb-5">
    <div class="bg-white rounded-2xl shadow-sm px-5 py-4">
      <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">
        {{ $adalah_hari_ini ? 'Transaksi Hari Ini' : 'Transaksi (' . $tanggal_label . ')' }}
      </p>
      <p class="text-3xl font-bold text-gray-800 tabular-nums">{{ $jumlah_hari_ini }}</p>
    </div>
    <div class="bg-white rounded-2xl shadow-sm px-5 py-4">
      <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Total Saya</p>
      <p class="text-3xl font-bold text-primary tabular-nums">Rp{{ number_format($total_saya, 0, ',', '.') }}</p>
    </div>
  </div>

  <div class="flex gap-4 flex-col lg:flex-row">
    {{-- Tabel transaksi --}}
    <div class="bg-white rounded-2xl shadow-sm overflow-x-auto flex-1">
      @if($transaksi->isEmpty())
        <div class="text-center py-14 px-4">
          <p class="text-sm font-medium text-gray-600">
            {{ $adalah_hari_ini ? 'Belum ada transaksi hari ini.' : 'Tidak ada transaksi pada ' . $tanggal_label . '.' }}
          </p>
          <p class="text-xs text-gray-500 mt-1">
            @if($adalah_hari_ini)
              Catat pesanan di halaman kasir atau pilih tanggal lain di atas.
            @else
              Pilih tanggal lain atau kembali ke transaksi hari ini.
            @endif
          </p>
          @if(!$adalah_hari_ini)
            <a href="{{ route('kasir.riwayat') }}"
              class="inline-flex items-center justify-center mt-3 h-11 px-4 rounded-xl bg-primary-soft border border-green-300 text-ink text-sm font-semibold hover:bg-green-100 transition">
              Lihat Hari Ini
            </a>
          @endif
        </div>
      @else
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-gray-100">
            <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase">No. Transaksi</th>
            <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Waktu</th>
            <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Metode</th>
            <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Total</th>
            <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Status</th>
          </tr>
        </thead>
        <tbody>
          @foreach($transaksi as $t)
          <tr @click="pilihan = pilihan?.id === {{ $t->id }} ? null : @js($t)"
              :class="pilihan?.id === {{ $t->id }} ? 'bg-green-50' : 'hover:bg-gray-50'"
              class="border-b border-gray-50 cursor-pointer transition">
            <td class="px-5 py-3.5 font-semibold text-gray-800">#{{ $t->nomor_invoice }}</td>
            <td class="px-3 py-3.5 text-gray-600 tabular-nums">{{ $t->created_at->format('H:i') }}</td>
            <td class="px-3 py-3.5 text-gray-600">{{ ucfirst($t->metode_pembayaran) }}</td>
            <td class="px-3 py-3.5 font-semibold text-gray-800 tabular-nums">Rp{{ number_format($t->total_bayar, 0, ',', '.') }}</td>
            <td class="px-3 py-3.5">
              <span class="bg-green-100 text-green-700 text-xs font-semibold px-3 py-1 rounded-full">Lunas</span>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
      @endif
    </div>

    {{-- Panel detail --}}
    <div class="lg:w-72">
      <template x-if="pilihan">
        <div class="bg-white rounded-2xl shadow-sm p-5">
          <p class="font-bold text-base mb-0.5" x-text="`Detail #${pilihan.nomor_invoice}`"></p>
          <p class="text-xs text-gray-500 mb-3">Hanya baca · transaksi lunas tidak dapat diubah</p>
          <template x-if="pilihan.member">
            <div class="bg-primary-soft border border-green-200 rounded-xl px-3 py-2 mb-3 text-xs text-ink">
              <span class="text-green-700 font-medium">Member:</span>
              <span class="font-bold" x-text="pilihan.member.nama"></span>
            </div>
          </template>
          <div class="space-y-1.5 text-sm">
            <template x-for="d in pilihan.detail" :key="d.id">
              <div class="flex justify-between">
                <span class="text-gray-700" x-text="`${d.nama_menu} x${d.jumlah}`"></span>
                <span class="text-gray-800 font-medium" x-text="`Rp${Number(d.subtotal).toLocaleString('id-ID')}`"></span>
              </div>
            </template>
          </div>
          <div class="border-t border-gray-100 mt-3 pt-3 space-y-1.5 text-sm">
            <template x-if="pilihan.total_diskon > 0">
              <div class="flex justify-between">
                <span class="text-red-500" x-text="pilihan.promo ? pilihan.promo.nama : 'Diskon'"></span>
                <span class="text-red-500" x-text="`-Rp${Number(pilihan.total_diskon).toLocaleString('id-ID')}`"></span>
              </div>
            </template>
            <div class="flex justify-between font-bold text-base">
              <span>Total</span>
              <span class="text-green-600" x-text="`Rp${Number(pilihan.total_bayar).toLocaleString('id-ID')}`"></span>
            </div>
          </div>
        </div>
      </template>
      <template x-if="!pilihan">
        <div class="bg-white rounded-2xl shadow-sm p-5 flex items-center justify-center min-h-32">
          <p class="text-sm text-gray-400 text-center">Pilih transaksi untuk melihat detail.</p>
        </div>
      </template>
    </div>
  </div>
</div>
@endsection

@section('bottom_nav')
  @include('layouts.bottom_nav_kasir')
@endsection
