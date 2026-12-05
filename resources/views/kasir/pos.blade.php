@extends('layouts.app')
@section('judul', 'Kasir · 3 Berkah Esteh')

@section('konten')
<div x-data="pos()">
<div class="flex flex-col lg:flex-row items-start gap-4 px-4 py-3">

  {{-- Kiri: Filter + Grid Menu --}}
  <div class="flex-1 min-w-0">

    {{-- Tab Filter --}}
    <div class="flex gap-2 mb-4 flex-wrap">
      @foreach(['semua'=>'Semua','ES TEH'=>'Es Teh','KLETIKAN'=>'Kletikan','SUSU'=>'Susu','SNACK'=>'Snack'] as $key=>$label)
      <button @click="kategori='{{ $key }}'"
        :class="kategori==='{{ $key }}' ? 'bg-green-600 text-white' : 'bg-white text-gray-600 border border-gray-300'"
        class="px-4 py-1.5 rounded-full text-sm font-medium transition">{{ $label }}</button>
      @endforeach
    </div>

    {{-- Grid Menu --}}
    <div style="display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:1rem">
      @foreach($menu as $m)
      <div x-show="kategori==='semua'||kategori==='{{ $m->kategori }}'"
        class="bg-white rounded-2xl shadow-sm overflow-hidden relative {{ !$m->tersedia ? 'opacity-75' : '' }}">
        @if($m->terlaris && $m->tersedia)
        <span class="absolute top-2 right-2 z-10 bg-amber-400 text-white text-xs font-bold px-2 py-0.5 rounded-full">Terlaris</span>
        @endif
        @if(!$m->tersedia)
        <span class="absolute top-2 right-2 z-10 bg-red-500 text-white text-xs font-bold px-2 py-0.5 rounded-full">Habis</span>
        @endif
        <div class="{{ $m->tersedia ? 'bg-green-50' : 'bg-gray-100' }} h-24 rounded-xl mx-2 mt-2 flex items-center justify-center">
          @if($m->gambar)
          <img src="{{ asset('storage/'.$m->gambar) }}" class="h-16 object-contain">
          @else
          <div class="w-12 h-12 rounded-full {{ $m->tersedia ? 'bg-green-200' : 'bg-gray-200' }} flex items-center justify-center">
            <svg class="w-7 h-7 {{ $m->tersedia ? 'text-green-500' : 'text-gray-400' }}" fill="currentColor" viewBox="0 0 24 24"><path d="M18.5 3H6C4.9 3 4 3.9 4 5v2c0 1.1.9 2 2 2h12.5c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 10H6c-1.1 0-2 .9-2 2v2c0 1.1.9 2 2 2h12.5c1.1 0 2-.9 2-2v-2c0-1.1-.9-2-2-2z"/></svg>
          </div>
          @endif
        </div>
        <div class="p-3">
          <p class="font-semibold text-sm text-gray-800 leading-tight">{{ $m->nama }}</p>
          <p class="text-xs text-gray-400 uppercase mt-0.5">{{ $m->kategori }}</p>
          <div class="flex items-center justify-between mt-2">
            <span class="text-green-600 font-bold text-sm">Rp{{ number_format($m->harga,0,',','.') }}</span>
            @if($m->tersedia)
            <button @click="tambah({{ $m->id }}, '{{ addslashes($m->nama) }}', {{ $m->harga }})"
              class="w-9 h-9 rounded-full bg-green-600 text-white flex items-center justify-center text-xl font-bold hover:bg-green-700 transition">+</button>
            @else
            <button disabled class="w-9 h-9 rounded-full bg-gray-200 text-gray-400 flex items-center justify-center text-xl font-bold cursor-not-allowed">+</button>
            @endif
          </div>
        </div>
      </div>
      @endforeach
    </div>
  </div>
  {{-- Kanan: Panel Pesanan --}}
  <aside class="shrink-0 bg-white border-t lg:border-t-0 lg:border-l border-gray-200 flex flex-col justify-between p-4 rounded-none lg:rounded-2xl lg:border lg:sticky lg:top-20" style="width:380px;max-width:100%">

    <div class="flex items-center justify-between pb-3 border-b border-gray-100">
      <h2 class="text-lg font-bold text-gray-900">Pesanan</h2>
      <span class="text-xs font-medium text-gray-500" x-text="keranjang.reduce((s,i)=>s+i.jumlah,0) + ' item'"></span>
    </div>

    <div class="flex-1 divide-y divide-gray-100 my-2" style="overflow-y:auto;max-height:calc(100vh - 380px);min-height:4rem">
      <template x-if="keranjang.length === 0">
        <div class="py-12 text-center text-sm text-gray-400">Keranjang masih kosong. Pilih menu di sebelah kiri.</div>
      </template>
      <template x-for="item in keranjang" :key="item.id">
        <div class="py-3 flex flex-col gap-1.5">
          <div class="flex items-start justify-between gap-2">
            <div class="font-semibold text-sm text-gray-900 leading-snug" x-text="item.nama"></div>
            <div class="flex items-center gap-1.5 shrink-0">
              <button type="button" @click="kurang(item.id)"
                class="w-8 h-8 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 flex items-center justify-center font-semibold transition">−</button>
              <span class="w-6 text-center text-sm font-semibold text-gray-900 tabular-nums" x-text="item.jumlah"></span>
              <button type="button" @click="tambah(item.id, item.nama, item.harga)"
                class="w-8 h-8 rounded-lg bg-green-600 text-white hover:bg-green-700 flex items-center justify-center font-semibold transition">+</button>
            </div>
          </div>
          <div class="flex items-center justify-between text-xs">
            <span class="text-gray-500">
              <span x-text="`Rp${fmt(item.harga)}`"></span> × <span x-text="item.jumlah"></span>
              <template x-if="item.harga === 0">
                <span class="ml-1 px-1.5 py-0.5 rounded bg-green-100 text-green-700 font-medium">Gratis</span>
              </template>
            </span>
            <span class="font-semibold text-sm tabular-nums"
              :class="item.harga === 0 ? 'text-green-600' : 'text-green-700'"
              x-text="`Rp${fmt(item.harga * item.jumlah)}`"></span>
          </div>
        </div>
      </template>
    </div>

    <div class="pt-3 border-t border-gray-100 space-y-3">
      <div class="flex items-center justify-between px-3 py-2.5 rounded-xl bg-green-50 border border-green-200">
        <div class="text-xs sm:text-sm font-medium text-green-900 truncate pr-2">
          <template x-if="promoTerpilih">
            <span>Promo: <strong x-text="promoTerpilih.nama"></strong></span>
          </template>
          <template x-if="!promoTerpilih">
            <span class="text-green-800">+ Pakai Promo</span>
          </template>
        </div>
        <button type="button" @click="bukaModalPromo()"
          class="text-xs sm:text-sm font-semibold text-green-700 hover:text-green-900 shrink-0"
          x-text="promoTerpilih ? 'Ganti' : 'Pilih'"></button>
      </div>

      <div class="space-y-1.5 text-sm">
        <div class="flex items-center justify-between text-gray-600">
          <span>Subtotal</span>
          <span class="tabular-nums" x-text="`Rp${fmt(subtotal())}`"></span>
        </div>
        <template x-if="diskon() > 0">
          <div class="flex items-center justify-between text-red-600 font-medium">
            <span>Diskon</span>
            <span class="tabular-nums" x-text="`-Rp${fmt(diskon())}`"></span>
          </div>
        </template>
        <div class="flex items-center justify-between pt-2 border-t border-dashed border-gray-200">
          <span class="text-base font-bold text-gray-900">Total</span>
          <span class="text-xl font-extrabold text-green-700 tabular-nums" x-text="`Rp${fmt(total())}`"></span>
        </div>
      </div>

      <button type="button" @click="bukaModalBayar()" :disabled="keranjang.length === 0"
        class="w-full py-3 rounded-xl font-bold text-white bg-green-600 hover:bg-green-700 disabled:bg-gray-300 disabled:cursor-not-allowed transition">
        Bayar
      </button>
    </div>
  </aside>
