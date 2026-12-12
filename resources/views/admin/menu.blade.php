@extends('layouts.app')
@section('judul', 'Kelola Menu · 3 Berkah Esteh')
@section('konten')
<div x-data="menuAdmin()" class="p-4 max-w-6xl mx-auto">
  <div class="flex gap-2 mb-4">
    <a href="{{ route('admin.menu') }}"
      class="h-11 px-4 flex items-center rounded-xl bg-primary text-white text-sm font-semibold">Menu</a>
    <a href="{{ route('admin.promo') }}"
      class="h-11 px-4 flex items-center rounded-xl bg-white border border-gray-200 text-gray-600 text-sm font-semibold hover:bg-gray-50 transition">Promo</a>
  </div>

  <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
    <h1 class="text-xl font-bold text-gray-800">Kelola Menu</h1>
    <button @click="bukaForm(null)"
      class="bg-green-600 hover:bg-green-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition">+ Tambah Menu</button>
  </div>

  <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
    @if($menu->isEmpty())
      <p class="text-sm text-gray-400 text-center py-16">Belum ada menu.</p>
    @else
    <table class="w-full text-sm">
      <thead><tr class="border-b border-gray-100">
        <th class="text-left px-4 py-3 text-xs font-semibold text-gray-400 uppercase">Menu</th>
        <th class="text-left px-3 py-3 text-xs font-semibold text-gray-400 uppercase hidden sm:table-cell">Kategori</th>
        <th class="text-right px-3 py-3 text-xs font-semibold text-gray-400 uppercase">Harga</th>
        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-400 uppercase hidden md:table-cell">Status</th>
        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-400 uppercase">Aksi</th>
      </tr></thead>
      <tbody>
        @foreach($menu as $m)
        <tr class="border-b border-gray-50 hover:bg-gray-50 transition">
          <td class="px-4 py-3">
            <div class="flex items-center gap-3">
              @if($m->gambar)
              <img src="{{ asset('storage/'.$m->gambar) }}" class="w-10 h-10 rounded-lg object-cover bg-green-50">
              @else
              <div class="w-10 h-10 rounded-lg bg-green-50 flex items-center justify-center">
                <svg class="w-5 h-5 text-green-400" fill="currentColor" viewBox="0 0 24 24"><path d="M18.5 3H6C4.9 3 4 3.9 4 5v2c0 1.1.9 2 2 2h12.5c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 10H6c-1.1 0-2 .9-2 2v2c0 1.1.9 2 2 2h12.5c1.1 0 2-.9 2-2v-2c0-1.1-.9-2-2-2z"/></svg>
              </div>
              @endif
              <div>
                <p class="font-semibold text-gray-800">{{ $m->nama }}</p>
                @if($m->terlaris)<span class="text-xs text-amber-600 font-medium">★ Terlaris</span>@endif
              </div>
            </div>
          </td>
          <td class="px-3 py-3 text-gray-500 hidden sm:table-cell">{{ $m->kategori }}</td>
          <td class="px-3 py-3 text-right font-semibold text-gray-800">Rp{{ number_format($m->harga,0,',','.') }}</td>
          <td class="px-3 py-3 text-center hidden md:table-cell">
            @if($m->tersedia)
            <span class="bg-green-100 text-green-700 text-xs font-semibold px-2.5 py-0.5 rounded-full">Tersedia</span>
            @else
            <span class="bg-red-100 text-red-500 text-xs font-semibold px-2.5 py-0.5 rounded-full">Habis</span>
            @endif
          </td>
          <td class="px-3 py-3 text-center">
            <div class="flex items-center justify-center gap-2">
              <button @click="bukaForm({{ $m->toJson() }}, {{ $m->bahan->map(fn($b)=>['id'=>$b->id,'nama'=>$b->nama,'jumlah'=>$b->pivot->jumlah])->toJson() }})"
                class="w-8 h-8 rounded-lg border border-gray-200 flex items-center justify-center hover:bg-gray-50 transition">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
              </button>
              <form method="POST" action="{{ route('admin.menu.destroy', $m) }}" onsubmit="return confirm('Hapus menu ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="w-8 h-8 rounded-lg border border-red-200 flex items-center justify-center hover:bg-red-50 transition">
                  <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
              </form>
            </div>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
    @endif
  </div>

  {{-- Modal Form Tambah/Edit --}}
  <div x-show="modal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center">
    <div class="absolute inset-0 bg-black/40" @click="modal=false"></div>
    <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-lg mx-4 max-h-screen overflow-y-auto">
      <form :action="form.id ? `/admin/menu/${form.id}` : '{{ route('admin.menu.store') }}'"
            method="POST" enctype="multipart/form-data" class="p-6">
        @csrf
        <template x-if="form.id">
          <input type="hidden" name="_method" value="PUT">
        </template>
        <h3 class="font-bold text-xl mb-5" x-text="form.id ? 'Edit Menu' : 'Tambah Menu'"></h3>

        <div class="grid grid-cols-2 gap-3 mb-3">
          <div class="col-span-2">
            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Nama Menu</label>
            <input type="text" name="nama" x-model="form.nama" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-400">
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Kategori</label>
            <select name="kategori" x-model="form.kategori" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-400">
              <option value="ES TEH">ES TEH</option>
              <option value="KLETIKAN">KLETIKAN</option>
              <option value="SUSU">SUSU</option>
              <option value="SNACK">SNACK</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Harga (Rp)</label>
            <input type="number" name="harga" x-model="form.harga" min="0" required class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-400">
          </div>
        </div>

        <div class="flex gap-4 mb-3">
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="hidden" name="tersedia" value="0">
            <input type="checkbox" name="tersedia" value="1" :checked="form.tersedia" @change="form.tersedia=!form.tersedia" class="w-4 h-4 accent-green-600">
            <span class="text-sm text-gray-700">Tersedia</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="hidden" name="terlaris" value="0">
            <input type="checkbox" name="terlaris" value="1" :checked="form.terlaris" @change="form.terlaris=!form.terlaris" class="w-4 h-4 accent-green-600">
            <span class="text-sm text-gray-700">Terlaris</span>
          </label>
        </div>

        <div class="mb-4">
          <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Gambar Menu</label>
          <input type="file" name="gambar" accept="image/*" class="w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-green-50 file:text-green-700 file:font-semibold hover:file:bg-green-100">
          <template x-if="form.gambar_url">
            <img :src="form.gambar_url" class="mt-2 h-16 rounded-lg object-cover">
          </template>
        </div>

        {{-- Resep --}}
        <div class="mb-5">
          <div class="flex items-center justify-between mb-2">
            <label class="text-xs font-semibold text-gray-500 uppercase">Resep / Komposisi</label>
            <button type="button" @click="tambahBaris()" class="text-xs text-green-600 font-semibold hover:underline">+ Tambah Bahan</button>
          </div>
          <div class="space-y-2">
            <template x-for="(b, i) in form.bahan" :key="i">
              <div class="flex gap-2 items-center">
                <select :name="`bahan[${i}][id]`" x-model="b.id" required class="flex-1 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-400">
                  <option value="">— Pilih bahan —</option>
                  @foreach($bahan as $bhn)
                  <option value="{{ $bhn->id }}">{{ $bhn->nama }} ({{ $bhn->satuan }})</option>
                  @endforeach
                </select>
                <input type="number" :name="`bahan[${i}][jumlah]`" x-model="b.jumlah" min="0.01" step="0.01" placeholder="Jml" required
                  class="w-20 border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-400">
                <button type="button" @click="form.bahan.splice(i,1)"
                  class="w-8 h-8 rounded-lg border border-red-200 flex items-center justify-center hover:bg-red-50 text-red-400 shrink-0">×</button>
              </div>
            </template>
            <template x-if="form.bahan.length===0">
              <p class="text-xs text-gray-400 text-center py-2">Belum ada resep — kosong berarti tidak ada bahan dikurangi saat transaksi.</p>
            </template>
          </div>
        </div>

        <div class="flex gap-3">
          <button type="button" @click="modal=false" class="flex-1 border border-gray-200 rounded-2xl py-3 font-semibold text-gray-700 hover:bg-gray-50">Batal</button>
          <button type="submit" class="flex-1 bg-green-600 text-white rounded-2xl py-3 font-semibold hover:bg-green-700" x-text="form.id ? 'Simpan' : 'Tambah'"></button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
function menuAdmin() {
  return {
    modal: false,
    form: { id: null, nama: '', kategori: 'ES TEH', harga: '', tersedia: true, terlaris: false, gambar_url: '', bahan: [] },
    bukaForm(menu, bahan) {
      if (menu) {
        this.form = {
          id: menu.id, nama: menu.nama, kategori: menu.kategori,
          harga: menu.harga, tersedia: !!menu.tersedia, terlaris: !!menu.terlaris,
          gambar_url: menu.gambar ? `/storage/${menu.gambar}` : '',
          bahan: bahan ? bahan.map(b => ({ id: String(b.id), jumlah: b.jumlah })) : [],
        };
      } else {
        this.form = { id: null, nama: '', kategori: 'ES TEH', harga: '', tersedia: true, terlaris: false, gambar_url: '', bahan: [] };
      }
      this.modal = true;
    },
    tambahBaris() { this.form.bahan.push({ id: '', jumlah: '' }); },
  };
}
</script>
@endsection
@section('bottom_nav')
  @include('layouts.bottom_nav_admin')
@endsection
