@extends('layouts.admin')
@section('judul', 'Kelola Stok | 3 Berkah Esteh')
@section('judul_topbar', 'Operasional · Stok')
@section('konten')
@php
  $daftarBahanBaku = $bahan['bahan_baku'] ?? collect();
  $daftarKemasan = $bahan['kemasan'] ?? collect();
  $semuaBahan = $daftarBahanBaku->concat($daftarKemasan);
  $jumlahMenipis = $semuaBahan->filter(fn ($b) => $b->stok <= $b->stok_minimum)->count();
@endphp
<div x-data="stokAdmin()" @keydown.escape.window="modalEdit = false; modalTambah = false" class="max-w-7xl mx-auto px-4 lg:px-6 py-5 sm:py-6 space-y-4">
  @if($errors->any())
    <div role="alert" class="px-4 py-3 bg-red-50 border border-red-200 text-bahaya rounded-xl text-sm">
      <p class="font-semibold mb-1">Gagal menyimpan data stok:</p>
      <ul class="list-disc list-inside space-y-0.5">
        @foreach($errors->all() as $pesan)
          <li>{{ $pesan }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
    <div>
      <h1 class="text-xl sm:text-2xl font-bold text-ink">Kelola Stok</h1>
      <p class="text-sm text-gray-600 mt-0.5 tabular-nums">
        {{ $semuaBahan->count() }} item terdaftar{{ $jumlahMenipis > 0 ? ' · '.$jumlahMenipis.' perlu restok' : ' · Semua stok aman' }}
      </p>
    </div>
    <button type="button" @click="modalTambah = true"
      class="min-h-11 px-4 rounded-xl bg-primary hover:bg-primary-hover text-white text-sm font-semibold motion-safe:active:scale-[0.98] transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
      + Tambah Bahan
    </button>
  </div>

  {{-- Tab --}}
  <div class="flex gap-2 flex-wrap" role="tablist" aria-label="Kategori stok">
    @foreach([
      'bahan_baku' => ['label' => 'Bahan Baku', 'jml' => $daftarBahanBaku->count()],
      'kemasan' => ['label' => 'Kemasan', 'jml' => $daftarKemasan->count()],
      'histori' => ['label' => 'Histori', 'jml' => $riwayat->count()],
    ] as $k => $info)
      <button type="button" role="tab" :aria-selected="(tab === '{{ $k }}').toString()" @click="tab = '{{ $k }}'"
        :class="tab === '{{ $k }}' ? 'bg-primary text-white border-primary' : 'bg-white text-ink border-gray-200 hover:bg-primary-soft'"
        class="min-h-11 px-4 rounded-xl border text-sm font-semibold inline-flex items-center gap-2 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary tabular-nums">
        <span>{{ $info['label'] }}</span>
        <span :class="tab === '{{ $k }}' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600'"
          class="text-xs px-1.5 py-0.5 rounded-md">{{ $info['jml'] }}</span>
      </button>
    @endforeach
  </div>

  {{-- Bahan Baku --}}
  <div x-show="tab === 'bahan_baku'" x-cloak
    x-transition:enter="transition ease-out duration-180"
    x-transition:enter-start="opacity-0 translate-y-1"
    x-transition:enter-end="opacity-100 translate-y-0"
    class="space-y-3">
    @forelse($daftarBahanBaku as $b)
      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs hover:border-green-300 flex items-center gap-3.5 px-4 py-3.5 transition">
        <div class="w-11 h-11 rounded-xl bg-primary-soft border border-green-200 flex items-center justify-center shrink-0" aria-hidden="true">
          <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
        </div>
        <div class="flex-1 min-w-0">
          <p class="font-bold text-ink text-sm leading-tight truncate">{{ $b->nama }}</p>
          <p class="text-xs text-gray-600 mt-0.5 tabular-nums">
            {{ rtrim(rtrim(number_format($b->stok, 2, ',', '.'), '0'), ',') }} {{ $b->satuan }}
            · Min {{ rtrim(rtrim(number_format($b->stok_minimum, 2, ',', '.'), '0'), ',') }} {{ $b->satuan }}
          </p>
        </div>
        @if($b->stok <= $b->stok_minimum)
          <span class="bg-red-50 text-bahaya border border-red-200 text-xs font-semibold px-2.5 py-1 rounded-lg shrink-0">Menipis</span>
        @else
          <span class="bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-1 rounded-lg shrink-0">Aman</span>
        @endif
        <button type="button"
          @click="bukaEdit({{ $b->id }}, @js($b->nama), @js($b->satuan), {{ $b->stok_minimum }})"
          aria-label="Edit stok {{ $b->nama }}"
          class="shrink-0 w-11 h-11 rounded-xl border border-gray-200 bg-white text-ink flex items-center justify-center hover:bg-primary-soft hover:border-green-300 motion-safe:active:scale-95 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
        </button>
      </div>
    @empty
      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs text-center py-14 px-4">
        <p class="text-sm font-semibold text-ink">Tidak ada bahan baku.</p>
      </div>
    @endforelse
  </div>

  {{-- Kemasan --}}
  <div x-show="tab === 'kemasan'" x-cloak
    x-transition:enter="transition ease-out duration-180"
    x-transition:enter-start="opacity-0 translate-y-1"
    x-transition:enter-end="opacity-100 translate-y-0"
    class="space-y-3">
    @forelse($daftarKemasan as $b)
      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs hover:border-green-300 flex items-center gap-3.5 px-4 py-3.5 transition">
        <div class="w-11 h-11 rounded-xl bg-primary-soft border border-green-200 flex items-center justify-center shrink-0" aria-hidden="true">
          <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
        </div>
        <div class="flex-1 min-w-0">
          <p class="font-bold text-ink text-sm leading-tight truncate">{{ $b->nama }}</p>
          <p class="text-xs text-gray-600 mt-0.5 tabular-nums">
            {{ rtrim(rtrim(number_format($b->stok, 2, ',', '.'), '0'), ',') }} {{ $b->satuan }}
            · Min {{ rtrim(rtrim(number_format($b->stok_minimum, 2, ',', '.'), '0'), ',') }} {{ $b->satuan }}
          </p>
        </div>
        @if($b->stok <= $b->stok_minimum)
          <span class="bg-red-50 text-bahaya border border-red-200 text-xs font-semibold px-2.5 py-1 rounded-lg shrink-0">Menipis</span>
        @else
          <span class="bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-1 rounded-lg shrink-0">Aman</span>
        @endif
        <button type="button"
          @click="bukaEdit({{ $b->id }}, @js($b->nama), @js($b->satuan), {{ $b->stok_minimum }})"
          aria-label="Edit stok {{ $b->nama }}"
          class="shrink-0 w-11 h-11 rounded-xl border border-gray-200 bg-white text-ink flex items-center justify-center hover:bg-primary-soft hover:border-green-300 motion-safe:active:scale-95 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
        </button>
      </div>
    @empty
      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs text-center py-14 px-4">
        <p class="text-sm font-semibold text-ink">Tidak ada data kemasan.</p>
      </div>
    @endforelse
  </div>

  {{-- Histori --}}
  <div x-show="tab === 'histori'" x-cloak
    x-transition:enter="transition ease-out duration-180"
    x-transition:enter-start="opacity-0 translate-y-1"
    x-transition:enter-end="opacity-100 translate-y-0">
    @if($riwayat->isEmpty())
      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs text-center py-14 px-4">
        <p class="text-sm font-semibold text-ink">Belum ada riwayat perubahan stok.</p>
      </div>
    @else
      <div class="bg-white border border-gray-200 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-gray-100 bg-gray-50/70">
                <th class="text-left px-4 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Bahan</th>
                <th class="text-left px-3 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Jenis</th>
                <th class="text-right px-3 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Jumlah</th>
                <th class="text-left px-3 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Waktu</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              @foreach($riwayat as $r)
                <tr class="hover:bg-primary-soft/40 transition">
                  <td class="px-4 py-3 font-semibold text-ink">{{ $r->bahan?->nama ?? '-' }}</td>
                  <td class="px-3 py-3">
                    @php
                      $w = match($r->jenis) {
                        'masuk' => 'text-primary bg-primary-soft border-green-200',
                        'keluar' => 'text-bahaya bg-red-50 border-red-200',
                        default => 'text-ink bg-aksen/25 border-amber-400/60',
                      };
                    @endphp
                    <span class="inline-flex items-center text-xs font-semibold px-2.5 py-0.5 rounded-md border {{ $w }}">{{ ucfirst($r->jenis) }}</span>
                  </td>
                  <td class="px-3 py-3 text-right font-bold tabular-nums whitespace-nowrap {{ $r->jumlah_perubahan >= 0 ? 'text-primary' : 'text-bahaya' }}">
                    {{ $r->jumlah_perubahan >= 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($r->jumlah_perubahan, 2, ',', '.'), '0'), ',') }}
                    <span class="text-xs text-gray-600 font-normal">{{ $r->bahan?->satuan }}</span>
                  </td>
                  <td class="px-3 py-3 text-gray-600 text-xs tabular-nums whitespace-nowrap">{{ \Carbon\Carbon::parse($r->dibuat_pada)->format('d/m/Y H:i') }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @endif
  </div>

  {{-- Modal Edit Bahan --}}
  <div x-show="modalEdit" x-cloak role="dialog" aria-modal="true" aria-labelledby="judul-modal-edit-stok"
    class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div x-show="modalEdit"
      x-transition:enter="transition ease-out duration-150"
      x-transition:enter-start="opacity-0"
      x-transition:enter-end="opacity-100"
      x-transition:leave="transition ease-in duration-120"
      x-transition:leave-start="opacity-100"
      x-transition:leave-end="opacity-0"
      class="absolute inset-0 bg-green-900/60" @click="modalEdit = false" aria-hidden="true"></div>
    <div x-show="modalEdit"
      x-transition:enter="transition ease-out duration-180"
      x-transition:enter-start="opacity-0 scale-95"
      x-transition:enter-end="opacity-100 scale-100"
      x-transition:leave="transition ease-in duration-120"
      x-transition:leave-start="opacity-100 scale-100"
      x-transition:leave-end="opacity-0 scale-95"
      class="relative bg-white border border-gray-200 rounded-2xl shadow-xl w-full max-w-sm overflow-hidden">
      <form :action="`/admin/stok/${target.id}`" method="POST" class="p-6 max-h-[90dvh] overflow-y-auto">
        @csrf @method('PUT')
        <div class="flex items-center justify-between gap-3 mb-4">
          <h2 id="judul-modal-edit-stok" class="font-bold text-xl text-ink">Edit Bahan</h2>
          <button type="button" @click="modalEdit = false" aria-label="Tutup modal edit bahan"
            class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
        </div>

        <div class="space-y-3 mb-5">
          <div>
            <label for="edit-stok-nama" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Nama</label>
            <input id="edit-stok-nama" type="text" name="nama" x-model="target.nama" required
              class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          </div>
          <div>
            <label for="edit-stok-satuan" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Satuan</label>
            <input id="edit-stok-satuan" type="text" name="satuan" x-model="target.satuan" required
              class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          </div>
          <div>
            <label for="edit-stok-min" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Stok Minimum</label>
            <input id="edit-stok-min" type="number" name="stok_minimum" x-model="target.stok_minimum" min="0" step="0.01" required
              class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink tabular-nums focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          </div>
        </div>

        <div class="flex gap-3">
          <button type="button" @click="modalEdit = false"
            class="flex-1 h-11 border border-gray-300 rounded-xl font-semibold text-ink hover:bg-gray-50 motion-safe:active:scale-[0.98] transition">Batal</button>
          <button type="submit"
            class="flex-1 h-11 bg-primary hover:bg-primary-hover text-white rounded-xl font-semibold motion-safe:active:scale-[0.98] transition">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Modal Tambah Bahan --}}
  <div x-show="modalTambah" x-cloak role="dialog" aria-modal="true" aria-labelledby="judul-modal-tambah-stok"
    class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div x-show="modalTambah"
      x-transition:enter="transition ease-out duration-150"
      x-transition:enter-start="opacity-0"
      x-transition:enter-end="opacity-100"
      x-transition:leave="transition ease-in duration-120"
      x-transition:leave-start="opacity-100"
      x-transition:leave-end="opacity-0"
      class="absolute inset-0 bg-green-900/60" @click="modalTambah = false" aria-hidden="true"></div>
    <div x-show="modalTambah"
      x-transition:enter="transition ease-out duration-180"
      x-transition:enter-start="opacity-0 scale-95"
      x-transition:enter-end="opacity-100 scale-100"
      x-transition:leave="transition ease-in duration-120"
      x-transition:leave-start="opacity-100 scale-100"
      x-transition:leave-end="opacity-0 scale-95"
      class="relative bg-white border border-gray-200 rounded-2xl shadow-xl w-full max-w-sm overflow-hidden">
      <form action="{{ route('admin.stok.store') }}" method="POST" class="p-6 max-h-[90dvh] overflow-y-auto">
        @csrf
        <div class="flex items-center justify-between gap-3 mb-4">
          <h2 id="judul-modal-tambah-stok" class="font-bold text-xl text-ink">Tambah Bahan</h2>
          <button type="button" @click="modalTambah = false" aria-label="Tutup modal tambah bahan"
            class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
        </div>

        <div class="space-y-3 mb-5">
          <div>
            <label for="tambah-stok-nama" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Nama</label>
            <input id="tambah-stok-nama" type="text" name="nama" required
              class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          </div>
          <div>
            <label for="tambah-stok-jenis" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Jenis</label>
            <select id="tambah-stok-jenis" name="jenis" required
              class="w-full h-11 border border-gray-300 rounded-xl px-3.5 text-sm text-ink bg-white focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
              <option value="bahan_baku">Bahan Baku</option>
              <option value="kemasan">Kemasan</option>
            </select>
          </div>
          <div>
            <label for="tambah-stok-satuan" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Satuan</label>
            <input id="tambah-stok-satuan" type="text" name="satuan" required
              class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label for="tambah-stok-awal" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Stok Awal</label>
              <input id="tambah-stok-awal" type="number" name="stok" value="0" min="0" step="0.01" required
                class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink tabular-nums focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
            </div>
            <div>
              <label for="tambah-stok-min" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Stok Minimum</label>
              <input id="tambah-stok-min" type="number" name="stok_minimum" value="0" min="0" step="0.01" required
                class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink tabular-nums focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
            </div>
          </div>
        </div>

        <div class="flex gap-3">
          <button type="button" @click="modalTambah = false"
            class="flex-1 h-11 border border-gray-300 rounded-xl font-semibold text-ink hover:bg-gray-50 motion-safe:active:scale-[0.98] transition">Batal</button>
          <button type="submit"
            class="flex-1 h-11 bg-primary hover:bg-primary-hover text-white rounded-xl font-semibold motion-safe:active:scale-[0.98] transition">Tambah</button>
        </div>
      </form>
    </div>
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
