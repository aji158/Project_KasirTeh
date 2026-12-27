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
@php
  $hitungLunas = $transaksi->where('status', 'lunas')->count();
  $hitungPending = $transaksi->where('status', 'pending')->count();
  $hitungBatal = $transaksi->where('status', 'batal')->count();
@endphp
<div x-data="{
  pilihan: null,
  filterStatus: 'semua',
  cekLoading: false,
  batalLoading: false,
  konfirmasiBatal: false,
  konfirmasiBatalTimer: null,
  pollTimer: null,
  cekPesan: '',
  cekGagal: false,
  strukDisalin: false,
  strukDisalinTimer: null,
  fmt(n) { return Number(n || 0).toLocaleString('id-ID'); },
  mulaiPolling() {
    this.hentikanPolling();
    this.pollTimer = setInterval(() => {
      if (!this.pilihan || this.pilihan.status !== 'pending') {
        this.hentikanPolling();
        return;
      }
      this.cekStatus(true);
    }, 4000);
  },
  hentikanPolling() {
    if (this.pollTimer) {
      clearInterval(this.pollTimer);
      this.pollTimer = null;
    }
  },
  lanjutBayar() {
    if (!this.pilihan?.snap_token) return;
    this.cekPesan = '';
    this.cekGagal = false;
    if (!window.snap || typeof window.snap.pay !== 'function') {
      this.cekGagal = true;
      this.cekPesan = 'Script Midtrans Snap belum termuat. Periksa koneksi atau Client Key.';
      return;
    }
    window.snap.pay(this.pilihan.snap_token, {
      onSuccess: () => {
        this.cekPesan = 'Pembayaran diterima. Memverifikasi status...';
        this.cekStatus();
      },
      onPending: () => {
        this.cekPesan = 'Menunggu pembayaran diselesaikan. Tekan Cek Status Pembayaran setelah dibayar.';
      },
      onError: () => {
        this.cekGagal = true;
        this.cekPesan = 'Pembayaran gagal diproses di Midtrans.';
        this.cekStatus();
      },
      onClose: () => {
        this.cekPesan = 'Popup ditutup. Tekan Lanjutkan Pembayaran atau Cek Status Pembayaran.';
      },
    });
    this.mulaiPolling();
  },
  async cekStatus(otomatis = false) {
    if (!this.pilihan || this.cekLoading) return;
    this.cekLoading = true;
    if (!otomatis) {
      this.cekPesan = '';
      this.cekGagal = false;
    }
    try {
      const csrf = document.querySelector('meta[name=csrf-token]').content;
      const r = await fetch(`{{ url('/kasir/transaksi') }}/${this.pilihan.id}/cek-status`, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      });
      const json = await r.json();
      if (!r.ok) {
        if (!otomatis) {
          this.cekGagal = true;
          this.cekPesan = json.message ?? 'Gagal memeriksa status pembayaran.';
        }
        return;
      }
      if (json.status === 'lunas' || json.status === 'batal') {
        this.hentikanPolling();
        try { if (window.snap?.hide) window.snap.hide(); } catch (e) {}
        window.location.reload();
        return;
      }
      if (!otomatis) {
        this.cekPesan = json.message ?? 'Pembayaran masih menunggu konfirmasi.';
      }
    } catch (e) {
      if (!otomatis) {
        this.cekGagal = true;
        this.cekPesan = 'Gagal terhubung ke server.';
      }
    } finally {
      this.cekLoading = false;
    }
  },
  async batalkanTransaksi() {
    if (!this.pilihan || this.batalLoading || this.cekLoading) return;
    if (!this.konfirmasiBatal) {
      this.konfirmasiBatal = true;
      clearTimeout(this.konfirmasiBatalTimer);
      this.konfirmasiBatalTimer = setTimeout(() => { this.konfirmasiBatal = false; }, 3500);
      return;
    }
    this.batalLoading = true;
    this.cekPesan = '';
    this.cekGagal = false;
    try {
      const csrf = document.querySelector('meta[name=csrf-token]').content;
      const r = await fetch(`{{ url('/kasir/transaksi') }}/${this.pilihan.id}/batal`, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      });
      const json = await r.json();
      if (!r.ok) {
        this.cekGagal = true;
        this.cekPesan = json.message ?? 'Gagal membatalkan transaksi.';
        return;
      }
      this.hentikanPolling();
      try { if (window.snap?.hide) window.snap.hide(); } catch (e) {}
      window.location.reload();
    } catch (e) {
      this.cekGagal = true;
      this.cekPesan = 'Gagal terhubung ke server.';
    } finally {
      this.batalLoading = false;
    }
  },
  teksStruk() {
    const t = this.pilihan;
    if (!t) return '';
    const baris = [
      '3 Berkah Esteh Desa dan Kletikan',
      `Invoice : #${t.nomor_invoice}`,
      '--------------------------------',
      ...(t.detail ?? []).map(d => `${d.nama_menu} x${d.jumlah}  Rp${this.fmt(d.subtotal)}`),
      '--------------------------------',
      `Subtotal: Rp${this.fmt(t.subtotal)}`,
    ];
    const diskonPoin = Number(t.diskon_poin ?? 0);
    const diskonPromo = Math.max(0, Number(t.total_diskon ?? 0) - diskonPoin);
    if (diskonPromo > 0) {
      baris.push(`${t.promo ? t.promo.nama : 'Diskon'}: -Rp${this.fmt(diskonPromo)}`);
    }
    if (diskonPoin > 0) {
      const labelPoin = t.hadiah_poin?.menu?.nama
        ? `Hadiah Poin (${t.hadiah_poin.menu.nama})`
        : `Potongan Poin (${this.fmt(t.poin_dipakai ?? 0)} poin)`;
      baris.push(`${labelPoin}: -Rp${this.fmt(diskonPoin)}`);
    }
    baris.push(`Total   : Rp${this.fmt(t.total_bayar)}`);
    if (t.metode_pembayaran === 'tunai' && t.jumlah_dibayar !== null && t.jumlah_dibayar !== undefined) {
      baris.push(`Bayar   : Rp${this.fmt(t.jumlah_dibayar)}`);
      baris.push(`Kembali : Rp${this.fmt(t.kembalian ?? 0)}`);
    } else {
      baris.push(`Metode  : ${String(t.metode_pembayaran || '').toUpperCase()}`);
    }
    if (t.member) {
      baris.push('--------------------------------');
      baris.push(`Member  : ${t.member.nama}`);
      if (Number(t.poin_dipakai ?? 0) > 0) {
        baris.push(`Poin    : -${this.fmt(t.poin_dipakai)} poin dipakai`);
      }
    }
    baris.push('Terima kasih!');
    return baris.join('\n');
  },
  async salinStruk() {
    const teks = this.teksStruk();
    if (!teks) return;
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(teks);
      } else {
        const area = document.createElement('textarea');
        area.value = teks;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        const ok = document.execCommand('copy');
        document.body.removeChild(area);
        if (!ok) throw new Error('copy_failed');
      }
      this.strukDisalin = true;
      clearTimeout(this.strukDisalinTimer);
      this.strukDisalinTimer = setTimeout(() => { this.strukDisalin = false; }, 2500);
    } catch (e) {
      this.cekGagal = true;
      this.cekPesan = 'Gagal menyalin struk di browser ini.';
    }
  },
  cetakStruk() {
    if (!this.pilihan) return;
    window.print();
  }
}">
<div class="struk-tanpa-cetak max-w-5xl mx-auto px-4 pt-5 pb-8 space-y-5">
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

  {{-- Filter Status Cepat --}}
  @if($transaksi->isNotEmpty())
  <div class="flex gap-2 flex-wrap" role="group" aria-label="Filter status transaksi">
    @foreach([
      'semua' => ['label' => 'Semua', 'count' => $transaksi->count()],
      'lunas' => ['label' => 'Lunas', 'count' => $hitungLunas],
      'pending' => ['label' => 'Menunggu', 'count' => $hitungPending],
      'batal' => ['label' => 'Batal', 'count' => $hitungBatal],
    ] as $kode => $info)
      <button type="button" @click="filterStatus = '{{ $kode }}'"
        :aria-pressed="(filterStatus === '{{ $kode }}').toString()"
        :class="filterStatus === '{{ $kode }}'
          ? 'bg-primary text-white border-primary shadow-xs'
          : 'bg-white text-ink border-green-200 hover:border-primary hover:bg-primary-soft'"
        class="px-3.5 min-h-11 rounded-xl border text-xs sm:text-sm font-semibold transition tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
        {{ $info['label'] }} ({{ $info['count'] }})
      </button>
    @endforeach
  </div>
  @endif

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
          <tr x-show="filterStatus === 'semua' || filterStatus === '{{ $t->status }}'"
              @click="pilihan = pilihan?.id === {{ $t->id }} ? null : @js($t); cekPesan = ''; cekGagal = false; konfirmasiBatal = false; strukDisalin = false"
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
              @if($t->status === 'pending')
                <span class="inline-flex items-center bg-aksen/25 text-ink border border-amber-400/70 text-xs font-semibold px-2.5 py-0.5 rounded-md">Menunggu</span>
              @elseif($t->status === 'batal')
                <span class="inline-flex items-center bg-red-50 text-bahaya border border-red-200 text-xs font-semibold px-2.5 py-0.5 rounded-md">Batal</span>
              @else
                <span class="inline-flex items-center bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-0.5 rounded-md">Lunas</span>
              @endif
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
              <p class="text-xs text-gray-600 mt-0.5"
                x-text="pilihan.status === 'pending' ? 'Menunggu pembayaran QRIS' : (pilihan.status === 'batal' ? 'Transaksi dibatalkan' : 'Hanya baca · transaksi lunas')"></p>
            </div>
            <button type="button" @click="pilihan = null" aria-label="Tutup detail transaksi"
              class="w-11 h-11 -mt-2 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-xl leading-none transition">&times;</button>
          </div>

          <template x-if="pilihan.member">
            <div class="bg-primary-soft border border-green-200 rounded-xl px-3.5 py-2.5 mb-3 text-xs text-ink flex items-center justify-between gap-2 flex-wrap">
              <div>
                <span class="text-green-700 font-semibold">Member:</span>
                <span class="font-bold" x-text="pilihan.member.nama"></span>
              </div>
              <template x-if="Number(pilihan.poin_dipakai ?? 0) > 0">
                <span class="bg-red-50 text-bahaya border border-red-200 font-bold px-2 py-0.5 rounded-md tabular-nums"
                  x-text="`-${fmt(pilihan.poin_dipakai)} poin`"></span>
              </template>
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
            <template x-if="Math.max(0, Number(pilihan.total_diskon ?? 0) - Number(pilihan.diskon_poin ?? 0)) > 0">
              <div class="flex justify-between font-medium text-bahaya">
                <span x-text="pilihan.promo ? pilihan.promo.nama : 'Diskon Promo'"></span>
                <span class="tabular-nums" x-text="`-Rp${fmt(Math.max(0, Number(pilihan.total_diskon ?? 0) - Number(pilihan.diskon_poin ?? 0)))}`"></span>
              </div>
            </template>
            <template x-if="Number(pilihan.diskon_poin ?? 0) > 0">
              <div class="flex justify-between font-medium text-bahaya">
                <span x-text="pilihan.hadiah_poin?.menu?.nama ? `Hadiah Poin (${pilihan.hadiah_poin.menu.nama})` : `Potongan Poin (${fmt(pilihan.poin_dipakai ?? 0)} poin)`"></span>
                <span class="tabular-nums" x-text="`-Rp${fmt(pilihan.diskon_poin)}`"></span>
              </div>
            </template>
            <div class="flex justify-between font-extrabold text-base text-ink pt-1">
              <span>Total</span>
              <span class="text-primary tabular-nums" x-text="`Rp${Number(pilihan.total_bayar).toLocaleString('id-ID')}`"></span>
            </div>
            <template x-if="pilihan.metode_pembayaran === 'tunai' && pilihan.jumlah_dibayar !== null && pilihan.jumlah_dibayar !== undefined">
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
            <template x-if="pilihan.status === 'lunas'">
              <div class="pt-3 grid grid-cols-2 gap-2">
                <button type="button" @click="cetakStruk()"
                  class="min-h-11 px-3 rounded-xl border border-green-300 bg-primary-soft hover:bg-green-100 text-ink font-semibold text-xs sm:text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                  Cetak Struk
                </button>
                <button type="button" @click="salinStruk()"
                  class="min-h-11 px-3 rounded-xl border border-green-300 bg-primary-soft hover:bg-green-100 text-ink font-semibold text-xs sm:text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                  x-text="strukDisalin ? 'Tersalin' : 'Salin Struk'">
                </button>
              </div>
            </template>
            <template x-if="pilihan.status === 'pending' && pilihan.metode_pembayaran === 'qris'">
              <div class="pt-3 space-y-2">
                <template x-if="pilihan.snap_token">
                  <button type="button" @click="lanjutBayar()" :disabled="cekLoading || batalLoading"
                    class="w-full min-h-11 px-4 rounded-xl border border-green-300 bg-white hover:bg-primary-soft disabled:opacity-60 text-ink text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                    Lanjutkan Pembayaran
                  </button>
                </template>
                <button type="button" @click="cekStatus()" :disabled="cekLoading || batalLoading"
                  class="w-full min-h-11 px-4 rounded-xl bg-primary hover:bg-primary-hover active:bg-green-800 disabled:opacity-60 text-white text-sm font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                  <span x-text="cekLoading ? 'Memeriksa...' : 'Cek Status Pembayaran'"></span>
                </button>
                <button type="button" @click="batalkanTransaksi()" :disabled="cekLoading || batalLoading"
                  :class="konfirmasiBatal ? 'bg-bahaya text-white border-bahaya' : 'bg-white text-bahaya border-red-200 hover:bg-red-50'"
                  class="w-full min-h-11 px-4 rounded-xl border text-xs font-semibold disabled:opacity-60 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                  <span x-text="batalLoading ? 'Membatalkan...' : (konfirmasiBatal ? 'Ketuk Lagi untuk Batalkan' : 'Batalkan Transaksi')"></span>
                </button>
                <p x-show="cekPesan" x-text="cekPesan"
                  :class="cekGagal ? 'text-bahaya' : 'text-gray-700'"
                  class="text-xs font-medium text-center"></p>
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

