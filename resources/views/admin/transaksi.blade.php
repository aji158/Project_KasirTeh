@extends('layouts.admin')
@section('judul', 'Semua Transaksi | 3 Berkah Esteh')
@section('judul_topbar', 'Operasional · Transaksi')
@section('konten')
@php
  $hariIni = now()->format('Y-m-d');
  $tujuhHari = now()->subDays(6)->format('Y-m-d');
  $tigaPuluhHari = now()->subDays(29)->format('Y-m-d');
  $filterTanggalAktif = $tanggalDari !== '' || $tanggalSampai !== '';
  $filterAktif = $filterTanggalAktif || $kasirId !== null;
  $paramKasir = $kasirId !== null ? ['kasir_id' => $kasirId] : [];
  $presetAktif = match (true) {
    ! $filterTanggalAktif => 'semua',
    $tanggalDari === $hariIni && $tanggalSampai === $hariIni => 'hari_ini',
    $tanggalDari === $tujuhHari && $tanggalSampai === $hariIni => '7_hari',
    $tanggalDari === $tigaPuluhHari && $tanggalSampai === $hariIni => '30_hari',
    default => 'custom',
  };
@endphp
<div x-data="{ pilihan: null }" @keydown.escape.window="pilihan = null" class="max-w-7xl mx-auto px-4 lg:px-6 py-5 sm:py-6 space-y-4">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
    <div>
      <h1 class="text-xl sm:text-2xl font-bold text-ink">Semua Transaksi</h1>
      <p class="text-sm text-gray-600 mt-0.5 tabular-nums">
        {{ number_format($ringkasan['jumlah'], 0, ',', '.') }} transaksi
        ({{ number_format($ringkasan['lunas'], 0, ',', '.') }} lunas · Omzet
        <strong class="text-ink">Rp{{ number_format($ringkasan['omzet'], 0, ',', '.') }}</strong>)
      </p>
    </div>
  </div>

  {{-- Filter Tanggal & Kasir --}}
  <section aria-label="Filter tanggal dan kasir transaksi" class="bg-white border border-gray-200 rounded-2xl shadow-xs p-4 space-y-3">
    <div class="flex flex-wrap items-center gap-2">
      @foreach([
        ['id' => 'semua', 'label' => 'Semua', 'href' => route('admin.transaksi', $paramKasir)],
        ['id' => 'hari_ini', 'label' => 'Hari Ini', 'href' => route('admin.transaksi', array_merge($paramKasir, ['tanggal_dari' => $hariIni, 'tanggal_sampai' => $hariIni]))],
        ['id' => '7_hari', 'label' => '7 Hari', 'href' => route('admin.transaksi', array_merge($paramKasir, ['tanggal_dari' => $tujuhHari, 'tanggal_sampai' => $hariIni]))],
        ['id' => '30_hari', 'label' => '30 Hari', 'href' => route('admin.transaksi', array_merge($paramKasir, ['tanggal_dari' => $tigaPuluhHari, 'tanggal_sampai' => $hariIni]))],
      ] as $p)
        <a href="{{ $p['href'] }}"
          class="min-h-11 px-3.5 inline-flex items-center justify-center rounded-xl text-xs sm:text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $presetAktif === $p['id']
            ? 'bg-primary text-white'
            : 'bg-gray-50 border border-gray-200 text-ink hover:bg-primary-soft' }}">
          {{ $p['label'] }}
        </a>
      @endforeach
    </div>

    <form method="GET" action="{{ route('admin.transaksi') }}" class="flex flex-col md:flex-row md:items-end gap-3 pt-2 border-t border-gray-100">
      <div class="flex-1 min-w-0">
        <label for="kasir_id" class="block text-xs font-semibold text-gray-600 mb-1">Kasir</label>
        <select id="kasir_id" name="kasir_id"
          class="w-full h-11 px-3.5 rounded-xl border border-gray-300 bg-white text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          <option value="">Semua Kasir</option>
          @foreach($daftarKasir as $ksr)
            <option value="{{ $ksr->id }}" @selected($kasirId === $ksr->id)>
              {{ $ksr->nama }}{{ $ksr->peran === 'admin' ? ' (Admin)' : '' }}
            </option>
          @endforeach
        </select>
      </div>
      <div class="flex-1 min-w-0">
        <label for="tanggal_dari" class="block text-xs font-semibold text-gray-600 mb-1">Dari Tanggal</label>
        <input id="tanggal_dari" type="date" name="tanggal_dari" value="{{ $tanggalDari }}"
          class="w-full h-11 px-3.5 rounded-xl border border-gray-300 bg-white text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
      </div>
      <div class="flex-1 min-w-0">
        <label for="tanggal_sampai" class="block text-xs font-semibold text-gray-600 mb-1">Sampai Tanggal</label>
        <input id="tanggal_sampai" type="date" name="tanggal_sampai" value="{{ $tanggalSampai }}"
          class="w-full h-11 px-3.5 rounded-xl border border-gray-300 bg-white text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="submit"
          class="h-11 px-5 rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
          Terapkan
        </button>
        @if($filterAktif)
          <a href="{{ route('admin.transaksi') }}"
            class="h-11 px-4 inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-ink text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
            Reset
          </a>
        @endif
      </div>
    </form>
  </section>

  <div class="flex gap-4 flex-col lg:flex-row items-start">
    <div class="w-full bg-white border border-gray-200 rounded-2xl shadow-xs overflow-x-auto flex-1">
      @if($transaksi->isEmpty())
        <div class="text-center py-16 px-4">
          <p class="text-sm font-semibold text-ink">
            {{ $filterAktif ? 'Tidak ada transaksi pada rentang tanggal ini.' : 'Belum ada transaksi.' }}
          </p>
          @if($filterAktif)
            <a href="{{ route('admin.transaksi') }}"
              class="mt-3 min-h-11 px-4 inline-flex items-center justify-center rounded-xl border border-gray-300 text-xs font-semibold text-ink hover:bg-gray-50 transition">
              Tampilkan Semua Transaksi
            </a>
          @endif
        </div>
      @else
      <table class="w-full text-sm">
        <thead><tr class="border-b border-gray-100 bg-gray-50/70">
          <th class="text-left px-5 py-3 text-xs font-semibold text-gray-600 uppercase">Invoice</th>
          <th class="text-left px-3 py-3 text-xs font-semibold text-gray-600 uppercase">Kasir</th>
          <th class="text-left px-3 py-3 text-xs font-semibold text-gray-600 uppercase">Waktu</th>
          <th class="text-left px-3 py-3 text-xs font-semibold text-gray-600 uppercase">Metode</th>
          <th class="text-left px-3 py-3 text-xs font-semibold text-gray-600 uppercase">Status</th>
          <th class="text-right px-4 py-3 text-xs font-semibold text-gray-600 uppercase">Total</th>
        </tr></thead>
        <tbody>
          @foreach($transaksi as $t)
          <tr @click="pilihan = pilihan?.id === {{ $t->id }} ? null : @js($t)"
              @keydown.enter.prevent="pilihan = pilihan?.id === {{ $t->id }} ? null : @js($t)"
              tabindex="0"
              :class="pilihan?.id === {{ $t->id }} ? 'bg-primary-soft' : 'hover:bg-gray-50'"
              class="border-b border-gray-100 last:border-b-0 cursor-pointer transition focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary">
            <td class="px-4 py-3.5 font-semibold text-ink tabular-nums whitespace-nowrap">#{{ $t->nomor_invoice }}</td>
            <td class="px-3 py-3.5 text-gray-700 whitespace-nowrap">{{ $t->pengguna?->nama ?? '-' }}</td>
            <td class="px-3 py-3.5 text-gray-600 tabular-nums whitespace-nowrap">{{ $t->created_at->format('d/m/Y H:i') }}</td>
            <td class="px-3 py-3.5 text-gray-700 whitespace-nowrap">{{ $t->metode_pembayaran === 'qris' ? 'QRIS' : ucfirst($t->metode_pembayaran) }}</td>
            <td class="px-3 py-3.5 whitespace-nowrap">
              @if($t->status === 'pending')
                <span class="inline-flex items-center bg-aksen/25 text-ink border border-amber-400/70 text-xs font-semibold px-2.5 py-0.5 rounded-md">Menunggu</span>
              @elseif($t->status === 'batal')
                <span class="inline-flex items-center bg-red-50 text-bahaya border border-red-200 text-xs font-semibold px-2.5 py-0.5 rounded-md">Batal</span>
              @else
                <span class="inline-flex items-center bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-0.5 rounded-md">Lunas</span>
              @endif
            </td>
            <td class="px-4 py-3.5 text-right font-semibold text-ink tabular-nums">Rp{{ number_format($t->total_bayar,0,',','.') }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
      @if($transaksi->hasPages())
        <div class="p-4 border-t border-gray-100">{{ $transaksi->links() }}</div>
      @endif
      @endif
    </div>

    <div class="w-full lg:w-76 shrink-0 lg:sticky lg:top-20">
      <div
        x-show="Boolean(pilihan)"
        x-cloak
        x-transition:enter="transition ease-out duration-180"
        x-transition:enter-start="opacity-0 translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-120"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="bg-white border border-gray-200 rounded-2xl shadow-xs p-5"
      >
        <div class="flex items-start justify-between gap-2 mb-1">
          <p class="font-bold text-base text-ink tabular-nums" x-text="pilihan ? `#${pilihan.nomor_invoice}` : ''"></p>
          <button type="button" @click="pilihan = null" aria-label="Tutup detail transaksi"
            class="w-11 h-11 -mt-2 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
        </div>
        <p class="text-xs text-gray-600 mb-1" x-text="pilihan?.pengguna?.nama ?? ''"></p>
        <p class="text-xs text-gray-600 mb-3"
          x-text="pilihan?.status === 'pending' ? 'Hanya baca · menunggu pembayaran' : (pilihan?.status === 'batal' ? 'Hanya baca · batal' : 'Hanya baca · lunas')"></p>
        <template x-if="pilihan?.member">
          <div class="bg-primary-soft border border-green-200 rounded-xl px-3 py-2 mb-3 text-xs text-ink flex items-center justify-between gap-2 flex-wrap">
            <div>
              <span class="text-primary font-medium">Member:</span>
              <span class="font-bold" x-text="pilihan.member.nama"></span>
            </div>
            <template x-if="Number(pilihan?.poin_dipakai ?? 0) > 0">
              <span class="bg-red-50 text-bahaya border border-red-200 font-bold px-2 py-0.5 rounded-md tabular-nums"
                x-text="`-${Number(pilihan.poin_dipakai).toLocaleString('id-ID')} poin`"></span>
            </template>
          </div>
        </template>
        <div class="space-y-1.5 text-sm">
          <template x-for="d in (pilihan?.detail ?? [])" :key="d.id">
            <div class="flex justify-between gap-2">
              <span class="text-gray-700" x-text="`${d.nama_menu} x${d.jumlah}`"></span>
              <span class="font-medium text-ink tabular-nums shrink-0" x-text="`Rp${Number(d.subtotal).toLocaleString('id-ID')}`"></span>
            </div>
          </template>
        </div>
        <div class="border-t border-gray-100 mt-3 pt-3 space-y-1.5 text-sm">
          <template x-if="Math.max(0, Number(pilihan?.total_diskon ?? 0) - Number(pilihan?.diskon_poin ?? 0)) > 0">
            <div class="flex justify-between">
              <span class="text-bahaya" x-text="pilihan?.promo?.nama ?? 'Diskon Promo'"></span>
              <span class="text-bahaya tabular-nums" x-text="`-Rp${Math.max(0, Number(pilihan.total_diskon) - Number(pilihan.diskon_poin ?? 0)).toLocaleString('id-ID')}`"></span>
            </div>
          </template>
          <template x-if="Number(pilihan?.diskon_poin ?? 0) > 0">
            <div class="flex justify-between">
              <span class="text-bahaya" x-text="pilihan?.hadiah_poin?.menu?.nama ? `Hadiah Poin (${pilihan.hadiah_poin.menu.nama})` : `Potongan Poin (${Number(pilihan.poin_dipakai ?? 0).toLocaleString('id-ID')} poin)`"></span>
              <span class="text-bahaya tabular-nums" x-text="`-Rp${Number(pilihan.diskon_poin).toLocaleString('id-ID')}`"></span>
            </div>
          </template>
          <div class="flex justify-between font-bold text-ink">
            <span>Total</span>
            <span class="text-primary tabular-nums" x-text="pilihan ? `Rp${Number(pilihan.total_bayar).toLocaleString('id-ID')}` : ''"></span>
          </div>
        </div>
      </div>

      <div x-show="!pilihan" class="bg-white border border-gray-200 rounded-2xl shadow-xs p-6 flex items-center justify-center min-h-36">
        <p class="text-sm text-gray-600 text-center">Pilih salah satu transaksi untuk melihat rincian pesanan.</p>
      </div>
    </div>
  </div>
</div>
@endsection
