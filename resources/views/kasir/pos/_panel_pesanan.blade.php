  <aside class="w-full lg:w-[380px] shrink-0 bg-white border-t lg:border-t-0 border-green-200 flex flex-col px-4 pt-3 pb-3 rounded-none lg:rounded-2xl lg:border lg:border-green-200 lg:shadow-xs lg:h-full">

    {{-- Header --}}
    <div class="shrink-0 flex items-center justify-between gap-2 -mx-4 -mt-3 px-4 py-2.5 mb-2 bg-primary-soft border-b border-green-200 lg:rounded-t-2xl">
      <div class="flex items-center gap-2">
        <h2 class="text-lg font-bold text-ink">Pesanan</h2>
        <span class="text-xs font-semibold text-green-800 bg-white border border-green-200 px-2.5 py-0.5 rounded-full tabular-nums"
          x-text="keranjang.reduce((s,i)=>s+i.jumlah,0) + ' item'"></span>
      </div>
      <button type="button" x-show="keranjang.length > 0" x-cloak @click="kosongkan()"
        class="h-11 min-w-[44px] px-2.5 text-xs font-semibold rounded-lg text-bahaya hover:bg-red-50 cursor-pointer transition duration-150 motion-safe:active:scale-[0.98] motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        x-text="konfirmasiKosong ? 'Yakin?' : 'Kosongkan'"></button>
    </div>

    {{-- Daftar Item --}}
    <div class="relative flex-1 min-h-0 max-h-[40dvh] lg:max-h-none mt-1 mb-1">
      <div x-show="daftarScrolled" x-cloak class="pointer-events-none absolute inset-x-0 top-0 h-4 bg-gradient-to-b from-white to-transparent z-10"></div>
      <div class="pointer-events-none absolute inset-x-0 bottom-0 h-4 bg-gradient-to-t from-white to-transparent z-10"></div>
      <div class="h-full overflow-y-auto divide-y divide-green-100"
        @scroll="daftarScrolled = $event.target.scrollTop > 0">
        <template x-if="keranjang.length === 0">
          <div class="py-12 px-4 text-center text-sm text-gray-600">Keranjang masih kosong. Pilih menu di sebelah kiri untuk mulai pesanan.</div>
        </template>
        <template x-for="item in keranjang" :key="item.id">
          <div class="py-1.5 flex items-center gap-2">
            {{-- Nama + harga satuan --}}
            <div class="flex-1 min-w-0">
              <p class="font-semibold text-sm text-ink leading-tight truncate" x-text="item.nama"></p>
              <p class="text-xs text-gray-600 tabular-nums" x-text="`Rp${fmt(item.harga)}`"></p>
            </div>
            {{-- Stepper --}}
            <div class="flex items-center gap-1.5 shrink-0">
              {{-- Trash icon saat jumlah=1, minus saat >1 --}}
              <button type="button" @click="kurang(item.id)"
                :aria-label="item.jumlah === 1 ? `Hapus ${item.nama}` : `Kurangi ${item.nama}`"
                :class="item.jumlah === 1 ? 'border-red-200 text-bahaya hover:bg-red-50' : 'border-green-200 text-ink hover:bg-primary-soft'"
                class="w-11 h-11 rounded-lg border bg-white flex items-center justify-center cursor-pointer transition duration-150 motion-safe:active:scale-[0.96] motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                <svg x-show="item.jumlah > 1" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M5 12h14"/></svg>
                <svg x-show="item.jumlah === 1" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
              </button>
              <span class="w-6 text-center text-sm font-semibold text-ink tabular-nums" x-text="item.jumlah"></span>
              <button type="button" @click="tambah(item.id, item.nama, item.harga)"
                :aria-label="`Tambah ${item.nama}`"
                class="w-11 h-11 rounded-lg bg-primary text-white hover:bg-primary-hover flex items-center justify-center font-semibold cursor-pointer transition duration-150 motion-safe:active:scale-[0.96] motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">+</button>
            </div>
            {{-- Subtotal --}}
            <span class="shrink-0 font-semibold text-sm tabular-nums text-right w-20 pr-2"
              :class="item.harga === 0 ? 'text-primary' : 'text-green-700'"
              x-text="`Rp${fmt(item.harga * item.jumlah)}`"></span>
          </div>
        </template>
      </div>
    </div>

    {{-- Footer --}}
    <div class="shrink-0 mt-auto pt-2.5 border-t border-green-100 space-y-2">
      <div class="flex items-center justify-between px-3 min-h-11 rounded-xl bg-primary-soft border border-green-200">
        <div class="text-xs sm:text-sm font-medium text-ink truncate pr-2">
          <template x-if="promoTerpilih">
            <span>Promo: <strong x-text="promoTerpilih.nama"></strong></span>
          </template>
          <template x-if="!promoTerpilih">
            <span class="text-green-800">+ Pakai Promo</span>
          </template>
        </div>
        <button type="button" @click="bukaModalPromo()"
          class="text-xs sm:text-sm font-semibold text-primary hover:text-primary-hover shrink-0 h-11 px-2 rounded-lg cursor-pointer transition duration-150 motion-safe:active:scale-[0.98] motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
          x-text="promoTerpilih ? 'Ganti' : 'Pilih'"></button>
      </div>

      <div class="space-y-1 text-sm">
        <div class="flex items-center justify-between text-gray-600">
          <span>Subtotal</span>
          <span class="tabular-nums" x-text="`Rp${fmt(subtotal())}`"></span>
        </div>
        <template x-if="diskon() > 0">
          <div class="flex items-center justify-between text-bahaya font-medium">
            <span>Diskon</span>
            <span class="tabular-nums" x-text="`-Rp${fmt(diskon())}`"></span>
          </div>
        </template>
        <div class="flex items-center justify-between pt-2 border-t border-dashed border-green-200">
          <span class="text-base font-bold text-ink">Total</span>
          <span class="text-xl font-extrabold text-primary tabular-nums" x-text="`Rp${fmt(total())}`"></span>
        </div>
      </div>

      <button type="button" @click="bukaModalBayar()" :disabled="keranjang.length === 0"
        class="w-full h-12 rounded-xl font-bold text-white bg-primary hover:bg-primary-hover active:bg-green-800 disabled:bg-gray-300 disabled:text-gray-600 disabled:cursor-not-allowed cursor-pointer transition duration-150 motion-safe:active:scale-[0.98] motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
        Bayar
      </button>
    </div>
  </aside>
