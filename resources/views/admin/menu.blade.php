@extends('layouts.admin')
@section('judul', 'Kelola Menu | 3 Berkah Esteh')
@section('judul_topbar', 'Katalog · Menu & Resep')
@section('konten')
@php
  $jumlahTersedia = $menu->where('tersedia', true)->count();
  $jumlahHabis = $menu->where('tersedia', false)->count();
  $jumlahPerKategori = $menu->groupBy('kategori')->map->count();
  $daftarMenuJs = $menu->map(fn ($m) => [
    'id' => $m->id,
    'nama' => $m->nama,
    'kategori' => $m->kategori,
    'tersedia' => (bool) $m->tersedia,
  ])->values();
@endphp
<div x-data="menuAdmin(@js($daftarMenuJs))" @keydown.escape.window="if (modal) modal = false" class="max-w-7xl mx-auto px-4 lg:px-6 py-5 sm:py-6 space-y-4">
  {{-- Sub-tab Katalog (mobile saja; desktop sudah di sidebar) --}}
  <nav aria-label="Sub-menu Katalog" class="flex gap-2 lg:hidden">
    <a href="{{ route('admin.menu') }}" aria-current="page"
      class="min-h-11 px-4 inline-flex items-center rounded-xl bg-primary text-white text-sm font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Menu</a>
    <a href="{{ route('admin.promo') }}"
      class="min-h-11 px-4 inline-flex items-center rounded-xl bg-white border border-gray-200 text-ink text-sm font-semibold hover:bg-gray-50 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Promo</a>
  </nav>

  @if($errors->any())
  <div role="alert" class="px-4 py-3 bg-red-50 border border-red-200 text-bahaya rounded-xl text-sm">
    <p class="font-semibold mb-1">Gagal menyimpan menu:</p>
    <ul class="list-disc list-inside space-y-0.5">
      @foreach($errors->all() as $pesan)
      <li>{{ $pesan }}</li>
      @endforeach
    </ul>
  </div>
  @endif

  {{-- Header & Ringkasan --}}
  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
    <div>
      <h1 class="text-xl sm:text-2xl font-bold text-ink">Kelola Menu &amp; Resep</h1>
      <p class="text-sm text-gray-600 mt-0.5 tabular-nums">
        {{ $menu->count() }} menu terdaftar · {{ $jumlahTersedia }} tersedia{{ $jumlahHabis > 0 ? ' · '.$jumlahHabis.' habis' : '' }}
      </p>
    </div>

    <button type="button" @click="bukaForm(null)"
      class="h-11 px-4 rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold inline-flex items-center justify-center gap-1.5 motion-safe:active:scale-[0.98] transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
      <span>+ Tambah Menu</span>
    </button>
  </div>

  {{-- Toolbar Pencarian & Filter Kategori --}}
  <section aria-label="Pencarian dan filter menu" class="bg-white border border-gray-200 rounded-2xl shadow-xs p-4 space-y-3">
    <div class="flex flex-col sm:flex-row gap-2.5 sm:items-center">
      <div class="relative flex-1 min-w-0">
        <label for="cari-menu-admin" class="sr-only">Cari nama menu</label>
        <svg class="w-4 h-4 text-gray-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
        </svg>
        <input
          id="cari-menu-admin"
          type="search"
          x-model="cari"
          placeholder="Cari nama menu..."
          class="w-full min-h-11 pl-10 pr-4 rounded-xl border border-gray-300 bg-white text-sm text-ink placeholder:text-gray-500 focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary"
        >
      </div>
      <div class="flex items-center gap-1.5 shrink-0" role="group" aria-label="Filter ketersediaan">
        @foreach(['semua' => 'Semua', 'tersedia' => 'Tersedia', 'habis' => 'Habis'] as $kode => $label)
          <button
            type="button"
            @click="filterStatus = '{{ $kode }}'"
            :aria-pressed="(filterStatus === '{{ $kode }}').toString()"
            :class="filterStatus === '{{ $kode }}' ? 'bg-primary text-white border-primary' : 'bg-gray-50 text-ink border-gray-200 hover:bg-primary-soft'"
            class="min-h-11 px-3.5 rounded-xl border text-xs font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
          >
            {{ $label }}
          </button>
        @endforeach
      </div>
    </div>

    <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pt-1" role="group" aria-label="Filter kategori menu">
      <button
        type="button"
        @click="filterKategori = 'semua'"
        :aria-pressed="(filterKategori === 'semua').toString()"
        :class="filterKategori === 'semua' ? 'bg-primary text-white border-primary' : 'bg-white text-ink border-gray-200 hover:bg-primary-soft'"
        class="min-h-11 px-3.5 rounded-xl border text-xs font-semibold whitespace-nowrap motion-safe:active:scale-[0.98] transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary tabular-nums"
      >
        Semua ({{ $menu->count() }})
      </button>
      @foreach(\App\Models\Menu::KATEGORI as $kode => $label)
        @php $jmlKat = (int) ($jumlahPerKategori[$kode] ?? 0); @endphp
        <button
          type="button"
          @click="filterKategori = '{{ $kode }}'"
          :aria-pressed="(filterKategori === '{{ $kode }}').toString()"
          :class="filterKategori === '{{ $kode }}' ? 'bg-primary text-white border-primary' : 'bg-white text-ink border-gray-200 hover:bg-primary-soft'"
          class="min-h-11 px-3.5 rounded-xl border text-xs font-semibold whitespace-nowrap motion-safe:active:scale-[0.98] transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary tabular-nums"
        >
          {{ $label }} ({{ $jmlKat }})
        </button>
      @endforeach
    </div>
  </section>

  {{-- Daftar Menu --}}
  <div class="bg-white border border-gray-200 rounded-2xl shadow-xs overflow-hidden">
    @if($menu->isEmpty())
      <div class="text-center py-16 px-4">
        <p class="text-sm font-semibold text-ink">Belum ada menu.</p>
        <p class="text-xs text-gray-600 mt-1">Tambahkan menu pertama untuk mulai berjualan.</p>
      </div>
    @else
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="hidden sm:table-header-group">
          <tr class="border-b border-gray-100 bg-gray-50/70">
            <th class="text-left px-4 py-3 text-xs font-semibold text-gray-600 uppercase">Menu</th>
            <th class="text-left px-3 py-3 text-xs font-semibold text-gray-600 uppercase">Kategori</th>
            <th class="text-left px-3 py-3 text-xs font-semibold text-gray-600 uppercase hidden md:table-cell">Resep</th>
            <th class="text-right px-3 py-3 text-xs font-semibold text-gray-600 uppercase">Harga</th>
            <th class="text-center px-3 py-3 text-xs font-semibold text-gray-600 uppercase">Status</th>
            <th class="text-center px-4 py-3 text-xs font-semibold text-gray-600 uppercase">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          @foreach($menu as $m)
          @php
            $labelKategori = \App\Models\Menu::KATEGORI[$m->kategori] ?? $m->kategori;
            $jumlahBahan = $m->bahan->count();
            $bahanJson = $m->bahan->map(fn($b)=>['id'=>$b->id,'nama'=>$b->nama,'jumlah'=>$b->pivot->jumlah])->toJson();
          @endphp
          <tr
            x-show="cocokMenu({{ $m->id }})"
            class="hover:bg-primary-soft/40 transition"
          >
            <td class="px-4 py-3">
              <div class="flex items-center gap-3.5">
                @if($m->gambar)
                  <img
                    src="{{ asset('storage/'.$m->gambar) }}"
                    alt="{{ $m->nama }}"
                    width="56"
                    height="56"
                    loading="lazy"
                    class="w-14 h-14 rounded-xl object-cover bg-primary-soft border border-gray-200 shrink-0"
                  >
                @else
                  <div class="w-14 h-14 rounded-xl bg-primary-soft border border-green-200 flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-6 h-6 text-primary/60" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                  </div>
                @endif
                <div class="min-w-0 flex-1">
                  <div class="flex items-center gap-1.5 flex-wrap">
                    <p class="font-bold text-ink truncate">{{ $m->nama }}</p>
                    @if($m->terlaris)
                      <span class="bg-amber-400/25 border border-amber-400/60 text-ink text-[11px] font-bold px-2 py-0.5 rounded-md">Terlaris</span>
                    @endif
                  </div>
                  <div class="flex items-center gap-2 mt-1 sm:hidden text-xs">
                    <span class="text-gray-600">{{ $labelKategori }}</span>
                    <span class="text-gray-300" aria-hidden="true">&middot;</span>
                    @if($m->tersedia)
                      <span class="text-primary font-semibold">Tersedia</span>
                    @else
                      <span class="text-bahaya font-semibold">Habis</span>
                    @endif
                  </div>
                </div>
              </div>
              {{-- Baris harga & aksi khusus mobile agar tidak tersembunyi di luar layar --}}
              <div class="sm:hidden flex items-center justify-between gap-3 mt-2.5 pt-2.5 border-t border-gray-100">
                <p class="font-bold text-ink tabular-nums">Rp{{ number_format($m->harga, 0, ',', '.') }}</p>
                <div class="flex items-center gap-2">
                  <button
                    type="button"
                    @click="bukaForm({{ $m->toJson() }}, {{ $bahanJson }})"
                    aria-label="Edit menu {{ $m->nama }}"
                    class="w-11 h-11 rounded-xl border border-gray-200 bg-white flex items-center justify-center text-ink hover:bg-primary-soft hover:border-green-300 motion-safe:active:scale-95 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                  >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                  </button>
                  <form method="POST" action="{{ route('admin.menu.destroy', $m) }}" onsubmit="return confirm('Hapus menu {{ addslashes($m->nama) }}?')">
                    @csrf @method('DELETE')
                    <button
                      type="submit"
                      aria-label="Hapus menu {{ $m->nama }}"
                      class="w-11 h-11 rounded-xl border border-red-200 bg-white flex items-center justify-center text-bahaya hover:bg-red-50 motion-safe:active:scale-95 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    >
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                      </svg>
                    </button>
                  </form>
                </div>
              </div>
            </td>
            <td class="px-3 py-3 hidden sm:table-cell">
              <span class="inline-flex items-center bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-1 rounded-lg whitespace-nowrap">
                {{ $labelKategori }}
              </span>
            </td>
            <td class="px-3 py-3 hidden md:table-cell">
              @if($jumlahBahan > 0)
                <span class="text-xs font-medium text-ink tabular-nums">{{ $jumlahBahan }} bahan</span>
              @else
                <span class="text-xs text-gray-500">Tanpa resep</span>
              @endif
            </td>
            <td class="px-3 py-3 text-right font-bold text-ink tabular-nums whitespace-nowrap hidden sm:table-cell">
              Rp{{ number_format($m->harga, 0, ',', '.') }}
            </td>
            <td class="px-3 py-3 text-center hidden sm:table-cell whitespace-nowrap">
              @if($m->tersedia)
                <span class="inline-flex items-center bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-1 rounded-lg">Tersedia</span>
              @else
                <span class="inline-flex items-center bg-red-50 text-bahaya border border-red-200 text-xs font-semibold px-2.5 py-1 rounded-lg">Habis</span>
              @endif
            </td>
            <td class="px-4 py-3 text-center hidden sm:table-cell">
              <div class="flex items-center justify-center gap-2">
                <button
                  type="button"
                  @click="bukaForm({{ $m->toJson() }}, {{ $bahanJson }})"
                  aria-label="Edit menu {{ $m->nama }}"
                  class="w-11 h-11 rounded-xl border border-gray-200 bg-white flex items-center justify-center text-ink hover:bg-primary-soft hover:border-green-300 motion-safe:active:scale-95 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                >
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                  </svg>
                </button>
                <form method="POST" action="{{ route('admin.menu.destroy', $m) }}" onsubmit="return confirm('Hapus menu {{ addslashes($m->nama) }}?')">
                  @csrf @method('DELETE')
                  <button
                    type="submit"
                    aria-label="Hapus menu {{ $m->nama }}"
                    class="w-11 h-11 rounded-xl border border-red-200 bg-white flex items-center justify-center text-bahaya hover:bg-red-50 motion-safe:active:scale-95 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                  >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                  </button>
                </form>
              </div>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div x-show="jumlahTampil() === 0" x-cloak class="text-center py-12 px-4 border-t border-gray-100">
      <p class="text-sm font-semibold text-ink">Tidak ada menu yang cocok dengan filter.</p>
      <button type="button" @click="cari = ''; filterKategori = 'semua'; filterStatus = 'semua'"
        class="mt-3 min-h-11 px-4 rounded-xl border border-gray-300 text-xs font-semibold text-ink hover:bg-gray-50 transition">
        Reset Filter
      </button>
    </div>
    @endif
  </div>

  {{-- Modal Form Tambah/Edit --}}
  <div x-show="modal" x-cloak role="dialog" aria-modal="true" aria-labelledby="judul-modal-menu" class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div x-show="modal"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-120"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="absolute inset-0 bg-green-900/60" @click="modal=false" aria-hidden="true"></div>
    <div x-show="modal"
         x-transition:enter="transition ease-out duration-180"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-120"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-2"
         class="relative bg-white border border-gray-200 rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
      <form :action="form.id ? `/admin/menu/${form.id}` : '{{ route('admin.menu.store') }}'"
            method="POST" enctype="multipart/form-data" class="max-h-[90dvh] overflow-y-auto p-6">
        @csrf
        <template x-if="form.id">
          <input type="hidden" name="_method" value="PUT">
        </template>

        <div class="flex items-center justify-between gap-3 mb-5">
          <h2 id="judul-modal-menu" class="font-bold text-xl text-ink" x-text="form.id ? 'Edit Menu' : 'Tambah Menu'"></h2>
          <button type="button" @click="modal=false" aria-label="Tutup modal menu"
            class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
          <div class="sm:col-span-2">
            <label for="input-nama-menu" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Nama Menu</label>
            <input id="input-nama-menu" type="text" name="nama" x-model="form.nama" required
              class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          </div>
          <div>
            <label for="input-kategori-menu" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Kategori</label>
            <select id="input-kategori-menu" name="kategori" x-model="form.kategori" required
              class="w-full h-11 border border-gray-300 rounded-xl px-3.5 text-sm text-ink bg-white focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
              @foreach(\App\Models\Menu::KATEGORI as $kode => $label)
                <option value="{{ $kode }}">{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label for="input-harga-menu" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Harga (Rp)</label>
            <input id="input-harga-menu" type="number" name="harga" x-model="form.harga" min="0" required
              class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink tabular-nums focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          </div>
        </div>

        <div class="flex gap-5 mb-4 px-3.5 py-2.5 rounded-xl bg-gray-50 border border-gray-200">
          <label class="min-h-11 flex items-center gap-2.5 cursor-pointer">
            <input type="hidden" name="tersedia" value="0">
            <input type="checkbox" name="tersedia" value="1" :checked="form.tersedia" @change="form.tersedia=!form.tersedia" class="w-4 h-4 accent-primary">
            <span class="text-sm font-medium text-ink">Tersedia</span>
          </label>
          <label class="min-h-11 flex items-center gap-2.5 cursor-pointer">
            <input type="hidden" name="terlaris" value="0">
            <input type="checkbox" name="terlaris" value="1" :checked="form.terlaris" @change="form.terlaris=!form.terlaris" class="w-4 h-4 accent-primary">
            <span class="text-sm font-medium text-ink">Tandai Terlaris</span>
          </label>
        </div>

        <div class="mb-4">
          <label for="input-gambar-menu" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Gambar Menu</label>
          <input id="input-gambar-menu" x-ref="inputGambar" type="file" name="gambar" accept="image/jpeg,image/png,image/webp,image/gif" @change="cekGambar($event)"
            class="w-full text-sm text-gray-700 file:mr-3 file:min-h-11 file:px-4 file:rounded-xl file:border-0 file:bg-primary-soft file:text-primary file:font-semibold hover:file:bg-green-100">
          <p class="mt-1 text-xs text-gray-600">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
          <p x-show="form.gambar_error" x-text="form.gambar_error" role="alert" class="mt-1 text-xs font-medium text-bahaya"></p>
          <template x-if="form.gambar_url">
            <img :src="form.gambar_url" alt="Pratinjau gambar menu" width="80" height="80" class="mt-2.5 h-20 w-20 rounded-xl object-cover border border-gray-200">
          </template>
        </div>

        {{-- Resep --}}
        <div class="mb-5 pt-4 border-t border-gray-100">
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-semibold text-gray-600 uppercase">Resep / Komposisi</span>
            <button type="button" @click="tambahBaris()"
              class="min-h-11 px-3 rounded-xl text-xs text-primary font-semibold hover:bg-primary-soft transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
              + Tambah Bahan
            </button>
          </div>
          <div class="space-y-2">
            <template x-for="(b, i) in form.bahan" :key="i">
              <div class="flex gap-2 items-center">
                <select :name="`bahan[${i}][id]`" x-model="b.id" required aria-label="Pilih bahan"
                  class="flex-1 h-11 border border-gray-300 rounded-xl px-3 text-sm text-ink bg-white focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                  <option value="">Pilih bahan</option>
                  @foreach($bahan as $bhn)
                  <option value="{{ $bhn->id }}">{{ $bhn->nama }} ({{ $bhn->satuan }})</option>
                  @endforeach
                </select>
                <input type="number" :name="`bahan[${i}][jumlah]`" x-model="b.jumlah" min="0.01" step="0.01" placeholder="Jml" required aria-label="Jumlah bahan"
                  class="w-24 h-11 border border-gray-300 rounded-xl px-3 text-sm text-ink tabular-nums focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                <button type="button" @click="form.bahan.splice(i,1)" aria-label="Hapus baris bahan"
                  class="w-11 h-11 rounded-xl border border-red-200 flex items-center justify-center hover:bg-red-50 text-bahaya shrink-0 motion-safe:active:scale-95 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
              </div>
            </template>
            <template x-if="form.bahan.length===0">
              <p class="text-xs text-gray-600 text-center py-3 bg-gray-50 rounded-xl border border-gray-100">
                Belum ada resep. Kosong berarti stok bahan tidak dikurangi saat transaksi.
              </p>
            </template>
          </div>
        </div>

        <div class="flex gap-3">
          <button type="button" @click="modal=false"
            class="flex-1 min-h-12 border border-gray-300 rounded-xl font-semibold text-ink hover:bg-gray-50 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Batal</button>
          <button type="submit"
            class="flex-1 min-h-12 bg-primary hover:bg-primary-hover text-white rounded-xl font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            x-text="form.id ? 'Simpan Perubahan' : 'Tambah Menu'"></button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
function menuAdmin(daftarMenu) {
  return {
    daftarMenu,
    cari: '',
    filterKategori: 'semua',
    filterStatus: 'semua',
    modal: false,
    form: { id: null, nama: '', kategori: 'TEA SERIES', harga: '', tersedia: true, terlaris: false, gambar_url: '', gambar_error: '', bahan: [] },
    cocokMenu(id) {
      const m = this.daftarMenu.find((item) => item.id === id);
      if (!m) return false;
      if (this.filterKategori !== 'semua' && m.kategori !== this.filterKategori) return false;
      if (this.filterStatus === 'tersedia' && !m.tersedia) return false;
      if (this.filterStatus === 'habis' && m.tersedia) return false;
      const q = (this.cari || '').trim().toLowerCase();
      return q === '' || m.nama.toLowerCase().includes(q);
    },
    jumlahTampil() {
      return this.daftarMenu.filter((m) => this.cocokMenu(m.id)).length;
    },
    bukaForm(menu, bahan) {
      if (this.$refs.inputGambar) this.$refs.inputGambar.value = '';
      if (menu) {
        this.form = {
          id: menu.id, nama: menu.nama, kategori: menu.kategori,
          harga: menu.harga, tersedia: !!menu.tersedia, terlaris: !!menu.terlaris,
          gambar_url: menu.gambar ? `/storage/${menu.gambar}` : '',
          gambar_error: '',
          bahan: bahan ? bahan.map(b => ({ id: String(b.id), jumlah: b.jumlah })) : [],
        };
      } else {
        this.form = { id: null, nama: '', kategori: 'TEA SERIES', harga: '', tersedia: true, terlaris: false, gambar_url: '', gambar_error: '', bahan: [] };
      }
      this.modal = true;
    },
    cekGambar(e) {
      this.form.gambar_error = '';
      const file = e.target.files?.[0];
      if (!file) return;
      const tipeValid = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
      if (!tipeValid.includes(file.type)) {
        this.form.gambar_error = 'Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.';
        e.target.value = '';
        return;
      }
      const maksByte = 2 * 1024 * 1024;
      if (file.size > maksByte) {
        const ukuranMb = (file.size / (1024 * 1024)).toFixed(2);
        this.form.gambar_error = `Ukuran gambar ${ukuranMb} MB melebihi batas maksimal 2 MB.`;
        e.target.value = '';
        return;
      }
      this.form.gambar_url = URL.createObjectURL(file);
    },
    tambahBaris() { this.form.bahan.push({ id: '', jumlah: '' }); },
  };
}
</script>
@endsection
