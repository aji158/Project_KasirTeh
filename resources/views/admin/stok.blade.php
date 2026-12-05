@extends('layouts.app')
@section('judul', 'Stok · Admin · 3 Berkah Esteh')
@section('konten')
<div x-data="stokAdmin()" class="p-4 max-w-6xl mx-auto">
  <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
    <h1 class="text-xl font-bold text-gray-800">Kelola Stok</h1>
    <button @click="modalTambah=true"
      class="bg-green-600 hover:bg-green-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition">+ Tambah Bahan</button>
  </div>

  {{-- Tab --}}
  <div class="flex gap-2 mb-4">
    @foreach(['bahan_baku'=>'Bahan Baku','kemasan'=>'Kemasan','histori'=>'Histori'] as $k=>$l)
    <button @click="tab='{{ $k }}'" :class="tab==='{{ $k }}' ? 'bg-green-600 text-white' : 'bg-white text-gray-500 border border-gray-200'"
      class="px-4 py-1.5 rounded-full text-sm font-semibold transition">{{ $l }}</button>
    @endforeach
  </div>

  @php
  $renderBahan = function(string $jenis, string $kosong) use ($bahan) {
    return [$bahan[$jenis] ?? collect(), $kosong];
  };
  @endphp

  {{-- Bahan Baku --}}
  <div x-show="tab==='bahan_baku'" class="space-y-3">
    @forelse($bahan['bahan_baku'] ?? [] as $b)
    <div class="bg-white rounded-2xl shadow-sm flex items-center gap-4 px-4 py-4">
      <div class="w-12 h-12 rounded-xl bg-green-50 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6 text-green-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
      </div>
      <div class="flex-1 min-w-0">
        <p class="font-semibold text-gray-800 text-sm leading-tight">{{ $b->nama }}</p>
        <p class="text-xs text-gray-400 mt-0.5">{{ rtrim(rtrim(number_format($b->stok,2,',','.'), '0'), ',') }} {{ $b->satuan }} · Min {{ rtrim(rtrim(number_format($b->stok_minimum,2,',','.'), '0'), ',') }} {{ $b->satuan }}</p>
      </div>
      @if($b->stok <= $b->stok_minimum)
      <span class="bg-red-100 text-red-500 text-xs font-semibold px-3 py-1 rounded-full shrink-0">Menipis</span>
      @else
      <span class="bg-green-100 text-green-700 text-xs font-semibold px-3 py-1 rounded-full shrink-0">Aman</span>
      @endif
      <button @click="bukaEdit({{ $b->id }}, '{{ addslashes($b->nama) }}', '{{ $b->satuan }}', {{ $b->stok_minimum }})"
        class="shrink-0 w-8 h-8 rounded-lg border border-gray-200 flex items-center justify-center hover:bg-gray-50 transition">
        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
      </button>
    </div>
    @empty
    <p class="text-sm text-gray-400 text-center py-16">Tidak ada bahan baku.</p>
    @endforelse
  </div>

  {{-- Kemasan --}}
  <div x-show="tab==='kemasan'" class="space-y-3">
    @forelse($bahan['kemasan'] ?? [] as $b)
    <div class="bg-white rounded-2xl shadow-sm flex items-center gap-4 px-4 py-4">
      <div class="w-12 h-12 rounded-xl bg-green-50 flex items-center justify-center shrink-0">
        <svg class="w-6 h-6 text-green-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
      </div>
      <div class="flex-1 min-w-0">
        <p class="font-semibold text-gray-800 text-sm leading-tight">{{ $b->nama }}</p>
        <p class="text-xs text-gray-400 mt-0.5">{{ rtrim(rtrim(number_format($b->stok,2,',','.'), '0'), ',') }} {{ $b->satuan }} · Min {{ rtrim(rtrim(number_format($b->stok_minimum,2,',','.'), '0'), ',') }} {{ $b->satuan }}</p>
      </div>
      @if($b->stok <= $b->stok_minimum)
      <span class="bg-red-100 text-red-500 text-xs font-semibold px-3 py-1 rounded-full shrink-0">Menipis</span>
      @else
      <span class="bg-green-100 text-green-700 text-xs font-semibold px-3 py-1 rounded-full shrink-0">Aman</span>
      @endif
      <button @click="bukaEdit({{ $b->id }}, '{{ addslashes($b->nama) }}', '{{ $b->satuan }}', {{ $b->stok_minimum }})"
        class="shrink-0 w-8 h-8 rounded-lg border border-gray-200 flex items-center justify-center hover:bg-gray-50 transition">
        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
      </button>
    </div>
    @empty
    <p class="text-sm text-gray-400 text-center py-16">Tidak ada data kemasan.</p>
    @endforelse
  </div>

  {{-- Histori --}}
  <div x-show="tab==='histori'">
    @if($riwayat->isEmpty())
      <p class="text-sm text-gray-400 text-center py-10">Belum ada riwayat.</p>
    @else
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
      <table class="w-full text-sm">
        <thead><tr class="border-b border-gray-100">
          <th class="text-left px-4 py-3 text-xs font-semibold text-gray-400 uppercase">Bahan</th>
          <th class="text-left px-3 py-3 text-xs font-semibold text-gray-400 uppercase">Jenis</th>
          <th class="text-right px-3 py-3 text-xs font-semibold text-gray-400 uppercase">Jumlah</th>
          <th class="text-left px-3 py-3 text-xs font-semibold text-gray-400 uppercase">Waktu</th>
        </tr></thead>
        <tbody>
          @foreach($riwayat as $r)
          <tr class="border-b border-gray-50 hover:bg-gray-50">
            <td class="px-4 py-3 font-medium text-gray-800">{{ $r->bahan?->nama ?? '—' }}</td>
            <td class="px-3 py-3">
              @php $w = match($r->jenis) { 'masuk'=>'text-green-600 bg-green-50', 'keluar'=>'text-red-500 bg-red-50', default=>'text-amber-600 bg-amber-50' }; @endphp
              <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full {{ $w }}">{{ ucfirst($r->jenis) }}</span>
            </td>
            <td class="px-3 py-3 text-right font-semibold {{ $r->jumlah_perubahan >= 0 ? 'text-green-600' : 'text-red-500' }}">
              {{ $r->jumlah_perubahan >= 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($r->jumlah_perubahan,2,',','.'), '0'), ',') }}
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

  {{-- Modal Edit Bahan --}}
  <div x-show="modalEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center">
    <div class="absolute inset-0 bg-black/40" @click="modalEdit=false"></div>
    <form :action="`/admin/stok/${target.id}`" method="POST" class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm mx-4 p-6">
      @csrf @method('PUT')
      <h3 class="font-bold text-xl mb-4">Edit Bahan</h3>
      <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Nama</label>
      <input type="text" name="nama" x-model="target.nama" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm mb-3 focus:outline-none focus:ring-2 focus:ring-green-400">
      <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Satuan</label>
      <input type="text" name="satuan" x-model="target.satuan" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm mb-3 focus:outline-none focus:ring-2 focus:ring-green-400">
      <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Stok Minimum</label>
      <input type="number" name="stok_minimum" x-model="target.stok_minimum" min="0" step="0.01" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm mb-5 focus:outline-none focus:ring-2 focus:ring-green-400">
      <div class="flex gap-3">
        <button type="button" @click="modalEdit=false" class="flex-1 border border-gray-200 rounded-2xl py-3 font-semibold text-gray-700 hover:bg-gray-50">Batal</button>
        <button type="submit" class="flex-1 bg-green-600 text-white rounded-2xl py-3 font-semibold hover:bg-green-700">Simpan</button>
      </div>
    </form>
  </div>

  {{-- Modal Tambah Bahan --}}
  <div x-show="modalTambah" x-cloak class="fixed inset-0 z-50 flex items-center justify-center">
    <div class="absolute inset-0 bg-black/40" @click="modalTambah=false"></div>
    <form action="{{ route('admin.stok.store') }}" method="POST" class="relative bg-white rounded-2xl shadow-xl w-full max-w-sm mx-4 p-6">
      @csrf
      <h3 class="font-bold text-xl mb-4">Tambah Bahan</h3>
      <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Nama</label>
      <input type="text" name="nama" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm mb-3 focus:outline-none focus:ring-2 focus:ring-green-400">
      <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Jenis</label>
      <select name="jenis" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm mb-3 focus:outline-none focus:ring-2 focus:ring-green-400">
        <option value="bahan_baku">Bahan Baku</option>
        <option value="kemasan">Kemasan</option>
      </select>
      <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Satuan</label>
      <input type="text" name="satuan" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm mb-3 focus:outline-none focus:ring-2 focus:ring-green-400">
      <div class="grid grid-cols-2 gap-3 mb-5">
        <div>
          <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Stok Awal</label>
          <input type="number" name="stok" value="0" min="0" step="0.01" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-400">
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Stok Minimum</label>
          <input type="number" name="stok_minimum" value="0" min="0" step="0.01" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-400">
        </div>
      </div>
      <div class="flex gap-3">
        <button type="button" @click="modalTambah=false" class="flex-1 border border-gray-200 rounded-2xl py-3 font-semibold text-gray-700 hover:bg-gray-50">Batal</button>
        <button type="submit" class="flex-1 bg-green-600 text-white rounded-2xl py-3 font-semibold hover:bg-green-700">Tambah</button>
      </div>
    </form>
  </div>
</div>
<script>
function stokAdmin() {
  return {
    tab: 'bahan_baku',
    modalEdit: false,
    modalTambah: false,
    target: { id: null, nama: '', satuan: '', stok_minimum: 0 },
    bukaEdit(id, nama, satuan, min) {
      this.target = { id, nama, satuan, stok_minimum: min };
      this.modalEdit = true;
    },
  };
}
</script>
@endsection
@section('bottom_nav')
  @include('layouts.bottom_nav_admin')
@endsection
