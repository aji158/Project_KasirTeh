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

    <div class="bg-green-50 rounded-xl px-4 py-2 text-xs text-green-600 mb-4">Bukti transaksi tersimpan otomatis</div>
    <button @click="transaksiBaruReset()"
      class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3.5 rounded-2xl transition">
      Transaksi Baru
    </button>
  </div>
</div>
