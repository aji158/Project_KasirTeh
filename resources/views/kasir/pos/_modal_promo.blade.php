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
        <button type="button" role="radio" :aria-checked="promoTemp?.id===p.id" @click="promoTemp = p"
          :class="promoTemp?.id===p.id ? 'border-green-500 bg-green-50' : 'border-gray-200'"
          class="w-full flex items-center justify-between border rounded-xl px-4 py-3 min-h-[44px] cursor-pointer hover:border-green-400 transition text-left">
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
        </button>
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
