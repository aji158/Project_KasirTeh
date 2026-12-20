@extends('layouts.app')
@section('judul', 'Riwayat · 3 Berkah Esteh')

@section('tombol_kembali')
<a href="{{ route('kasir.pos') }}" aria-label="Kembali ke POS Kasir"
  class="w-11 h-11 rounded-xl bg-green-800 border border-green-700 hover:bg-green-700 flex items-center justify-center text-white transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-aksen">
  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
  </svg>
</a>
@endsection

@section('konten')
<div x-data="{ pilihan: null }" class="max-w-5xl mx-auto px-4 pt-5 pb-8 space-y-5">
  <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <div>
      <h1 class="text-xl sm:text-2xl font-bold text-ink">Riwayat Transaksi Saya</h1>
      <p class="text-sm text-gray-600 mt-0.5">
        {{ $adalah_hari_ini ? 'Menampilkan transaksi hari ini (' . $tanggal_label . ')' : 'Menampilkan transaksi tanggal ' . $tanggal_label }}
      </p>
    </div>

    <form method="GET" action="{{ route('kasir.riwayat') }}" class="flex flex-wrap items-end gap-2">
      <div class="flex flex-col">
        <label for="filter-tanggal" class="text-xs font-semibold text-ink mb-1">Tanggal</label>
        <input id="filter-tanggal" type="date" name="tanggal" value="{{ $tanggal }}" max="{{ now()->toDateString() }}"
          onchange="this.form.submit()"
          class="min-h-11 rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-ink cursor-pointer focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none">
      </div>
      @if(!$adalah_hari_ini)
        <a href="{{ route('kasir.riwayat') }}"
          class="min-h-11 inline-flex items-center px-4 rounded-xl border border-green-300 bg-primary-soft hover:bg-green-100 text-ink text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
          Hari Ini
        </a>
      @endif
    </form>
  </div>

  {{-- Ringkasan --}}
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <div class="bg-white border border-green-200/80 rounded-2xl shadow-xs px-5 py-4">
      <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide">
        {{ $adalah_hari_ini ? 'Transaksi Hari Ini' : 'Transaksi (' . $tanggal_label . ')' }}
      </p>
      <p class="text-2xl sm:text-3xl font-extrabold text-ink mt-1 tabular-nums">{{ $jumlah_hari_ini }}</p>
    </div>
    <div class="bg-white border border-green-200/80 rounded-2xl shadow-xs px-5 py-4">
      <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide">Total Saya</p>
      <p class="text-2xl sm:text-3xl font-extrabold text-primary mt-1 tabular-nums">Rp{{ number_format($total_saya, 0, ',', '.') }}</p>
    </div>
  </div>

  <div class="flex gap-4 flex-col lg:flex-row items-start">
    {{-- Tabel transaksi --}}
    <div class="w-full bg-white border border-green-200/80 rounded-2xl shadow-xs overflow-x-auto flex-1">
      @if($transaksi->isEmpty())
        <div class="text-center py-14 px-4">
          <p class="text-base font-semibold text-ink">
            {{ $adalah_hari_ini ? 'Belum ada transaksi hari ini.' : 'Tidak ada transaksi pada ' . $tanggal_label . '.' }}
          </p>
          <p class="text-sm text-gray-600 mt-1">
            @if($adalah_hari_ini)
              Catat pesanan di halaman kasir atau pilih tanggal lain di atas.
            @else
              Pilih tanggal lain atau kembali ke transaksi hari ini.
            @endif
          </p>
          @if(!$adalah_hari_ini)
            <a href="{{ route('kasir.riwayat') }}"
              class="inline-flex items-center justify-center mt-4 min-h-11 px-4 rounded-xl bg-primary-soft border border-green-300 text-ink text-sm font-semibold hover:bg-green-100 transition">
              Lihat Hari Ini
            </a>
          @endif
        </div>
      @else
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-gray-200 bg-primary-soft/50">
            <th class="text-left px-4 sm:px-5 py-3 text-xs font-bold text-ink uppercase tracking-wide">No. Transaksi</th>
            <th class="text-left px-3 py-3 text-xs font-bold text-ink uppercase tracking-wide">Waktu</th>
            <th class="text-left px-3 py-3 text-xs font-bold text-ink uppercase tracking-wide">Metode</th>
            <th class="text-right px-3 py-3 text-xs font-bold text-ink uppercase tracking-wide">Total</th>
            <th class="text-left px-3 sm:px-4 py-3 text-xs font-bold text-ink uppercase tracking-wide">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          @foreach($transaksi as $t)
          <tr @click="pilihan = pilihan?.id === {{ $t->id }} ? null : @js($t)"
              :class="pilihan?.id === {{ $t->id }} ? 'bg-primary-soft' : 'hover:bg-primary-soft/40'"
              class="cursor-pointer transition">
            <td class="px-4 sm:px-5 py-3.5">
              <p class="font-bold text-ink tabular-nums">#{{ $t->nomor_invoice }}</p>
              @if($t->member)
                <p class="text-xs text-primary font-medium mt-0.5 truncate max-w-[180px]">Member: {{ $t->member->nama }}</p>
              @endif
            </td>
            <td class="px-3 py-3.5 text-gray-600 tabular-nums whitespace-nowrap">{{ $t->created_at->format('H:i') }}</td>
            <td class="px-3 py-3.5 whitespace-nowrap">
              @if($t->metode_pembayaran === 'qris')
                <span class="inline-flex items-center bg-aksen/25 text-ink border border-amber-400/70 text-xs font-semibold px-2.5 py-0.5 rounded-md uppercase">QRIS</span>
              @else
                <span class="inline-flex items-center bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-0.5 rounded-md">Tunai</span>
              @endif
            </td>
            <td class="px-3 py-3.5 text-right font-bold text-ink tabular-nums whitespace-nowrap">Rp{{ number_format($t->total_bayar, 0, ',', '.') }}</td>
            <td class="px-3 sm:px-4 py-3.5 whitespace-nowrap">
              <span class="inline-flex items-center bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-0.5 rounded-md">Lunas</span>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
      @endif
    </div>

    {{-- Panel detail --}}
    <aside aria-label="Detail transaksi" class="w-full lg:w-80 shrink-0 lg:sticky lg:top-20">
      <template x-if="pilihan">
        <div class="bg-white border border-green-200 rounded-2xl shadow-xs p-5">
          <div class="flex items-start justify-between gap-2 pb-3 mb-3 border-b border-gray-100">
            <div class="min-w-0">
              <h2 class="font-bold text-base text-ink truncate tabular-nums" x-text="`Detail #${pilihan.nomor_invoice}`"></h2>
              <p class="text-xs text-gray-600 mt-0.5">Hanya baca · transaksi lunas</p>
            </div>
            <button type="button" @click="pilihan = null" aria-label="Tutup detail transaksi"
              class="w-11 h-11 -mt-2 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-xl leading-none transition">&times;</button>
          </div>

          <template x-if="pilihan.member">
            <div class="bg-primary-soft border border-green-200 rounded-xl px-3.5 py-2.5 mb-3 text-xs text-ink">
              <span class="text-green-700 font-semibold">Member:</span>
              <span class="font-bold" x-text="pilihan.member.nama"></span>
            </div>
          </template>

          <div class="space-y-2 text-sm">
            <template x-for="d in pilihan.detail" :key="d.id">
              <div class="flex justify-between gap-2">
                <span class="text-gray-700" x-text="`${d.nama_menu} x${d.jumlah}`"></span>
                <span class="text-ink font-semibold tabular-nums shrink-0" x-text="`Rp${Number(d.subtotal).toLocaleString('id-ID')}`"></span>
              </div>
            </template>
          </div>

          <div class="border-t border-dashed border-green-200 mt-3.5 pt-3 space-y-1.5 text-sm">
            <template x-if="pilihan.total_diskon > 0">
              <div class="flex justify-between font-medium text-bahaya">
                <span x-text="pilihan.promo ? pilihan.promo.nama : 'Diskon'"></span>
                <span class="tabular-nums" x-text="`-Rp${Number(pilihan.total_diskon).toLocaleString('id-ID')}`"></span>
              </div>
            </template>
            <div class="flex justify-between font-extrabold text-base text-ink pt-1">
              <span>Total</span>
              <span class="text-primary tabular-nums" x-text="`Rp${Number(pilihan.total_bayar).toLocaleString('id-ID')}`"></span>
            </div>
            <template x-if="pilihan.metode_pembayaran === 'tunai' && pilihan.jumlah_dibayar">
              <div class="pt-1.5 space-y-0.5 text-xs text-gray-600">
                <div class="flex justify-between">
                  <span>Bayar (Tunai)</span>
                  <span class="tabular-nums" x-text="`Rp${Number(pilihan.jumlah_dibayar).toLocaleString('id-ID')}`"></span>
                </div>
                <div class="flex justify-between font-semibold text-primary">
                  <span>Kembalian</span>
                  <span class="tabular-nums" x-text="`Rp${Number(pilihan.kembalian ?? 0).toLocaleString('id-ID')}`"></span>
                </div>
              </div>
            </template>
          </div>
        </div>
      </template>
      <template x-if="!pilihan">
        <div class="bg-white border border-green-200/80 rounded-2xl shadow-xs p-6 flex flex-col items-center justify-center min-h-36 text-center">
          <p class="text-sm font-semibold text-ink">Belum ada transaksi dipilih</p>
          <p class="text-xs text-gray-600 mt-1">Ketuk salah satu baris transaksi untuk melihat rincian pesanan.</p>
        </div>
      </template>
    </aside>
  </div>
</div>
@endsection

@section('bottom_nav')
  @include('layouts.bottom_nav_kasir')
@endsection
