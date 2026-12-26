<div x-show="modalPromo" x-cloak @keydown.escape.window="if (modalPromo) tutupModalPromo()"
  role="dialog" aria-modal="true" aria-labelledby="judul-modal-promo"
  class="fixed inset-0 z-50 flex items-center justify-center p-4">
  <div x-show="modalPromo"
    x-transition:enter="transition ease-out duration-150"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-120"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="absolute inset-0 bg-green-900/60" @click="tutupModalPromo()" aria-hidden="true"></div>
  <div x-show="modalPromo"
    x-transition:enter="transition ease-out duration-180"
    x-transition:enter-start="opacity-0 scale-95"
    x-transition:enter-end="opacity-100 scale-100"
    x-transition:leave="transition ease-in duration-120"
    x-transition:leave-start="opacity-100 scale-100"
    x-transition:leave-end="opacity-0 scale-95"
    class="relative bg-white border border-green-200 rounded-2xl shadow-xl w-full max-w-md p-6">
    <div class="flex items-center justify-between gap-2 mb-4">
      <h3 id="judul-modal-promo" class="font-bold text-xl text-ink">Pilih Promo</h3>
      <button type="button" @click="tutupModalPromo()" aria-label="Tutup modal promo"
        class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 inline-flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
    </div>

    <div class="space-y-2 max-h-64 overflow-y-auto pr-0.5">
      <template x-if="loadingPromo">
        <p class="text-sm text-gray-600 text-center py-6">Memuat daftar promo...</p>
      </template>
      <template x-for="p in promoList" :key="p.id">
        <button type="button" role="radio" :aria-checked="(promoTemp?.id===p.id).toString()" @click="promoTemp = p"
          :class="promoTemp?.id===p.id ? 'border-primary bg-primary-soft' : 'border-gray-200 bg-white hover:border-green-400'"
          class="w-full flex items-center justify-between gap-3 border rounded-xl px-4 py-3 min-h-11 cursor-pointer transition text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
          <div class="min-w-0">
            <p class="font-bold text-sm text-ink truncate" x-text="p.nama"></p>
            <p class="text-xs text-gray-600 mt-0.5" x-text="syaratPromo(p)"></p>
          </div>
          <div :class="promoTemp?.id===p.id ? 'bg-primary border-primary' : 'border-gray-300 bg-white'"
            class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0">
            <template x-if="promoTemp?.id===p.id">
              <div class="w-2 h-2 rounded-full bg-white"></div>
            </template>
          </div>
        </button>
      </template>
      <template x-if="!loadingPromo && promoError">
        <p class="text-sm text-bahaya font-medium text-center py-6" x-text="promoError"></p>
      </template>
      <template x-if="!loadingPromo && !promoError && promoList.length===0">
        <p class="text-sm text-gray-600 text-center py-6">Tidak ada promo aktif saat ini.</p>
      </template>
    </div>

    <p class="text-xs text-gray-600 mt-3">Satu promo per transaksi.</p>
    <div class="flex gap-3 mt-4">
      <button type="button" @click="terapkanPromo(null)"
        class="flex-1 min-h-11 border border-gray-300 rounded-xl font-semibold text-sm text-ink hover:bg-gray-50 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Tanpa Promo</button>
      <button type="button" @click="terapkanPromo(promoTemp)"
        class="flex-1 min-h-11 bg-primary text-white rounded-xl font-semibold text-sm hover:bg-primary-hover transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Terapkan</button>
    </div>
  </div>
</div>
