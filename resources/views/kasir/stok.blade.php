@extends('layouts.app')
@section('judul', 'Stok · 3 Berkah Esteh')

@section('tombol_kembali')
<a href="{{ route('kasir.pos') }}" class="w-8 h-8 flex items-center justify-center rounded-full bg-white/20 hover:bg-white/30 transition">
  <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
  </svg>
</a>
@endsection

@section('konten')
<div x-data="ubahStok()" class="p-4 max-w-2xl mx-auto">
  <h1 class="text-xl font-bold text-gray-800 mb-4">Stok</h1>

  {{-- Tab --}}
  <div class="flex gap-2 mb-4">
    @foreach(['bahan_baku' => 'Bahan Baku', 'kemasan' => 'Kemasan', 'histori' => 'Histori'] as $key => $label)
    <button @click="tab='{{ $key }}'"
      :class="tab==='{{ $key }}' ? 'bg-green-600 text-white shadow-sm' : 'bg-white text-gray-500 border border-gray-200'"
      class="px-4 py-1.5 rounded-full text-sm font-semibold transition">{{ $label }}</button>
    @endforeach
  </div>

  {{-- Bahan Baku --}}
  <div x-show="tab==='bahan_baku'" class="flex flex-col gap-3">
    @forelse($bahan['bahan_baku'] ?? [] as $b)
    @include('kasir._stok_item', ['b' => $b])
    @empty
    <p class="text-sm text-gray-400 text-center py-10">Tidak ada data bahan baku.</p>
    @endforelse
  </div>

  {{-- Kemasan --}}
  <div x-show="tab==='kemasan'" class="flex flex-col gap-3">
    @forelse($bahan['kemasan'] ?? [] as $b)
    @include('kasir._stok_item', ['b' => $b])
    @empty
    <p class="text-sm text-gray-400 text-center py-10">Tidak ada data kemasan.</p>
    @endforelse
  </div>

  {{-- Histori --}}
  <div x-show="tab==='histori'">
    @if($riwayat->isEmpty())
      <p class="text-sm text-gray-400 text-center py-10">Belum ada riwayat perubahan stok.</p>
    @else
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
      <table class="w-full text-sm">
        <thead>
          <tr class="border-b border-gray-100">
            <th class="text-left px-4 py-3 text-xs font-semibold text-gray-400 uppercase">Bahan</th>
            <th class="text-left px-3 py-3 text-xs font-semibold text-gray-400 uppercase">Jenis</th>
            <th class="text-right px-3 py-3 text-xs font-semibold text-gray-400 uppercase">Jumlah</th>
            <th class="text-left px-3 py-3 text-xs font-semibold text-gray-400 uppercase">Waktu</th>
          </tr>
        </thead>
        <tbody>
          @foreach($riwayat as $r)
          <tr class="border-b border-gray-50 hover:bg-gray-50 transition">
            <td class="px-4 py-3 font-medium text-gray-800">{{ $r->bahan?->nama ?? '—' }}</td>
            <td class="px-3 py-3">
              @php $warna = match($r->jenis) { 'masuk'=>'text-green-600 bg-green-50', 'keluar'=>'text-red-500 bg-red-50', default=>'text-amber-600 bg-amber-50' }; @endphp
              <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full {{ $warna }}">{{ ucfirst($r->jenis) }}</span>
            </td>
            <td class="px-3 py-3 text-right font-semibold {{ $r->jumlah_perubahan >= 0 ? 'text-green-600' : 'text-red-500' }}">
              {{ $r->jumlah_perubahan >= 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($r->jumlah_perubahan, 2, ',', '.'), '0'), ',') }}
              <span class="text-xs text-gray-400 font-normal">{{ $r->bahan?->satuan }}</span>
            </td>
            <td class="px-3 py-3 text-gray-400 text-xs">{{ \Carbon\Carbon::parse($r->dibuat_pada)->format('d/m H:i') }}</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </div>

  {{-- ===== MODAL UBAH STOK ===== --}}
  <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center">
    <div class="absolute inset-0 bg-black/40" @click="tutup()"></div>
    <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm mx-4 p-6">
      <h3 class="font-bold text-xl mb-1">Ubah Stok</h3>
      <p class="text-sm text-gray-400 mb-5" x-text="target ? `${target.nama} · stok sekarang ${target.stok_fmt}` : ''"></p>

      {{-- Toggle Tambah/Kurangi --}}
      <div class="flex gap-2 mb-5">
        <button @click="aksi='tambah'" :class="aksi==='tambah' ? 'bg-green-600 text-white shadow-sm' : 'bg-white text-gray-500 border border-gray-200'"
          class="flex-1 py-2.5 rounded-xl font-semibold text-sm transition">Tambah</button>
        <button @click="aksi='kurangi'" :class="aksi==='kurangi' ? 'bg-green-600 text-white shadow-sm' : 'bg-white text-gray-500 border border-gray-200'"
          class="flex-1 py-2.5 rounded-xl font-semibold text-sm transition">Kurangi</button>
      </div>

      {{-- Jumlah --}}
      <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Jumlah</label>
      <div class="flex items-center border border-gray-300 rounded-xl px-3 py-2.5 mb-4 focus-within:ring-2 focus-within:ring-green-400 focus-within:border-transparent">
        <input type="number" x-model.number="jumlah" min="0.01" step="0.01"
          class="flex-1 outline-none text-lg font-bold text-gray-800" placeholder="0">
        <span class="text-sm text-gray-400 ml-2" x-text="target ? target.satuan : ''"></span>
      </div>

      {{-- Alasan --}}
      <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Alasan (Wajib)</label>
      <div class="flex gap-2 mb-4">
        <button @click="alasan='stok_masuk'" :class="alasan==='stok_masuk' ? 'bg-green-50 border-green-500 text-green-700' : 'border-gray-200 text-gray-500'"
          class="flex-1 border rounded-xl py-2 text-sm font-semibold transition">Stok Masuk</button>
        <button @click="alasan='koreksi'" :class="alasan==='koreksi' ? 'bg-green-50 border-green-500 text-green-700' : 'border-gray-200 text-gray-500'"
          class="flex-1 border rounded-xl py-2 text-sm font-semibold transition">Koreksi</button>
      </div>

      {{-- Catatan --}}
      <input type="text" x-model="keterangan" placeholder="Catatan (opsional)"
        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-400 mb-4">

      {{-- Preview stok sesudah --}}
      <div x-show="jumlah > 0" class="bg-green-50 rounded-xl px-4 py-2.5 mb-5 text-center">
        <span class="text-sm font-semibold text-green-700"
          x-text="target ? `Stok setelah diubah: ${preview()} ${target.satuan}` : ''"></span>
      </div>

      <p x-show="errorPesan" x-text="errorPesan" class="text-red-500 text-xs mb-3"></p>

      <div class="flex gap-3">
        <button @click="tutup()" class="flex-1 border border-gray-200 rounded-2xl py-3 font-semibold text-gray-700 hover:bg-gray-50 transition">Batal</button>
        <button @click="simpan()" :disabled="loading"
          class="flex-1 bg-green-600 hover:bg-green-700 disabled:bg-gray-300 text-white rounded-2xl py-3 font-semibold transition">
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
      if (!this.target || !this.jumlah) return '—';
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