</div>
{{-- ===== MODAL PROMO ===== --}}
<div x-show="modalPromo" x-cloak class="fixed inset-0 z-50 flex items-center justify-center">
  <div class="absolute inset-0 bg-black/40" @click="tutupModalPromo()"></div>
  <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 p-6">
    <div class="flex items-center justify-between mb-5">
      <h3 class="font-bold text-xl">Pilih Promo</h3>
      <button @click="tutupModalPromo()" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
    </div>

    <div class="space-y-2 max-h-64 overflow-y-auto">
      <template x-if="loadingPromo">
        <p class="text-sm text-gray-400 text-center py-4">Memuat promo...</p>
      </template>
      <template x-for="p in promoList" :key="p.id">
        <label :class="promoTemp?.id===p.id ? 'border-green-500 bg-green-50' : 'border-gray-200'"
          class="flex items-center justify-between border rounded-xl px-4 py-3 cursor-pointer hover:border-green-400 transition">
          <div>
            <p class="font-semibold text-sm" x-text="p.nama"></p>
            <p class="text-xs text-gray-400" x-text="syaratPromo(p)"></p>
          </div>
          <div :class="promoTemp?.id===p.id ? 'bg-green-600 border-green-600' : 'border-gray-300'"
            class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0">
            <template x-if="promoTemp?.id===p.id">
              <div class="w-2.5 h-2.5 rounded-full bg-white"></div>
            </template>
          </div>
          <input type="radio" class="hidden" :value="p.id" @change="promoTemp=p">
        </label>
      </template>
      <template x-if="!loadingPromo && promoList.length===0">
        <p class="text-sm text-gray-400 text-center py-4">Tidak ada promo aktif.</p>
      </template>
    </div>

    <p class="text-xs text-gray-400 mt-3">Satu promo per transaksi.</p>
    <div class="flex gap-3 mt-4">
      <button @click="terapkanPromo(null)"
        class="flex-1 border border-gray-300 rounded-2xl py-3 font-semibold text-gray-700 hover:bg-gray-50 transition">Tanpa Promo</button>
      <button @click="terapkanPromo(promoTemp)"
        class="flex-1 bg-green-600 text-white rounded-2xl py-3 font-semibold hover:bg-green-700 transition">Terapkan</button>
    </div>
  </div>
