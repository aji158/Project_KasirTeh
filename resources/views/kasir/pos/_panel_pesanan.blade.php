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
