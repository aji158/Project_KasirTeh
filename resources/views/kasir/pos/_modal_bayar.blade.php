<div x-show="modalBayar" x-cloak @keydown.escape.window="if (modalBayar) tutupModalBayar()"
  role="dialog" aria-modal="true" aria-labelledby="judul-modal-bayar"
  class="fixed inset-0 z-50 flex items-center justify-center p-4">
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
    class="relative bg-white border border-green-200 rounded-2xl shadow-xl w-full max-w-md p-6 max-h-[90dvh] overflow-y-auto">
    <div class="flex items-center justify-between gap-3 mb-4">
      <h3 id="judul-modal-bayar" class="font-bold text-xl text-ink">Pembayaran</h3>
      <button type="button" @click="tutupModalBayar()" aria-label="Tutup modal pembayaran"
        class="w-11 h-11 -mr-2 rounded-xl text-gray-600 hover:bg-gray-100 flex items-center justify-center text-2xl leading-none transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">&times;</button>
    </div>

    <div class="bg-primary-soft border border-green-200 rounded-2xl px-4 py-3 mb-4 flex items-center justify-between gap-2">
      <span class="text-xs font-semibold text-green-800 uppercase tracking-wide">Total Pembayaran</span>
      <span class="text-2xl sm:text-3xl font-extrabold text-primary tabular-nums" x-text="`Rp${fmt(total())}`"></span>
    </div>

    {{-- Member Opsional --}}
    <div class="mb-5 p-3.5 rounded-2xl border border-green-200/80 bg-gray-50">
      <div class="flex items-center justify-between gap-2 mb-2">
        <label for="pos-member-no-hp" class="text-xs font-bold text-ink uppercase tracking-wide">Member (Opsional)</label>
        <span class="text-xs font-semibold text-ink bg-aksen/25 border border-amber-400/60 px-2 py-0.5 rounded-md tabular-nums" x-text="`Estimasi +${estimasiPoin()} poin`"></span>
      </div>

      <template x-if="!memberTerpilih">
        <div class="space-y-2.5">
          <div class="flex gap-2">
            <input id="pos-member-no-hp" type="text" x-model="memberNoHp"
              :disabled="Boolean(transaksiPending)"
              @input.debounce.300ms="cariMemberOtomatis()"
              @keydown.enter.prevent="cariMember()"
              placeholder="Cari nama atau no. HP member"
              class="flex-1 min-w-0 min-h-11 px-3 rounded-xl border border-gray-300 bg-white disabled:bg-gray-100 text-sm text-ink placeholder:text-gray-500 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none">
            <button type="button" @click="cariMember()" :disabled="memberLoading || Boolean(transaksiPending)"
              class="min-h-11 px-4 rounded-xl bg-primary hover:bg-primary-hover disabled:opacity-60 text-white text-sm font-semibold transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
              <span x-text="memberLoading ? '...' : 'Cari'"></span>
            </button>
          </div>

          <div x-show="memberHasilCari.length > 0" x-cloak class="space-y-1.5 pt-1">
            <p class="text-[11px] font-semibold text-gray-600">Pilih member:</p>
            <div class="max-h-44 overflow-y-auto space-y-1.5">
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
        </div>
      </template>

      <template x-if="memberTerpilih">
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
      </template>
    </div>

    {{-- Toggle Metode --}}
    <p class="text-xs font-bold text-ink uppercase tracking-wide mb-2">Metode Pembayaran</p>
    <div class="grid grid-cols-2 gap-2.5 mb-5">
      <button type="button" @click="metode='tunai'" :disabled="Boolean(transaksiPending)"
        :aria-pressed="(metode==='tunai').toString()"
        :class="metode==='tunai' ? 'bg-primary-soft border-primary text-primary font-bold ring-1 ring-primary' : 'border-gray-300 text-gray-700 hover:bg-gray-50 font-semibold'"
        class="min-h-11 border rounded-xl text-sm disabled:opacity-60 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Tunai</button>
      <button type="button" @click="metode='qris'" :disabled="Boolean(transaksiPending)"
        :aria-pressed="(metode==='qris').toString()"
        :class="metode==='qris' ? 'bg-primary-soft border-primary text-primary font-bold ring-1 ring-primary' : 'border-gray-300 text-gray-700 hover:bg-gray-50 font-semibold'"
        class="min-h-11 border rounded-xl text-sm disabled:opacity-60 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">QRIS</button>
    </div>

    {{-- Tunai --}}
    <template x-if="metode==='tunai'">
      <div>
        <label for="pos-nominal-tunai" class="block text-xs font-bold text-ink uppercase tracking-wide mb-2">Nominal Diterima</label>
        <div class="flex items-center border-2 rounded-xl px-4 py-2.5 mb-3 transition bg-white"
          :class="nominal>0 ? 'border-primary' : 'border-gray-300'">
          <span class="text-base font-semibold text-gray-600 mr-2 shrink-0">Rp</span>
          <input id="pos-nominal-tunai" type="number" x-model.number="nominal" @input="nominal=Number($event.target.value)"
            class="flex-1 min-w-0 text-right font-extrabold text-2xl outline-none bg-transparent text-ink tabular-nums" placeholder="0" min="0">
        </div>
        <div class="flex gap-2 flex-wrap mb-4">
          <template x-for="opsi in opsiNominalTunai()" :key="opsi.label">
            <button type="button" @click="nominal = opsi.nilai"
              :class="nominal === opsi.nilai ? 'border-primary bg-primary-soft text-primary font-bold' : 'border-gray-300 bg-white text-ink hover:bg-gray-50 font-semibold'"
              class="min-h-11 border rounded-xl px-3.5 text-xs tabular-nums transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
              x-text="opsi.label"></button>
          </template>
        </div>
        <div class="flex justify-between items-center bg-primary-soft/70 border border-green-200 rounded-xl px-4 py-3 mb-5">
          <span class="text-sm font-medium text-ink">Kembalian</span>
          <span class="font-extrabold text-primary text-lg tabular-nums"
            x-text="nominal >= total() ? `Rp${fmt(nominal - total())}` : '-'"></span>
        </div>
      </div>
    </template>

    {{-- QRIS / Midtrans Snap --}}
    <template x-if="metode==='qris'">
      <div class="mb-5">
        <template x-if="!transaksiPending">
          <div class="bg-primary-soft/70 border border-green-200 rounded-xl p-4 space-y-1.5 text-left">
            <div class="flex items-center justify-between gap-2">
              <p class="text-sm font-bold text-ink">Pembayaran Midtrans Snap</p>
              <span class="text-xs font-semibold text-ink bg-aksen/25 border border-amber-400/70 px-2 py-0.5 rounded-md">
                {{ config('services.midtrans.is_production') ? 'Live' : 'Sandbox' }}
              </span>
            </div>
            <p class="text-xs text-gray-700 leading-relaxed">
              Popup Midtrans akan terbuka untuk pembayaran QRIS atau dompet digital. Stok bahan dan poin member dicatat otomatis setelah pembayaran terkonfirmasi lunas.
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

    <template x-if="!transaksiPending">
      <button type="button" @click="prosesTransaksi()" :disabled="prosesLoading||(metode==='tunai'&&nominal<total())||(metode==='qris'&&total()<1)"
        class="w-full min-h-12 bg-primary hover:bg-primary-hover active:bg-green-800 disabled:bg-gray-300 disabled:text-gray-600 disabled:cursor-not-allowed text-white font-bold py-3.5 rounded-xl transition text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
        <span x-text="prosesLoading ? 'Memproses...' : (metode==='qris' ? 'Bayar via Midtrans' : 'Selesai')"></span>
      </button>
    </template>
    <p x-show="errorPesan" x-text="errorPesan" class="text-bahaya text-xs font-medium text-center mt-2"></p>
  </div>
</div>