</div>
{{-- ===== MODAL BAYAR ===== --}}
<div x-show="modalBayar" x-cloak class="fixed inset-0 z-50 flex items-center justify-center">
  <div class="absolute inset-0 bg-black/40" @click="tutupModalBayar()"></div>
  <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 p-6">
    <h3 class="font-bold text-xl mb-1">Pembayaran</h3>
    <p class="text-sm text-gray-500">Total Pembayaran</p>
    <p class="text-3xl font-extrabold text-green-600 mb-4" x-text="`Rp${fmt(total())}`"></p>

    {{-- Toggle Metode --}}
    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Metode Pembayaran</p>
    <div class="flex gap-2 mb-5">
      <button @click="metode='tunai'"
        :class="metode==='tunai' ? 'bg-green-50 border-green-500 text-green-700 font-bold' : 'border-gray-200 text-gray-600'"
        class="flex-1 border rounded-2xl py-3 text-sm font-semibold transition">Tunai</button>
      <button @click="metode='qris'"
        :class="metode==='qris' ? 'bg-green-50 border-green-500 text-green-700 font-bold' : 'border-gray-200 text-gray-600'"
        class="flex-1 border rounded-2xl py-3 text-sm font-semibold transition">QRIS</button>
    </div>

    {{-- Tunai --}}
    <template x-if="metode==='tunai'">
      <div>
        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Nominal Diterima</p>
        <div class="flex items-center border-2 rounded-2xl px-4 py-3 mb-3 transition"
          :class="nominal>0 ? 'border-green-400' : 'border-gray-200'">
          <span class="text-base text-gray-400 mr-2 shrink-0">Rp</span>
          <input type="number" x-model.number="nominal" @input="nominal=Number($event.target.value)"
            class="flex-1 text-right font-bold text-2xl outline-none bg-transparent text-gray-800" placeholder="0" min="0">
        </div>
        <div class="flex gap-2 flex-wrap mb-4">
          @foreach(['Uang Pas'=>null, '10K'=>10000, '20K'=>20000, '50K'=>50000, '100K'=>100000] as $lbl=>$val)
          <button @click="nominal={{ $val === null ? 'total()' : $val }}"
            :class="nominal==={{ $val === null ? 'total()' : $val }} ? 'border-green-500 bg-green-50 text-green-700' : 'border-gray-200 text-gray-600'"
            class="border rounded-full px-3 py-1.5 text-xs font-semibold hover:bg-gray-50 transition">{{ $lbl }}</button>
          @endforeach
        </div>
        <div class="flex justify-between items-center bg-gray-50 rounded-2xl px-4 py-3 mb-5">
          <span class="text-sm text-gray-500">Kembalian</span>
          <span class="font-bold text-green-600 text-base"
            x-text="nominal >= total() ? `Rp${fmt(nominal - total())}` : '-'"></span>
        </div>
      </div>
    </template>

    {{-- QRIS --}}
    <template x-if="metode==='qris'">
      <div class="text-center mb-5">
        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Kode QRIS</p>
        <div class="inline-flex items-center justify-center border border-gray-200 rounded-2xl p-4 bg-white">
          {{-- QR SVG statis sebagai placeholder --}}
          <svg width="160" height="160" viewBox="0 0 160 160" xmlns="http://www.w3.org/2000/svg">
            <rect width="160" height="160" fill="white"/>
            <!-- finder top-left -->
            <rect x="10" y="10" width="50" height="50" fill="black"/>
            <rect x="17" y="17" width="36" height="36" fill="white"/>
            <rect x="24" y="24" width="22" height="22" fill="black"/>
            <!-- finder top-right -->
            <rect x="100" y="10" width="50" height="50" fill="black"/>
            <rect x="107" y="17" width="36" height="36" fill="white"/>
            <rect x="114" y="24" width="22" height="22" fill="black"/>
            <!-- finder bottom-left -->
            <rect x="10" y="100" width="50" height="50" fill="black"/>
            <rect x="17" y="107" width="36" height="36" fill="white"/>
            <rect x="24" y="114" width="22" height="22" fill="black"/>
            <!-- data pattern rows -->
            <rect x="70" y="10" width="7" height="7" fill="black"/>
            <rect x="84" y="10" width="7" height="7" fill="black"/>
            <rect x="70" y="24" width="7" height="7" fill="black"/>
            <rect x="84" y="24" width="7" height="7" fill="black"/>
            <rect x="70" y="38" width="7" height="7" fill="black"/>
            <rect x="70" y="52" width="14" height="7" fill="black"/>
            <rect x="84" y="52" width="7" height="7" fill="black"/>
            <rect x="10" y="70" width="7" height="7" fill="black"/>
            <rect x="24" y="70" width="14" height="7" fill="black"/>
            <rect x="52" y="70" width="7" height="7" fill="black"/>
            <rect x="70" y="70" width="7" height="7" fill="black"/>
            <rect x="84" y="70" width="7" height="7" fill="black"/>
            <rect x="100" y="70" width="7" height="7" fill="black"/>
            <rect x="114" y="70" width="7" height="7" fill="black"/>
            <rect x="135" y="70" width="7" height="7" fill="black"/>
            <rect x="10" y="84" width="14" height="7" fill="black"/>
            <rect x="38" y="84" width="7" height="7" fill="black"/>
            <rect x="52" y="84" width="7" height="7" fill="black"/>
            <rect x="70" y="84" width="14" height="7" fill="black"/>
            <rect x="100" y="84" width="7" height="7" fill="black"/>
            <rect x="121" y="84" width="7" height="7" fill="black"/>
            <rect x="135" y="84" width="7" height="7" fill="black"/>
            <rect x="70" y="100" width="7" height="7" fill="black"/>
            <rect x="84" y="100" width="14" height="7" fill="black"/>
            <rect x="114" y="100" width="7" height="7" fill="black"/>
            <rect x="135" y="100" width="7" height="7" fill="black"/>
            <rect x="70" y="114" width="14" height="7" fill="black"/>
            <rect x="100" y="114" width="7" height="7" fill="black"/>
            <rect x="121" y="114" width="7" height="7" fill="black"/>
            <rect x="70" y="128" width="7" height="7" fill="black"/>
            <rect x="84" y="128" width="7" height="7" fill="black"/>
            <rect x="100" y="128" width="14" height="7" fill="black"/>
            <rect x="121" y="128" width="14" height="7" fill="black"/>
          </svg>
        </div>
        <p class="text-xs text-gray-400 mt-3">Merchant: 3 Berkah Esteh · <span x-text="invoicePreview"></span></p>
        <p class="text-xs text-gray-400 mt-0.5">Scan dengan aplikasi pembayaran, lalu tekan Selesai.</p>
      </div>
    </template>

    <button @click="prosesTransaksi()" :disabled="prosesLoading||(metode==='tunai'&&nominal<total())"
      class="w-full bg-green-600 hover:bg-green-700 disabled:bg-gray-300 disabled:cursor-not-allowed text-white font-bold py-4 rounded-2xl transition text-base">
      <span x-text="prosesLoading ? 'Memproses...' : 'Selesai'"></span>
    </button>
    <p x-show="errorPesan" x-text="errorPesan" class="text-red-500 text-xs text-center mt-2"></p>
  </div>
