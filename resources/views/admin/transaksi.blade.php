@extends('layouts.admin')
@section('judul', 'Semua Transaksi | 3 Berkah Esteh')
@section('judul_topbar', 'Operasional · Transaksi')
@section('konten')
<div x-data="{ pilihan: null }" class="p-4 max-w-6xl mx-auto">
  <h1 class="text-xl font-bold text-gray-800 mb-4">Semua Transaksi</h1>

  <div class="flex gap-4 flex-col lg:flex-row">
    <div class="bg-white rounded-2xl shadow-sm overflow-x-auto flex-1">
      @if($transaksi->isEmpty())
        <p class="text-sm text-gray-500 text-center py-16">Belum ada transaksi.</p>
      @else
      <table class="w-full text-sm">
        <thead><tr class="border-b border-gray-100">
          <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500 uppercase">Invoice</th>
          <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Kasir</th>
          <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Waktu</th>
          <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Metode</th>
          <th class="text-left px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Status</th>
          <th class="text-right px-3 py-3 text-xs font-semibold text-gray-500 uppercase">Total</th>
        </tr></thead>
        <tbody>
          @foreach($transaksi as $t)
          <tr @click="pilihan = pilihan?.id === {{ $t->id }} ? null : @js($t)"
              :class="pilihan?.id === {{ $t->id }} ? 'bg-green-50' : 'hover:bg-gray-50'"
              class="border-b border-gray-50 cursor-pointer transition">
            <td class="px-5 py-3.5 font-semibold text-gray-800">#{{ $t->nomor_invoice }}</td>
            <td class="px-3 py-3.5 text-gray-600">{{ $t->pengguna?->nama }}</td>
            <td class="px-3 py-3.5 text-gray-600 tabular-nums">{{ $t->created_at->format('d/m H:i') }}</td>
            <td class="px-3 py-3.5 text-gray-600">{{ $t->metode_pembayaran === 'qris' ? 'QRIS' : ucfirst($t->metode_pembayaran) }}</td>
            <td class="px-3 py-3.5 whitespace-nowrap">
              @if($t->status === 'pending')
                <span class="inline-flex items-center bg-aksen/25 text-ink border border-amber-400/70 text-xs font-semibold px-2.5 py-0.5 rounded-md">Menunggu</span>
              @elseif($t->status === 'batal')
                <span class="inline-flex items-center bg-red-50 text-bahaya border border-red-200 text-xs font-semibold px-2.5 py-0.5 rounded-md">Batal</span>
              @else
                <span class="inline-flex items-center bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-0.5 rounded-md">Lunas</span>
              @endif
            </td>
            <td class="px-3 py-3.5 text-right font-semibold text-gray-800 tabular-nums">Rp{{ number_format($t->total_bayar,0,',','.') }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
      <div class="p-4">{{ $transaksi->links() }}</div>
      @endif
    </div>

    <div class="lg:w-72">
      <template x-if="pilihan">
        <div class="bg-white rounded-2xl shadow-sm p-5">
          <p class="font-bold text-base mb-0.5" x-text="`#${pilihan.nomor_invoice}`"></p>
          <p class="text-xs text-gray-600 mb-1" x-text="pilihan.pengguna?.nama ?? ''"></p>
          <p class="text-xs text-gray-500 mb-3"
            x-text="pilihan.status === 'pending' ? 'Hanya baca · menunggu pembayaran' : (pilihan.status === 'batal' ? 'Hanya baca · batal' : 'Hanya baca · lunas')"></p>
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
                <span class="font-medium" x-text="`Rp${Number(d.subtotal).toLocaleString('id-ID')}`"></span>
              </div>
            </template>
          </div>
          <div class="border-t border-gray-100 mt-3 pt-3 space-y-1.5 text-sm">
            <template x-if="pilihan.total_diskon > 0">
              <div class="flex justify-between">
                <span class="text-red-500" x-text="pilihan.promo?.nama ?? 'Diskon'"></span>
                <span class="text-red-500" x-text="`-Rp${Number(pilihan.total_diskon).toLocaleString('id-ID')}`"></span>
              </div>
            </template>
            <div class="flex justify-between font-bold">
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
