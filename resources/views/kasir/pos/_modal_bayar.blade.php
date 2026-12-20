<div x-show="modalBayar" x-cloak @keydown.escape.window="if (modalBayar) tutupModalBayar()"
  role="dialog" aria-modal="true" aria-labelledby="judul-modal-bayar"
  class="fixed inset-0 z-50 flex items-center justify-center p-4">
  <div class="absolute inset-0 bg-green-900/60" @click="tutupModalBayar()" aria-hidden="true"></div>
  <div class="relative bg-white border border-green-200 rounded-2xl shadow-xl w-full max-w-md p-6 max-h-[90dvh] overflow-y-auto">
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
            <input id="pos-member-no-hp" type="tel" inputmode="tel" x-model="memberNoHp"
              @keydown.enter.prevent="cariMember()"
              placeholder="No. HP member, mis. 08xxxxxxxxxx"
              class="flex-1 min-w-0 min-h-11 px-3 rounded-xl border border-gray-300 bg-white text-sm text-ink placeholder:text-gray-500 focus:border-primary focus:ring-1 focus:ring-primary focus:outline-none">
            <button type="button" @click="cariMember()" :disabled="memberLoading"
              class="min-h-11 px-4 rounded-xl bg-primary hover:bg-primary-hover disabled:opacity-60 text-white text-sm font-semibold transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
              <span x-text="memberLoading ? '...' : 'Cari'"></span>
            </button>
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
          <button type="button" @click="lepasMember()"
            class="min-h-11 px-3.5 rounded-xl border border-green-300 bg-white hover:bg-green-50 text-xs font-semibold text-ink transition shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
            Lepas
          </button>
        </div>
      </template>
    </div>

    {{-- Toggle Metode --}}
    <p class="text-xs font-bold text-ink uppercase tracking-wide mb-2">Metode Pembayaran</p>
    <div class="grid grid-cols-2 gap-2.5 mb-5">
      <button type="button" @click="metode='tunai'"
        :aria-pressed="(metode==='tunai').toString()"
        :class="metode==='tunai' ? 'bg-primary-soft border-primary text-primary font-bold ring-1 ring-primary' : 'border-gray-300 text-gray-700 hover:bg-gray-50 font-semibold'"
        class="min-h-11 border rounded-xl text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">Tunai</button>
      <button type="button" @click="metode='qris'"
        :aria-pressed="(metode==='qris').toString()"
        :class="metode==='qris' ? 'bg-primary-soft border-primary text-primary font-bold ring-1 ring-primary' : 'border-gray-300 text-gray-700 hover:bg-gray-50 font-semibold'"
        class="min-h-11 border rounded-xl text-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">QRIS</button>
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
          @foreach(['Uang Pas'=>null, '10K'=>10000, '20K'=>20000, '50K'=>50000, '100K'=>100000] as $lbl=>$val)
          <button type="button" @click="nominal={{ $val === null ? 'total()' : $val }}"
            :class="nominal==={{ $val === null ? 'total()' : $val }} ? 'border-primary bg-primary-soft text-primary font-bold' : 'border-gray-300 bg-white text-ink hover:bg-gray-50 font-semibold'"
            class="min-h-11 border rounded-xl px-3.5 text-xs transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">{{ $lbl }}</button>
          @endforeach
        </div>
        <div class="flex justify-between items-center bg-primary-soft/70 border border-green-200 rounded-xl px-4 py-3 mb-5">
          <span class="text-sm font-medium text-ink">Kembalian</span>
          <span class="font-extrabold text-primary text-lg tabular-nums"
            x-text="nominal >= total() ? `Rp${fmt(nominal - total())}` : '-'"></span>
        </div>
      </div>
    </template>

    {{-- QRIS --}}
    <template x-if="metode==='qris'">
      <div class="text-center mb-5">
        <p class="text-xs font-bold text-ink uppercase tracking-wide mb-3">Kode QRIS</p>
        <div class="inline-flex items-center justify-center border border-green-200 rounded-2xl p-4 bg-white shadow-xs">
          {{-- QR SVG statis sebagai placeholder --}}
          <svg width="160" height="160" viewBox="0 0 160 160" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Kode QRIS 3 Berkah Esteh">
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
        <p class="text-xs font-medium text-gray-600 mt-3">Merchant: 3 Berkah Esteh · <span class="tabular-nums" x-text="invoicePreview"></span></p>
        <p class="text-xs text-gray-600 mt-0.5">Scan dengan aplikasi pembayaran, lalu tekan Selesai.</p>
      </div>
    </template>

    <button type="button" @click="prosesTransaksi()" :disabled="prosesLoading||(metode==='tunai'&&nominal<total())"
      class="w-full min-h-12 bg-primary hover:bg-primary-hover active:bg-green-800 disabled:bg-gray-300 disabled:text-gray-600 disabled:cursor-not-allowed text-white font-bold py-3.5 rounded-xl transition text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
      <span x-text="prosesLoading ? 'Memproses...' : 'Selesai'"></span>
    </button>
    <p x-show="errorPesan" x-text="errorPesan" class="text-bahaya text-xs font-medium text-center mt-2"></p>
  </div>
</div>