</div>
{{-- ===== MODAL SUKSES ===== --}}
<div x-show="modalSukses" x-cloak class="fixed inset-0 z-50 flex items-center justify-center">
  <div class="absolute inset-0 bg-black/40"></div>
  <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 p-6 text-center">
    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
      <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
      </svg>
    </div>
    <h3 class="font-bold text-xl mb-1">Transaksi Berhasil!</h3>
    <p class="text-xs text-gray-400 mb-5" x-text="hasilTransaksi ? `#${hasilTransaksi.nomor_invoice} · ${jamSekarang}` : ''"></p>

    <div class="text-left space-y-1 mb-4">
      <template x-for="d in hasilTransaksi?.detail ?? []" :key="d.id">
        <div class="flex justify-between text-sm">
          <span x-text="`${d.nama_menu} x${d.jumlah}`"></span>
          <span x-text="`Rp${fmt(d.subtotal)}`"></span>
        </div>
      </template>
      <div class="border-t border-gray-100 pt-2 mt-2 space-y-1">
        <div class="flex justify-between text-sm text-gray-500">
          <span>Subtotal</span><span x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.subtotal)}` : ''"></span>
        </div>
        <template x-if="hasilTransaksi?.total_diskon > 0">
          <div class="flex justify-between text-sm">
            <span class="text-red-500" x-text="hasilTransaksi?.promo ? hasilTransaksi.promo.nama : 'Diskon'"></span>
            <span class="text-red-500" x-text="hasilTransaksi ? `-Rp${fmt(hasilTransaksi.total_diskon)}` : ''"></span>
          </div>
        </template>
        <div class="flex justify-between font-bold text-base">
          <span>Total</span><span x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.total_bayar)}` : ''"></span>
        </div>
        <template x-if="hasilTransaksi?.metode_pembayaran==='tunai'">
          <div>
            <div class="flex justify-between text-sm text-gray-500">
              <span>Bayar (Tunai)</span><span x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.jumlah_dibayar)}` : ''"></span>
            </div>
            <div class="flex justify-between text-sm text-green-600">
              <span>Kembalian</span><span x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.kembalian)}` : ''"></span>
            </div>
          </div>
        </template>
      </div>
    </div>

    <div class="bg-green-50 rounded-xl px-4 py-2 text-xs text-green-600 mb-4">Bukti transaksi tersimpan otomatis</div>
    <button @click="transaksiBaruReset()"
      class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3.5 rounded-2xl transition">
      Transaksi Baru
    </button>
  </div>
