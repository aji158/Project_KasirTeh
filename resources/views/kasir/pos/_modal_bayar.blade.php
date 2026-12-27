<div x-show="modalBayar" x-cloak @keydown.escape.window="if (modalBayar) tutupModalBayar()"
  role="dialog" aria-modal="true" aria-labelledby="judul-modal-bayar"
  class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4">
  <div x-show="modalBayar"
    x-transition:enter="transition ease-out duration-150"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-120"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="absolute inset-0 bg-green-900/60" @click="tutupModalBayar()" aria-hidden="true"></div>
  <div x-show="modalBayar"
    x-transition:enter="transition ease-out duration-180"
    x-transition:enter-start="opacity-0 scale-95"
    x-transition:enter-end="opacity-100 scale-100"
    x-transition:leave="transition ease-in duration-120"
    x-transition:leave-start="opacity-100 scale-100"
    x-transition:leave-end="opacity-0 scale-95"
    class="relative bg-white border border-green-200 rounded-2xl shadow-xl w-full max-w-4xl max-h-[92dvh] overflow-y-auto md:overflow-hidden flex flex-col">

    {{-- Header Modal --}}
    <div class="px-5 py-3.5 border-b border-gray-200 flex items-center justify-between gap-3 bg-white shrink-0">
      <div class="flex flex-wrap items-baseline gap-x-3 gap-y-0.5 min-w-0">
        <h3 id="judul-modal-bayar" class="font-bold text-lg sm:text-xl text-ink">Pembayaran</h3>
        <span class="text-xs text-gray-600 tabular-nums"
          x-text="`${totalItemKeranjang()} item · Subtotal Rp${fmt(subtotalKeranjang())}`"></span>
      </div>
      <button type="button" @click="tutupModalBayar()" aria-label="Tutup modal pembayaran"
        class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 flex items-center justify-center text-2xl leading-none transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
    </div>

    {{-- Isi Modal 2 Kolom: Kiri Member & Poin, Kanan Total & Metode Pembayaran --}}
    <div class="grid grid-cols-1 md:grid-cols-12 divide-y md:divide-y-0 md:divide-x divide-gray-200 flex-1 min-h-0">

      {{-- KOLOM KIRI: Member & Pilihan Penukaran Poin --}}
      <div class="md:col-span-6 p-4 sm:p-5 bg-gray-50/70 flex flex-col justify-between gap-3 md:overflow-y-auto">
        <div class="space-y-3">
          <div class="flex items-center justify-between gap-2">
            <label for="pos-member-no-hp" class="text-xs font-bold text-ink uppercase tracking-wide">Member (Opsional)</label>
            <span class="text-xs font-semibold text-ink bg-aksen/25 border border-amber-400/60 px-2.5 py-0.5 rounded-md tabular-nums"
              x-text="`Estimasi +${estimasiPoin()} poin`"></span>
          </div>

          {{-- Belum pilih member: Cari nama/no. HP + daftar kilat --}}
          <template x-if="!memberTerpilih">
            <div class="space-y-2.5">
              <div class="flex gap-2">
                <input id="pos-member-no-hp" type="text" x-model="memberNoHp"
                  :disabled="Boolean(transaksiPending)"
                  @input.debounce.300ms="cariMemberOtomatis()"
                  @keydown.enter.prevent="cariMember()"
                  placeholder="Ketik nama atau no. HP member"
                  class="flex-1 min-w-0 min-h-11 px-3.5 rounded-xl border border-gray-300 bg-white disabled:bg-gray-100 text-sm text-ink placeholder:text-gray-500 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none">
                <button type="button" @click="cariMember()" :disabled="memberLoading || Boolean(transaksiPending)"
                  class="min-h-11 px-4 rounded-xl bg-primary hover:bg-primary-hover disabled:opacity-60 text-white text-sm font-semibold transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                  <span x-text="memberLoading ? '...' : 'Cari'"></span>
                </button>
              </div>

              <div x-show="memberHasilCari.length > 0" x-cloak class="space-y-1.5 pt-1">
                <p class="text-xs font-semibold text-gray-600">Pilih member:</p>
                <div class="max-h-48 overflow-y-auto space-y-1.5 pr-0.5">
                  <template x-for="m in memberHasilCari" :key="m.id">
                    <button type="button" @click="pilihMember(m)"
                      class="w-full min-h-11 px-3 py-2 rounded-xl border border-green-200 bg-white hover:bg-primary-soft text-left flex items-center justify-between gap-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                      <span class="min-w-0">
                        <span class="block text-sm font-bold text-ink truncate" x-text="m.nama"></span>
                        <span class="block text-xs text-gray-600 tabular-nums" x-text="m.no_hp"></span>
                      </span>
                      <span class="text-xs font-bold text-primary shrink-0 tabular-nums" x-text="`${fmt(m.poin)} poin`"></span>
                    </button>
                  </template>
                </div>
              </div>

              <p x-show="memberError" x-text="memberError" class="text-xs text-bahaya font-medium"></p>

              <div x-show="memberBelumTerdaftar" x-cloak class="pt-2.5 border-t border-gray-200 space-y-2">
                <p class="text-xs text-gray-700">
                  Nomor <span class="font-semibold text-ink tabular-nums" x-text="memberNoHpNormal"></span> belum terdaftar. Daftar kilat sekarang:
                </p>
                <div class="flex gap-2">
                  <input type="text" x-model="daftarKilatNama" maxlength="100"
                    @keydown.enter.prevent="daftarMemberKilat()"
                    aria-label="Nama member baru"
                    placeholder="Nama member baru"
                    class="flex-1 min-w-0 min-h-11 px-3 rounded-xl border border-gray-300 bg-white text-sm text-ink placeholder:text-gray-500 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none">
                  <button type="button" @click="daftarMemberKilat()" :disabled="daftarKilatLoading"
                    class="min-h-11 px-3.5 rounded-xl bg-primary hover:bg-primary-hover disabled:opacity-60 text-white text-xs font-semibold transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                    <span x-text="daftarKilatLoading ? 'Menyimpan...' : 'Daftar Kilat'"></span>
                  </button>
                </div>
              </div>

              <div x-show="memberHasilCari.length === 0 && !memberBelumTerdaftar && !memberError"
                class="rounded-xl border border-dashed border-green-300 bg-primary-soft/60 p-3.5 text-xs text-gray-700 leading-relaxed">
                <p class="font-semibold text-ink mb-1">Cari dengan nama atau nomor HP</p>
                <p>Ketik minimal 2 huruf nama member untuk memunculkan daftar pilihan langsung. Untuk transaksi tamu biasa, biarkan kosong dan langsung lanjut bayar di sebelah kanan.</p>
              </div>
            </div>
          </template>

          {{-- Member terpilih + 3 mode pilihan poin --}}
          <template x-if="memberTerpilih">
            <div class="space-y-3">
              <div class="bg-primary-soft border border-green-200 rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <p class="text-sm font-bold text-ink truncate" x-text="memberTerpilih.nama"></p>
                  <p class="text-xs text-green-700 tabular-nums"
                    x-text="`${memberTerpilih.no_hp} · Saldo ${fmt(memberTerpilih.poin)} poin`"></p>
                </div>
                <button type="button" @click="lepasMember()" :disabled="Boolean(transaksiPending)"
                  class="min-h-11 px-3.5 rounded-xl border border-green-300 bg-white hover:bg-green-50 disabled:opacity-50 text-xs font-semibold text-ink transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                  Lepas
                </button>
              </div>

              <div class="space-y-2">
                <p class="text-xs font-bold text-ink">Pilihan Poin Member</p>
                <div class="grid grid-cols-3 gap-1.5" role="group" aria-label="Pilihan penggunaan poin member">
                  <button type="button" @click="pilihModeTukarPoin('tidak')" :disabled="Boolean(transaksiPending)"
                    :aria-pressed="(modeTukarPoin === 'tidak').toString()"
                    :class="modeTukarPoin === 'tidak' ? 'bg-primary text-white border-primary font-bold' : 'bg-white text-ink border-gray-300 hover:bg-gray-50 font-semibold'"
                    class="min-h-11 px-2 py-1.5 rounded-xl border text-xs leading-tight disabled:opacity-60 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                    Kumpulkan Dulu
                  </button>
                  <button type="button" @click="pilihModeTukarPoin('potongan')" :disabled="Boolean(transaksiPending)"
                    :aria-pressed="(modeTukarPoin === 'potongan').toString()"
                    :class="modeTukarPoin === 'potongan' ? 'bg-primary text-white border-primary font-bold' : 'bg-white text-ink border-gray-300 hover:bg-gray-50 font-semibold'"
                    class="min-h-11 px-2 py-1.5 rounded-xl border text-xs leading-tight disabled:opacity-60 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                    Potongan Harga
                  </button>
                  <button type="button" @click="pilihModeTukarPoin('hadiah')" :disabled="Boolean(transaksiPending)"
                    :aria-pressed="(modeTukarPoin === 'hadiah').toString()"
                    :class="modeTukarPoin === 'hadiah' ? 'bg-primary text-white border-primary font-bold' : 'bg-white text-ink border-gray-300 hover:bg-gray-50 font-semibold'"
                    class="min-h-11 px-2 py-1.5 rounded-xl border text-xs leading-tight disabled:opacity-60 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                    Menu Gratis
                  </button>
                </div>

                {{-- Panel Kumpulkan Dulu --}}
                <template x-if="modeTukarPoin === 'tidak'">
                  <div class="bg-white border border-gray-200 rounded-xl p-3 text-xs text-gray-700 leading-relaxed">
                    Saldo poin tidak dikurangi. Poin baru dari transaksi ini akan ditambahkan otomatis setelah pembayaran selesai.
                  </div>
                </template>

                {{-- Panel Potongan Harga --}}
                <template x-if="modeTukarPoin === 'potongan'">
                  <div class="bg-white border border-green-200 rounded-xl p-3 space-y-2">
                    <div class="flex items-center justify-between gap-2 text-xs">
                      <span class="font-semibold text-ink">Kelipatan 10 poin = Rp3.000</span>
                      <span class="text-green-700 font-semibold tabular-nums" x-text="`Maks ${fmt(maksPoinPotongan())} poin`"></span>
                    </div>

                    <template x-if="opsiPoinPotongan().length > 0">
                      <div class="space-y-2">
                        <div class="flex flex-wrap gap-1.5">
                          <template x-for="p in opsiPoinPotongan()" :key="p">
                            <button type="button" @click="pilihPoinPotongan(p)" :disabled="Boolean(transaksiPending)"
                              :aria-pressed="(poinDipakai === p).toString()"
                              :class="poinDipakai === p ? 'bg-primary-soft border-primary text-primary font-bold ring-1 ring-primary' : 'bg-white border-gray-300 text-ink hover:bg-gray-50 font-semibold'"
                              class="min-h-11 px-3 rounded-xl border text-xs tabular-nums disabled:opacity-60 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                              <span x-text="`${fmt(p)} poin (-Rp${fmt(p * nilaiTukarPoin)})`"></span>
                            </button>
                          </template>
                        </div>
                        <p x-show="poinDipakai > 0" class="text-xs text-green-800 font-medium tabular-nums"
                          x-text="`Potongan -Rp${fmt(diskonPoin())} · Sisa saldo: ${fmt(Math.max(0, memberTerpilih.poin - poinDipakai))} poin`"></p>
                      </div>
                    </template>

                    <template x-if="opsiPoinPotongan().length === 0">
                      <p class="text-xs text-bahaya font-medium"
                        x-text="memberTerpilih.poin < kelipatanTukarPoin
                          ? `Saldo poin belum cukup (minimal ${kelipatanTukarPoin} poin untuk potongan harga).`
                          : 'Sisa tagihan kurang dari Rp3.000 sehingga belum bisa memakai potongan 10 poin.'"></p>
                    </template>
                  </div>
                </template>

                {{-- Panel Tukar Menu Gratis --}}
                <template x-if="modeTukarPoin === 'hadiah'">
                  <div class="bg-white border border-green-200 rounded-xl p-3 space-y-2">
                    <p class="text-xs font-semibold text-ink">Pilih 1 hadiah menu gratis:</p>

                    <p x-show="hadiahPoinLoading" class="text-xs text-gray-600 py-2">Memuat katalog hadiah poin...</p>

                    <div x-show="hadiahPoinError" class="space-y-2 py-1">
                      <p class="text-xs text-bahaya font-medium" x-text="hadiahPoinError"></p>
                      <button type="button" @click="muatHadiahPoin()"
                        class="min-h-11 px-3 rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-ink transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                        Muat Ulang
                      </button>
                    </div>

                    <p x-show="!hadiahPoinLoading && !hadiahPoinError && hadiahPoinList.length === 0"
                      class="text-xs text-gray-600 py-1">Belum ada katalog hadiah poin aktif.</p>

                    <div x-show="!hadiahPoinLoading && !hadiahPoinError && hadiahPoinList.length > 0"
                      class="max-h-44 overflow-y-auto space-y-1.5 pr-0.5">
                      <template x-for="h in hadiahPoinList" :key="h.id">
                        <button type="button" @click="pilihHadiahPoin(h)"
                          :disabled="Boolean(transaksiPending) || !h.menu?.tersedia || Number(memberTerpilih.poin) < Number(h.poin_dibutuhkan)"
                          :aria-pressed="(hadiahTerpilih?.id === h.id).toString()"
                          :class="hadiahTerpilih?.id === h.id
                            ? 'bg-primary-soft border-primary ring-1 ring-primary'
                            : ((!h.menu?.tersedia || Number(memberTerpilih.poin) < Number(h.poin_dibutuhkan))
                              ? 'bg-gray-50 border-gray-200 opacity-70 cursor-not-allowed'
                              : 'bg-white border-gray-200 hover:bg-primary-soft/60')"
                          class="w-full min-h-11 px-3 py-2 rounded-xl border text-left flex items-center justify-between gap-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                          <span class="min-w-0">
                            <span class="block text-xs sm:text-sm font-bold text-ink truncate" x-text="h.menu?.nama ?? 'Menu'"></span>
                            <span class="block text-xs text-gray-600 tabular-nums"
                              x-text="`Harga normal Rp${fmt(h.menu?.harga ?? 0)}`"></span>
                          </span>
                          <span class="shrink-0 text-right">
                            <span class="block text-xs font-bold text-primary tabular-nums" x-text="`${fmt(h.poin_dibutuhkan)} poin`"></span>
                            <template x-if="!h.menu?.tersedia">
                              <span class="inline-block text-xs font-semibold text-bahaya">Menu habis</span>
                            </template>
                            <template x-if="h.menu?.tersedia && Number(memberTerpilih.poin) < Number(h.poin_dibutuhkan)">
                              <span class="inline-block text-xs font-semibold text-gray-600 tabular-nums"
                                x-text="`Kurang ${fmt(Number(h.poin_dibutuhkan) - Number(memberTerpilih.poin))} poin`"></span>
                            </template>
                          </span>
                        </button>
                      </template>
                    </div>

                    <p x-show="hadiahTerpilih" class="text-xs text-green-800 font-medium tabular-nums"
                      x-text="hadiahTerpilih ? `Hadiah: ${hadiahTerpilih.menu.nama} (-${fmt(hadiahTerpilih.poin_dibutuhkan)} poin) · Sisa saldo: ${fmt(Math.max(0, memberTerpilih.poin - hadiahTerpilih.poin_dibutuhkan))} poin` : ''"></p>
                  </div>
                </template>
              </div>
            </div>
          </template>
        </div>
      </div>

      {{-- KOLOM KANAN: Total Pembayaran, Metode, Nominal/QRIS & Tombol Selesai --}}
      <div class="md:col-span-6 p-4 sm:p-5 bg-white flex flex-col justify-between gap-4">
        <div class="space-y-4">
          {{-- Total Pembayaran + Rincian Diskon --}}
          <div class="bg-primary-soft border border-green-200 rounded-2xl px-4 py-3">
            <div class="flex items-center justify-between gap-2">
              <span class="text-xs font-semibold text-green-800 uppercase tracking-wide">Total Pembayaran</span>
              <span class="text-2xl sm:text-3xl font-extrabold text-primary tabular-nums" x-text="`Rp${fmt(total())}`"></span>
            </div>
            <template x-if="diskonPromo() > 0 || diskonPoin() > 0">
              <div class="mt-2 pt-2 border-t border-green-200/80 space-y-1 text-xs">
                <template x-if="diskonPromo() > 0">
                  <div class="flex items-center justify-between gap-2 text-bahaya font-semibold">
                    <span class="truncate" x-text="promoTerpilih ? promoTerpilih.nama : 'Diskon Promo'"></span>
                    <span class="tabular-nums shrink-0" x-text="`-Rp${fmt(diskonPromo())}`"></span>
                  </div>
                </template>
                <template x-if="diskonPoin() > 0">
                  <div class="flex items-center justify-between gap-2 text-bahaya font-semibold">
                    <span class="truncate"
                      x-text="modeTukarPoin === 'hadiah' && hadiahTerpilih?.menu
                        ? `Hadiah Poin: ${hadiahTerpilih.menu.nama} (${fmt(hadiahTerpilih.poin_dibutuhkan)} poin)`
                        : `Potongan Poin (${fmt(poinDipakai)} poin)`"></span>
                    <span class="tabular-nums shrink-0" x-text="`-Rp${fmt(diskonPoin())}`"></span>
                  </div>
                </template>
              </div>
            </template>
          </div>

          {{-- Toggle Metode --}}
          <div>
            <p class="text-xs font-bold text-ink uppercase tracking-wide mb-2">Metode Pembayaran</p>
            <div class="grid grid-cols-2 gap-2.5">
              <button type="button" @click="metode='tunai'" :disabled="Boolean(transaksiPending)"
                :aria-pressed="(metode==='tunai').toString()"
                :class="metode==='tunai' ? 'bg-primary-soft border-primary text-primary font-bold ring-1 ring-primary' : 'border-gray-300 text-gray-700 hover:bg-gray-50 font-semibold'"
                class="min-h-11 border rounded-xl text-sm disabled:opacity-60 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Tunai</button>
              <button type="button" @click="metode='qris'" :disabled="Boolean(transaksiPending)"
                :aria-pressed="(metode==='qris').toString()"
                :class="metode==='qris' ? 'bg-primary-soft border-primary text-primary font-bold ring-1 ring-primary' : 'border-gray-300 text-gray-700 hover:bg-gray-50 font-semibold'"
                class="min-h-11 border rounded-xl text-sm disabled:opacity-60 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">QRIS</button>
            </div>
          </div>

          {{-- Tunai --}}
          <template x-if="metode==='tunai'">
            <div class="space-y-3">
              <div>
                <label for="pos-nominal-tunai" class="block text-xs font-bold text-ink uppercase tracking-wide mb-1.5">Nominal Diterima</label>
                <div class="flex items-center border-2 rounded-xl px-4 py-2 transition bg-white"
                  :class="nominal>0 ? 'border-primary' : 'border-gray-300'">
                  <span class="text-base font-semibold text-gray-600 mr-2 shrink-0">Rp</span>
                  <input id="pos-nominal-tunai" type="number" x-model.number="nominal" @input="nominal=Number($event.target.value)"
                    class="flex-1 min-w-0 text-right font-extrabold text-2xl outline-none bg-transparent text-ink tabular-nums" placeholder="0" min="0">
                </div>
              </div>

              <div class="flex gap-2 flex-wrap">
                <template x-for="opsi in opsiNominalTunai()" :key="opsi.label">
                  <button type="button" @click="nominal = opsi.nilai"
                    :class="nominal === opsi.nilai ? 'border-primary bg-primary-soft text-primary font-bold' : 'border-gray-300 bg-white text-ink hover:bg-gray-50 font-semibold'"
                    class="min-h-11 border rounded-xl px-3.5 text-xs tabular-nums transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    x-text="opsi.label"></button>
                </template>
              </div>

              <div class="flex justify-between items-center bg-primary-soft/70 border border-green-200 rounded-xl px-4 py-2.5">
                <span class="text-sm font-medium text-ink">Kembalian</span>
                <span class="font-extrabold text-primary text-lg tabular-nums"
                  x-text="nominal >= total() ? `Rp${fmt(nominal - total())}` : '-'"></span>
              </div>
            </div>
          </template>

          {{-- QRIS / Midtrans Snap --}}
          <template x-if="metode==='qris'">
            <div>
              <template x-if="!transaksiPending">
                <div class="bg-primary-soft/70 border border-green-200 rounded-xl p-4 space-y-1.5 text-left">
                  <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-bold text-ink">Pembayaran Midtrans Snap</p>
                    <span class="text-xs font-semibold text-ink bg-aksen/25 border border-amber-400/70 px-2 py-0.5 rounded-md">
                      {{ config('services.midtrans.is_production') ? 'Live' : 'Sandbox' }}
                    </span>
                  </div>
                  <p class="text-xs text-gray-700 leading-relaxed">
                    Popup Midtrans akan terbuka untuk pembayaran QRIS atau dompet digital. Stok bahan dan poin baru dicatat otomatis saat lunas, dan poin ditukar kembali otomatis jika dibatalkan.
                  </p>
                  <p x-show="total() < 1" class="text-xs font-semibold text-bahaya pt-1">
                    Total Rp0 tidak dapat dibayar via Midtrans. Pilih metode Tunai.
                  </p>
                </div>
              </template>

              <template x-if="transaksiPending">
                <div class="border border-amber-400/70 bg-aksen/15 rounded-xl p-4 space-y-3 text-left">
                  <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-bold text-ink tabular-nums" x-text="`#${transaksiPending.nomor_invoice}`"></p>
                    <span class="inline-flex items-center bg-aksen/30 text-ink border border-amber-400/80 text-xs font-semibold px-2.5 py-0.5 rounded-md">Menunggu Pembayaran</span>
                  </div>
                  <p class="text-xs text-ink leading-relaxed"
                    x-text="midtransPesan || 'Selesaikan pembayaran di popup Midtrans, lalu tekan Cek Status Pembayaran.'"></p>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                    <button type="button" @click="bukaSnapUlang()" :disabled="cekStatusLoading || batalLoading"
                      class="min-h-11 px-3.5 rounded-xl border border-green-300 bg-white hover:bg-primary-soft disabled:opacity-60 text-ink text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                      Buka Pembayaran
                    </button>
                    <button type="button" @click="cekStatusMidtrans(false)" :disabled="cekStatusLoading || batalLoading"
                      class="min-h-11 px-3.5 rounded-xl bg-primary hover:bg-primary-hover active:bg-green-800 disabled:opacity-60 text-white text-sm font-bold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                      <span x-text="cekStatusLoading ? 'Memeriksa...' : 'Cek Status'"></span>
                    </button>
                  </div>
                  <button type="button" @click="batalPendingMidtrans()" :disabled="cekStatusLoading || batalLoading"
                    :class="konfirmasiBatalQris ? 'bg-bahaya text-white border-bahaya' : 'bg-white text-bahaya border-red-200 hover:bg-red-50'"
                    class="w-full min-h-11 px-3.5 rounded-xl border text-xs font-semibold disabled:opacity-60 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                    <span x-text="batalLoading ? 'Membatalkan...' : (konfirmasiBatalQris ? 'Ketuk Lagi untuk Batalkan QRIS' : 'Batalkan QRIS (Ganti Metode)')"></span>
                  </button>
                </div>
              </template>
            </div>
          </template>
        </div>

        {{-- Tombol Utama --}}
        <div class="pt-1">
          <template x-if="!transaksiPending">
            <button type="button" @click="prosesTransaksi()" :disabled="prosesLoading||penukaranBelumLengkap()||(metode==='tunai'&&nominal<total())||(metode==='qris'&&total()<1)"
              class="w-full min-h-12 bg-primary hover:bg-primary-hover active:bg-green-800 disabled:bg-gray-300 disabled:text-gray-600 disabled:cursor-not-allowed text-white font-bold py-3.5 rounded-xl transition text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
              <span x-text="prosesLoading ? 'Memproses...' : (metode==='qris' ? 'Bayar via Midtrans' : 'Selesai')"></span>
            </button>
          </template>
          <p x-show="errorPesan" x-text="errorPesan" class="text-bahaya text-xs font-medium text-center mt-2"></p>
        </div>
      </div>
    </div>
  </div>
</div>
