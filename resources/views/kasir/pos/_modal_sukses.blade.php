<div x-show="modalSukses" x-cloak class="struk-modal-bungkus fixed inset-0 z-50 flex items-center justify-center">
  <div class="struk-tanpa-cetak absolute inset-0 bg-black/40"></div>
  <div class="struk-cetak relative bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 p-6 text-center">
    <div class="hidden print:block text-center border-b border-dashed border-gray-400 pb-2 mb-3">
      <p class="font-bold text-sm">3 Berkah Esteh Desa dan Kletikan</p>
      <p class="text-xs text-gray-600">Pendowoharjo, Sewon, Bantul</p>
    </div>

    <div class="struk-tanpa-cetak w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
      <svg class="w-8 h-8 text-green-600" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
      </svg>
    </div>
    <h3 class="font-bold text-xl mb-1 print:text-base">Transaksi Berhasil!</h3>
    <p class="text-xs text-gray-500 mb-5 print:mb-3" x-text="hasilTransaksi ? `#${hasilTransaksi.nomor_invoice} · ${jamSekarang}` : ''"></p>

    <div class="text-left space-y-1 mb-4">
      <template x-for="d in hasilTransaksi?.detail ?? []" :key="d.id">
        <div class="flex justify-between text-sm">
          <span x-text="`${d.nama_menu} x${d.jumlah}`"></span>
          <span class="tabular-nums" x-text="`Rp${fmt(d.subtotal)}`"></span>
        </div>
      </template>
      <div class="border-t border-gray-100 pt-2 mt-2 space-y-1">
        <div class="flex justify-between text-sm text-gray-500">
          <span>Subtotal</span><span class="tabular-nums" x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.subtotal)}` : ''"></span>
        </div>
        <template x-if="hasilTransaksi?.total_diskon > 0">
          <div class="flex justify-between text-sm">
            <span class="text-red-500" x-text="hasilTransaksi?.promo ? hasilTransaksi.promo.nama : 'Diskon'"></span>
            <span class="text-red-500 tabular-nums" x-text="hasilTransaksi ? `-Rp${fmt(hasilTransaksi.total_diskon)}` : ''"></span>
          </div>
        </template>
        <div class="flex justify-between font-bold text-base">
          <span>Total</span><span class="tabular-nums" x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.total_bayar)}` : ''"></span>
        </div>
        <template x-if="hasilTransaksi?.metode_pembayaran==='tunai'">
          <div>
            <div class="flex justify-between text-sm text-gray-500">
              <span>Bayar (Tunai)</span><span class="tabular-nums" x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.jumlah_dibayar)}` : ''"></span>
            </div>
            <div class="flex justify-between text-sm text-green-600">
              <span>Kembalian</span><span class="tabular-nums" x-text="hasilTransaksi ? `Rp${fmt(hasilTransaksi.kembalian)}` : ''"></span>
            </div>
          </div>
        </template>
        <template x-if="hasilTransaksi?.metode_pembayaran && hasilTransaksi?.metode_pembayaran !== 'tunai'">
          <div class="flex justify-between text-sm text-gray-500">
            <span>Metode</span><span class="uppercase" x-text="hasilTransaksi.metode_pembayaran"></span>
          </div>
        </template>
      </div>
    </div>

    <template x-if="hasilTransaksi?.member">
      <div class="bg-primary-soft border border-green-200 rounded-xl px-4 py-2.5 text-left text-xs text-ink mb-3">
        <div class="flex items-center justify-between gap-2">
          <span class="font-bold" x-text="hasilTransaksi.member.nama"></span>
          <span class="bg-aksen text-ink font-bold px-2 py-0.5 rounded-md tabular-nums"
            x-text="poinDidapat > 0 ? `+${fmt(poinDidapat)} poin` : '+0 poin'"></span>
        </div>
        <p class="text-green-700 mt-0.5 tabular-nums"
          x-text="`Saldo poin sekarang: ${fmt(hasilTransaksi.member.poin)} poin`"></p>
      </div>
    </template>

    <div class="struk-tanpa-cetak bg-primary-soft rounded-xl px-4 py-2 text-xs text-green-700 mb-4">Bukti transaksi tersimpan otomatis</div>

    <div class="struk-tanpa-cetak grid grid-cols-2 gap-2.5 mb-2.5">
      <button type="button" @click="cetakStruk()"
        class="min-h-[44px] px-3 py-2.5 rounded-xl border border-green-300 bg-primary-soft hover:bg-green-100 text-ink font-semibold text-sm cursor-pointer transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
        Cetak Struk
      </button>
      <button type="button" @click="salinStruk()"
        class="min-h-[44px] px-3 py-2.5 rounded-xl border border-green-300 bg-primary-soft hover:bg-green-100 text-ink font-semibold text-sm cursor-pointer transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        x-text="strukDisalin ? 'Tersalin' : 'Salin Struk'">
      </button>
    </div>

    <button type="button" @click="transaksiBaruReset()"
      class="struk-tanpa-cetak w-full min-h-[48px] bg-primary hover:bg-primary-hover text-white font-bold py-3.5 rounded-2xl cursor-pointer transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
      Transaksi Baru
    </button>
  </div>
</div>
