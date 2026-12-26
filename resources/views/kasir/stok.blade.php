@extends('layouts.app')
@section('judul', 'Stok · 3 Berkah Esteh')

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
  $semuaBahan = $bahan->flatten();
  $jumlahTotal = $semuaBahan->count();
  $jumlahHabis = $semuaBahan->filter(fn ($item) => $item->stok <= 0)->count();
  $jumlahMenipis = $semuaBahan->filter(fn ($item) => $item->stok > 0 && $item->stok <= $item->stok_minimum)->count();
  $jumlahAman = $jumlahTotal - $jumlahHabis - $jumlahMenipis;
@endphp

<div x-data="ubahStok()" class="max-w-4xl mx-auto px-4 pt-5 pb-8 space-y-5">
  <div>
    <h1 class="text-xl sm:text-2xl font-bold text-ink">Stok Bahan & Kemasan</h1>
    <p class="text-sm text-gray-600 mt-0.5">Pantau ketersediaan bahan dan catat stok masuk atau koreksi lapangan.</p>
  </div>

  {{-- Ringkasan Stok --}}
  <div class="grid grid-cols-3 gap-3">
    <div class="bg-white border border-green-200/80 rounded-2xl shadow-xs px-4 py-3.5">
      <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide">Stok Aman</p>
      <p class="text-2xl sm:text-3xl font-extrabold text-primary mt-1 tabular-nums">{{ $jumlahAman }}</p>
    </div>
    <div class="bg-white border {{ $jumlahMenipis > 0 ? 'border-amber-400 bg-amber-50/40' : 'border-green-200/80' }} rounded-2xl shadow-xs px-4 py-3.5">
      <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide">Menipis</p>
      <p class="text-2xl sm:text-3xl font-extrabold text-ink mt-1 tabular-nums">{{ $jumlahMenipis }}</p>
    </div>
    <div class="bg-white border {{ $jumlahHabis > 0 ? 'border-red-300 bg-red-50/40' : 'border-green-200/80' }} rounded-2xl shadow-xs px-4 py-3.5">
      <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide">Habis</p>
      <p class="text-2xl sm:text-3xl font-extrabold {{ $jumlahHabis > 0 ? 'text-bahaya' : 'text-ink' }} mt-1 tabular-nums">{{ $jumlahHabis }}</p>
    </div>
  </div>

  {{-- Tab --}}
  <div class="flex gap-2 flex-wrap">
    @foreach(['bahan_baku' => 'Bahan Baku', 'kemasan' => 'Kemasan', 'histori' => 'Histori'] as $key => $label)
    <button type="button" @click="tab='{{ $key }}'"
      :aria-pressed="(tab==='{{ $key }}').toString()"
      :class="tab==='{{ $key }}' ? 'bg-primary text-white border-primary shadow-xs' : 'bg-white text-ink border-green-200 hover:border-primary hover:bg-primary-soft'"
      class="px-4 min-h-11 rounded-xl border text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $label }}</button>
    @endforeach
  </div>

  {{-- Bahan Baku --}}
  <div x-show="tab==='bahan_baku'" class="grid grid-cols-1 gap-3">
    @forelse($bahan['bahan_baku'] ?? [] as $b)
      @include('kasir._stok_item', ['b' => $b])
    @empty
      <div class="bg-white border border-green-200 rounded-2xl shadow-xs px-6 py-12 text-center">
        <p class="text-sm font-semibold text-ink">Tidak ada data bahan baku.</p>
      </div>
    @endforelse
  </div>

  {{-- Kemasan --}}
  <div x-show="tab==='kemasan'" x-cloak class="grid grid-cols-1 gap-3">
    @forelse($bahan['kemasan'] ?? [] as $b)
      @include('kasir._stok_item', ['b' => $b])
    @empty
      <div class="bg-white border border-green-200 rounded-2xl shadow-xs px-6 py-12 text-center">
        <p class="text-sm font-semibold text-ink">Tidak ada data kemasan.</p>
      </div>
    @endforelse
  </div>

  {{-- Histori --}}
  <div x-show="tab==='histori'" x-cloak>
    @if($riwayat->isEmpty())
      <div class="bg-white border border-green-200 rounded-2xl shadow-xs px-6 py-12 text-center">
        <p class="text-sm font-semibold text-ink">Belum ada riwayat perubahan stok.</p>
      </div>
    @else
    <div class="bg-white border border-green-200/80 rounded-2xl shadow-xs overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-gray-200 bg-primary-soft/50">
            <th class="text-left px-4 py-3 text-xs font-bold text-ink uppercase tracking-wide">Bahan</th>
            <th class="text-left px-3 py-3 text-xs font-bold text-ink uppercase tracking-wide">Jenis</th>
            <th class="text-right px-3 py-3 text-xs font-bold text-ink uppercase tracking-wide">Jumlah</th>
            <th class="text-left px-3 py-3 text-xs font-bold text-ink uppercase tracking-wide hidden sm:table-cell">Keterangan</th>
            <th class="text-left px-3 py-3 text-xs font-bold text-ink uppercase tracking-wide hidden md:table-cell">Oleh</th>
            <th class="text-left px-3 py-3 text-xs font-bold text-ink uppercase tracking-wide">Waktu</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          @foreach($riwayat as $r)
          <tr class="hover:bg-primary-soft/30 transition">
            <td class="px-4 py-3">
              <p class="font-semibold text-ink">{{ $r->bahan?->nama ?? '-' }}</p>
              @if($r->keterangan)
                <p class="text-xs text-gray-600 sm:hidden mt-0.5">{{ $r->keterangan }}</p>
              @endif
            </td>
            <td class="px-3 py-3">
              @php $warna = match($r->jenis) { 'masuk'=>'text-primary bg-primary-soft border-green-200', 'keluar'=>'text-bahaya bg-red-50 border-red-200', default=>'text-ink bg-aksen/25 border-amber-400/70' }; @endphp
              <span class="inline-flex items-center text-xs font-semibold px-2.5 py-0.5 rounded-md border {{ $warna }}">{{ ucfirst($r->jenis) }}</span>
            </td>
            <td class="px-3 py-3 text-right font-bold tabular-nums {{ $r->jumlah_perubahan >= 0 ? 'text-primary' : 'text-bahaya' }}">
              {{ $r->jumlah_perubahan >= 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($r->jumlah_perubahan, 2, ',', '.'), '0'), ',') }}
              <span class="text-xs text-gray-600 font-normal">{{ $r->bahan?->satuan }}</span>
            </td>
            <td class="px-3 py-3 text-gray-700 text-xs hidden sm:table-cell max-w-[220px] truncate" title="{{ $r->keterangan }}">{{ $r->keterangan ?: '-' }}</td>
            <td class="px-3 py-3 text-gray-600 text-xs hidden md:table-cell whitespace-nowrap">{{ $r->pengguna?->nama ?? '-' }}</td>
            <td class="px-3 py-3 text-gray-600 text-xs tabular-nums whitespace-nowrap">{{ \Carbon\Carbon::parse($r->dibuat_pada)->format('d/m H:i') }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </div>

  {{-- ===== MODAL UBAH STOK ===== --}}
  <div x-show="modal" x-cloak @keydown.escape.window="if (modal) tutup()"
    role="dialog" aria-modal="true" aria-labelledby="judul-modal-stok"
    class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div x-show="modal"
      x-transition:enter="transition ease-out duration-150"
      x-transition:enter-start="opacity-0"
      x-transition:enter-end="opacity-100"
      x-transition:leave="transition ease-in duration-120"
      x-transition:leave-start="opacity-100"
      x-transition:leave-end="opacity-0"
      class="absolute inset-0 bg-green-900/60" @click="tutup()" aria-hidden="true"></div>
    <div x-show="modal"
      x-transition:enter="transition ease-out duration-180"
      x-transition:enter-start="opacity-0 scale-95"
      x-transition:enter-end="opacity-100 scale-100"
      x-transition:leave="transition ease-in duration-120"
      x-transition:leave-start="opacity-100 scale-100"
      x-transition:leave-end="opacity-0 scale-95"
      class="relative bg-white border border-green-200 rounded-2xl shadow-xl w-full max-w-sm p-6 max-h-[90dvh] overflow-y-auto">
      <div class="flex items-start justify-between gap-2 mb-1">
        <h2 id="judul-modal-stok" class="font-bold text-xl text-ink">Ubah Stok</h2>
        <button type="button" @click="tutup()" aria-label="Tutup modal ubah stok"
          class="w-11 h-11 -mt-2 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
      </div>
      <p class="text-sm text-gray-600 mb-5 tabular-nums" x-text="target ? `${target.nama} · stok sekarang ${target.stok_fmt}` : ''"></p>

      {{-- Toggle Tambah/Kurangi --}}
      <div class="grid grid-cols-2 gap-2 mb-4">
        <button type="button" @click="aksi='tambah'" :aria-pressed="(aksi==='tambah').toString()"
          :class="aksi==='tambah' ? 'bg-primary text-white border-primary shadow-xs' : 'bg-white text-ink border-gray-300 hover:bg-gray-50'"
          class="min-h-11 border rounded-xl font-semibold text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Tambah</button>
        <button type="button" @click="aksi='kurangi'" :aria-pressed="(aksi==='kurangi').toString()"
          :class="aksi==='kurangi' ? 'bg-bahaya text-white border-bahaya shadow-xs' : 'bg-white text-ink border-gray-300 hover:bg-gray-50'"
          class="min-h-11 border rounded-xl font-semibold text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Kurangi</button>
      </div>

      {{-- Jumlah --}}
      <label for="stok-jumlah-input" class="block text-xs font-bold text-ink uppercase tracking-wide mb-1.5">Jumlah</label>
      <div class="flex items-center border border-gray-300 rounded-xl px-3.5 min-h-11 mb-4 bg-white focus-within:border-primary focus-within:ring-1 focus-within:ring-primary">
        <input id="stok-jumlah-input" type="number" x-model.number="jumlah" min="0.01" step="0.01"
          class="flex-1 min-w-0 outline-none text-lg font-bold text-ink tabular-nums bg-transparent py-2" placeholder="0">
        <span class="text-sm font-medium text-gray-600 ml-2 shrink-0" x-text="target ? target.satuan : ''"></span>
      </div>

      {{-- Alasan --}}
      <p class="text-xs font-bold text-ink uppercase tracking-wide mb-1.5">Alasan (Wajib)</p>
      <div class="grid grid-cols-2 gap-2 mb-4">
        <button type="button" @click="alasan='stok_masuk'" :aria-pressed="(alasan==='stok_masuk').toString()"
          :class="alasan==='stok_masuk' ? 'bg-primary-soft border-primary text-primary font-bold' : 'border-gray-300 text-ink hover:bg-gray-50 font-semibold'"
          class="min-h-11 border rounded-xl text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Stok Masuk</button>
        <button type="button" @click="alasan='koreksi'" :aria-pressed="(alasan==='koreksi').toString()"
          :class="alasan==='koreksi' ? 'bg-primary-soft border-primary text-primary font-bold' : 'border-gray-300 text-ink hover:bg-gray-50 font-semibold'"
          class="min-h-11 border rounded-xl text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Koreksi</button>
      </div>

      {{-- Catatan --}}
      <label for="stok-catatan-input" class="block text-xs font-bold text-ink uppercase tracking-wide mb-1.5">Catatan (Opsional)</label>
      <input id="stok-catatan-input" type="text" x-model="keterangan" placeholder="Mis. belanja pagi atau hitung ulang"
        class="w-full min-h-11 border border-gray-300 rounded-xl px-3.5 text-sm text-ink placeholder:text-gray-500 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none mb-4">

      {{-- Preview stok sesudah --}}
      <div x-show="jumlah > 0" class="bg-primary-soft border border-green-200 rounded-xl px-4 py-2.5 mb-4 text-center">
        <span class="text-sm font-bold text-primary tabular-nums"
          x-text="target ? `Stok setelah diubah: ${preview()} ${target.satuan}` : ''"></span>
      </div>

      <p x-show="errorPesan" x-text="errorPesan" class="text-bahaya text-xs font-medium mb-3"></p>

      <div class="flex gap-3">
        <button type="button" @click="tutup()"
          class="flex-1 min-h-11 border border-gray-300 rounded-xl font-semibold text-sm text-ink hover:bg-gray-50 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Batal</button>
        <button type="button" @click="simpan()" :disabled="loading"
          class="flex-1 min-h-11 bg-primary hover:bg-primary-hover disabled:bg-gray-300 disabled:text-gray-600 text-white rounded-xl font-semibold text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
          <span x-text="loading ? 'Menyimpan...' : 'Simpan'"></span>
        </button>
      </div>
    </div>
  </div>
</div>

<script>
function ubahStok() {
  return {
    tab: 'bahan_baku',
    modal: false,
    target: null,
    aksi: 'tambah',
    jumlah: '',
    alasan: 'stok_masuk',
    keterangan: '',
    errorPesan: '',
    loading: false,

    buka(id, nama, stok, satuan) {
      this.target = { id, nama, stok: parseFloat(stok), stok_fmt: `${stok} ${satuan}`, satuan };
      this.aksi = 'tambah'; this.jumlah = ''; this.alasan = 'stok_masuk';
      this.keterangan = ''; this.errorPesan = ''; this.modal = true;
    },
    tutup() { this.modal = false; },

    preview() {
      if (!this.target || !this.jumlah) return '-';
      const delta = this.aksi === 'tambah' ? +this.jumlah : -this.jumlah;
      return parseFloat((this.target.stok + delta).toFixed(2));
    },

    async simpan() {
      this.errorPesan = '';
      if (!this.jumlah || this.jumlah <= 0) { this.errorPesan = 'Jumlah harus lebih dari 0.'; return; }
      this.loading = true;
      try {
        const r = await fetch(`/kasir/stok/${this.target.id}`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
          },
          body: JSON.stringify({ aksi: this.aksi, jumlah: this.jumlah, alasan: this.alasan, keterangan: this.keterangan }),
        });
        const json = await r.json();
        if (!r.ok) { this.errorPesan = json.message ?? 'Terjadi kesalahan.'; return; }
        window.location.reload();
      } catch { this.errorPesan = 'Gagal terhubung ke server.'; }
      finally { this.loading = false; }
    },
  };
}
</script>
@endsection

@section('bottom_nav')
  @include('layouts.bottom_nav_kasir')
@endsection
