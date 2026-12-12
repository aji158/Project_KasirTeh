@extends('layouts.app')
@section('judul', 'Kelola Promo · 3 Berkah Esteh')
@section('konten')
<div x-data="promoAdmin()" class="p-4 max-w-6xl mx-auto">
  <div class="flex gap-2 mb-4">
    <a href="{{ route('admin.menu') }}"
      class="h-11 px-4 flex items-center rounded-xl bg-white border border-gray-200 text-gray-600 text-sm font-semibold hover:bg-gray-50 transition">Menu</a>
    <a href="{{ route('admin.promo') }}"
      class="h-11 px-4 flex items-center rounded-xl bg-primary text-white text-sm font-semibold">Promo</a>
  </div>

  @if($errors->any())
  <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
    <ul class="list-disc list-inside space-y-0.5">
      @foreach($errors->all() as $pesan)
      <li>{{ $pesan }}</li>
      @endforeach
    </ul>
  </div>
  @endif

  <div class="flex items-center justify-between mb-4 flex-wrap gap-3">
    <h1 class="text-xl font-bold text-gray-800">Kelola Promo</h1>
    <button @click="bukaForm(null)"
      class="bg-primary hover:bg-primary-hover text-white text-sm font-semibold px-4 h-11 rounded-xl transition">+ Tambah Promo</button>
  </div>

  <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
    @if($promo->isEmpty())
      <p class="text-sm text-gray-400 text-center py-16">Belum ada promo.</p>
    @else
    <table class="w-full text-sm">
      <thead><tr class="border-b border-gray-100">
        <th class="text-left px-4 py-3 text-xs font-semibold text-gray-400 uppercase">Promo</th>
        <th class="text-left px-3 py-3 text-xs font-semibold text-gray-400 uppercase hidden sm:table-cell">Syarat</th>
        <th class="text-left px-3 py-3 text-xs font-semibold text-gray-400 uppercase hidden md:table-cell">Periode</th>
        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-400 uppercase">Status</th>
        <th class="text-center px-3 py-3 text-xs font-semibold text-gray-400 uppercase">Aksi</th>
      </tr></thead>
      <tbody>
        @foreach($promo as $p)
        @php
          $kedaluwarsa = $p->berlaku_hingga && $p->berlaku_hingga->lt(now()->startOfDay());
          $bulanId = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
          $fmtTanggal = fn ($t) => $t ? $t->day.' '.$bulanId[$t->month - 1].' '.$t->year : null;
          $dataForm = [
            'id' => $p->id,
            'nama' => $p->nama,
            'jenis' => $p->jenis,
            'nilai' => $p->nilai,
            'min_total_belanja' => $p->min_total_belanja,
            'min_jumlah_item' => $p->min_jumlah_item,
            'menu_gratis_id' => $p->menu_gratis_id,
            'berlaku_dari' => $p->berlaku_dari?->format('Y-m-d'),
            'berlaku_hingga' => $p->berlaku_hingga?->format('Y-m-d'),
            'aktif' => (bool) $p->aktif,
          ];
        @endphp
        <tr class="border-b border-gray-50 hover:bg-gray-50 transition">
          <td class="px-4 py-3">
            <p class="font-semibold text-gray-800">{{ $p->nama }}</p>
            <p class="text-xs text-gray-500">
              @if($p->jenis === 'persentase')
                Diskon {{ (float) $p->nilai }}%
              @elseif($p->jenis === 'nominal')
                Potongan Rp{{ number_format($p->nilai, 0, ',', '.') }}
              @else
                Gratis {{ $p->menuGratis->nama ?? '—' }}
              @endif
            </p>
          </td>
          <td class="px-3 py-3 text-xs text-gray-500 hidden sm:table-cell">
            @if($p->min_total_belanja)
              Min. Rp{{ number_format($p->min_total_belanja, 0, ',', '.') }}
            @endif
            @if($p->min_total_belanja && $p->min_jumlah_item) · @endif
            @if($p->min_jumlah_item)
              Min. {{ $p->min_jumlah_item }} item
            @endif
            @if(!$p->min_total_belanja && !$p->min_jumlah_item)
              Tanpa syarat minimum
            @endif
          </td>
          <td class="px-3 py-3 text-xs text-gray-500 hidden md:table-cell">
            @if(!$p->berlaku_dari && !$p->berlaku_hingga)
              Tanpa batas waktu
            @else
              {{ $fmtTanggal($p->berlaku_dari) ?? 'Sejak awal' }} – {{ $fmtTanggal($p->berlaku_hingga) ?? 'tanpa batas' }}
            @endif
          </td>
          <td class="px-3 py-3 text-center">
            @if(!$p->aktif)
            <span class="bg-gray-100 text-gray-500 text-xs font-semibold px-2.5 py-0.5 rounded-full">Nonaktif</span>
            @elseif($kedaluwarsa)
            <span class="bg-amber-100 text-ink text-xs font-semibold px-2.5 py-0.5 rounded-full">Kedaluwarsa</span>
            @else
            <span class="bg-green-100 text-green-700 text-xs font-semibold px-2.5 py-0.5 rounded-full">Aktif</span>
            @endif
          </td>
          <td class="px-3 py-3">
            <div class="flex items-center justify-center gap-2">
              <button @click="bukaForm(@js($dataForm))"
                class="w-11 h-11 rounded-lg border border-gray-200 flex items-center justify-center hover:bg-gray-50 transition"
                aria-label="Edit promo">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
              </button>
              <form method="POST" action="{{ route('admin.promo.nonaktifkan', $p) }}">
                @csrf
                <button type="submit"
                  class="h-11 px-3 rounded-lg border text-xs font-semibold transition {{ $p->aktif ? 'border-red-200 text-bahaya hover:bg-red-50' : 'border-gray-200 text-primary hover:bg-primary-soft' }}">
                  {{ $p->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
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
      <form :action="form.id ? `/admin/promo/${form.id}` : '{{ route('admin.promo.store') }}'"
            method="POST" class="p-6">
        @csrf
        <template x-if="form.id">
          <input type="hidden" name="_method" value="PUT">
        </template>
        <h3 class="font-bold text-xl mb-5" x-text="form.id ? 'Edit Promo' : 'Tambah Promo'"></h3>

        <div class="mb-3">
          <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Nama Promo</label>
          <input type="text" name="nama" x-model="form.nama" required
            class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
        </div>

        <div class="grid grid-cols-2 gap-3 mb-3">
          <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Jenis</label>
            <select name="jenis" x-model="form.jenis" required
              class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
              <option value="persentase">Persentase (%)</option>
              <option value="nominal">Nominal (Rp)</option>
              <option value="gratis_item">Gratis item</option>
            </select>
          </div>
          <template x-if="form.jenis !== 'gratis_item'">
            <div>
              <label class="block text-xs font-semibold text-gray-500 uppercase mb-1"
                x-text="form.jenis === 'persentase' ? 'Nilai (%)' : 'Nilai (Rp)'"></label>
              <input type="number" name="nilai" x-model="form.nilai" min="1" :max="form.jenis === 'persentase' ? 100 : null"
                required
                class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
            </div>
          </template>
          <template x-if="form.jenis === 'gratis_item'">
            <div class="col-span-2">
              <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Menu Gratis</label>
              <select name="menu_gratis_id" x-model="form.menu_gratis_id" required
                class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                <option value="">— Pilih menu —</option>
                @foreach($menu as $m)
                <option value="{{ $m->id }}">{{ $m->nama }}</option>
                @endforeach
              </select>
            </div>
          </template>
          <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Min. Belanja (Rp)</label>
            <input type="number" name="min_total_belanja" x-model="form.min_total_belanja" min="0"
              class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Min. Jumlah Item</label>
            <input type="number" name="min_jumlah_item" x-model="form.min_jumlah_item" min="1"
              :required="form.jenis === 'gratis_item'"
              class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Berlaku Dari (opsional)</label>
            <input type="date" name="berlaku_dari" x-model="form.berlaku_dari"
              class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Berlaku Hingga (opsional)</label>
            <input type="date" name="berlaku_hingga" x-model="form.berlaku_hingga"
              class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
          </div>
        </div>

        <label class="flex items-center gap-2 cursor-pointer mb-5">
          <input type="hidden" name="aktif" value="0">
          <input type="checkbox" name="aktif" value="1" :checked="form.aktif" @change="form.aktif=!form.aktif" class="w-4 h-4 accent-green-600">
          <span class="text-sm text-gray-700">Aktif</span>
        </label>

        <div class="flex gap-3">
          <button type="button" @click="modal=false" class="flex-1 h-11 border border-gray-200 rounded-xl font-semibold text-gray-700 hover:bg-gray-50">Batal</button>
          <button type="submit" class="flex-1 h-11 bg-primary text-white rounded-xl font-semibold hover:bg-primary-hover" x-text="form.id ? 'Simpan' : 'Tambah'"></button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
function promoAdmin() {
  return {
    modal: false,
    form: {},
    bukaForm(p) {
      this.form = p ? { ...p, aktif: !!p.aktif } : {
        id: null, nama: '', jenis: 'persentase', nilai: '', min_total_belanja: '',
        min_jumlah_item: '', menu_gratis_id: '', berlaku_dari: '', berlaku_hingga: '', aktif: true,
      };
      this.modal = true;
    },
  };
}
</script>
@endsection
@section('bottom_nav')
  @include('layouts.bottom_nav_admin')
@endsection
