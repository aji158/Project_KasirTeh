@extends('layouts.admin')
@section('judul', 'Kelola Promo | 3 Berkah Esteh')
@section('judul_topbar', 'Katalog · Promo')
@section('konten')
@php
  $jumlahPromoAktif = $promo->filter(fn ($p) => $p->aktif && !($p->berlaku_hingga && $p->berlaku_hingga->lt(now()->startOfDay())))->count();
@endphp
<div x-data="promoAdmin()" @keydown.escape.window="if (modal) modal = false" class="max-w-7xl mx-auto px-4 lg:px-6 py-5 sm:py-6 space-y-4">
  {{-- Sub-tab Katalog (mobile saja; desktop sudah di sidebar) --}}
  <div class="flex gap-2 lg:hidden">
    <a href="{{ route('admin.menu') }}"
      class="min-h-11 px-4 inline-flex items-center rounded-xl bg-white border border-gray-200 text-ink text-sm font-semibold hover:bg-gray-50 motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Menu</a>
    <a href="{{ route('admin.promo') }}"
      class="min-h-11 px-4 inline-flex items-center rounded-xl bg-primary text-white text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Promo</a>
  </div>

  @if($errors->any())
    <div role="alert" class="px-4 py-3 bg-red-50 border border-red-200 text-bahaya rounded-xl text-sm">
      <p class="font-semibold mb-1">Gagal menyimpan promo:</p>
      <ul class="list-disc list-inside space-y-0.5">
        @foreach($errors->all() as $pesan)
          <li>{{ $pesan }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
    <div>
      <h1 class="text-xl sm:text-2xl font-bold text-ink">Kelola Promo</h1>
      <p class="text-sm text-gray-600 mt-0.5 tabular-nums">
        {{ $promo->count() }} promo terdaftar · {{ $jumlahPromoAktif }} aktif berjalan
      </p>
    </div>
    <button type="button" @click="bukaForm(null)"
      class="bg-primary hover:bg-primary-hover text-white text-sm font-semibold px-4 min-h-11 rounded-xl motion-safe:active:scale-[0.98] transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
      + Tambah Promo
    </button>
  </div>

  <div class="bg-white border border-gray-200 rounded-2xl shadow-xs overflow-hidden">
    @if($promo->isEmpty())
      <div class="text-center py-16 px-4">
        <p class="text-sm font-semibold text-ink">Belum ada promo.</p>
        <p class="text-xs text-gray-600 mt-1">Buat promo diskon persentase, potongan nominal, atau gratis menu.</p>
      </div>
    @else
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-100 bg-gray-50/70">
              <th class="text-left px-4 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Promo</th>
              <th class="text-left px-3 py-3 text-xs font-semibold text-gray-600 uppercase hidden sm:table-cell whitespace-nowrap">Syarat</th>
              <th class="text-left px-3 py-3 text-xs font-semibold text-gray-600 uppercase hidden md:table-cell whitespace-nowrap">Periode</th>
              <th class="text-center px-3 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Status</th>
              <th class="text-center px-4 py-3 text-xs font-semibold text-gray-600 uppercase whitespace-nowrap">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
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
              <tr class="hover:bg-primary-soft/40 transition">
                <td class="px-4 py-3">
                  <p class="font-bold text-ink">{{ $p->nama }}</p>
                  <p class="text-xs text-gray-600 mt-0.5 tabular-nums">
                    @if($p->jenis === 'persentase')
                      Diskon {{ (float) $p->nilai }}%
                    @elseif($p->jenis === 'nominal')
                      Potongan Rp{{ number_format($p->nilai, 0, ',', '.') }}
                    @else
                      Gratis {{ $p->menuGratis->nama ?? '-' }}
                    @endif
                  </p>
                </td>
                <td class="px-3 py-3 text-xs text-gray-600 hidden sm:table-cell tabular-nums">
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
                <td class="px-3 py-3 text-xs text-gray-600 hidden md:table-cell tabular-nums">
                  @if(!$p->berlaku_dari && !$p->berlaku_hingga)
                    Tanpa batas waktu
                  @else
                    {{ $fmtTanggal($p->berlaku_dari) ?? 'Sejak awal' }} - {{ $fmtTanggal($p->berlaku_hingga) ?? 'tanpa batas' }}
                  @endif
                </td>
                <td class="px-3 py-3 text-center whitespace-nowrap">
                  @if(!$p->aktif)
                    <span class="inline-flex items-center bg-gray-100 text-gray-700 border border-gray-200 text-xs font-semibold px-2.5 py-0.5 rounded-lg">Nonaktif</span>
                  @elseif($kedaluwarsa)
                    <span class="inline-flex items-center bg-aksen/25 text-ink border border-amber-400/60 text-xs font-semibold px-2.5 py-0.5 rounded-lg">Kedaluwarsa</span>
                  @else
                    <span class="inline-flex items-center bg-primary-soft text-primary border border-green-200 text-xs font-semibold px-2.5 py-0.5 rounded-lg">Aktif</span>
                  @endif
                </td>
                <td class="px-4 py-3">
                  <div class="flex items-center justify-center gap-2">
                    <button type="button" @click="bukaForm(@js($dataForm))"
                      class="w-11 h-11 rounded-xl border border-gray-200 bg-white text-ink flex items-center justify-center hover:bg-primary-soft hover:border-green-300 motion-safe:active:scale-95 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                      aria-label="Edit promo {{ $p->nama }}">
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </button>
                    <form method="POST" action="{{ route('admin.promo.nonaktifkan', $p) }}">
                      @csrf
                      <button type="submit"
                        class="h-11 px-3.5 rounded-xl border text-xs font-semibold motion-safe:active:scale-[0.98] transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $p->aktif ? 'border-red-200 bg-white text-bahaya hover:bg-red-50' : 'border-green-300 bg-white text-primary hover:bg-primary-soft' }}">
                        {{ $p->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

  {{-- Modal Form Tambah/Edit Promo --}}
  <div x-show="modal" x-cloak role="dialog" aria-modal="true" aria-labelledby="judul-modal-promo"
    class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div x-show="modal"
      x-transition:enter="transition ease-out duration-150"
      x-transition:enter-start="opacity-0"
      x-transition:enter-end="opacity-100"
      x-transition:leave="transition ease-in duration-120"
      x-transition:leave-start="opacity-100"
      x-transition:leave-end="opacity-0"
      class="absolute inset-0 bg-green-900/60" @click="modal = false" aria-hidden="true"></div>
    <div x-show="modal"
      x-transition:enter="transition ease-out duration-180"
      x-transition:enter-start="opacity-0 scale-95"
      x-transition:enter-end="opacity-100 scale-100"
      x-transition:leave="transition ease-in duration-120"
      x-transition:leave-start="opacity-100 scale-100"
      x-transition:leave-end="opacity-0 scale-95"
      class="relative bg-white border border-gray-200 rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
      <form :action="form.id ? `/admin/promo/${form.id}` : '{{ route('admin.promo.store') }}'"
            method="POST" class="p-6 max-h-[90dvh] overflow-y-auto">
        @csrf
        <template x-if="form.id">
          <input type="hidden" name="_method" value="PUT">
        </template>

        <div class="flex items-center justify-between gap-3 mb-5">
          <h2 id="judul-modal-promo" class="font-bold text-xl text-ink" x-text="form.id ? 'Edit Promo' : 'Tambah Promo'"></h2>
          <button type="button" @click="modal = false" aria-label="Tutup modal promo"
            class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
        </div>

        <div class="mb-3">
          <label for="promo-nama" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Nama Promo</label>
          <input id="promo-nama" type="text" name="nama" x-model="form.nama" required
            class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
          <div>
            <label for="promo-jenis" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Jenis</label>
            <select id="promo-jenis" name="jenis" x-model="form.jenis" required
              class="w-full h-11 border border-gray-300 rounded-xl px-3.5 text-sm text-ink bg-white focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
              <option value="persentase">Persentase (%)</option>
              <option value="nominal">Nominal (Rp)</option>
              <option value="gratis_item">Gratis item</option>
            </select>
          </div>
          <template x-if="form.jenis !== 'gratis_item'">
            <div>
              <label for="promo-nilai" class="block text-xs font-semibold text-gray-600 uppercase mb-1"
                x-text="form.jenis === 'persentase' ? 'Nilai (%)' : 'Nilai (Rp)'"></label>
              <input id="promo-nilai" type="number" name="nilai" x-model="form.nilai" min="1" :max="form.jenis === 'persentase' ? 100 : null"
                required
                class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink tabular-nums focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
            </div>
          </template>
          <template x-if="form.jenis === 'gratis_item'">
            <div class="sm:col-span-2">
              <label for="promo-menu-gratis" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Menu Gratis</label>
              <select id="promo-menu-gratis" name="menu_gratis_id" x-model="form.menu_gratis_id" required
                class="w-full h-11 border border-gray-300 rounded-xl px-3.5 text-sm text-ink bg-white focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
                <option value="">Pilih menu</option>
                @foreach($menu as $m)
                  <option value="{{ $m->id }}">{{ $m->nama }}</option>
                @endforeach
              </select>
            </div>
          </template>
          <div>
            <label for="promo-min-belanja" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Min. Belanja (Rp)</label>
            <input id="promo-min-belanja" type="number" name="min_total_belanja" x-model="form.min_total_belanja" min="0"
              class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink tabular-nums focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          </div>
          <div>
            <label for="promo-min-item" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Min. Jumlah Item</label>
            <input id="promo-min-item" type="number" name="min_jumlah_item" x-model="form.min_jumlah_item" min="1"
              :required="form.jenis === 'gratis_item'"
              class="w-full h-11 border border-gray-300 rounded-xl px-4 text-sm text-ink tabular-nums focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          </div>
          <div>
            <label for="promo-dari" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Berlaku Dari (opsional)</label>
            <input id="promo-dari" type="date" name="berlaku_dari" x-model="form.berlaku_dari"
              class="w-full h-11 border border-gray-300 rounded-xl px-3.5 text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          </div>
          <div>
            <label for="promo-hingga" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Berlaku Hingga (opsional)</label>
            <input id="promo-hingga" type="date" name="berlaku_hingga" x-model="form.berlaku_hingga"
              class="w-full h-11 border border-gray-300 rounded-xl px-3.5 text-sm text-ink focus:border-primary focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary">
          </div>
        </div>

        <label class="min-h-11 inline-flex items-center gap-2.5 cursor-pointer mb-4">
          <input type="hidden" name="aktif" value="0">
          <input type="checkbox" name="aktif" value="1" :checked="form.aktif" @change="form.aktif = !form.aktif" class="w-4 h-4 accent-primary">
          <span class="text-sm font-medium text-ink">Aktif</span>
        </label>

        <div class="flex gap-3">
          <button type="button" @click="modal = false"
            class="flex-1 h-11 border border-gray-300 rounded-xl font-semibold text-ink hover:bg-gray-50 motion-safe:active:scale-[0.98] transition">Batal</button>
          <button type="submit"
            class="flex-1 h-11 bg-primary hover:bg-primary-hover text-white rounded-xl font-semibold motion-safe:active:scale-[0.98] transition"
            x-text="form.id ? 'Simpan' : 'Tambah'"></button>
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