</div>
</div>{{-- tutup x-data root --}}
<script>
function pos() {
  return {
    kategori: 'semua',
    keranjang: [],
    promoTerpilih: null,
    promoTemp: null,
    promoList: [],
    loadingPromo: false,
    modalPromo: false,
    modalBayar: false,
    modalSukses: false,
    metode: 'tunai',
    nominal: 0,
    errorPesan: '',
    prosesLoading: false,
    hasilTransaksi: null,
    invoicePreview: '',
    jamSekarang: '',

    fmt(n) { return Number(n).toLocaleString('id-ID'); },

    tambah(id, nama, harga) {
      const ada = this.keranjang.find(i => i.id === id);
      ada ? ada.jumlah++ : this.keranjang.push({ id, nama, harga, jumlah: 1 });
      if (this.promoTerpilih) this.hitungDiskon();
    },
    kurang(id) {
      const idx = this.keranjang.findIndex(i => i.id === id);
      if (idx < 0) return;
      this.keranjang[idx].jumlah > 1 ? this.keranjang[idx].jumlah-- : this.keranjang.splice(idx, 1);
      if (this.keranjang.length === 0) this.promoTerpilih = null;
      if (this.promoTerpilih) this.hitungDiskon();
    },

    subtotal() { return this.keranjang.reduce((s, i) => s + i.harga * i.jumlah, 0); },
    diskon() {
      if (!this.promoTerpilih) return 0;
      const p = this.promoTerpilih;
      if (p.jenis === 'persentase') return Math.round(this.subtotal() * p.nilai / 100);
      if (p.jenis === 'nominal')    return parseInt(p.nilai);
      if (p.jenis === 'gratis_item') return p.menu_gratis ? parseInt(p.menu_gratis.harga) : 0;
      return 0;
    },
    total() { return Math.max(0, this.subtotal() - this.diskon()); },

    hitungDiskon() {
      // validasi syarat promo masih terpenuhi
      const p = this.promoTerpilih;
      if (!p) return;
      const totalItem = this.keranjang.reduce((s,i) => s + i.jumlah, 0);
      if (p.jenis === 'nominal' && p.min_total_belanja && this.subtotal() < p.min_total_belanja) this.promoTerpilih = null;
      if (p.jenis === 'gratis_item' && p.min_jumlah_item && totalItem < p.min_jumlah_item) this.promoTerpilih = null;
    },

    async bukaModalPromo() {
      this.modalPromo = true;
      this.promoTemp = this.promoTerpilih;
      if (this.promoList.length === 0) {
        this.loadingPromo = true;
        const r = await fetch('{{ route("kasir.promos") }}');
        this.promoList = await r.json();
        this.loadingPromo = false;
      }
    },
    tutupModalPromo() { this.modalPromo = false; },
    terapkanPromo(p) { this.promoTerpilih = p; this.modalPromo = false; },

    syaratPromo(p) {
      let parts = [];
      if (p.berlaku_hingga) parts.push(`s.d. ${p.berlaku_hingga}`);
      if (p.min_total_belanja) parts.push(`Min. belanja Rp${this.fmt(p.min_total_belanja)}`);
      if (p.min_jumlah_item) parts.push(`Min. ${p.min_jumlah_item} item`);
      return parts.join(' · ') || 'Semua menu';
    },

    bukaModalBayar() {
      this.nominal = 0; this.errorPesan = ''; this.metode = 'tunai';
      // preview invoice: INV-YYMMDD-??? sebagai placeholder sebelum server respond
      const now = new Date();
      const ymd = String(now.getFullYear()).slice(2)
        + String(now.getMonth()+1).padStart(2,'0')
        + String(now.getDate()).padStart(2,'0');
      this.invoicePreview = `#INV-${ymd}-???`;
      this.modalBayar = true;
    },
    tutupModalBayar() { if (!this.prosesLoading) this.modalBayar = false; },

    async prosesTransaksi() {
      if (this.prosesLoading) return;
      this.errorPesan = ''; this.prosesLoading = true;
      const payload = {
        keranjang: this.keranjang.map(i => ({ menu_id: i.id, jumlah: i.jumlah })),
        promo_id: this.promoTerpilih?.id ?? null,
        metode_pembayaran: this.metode,
        jumlah_dibayar: this.metode === 'tunai' ? this.nominal : null,
        _token: document.querySelector('meta[name=csrf-token]').content,
      };
      try {
        const r = await fetch('{{ route("kasir.transaksi") }}', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': payload._token },
          body: JSON.stringify(payload),
        });
        const json = await r.json();
        if (!r.ok) { this.errorPesan = json.message ?? 'Terjadi kesalahan.'; return; }
        this.hasilTransaksi = json.transaksi;
        this.jamSekarang = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        this.modalBayar = false;
        this.modalSukses = true;
      } catch(e) {
        this.errorPesan = 'Gagal terhubung ke server.';
      } finally {
        this.prosesLoading = false;
      }
    },

    transaksiBaruReset() {
      this.keranjang = []; this.promoTerpilih = null; this.promoTemp = null;
      this.promoList = []; this.hasilTransaksi = null;
      this.modalSukses = false; this.nominal = 0; this.invoicePreview = '';
    },
  };
}
</script>
@endsection
@section('bottom_nav')
  @include('layouts.bottom_nav_kasir')
@endsection