{{-- Area Cetak Struk 80mm (khusus @media print) --}}
<template x-if="pilihan">
  <div class="hidden print:block struk-cetak bg-white text-ink text-sm">
    <div class="text-center border-b border-dashed border-gray-400 pb-2 mb-3">
      <img src="{{ asset('images/logo-monokrom.svg') }}" alt="Logo 3 Berkah Esteh Desa dan Kletikan"
        width="160" height="60" class="mx-auto mb-1.5 w-40 h-auto object-contain">
      <p class="text-xs text-gray-600">Pendowoharjo, Sewon, Bantul</p>
    </div>
    <p class="text-center font-bold text-base">Struk Pembayaran</p>
    <p class="text-center text-xs text-gray-600 mb-3 tabular-nums" x-text="`#${pilihan.nomor_invoice}`"></p>
    <div class="space-y-1 mb-2.5">
      <template x-for="d in pilihan.detail ?? []" :key="d.id">
        <div class="flex justify-between gap-2 text-xs">
          <span x-text="`${d.nama_menu} x${d.jumlah}`"></span>
          <span class="tabular-nums shrink-0" x-text="`Rp${fmt(d.subtotal)}`"></span>
        </div>
      </template>
    </div>
    <div class="border-t border-dashed border-gray-400 pt-2 space-y-1 text-xs">
      <div class="flex justify-between">
        <span>Subtotal</span>
        <span class="tabular-nums" x-text="`Rp${fmt(pilihan.subtotal)}`"></span>
      </div>
      <template x-if="Math.max(0, Number(pilihan.total_diskon ?? 0) - Number(pilihan.diskon_poin ?? 0)) > 0">
        <div class="flex justify-between">
          <span x-text="pilihan.promo ? pilihan.promo.nama : 'Diskon Promo'"></span>
          <span class="tabular-nums" x-text="`-Rp${fmt(Math.max(0, Number(pilihan.total_diskon ?? 0) - Number(pilihan.diskon_poin ?? 0)))}`"></span>
        </div>
      </template>
      <template x-if="Number(pilihan.diskon_poin ?? 0) > 0">
        <div class="flex justify-between">
          <span x-text="pilihan.hadiah_poin?.menu?.nama ? `Hadiah Poin (${pilihan.hadiah_poin.menu.nama})` : `Potongan Poin (${fmt(pilihan.poin_dipakai ?? 0)} poin)`"></span>
          <span class="tabular-nums" x-text="`-Rp${fmt(pilihan.diskon_poin)}`"></span>
        </div>
      </template>
      <div class="flex justify-between font-bold text-sm pt-1">
        <span>Total</span>
        <span class="tabular-nums" x-text="`Rp${fmt(pilihan.total_bayar)}`"></span>
      </div>
      <template x-if="pilihan.metode_pembayaran === 'tunai' && pilihan.jumlah_dibayar !== null && pilihan.jumlah_dibayar !== undefined">
        <div class="pt-1 space-y-0.5">
          <div class="flex justify-between">
            <span>Bayar (Tunai)</span>
            <span class="tabular-nums" x-text="`Rp${fmt(pilihan.jumlah_dibayar)}`"></span>
          </div>
          <div class="flex justify-between">
            <span>Kembalian</span>
            <span class="tabular-nums" x-text="`Rp${fmt(pilihan.kembalian ?? 0)}`"></span>
          </div>
        </div>
      </template>
      <template x-if="pilihan.metode_pembayaran !== 'tunai'">
        <div class="flex justify-between pt-1">
          <span>Metode</span>
          <span class="uppercase font-semibold" x-text="pilihan.metode_pembayaran"></span>
        </div>
      </template>
    </div>
    <template x-if="pilihan.member">
      <p class="mt-2 pt-2 border-t border-dashed border-gray-400 text-xs" x-text="`Member: ${pilihan.member.nama}`"></p>
    </template>
    <p class="text-center text-xs mt-3">Terima kasih!</p>
  </div>
</template>
</div>
@if(config('services.midtrans.client_key'))
  <script defer src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
@endif
@endsection

@section('bottom_nav')
  @include('layouts.bottom_nav_kasir')
@endsection
