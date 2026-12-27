<div x-show="modalSukses" x-cloak role="dialog" aria-modal="true" aria-labelledby="judul-modal-sukses"
  class="struk-modal-bungkus fixed inset-0 z-50 flex items-center justify-center p-4">
  <div x-show="modalSukses"
    x-transition:enter="transition ease-out duration-150"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-120"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="struk-tanpa-cetak absolute inset-0 bg-green-900/60" aria-hidden="true"></div>
  <div x-show="modalSukses"
    x-transition:enter="transition ease-out duration-180"
    x-transition:enter-start="opacity-0 scale-95"
    x-transition:enter-end="opacity-100 scale-100"
    x-transition:leave="transition ease-in duration-120"
    x-transition:leave-start="opacity-100 scale-100"
    x-transition:leave-end="opacity-0 scale-95"
    class="struk-cetak relative bg-white border border-green-200 rounded-2xl shadow-xl w-full max-w-md p-6 text-center max-h-[92dvh] overflow-y-auto print:border-0 print:max-h-none print:overflow-visible">
    <div class="hidden print:block text-center border-b border-dashed border-gray-400 pb-2 mb-3">
      <img
        src="{{ asset('images/logo-monokrom.svg') }}"
        alt="Logo 3 Berkah Esteh Desa dan Kletikan"
        width="160"
        height="60"
        class="mx-auto mb-1.5 w-40 h-auto object-contain"
      >
      <p class="text-xs text-gray-600">Pendowoharjo, Sewon, Bantul</p>
    </div>

    <div class="struk-tanpa-cetak pos-anim-sukses w-14 h-14 bg-primary-soft border border-green-200 rounded-full flex items-center justify-center mx-auto mb-3" aria-hidden="true">
      <svg class="w-7 h-7 text-primary" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
      </svg>
    </div>
    <h3 id="judul-modal-sukses" class="font-bold text-xl text-ink mb-0.5 print:text-base">Transaksi Berhasil!</h3>
    <p class="text-xs text-gray-600 mb-4 print:mb-3 tabular-nums" x-text="hasilTransaksi ? `#${hasilTransaksi.nomor_invoice} · ${jamSekarang}` : ''"></p>

    <div class="text-left space-y-1.5 mb-4 bg-gray-50/80 border border-gray-200 rounded-xl p-3.5 print:bg-white print:border-0 print:p-0">
      <template x-for="d in hasilTransaksi?.detail ?? []" :key="d.id">
        <div class="flex justify-between gap-2 text-sm text-ink">
          <span x-text="`${d.nama_menu} x${d.jumlah}`"></span>
          <span class="tabular-nums font-medium shrink-0" x-text="`Rp${fmt(d.subtotal)}`"></span>
        </div>
      </template>
      <div class="border-t border-dashed border-gray-300 pt-2.5 mt-2.5 space-y-1">
        <div class="flex justify-between text-sm text-gray-600">
          <span>Subtotal</span><span class="tabular-nums" x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.subtotal)}` : ''"></span>
        </div>
        <template x-if="Math.max(0, (hasilTransaksi?.total_diskon ?? 0) - (hasilTransaksi?.diskon_poin ?? 0)) > 0">
          <div class="flex justify-between text-sm font-medium text-bahaya">
            <span x-text="hasilTransaksi?.promo ? hasilTransaksi.promo.nama : 'Diskon Promo'"></span>
            <span class="tabular-nums" x-text="`-Rp${fmt(Math.max(0, (hasilTransaksi?.total_diskon ?? 0) - (hasilTransaksi?.diskon_poin ?? 0)))}`"></span>
          </div>
        </template>
        <template x-if="(hasilTransaksi?.diskon_poin ?? 0) > 0">
          <div class="flex justify-between text-sm font-medium text-bahaya">
            <span x-text="hasilTransaksi?.hadiah_poin?.menu?.nama ? `Hadiah Poin (${hasilTransaksi.hadiah_poin.menu.nama})` : `Potongan Poin (${fmt(hasilTransaksi?.poin_dipakai ?? 0)} poin)`"></span>
            <span class="tabular-nums" x-text="`-Rp${fmt(hasilTransaksi.diskon_poin)}`"></span>
          </div>
        </template>
        <div class="flex justify-between font-extrabold text-base text-ink pt-1">
          <span>Total</span><span class="text-primary tabular-nums" x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.total_bayar)}` : ''"></span>
        </div>
        <template x-if="hasilTransaksi?.metode_pembayaran==='tunai'">
          <div class="pt-1 space-y-0.5">
            <div class="flex justify-between text-sm text-gray-600">
              <span>Bayar (Tunai)</span><span class="tabular-nums" x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.jumlah_dibayar)}` : ''"></span>
            </div>
            <div class="flex justify-between text-sm font-semibold text-primary">
              <span>Kembalian</span><span class="tabular-nums" x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.kembalian)}` : ''"></span>
            </div>
          </div>
        </template>
        <template x-if="hasilTransaksi?.metode_pembayaran && hasilTransaksi?.metode_pembayaran !== 'tunai'">
          <div class="flex justify-between text-sm text-gray-600 pt-1">
            <span>Metode</span><span class="uppercase font-semibold text-ink" x-text="hasilTransaksi.metode_pembayaran"></span>
          </div>
        </template>
      </div>
    </div>

    <template x-if="hasilTransaksi?.member">
      <div class="bg-primary-soft border border-green-200 rounded-xl px-4 py-2.5 text-left text-xs text-ink mb-3">
        <div class="flex items-center justify-between gap-2 flex-wrap">
          <span class="font-bold" x-text="hasilTransaksi.member.nama"></span>
          <div class="flex items-center gap-1.5">
            <template x-if="poinDipakaiHasil > 0">
              <span class="bg-red-50 text-bahaya border border-red-200 font-bold px-2 py-0.5 rounded-md tabular-nums"
                x-text="`-${fmt(poinDipakaiHasil)} poin`"></span>
            </template>
            <span class="bg-aksen text-ink font-bold px-2 py-0.5 rounded-md tabular-nums"
              x-text="poinDidapat > 0 ? `+${fmt(poinDidapat)} poin` : '+0 poin'"></span>
          </div>
        </div>
        <p class="text-green-700 mt-0.5 tabular-nums"
          x-text="`Saldo poin sekarang: ${fmt(hasilTransaksi.member.poin)} poin`"></p>
      </div>
    </template>

    <div class="struk-tanpa-cetak bg-primary-soft border border-green-200 rounded-xl px-4 py-2 text-xs font-medium text-green-800 mb-4">Bukti transaksi tersimpan otomatis</div>

    <div class="struk-tanpa-cetak grid grid-cols-2 gap-2.5 mb-2.5">
      <button type="button" @click="cetakStruk()"
        class="min-h-11 px-3 py-2.5 rounded-xl border border-green-300 bg-primary-soft hover:bg-green-100 text-ink font-semibold text-sm cursor-pointer transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
        Cetak Struk
      </button>
      <button type="button" @click="salinStruk()"
        class="min-h-11 px-3 py-2.5 rounded-xl border border-green-300 bg-primary-soft hover:bg-green-100 text-ink font-semibold text-sm cursor-pointer transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        x-text="strukDisalin ? 'Tersalin' : 'Salin Struk'">
      </button>
    </div>

    <button type="button" @click="transaksiBaruReset()"
      class="struk-tanpa-cetak w-full min-h-12 bg-primary hover:bg-primary-hover active:bg-green-800 text-white font-bold py-3.5 rounded-xl cursor-pointer transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
      Transaksi Baru
    </button>
  </div>
</div>
