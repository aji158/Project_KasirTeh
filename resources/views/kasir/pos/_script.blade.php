@php
  $menuTerkini = $menu->map(fn ($m) => ['id' => $m->id, 'nama' => $m->nama, 'kategori' => $m->kategori, 'harga' => $m->harga, 'tersedia' => (bool) $m->tersedia])->values();
@endphp
<script>
function pos() {
  return {
    kategori: 'semua',
    cariMenu: '',
    keranjang: [],
    keranjangPop: false,
    keranjangPopTimer: null,
    promoTerpilih: null,
    promoTemp: null,
    promoList: [],
    promoError: '',
    loadingPromo: false,
    modalPromo: false,
    modalBayar: false,
    modalSukses: false,
    metode: 'tunai',
    nominal: 0,
    errorPesan: '',
    prosesLoading: false,
    transaksiPending: null,
    cekStatusLoading: false,
    batalLoading: false,
    konfirmasiBatalQris: false,
    konfirmasiBatalTimer: null,
    pollTimer: null,
    midtransPesan: '',
    hasilTransaksi: null,
    poinDidapat: 0,
    poinDipakaiHasil: 0,
    memberNoHp: '',
    memberNoHpNormal: '',
    memberTerpilih: null,
    memberHasilCari: [],
    memberLoading: false,
    memberError: '',
    memberBelumTerdaftar: false,
    daftarKilatNama: '',
    daftarKilatLoading: false,
    modeTukarPoin: 'tidak',
    poinDipakai: 0,
    hadiahPoinList: [],
    hadiahPoinLoading: false,
    hadiahPoinError: '',
    hadiahTerpilih: null,
    nilaiTukarPoin: {{ \App\Models\Member::NILAI_TUKAR_POIN }},
    kelipatanTukarPoin: {{ \App\Models\Member::KELIPATAN_TUKAR_POIN }},
    invoicePreview: '',
    jamSekarang: '',
    strukDisalin: false,
    strukDisalinTimer: null,
    konfirmasiKosong: false,
    daftarScrolled: false,
    toast: null,
    toastTimer: null,
    menuTerkini: @json($menuTerkini),

    fmt(n) { return Number(n).toLocaleString('id-ID'); },
    fmtTanggal(s) {
      const bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
      const [y, m, d] = s.split('-');
      return `${parseInt(d)} ${bulan[parseInt(m) - 1]} ${y}`;
    },

    init() {
      this.pulihkanKeranjang();
      this.$watch('keranjang', () => this.simpanKeranjang());
      this.$watch('promoTerpilih', () => this.simpanKeranjang());
    },

    kunciKeranjang() { return 'keranjang_' + {{ auth()->id() }}; },
    simpanKeranjang() {
      try {
        if (this.keranjang.length === 0) { localStorage.removeItem(this.kunciKeranjang()); return; }
        localStorage.setItem(this.kunciKeranjang(), JSON.stringify({
          tanggal: new Date().toDateString(),
          keranjang: this.keranjang,
          promoId: this.promoTerpilih?.id ?? null,
        }));
      } catch (e) {}
    },
    hapusSimpanan() {
      try { localStorage.removeItem(this.kunciKeranjang()); } catch (e) {}
    },
    async pulihkanKeranjang() {
      let data = null;
      try {
        data = JSON.parse(localStorage.getItem(this.kunciKeranjang()) || 'null');
      } catch (e) { return; }
      if (!data || data.tanggal !== new Date().toDateString() || !Array.isArray(data.keranjang)) return;

      this.keranjang = data.keranjang.map(i => {
        const m = this.menuTerkini.find(x => x.id === i.id);
        return m && m.tersedia ? { id: m.id, nama: m.nama, harga: m.harga, jumlah: i.jumlah } : null;
      }).filter(Boolean);

      if (data.promoId) {
        try {
          const r = await fetch('{{ route("kasir.promos") }}');
          const daftar = await r.json();
          const p = daftar.find(x => x.id === data.promoId);
          if (p && !this.kekuranganPromo(p)) this.promoTerpilih = p;
        } catch (e) {}
      }
      this.hitungDiskon();
    },

    tampilToast(pesan, jenis = 'sukses') {
      clearTimeout(this.toastTimer);
      this.toast = { pesan, jenis };
      this.toastTimer = setTimeout(() => { this.toast = null; }, 3000);
    },
    kekuranganPromo(p) {
      const totalItem = this.keranjang.reduce((s, i) => s + i.jumlah, 0);
      if (p.min_total_belanja && this.subtotalKeranjang() < p.min_total_belanja)
        return `Kurang Rp${this.fmt(p.min_total_belanja - this.subtotalKeranjang())} dari minimal belanja`;
      if (p.min_jumlah_item && totalItem < p.min_jumlah_item)
        return `Kurang ${p.min_jumlah_item - totalItem} item (minimal ${p.min_jumlah_item} item)`;
      return null;
    },

    jumlahDi(id) {
      const item = this.keranjang.find(i => i.id === id);
      return item ? item.jumlah : 0;
    },
    kosongkan() {
      // konfirmasi dua ketukan tanpa alert; label "Yakin?" kembali normal setelah 3 detik
      if (!this.konfirmasiKosong) {
        this.konfirmasiKosong = true;
        setTimeout(() => { this.konfirmasiKosong = false; }, 3000);
        return;
      }
      this.keranjang = [];
      this.promoTerpilih = null;
      this.promoTemp = null;
      this.konfirmasiKosong = false;
      this.hapusSimpanan();
    },

    totalItemKeranjang() {
      return this.keranjang.reduce((s, i) => s + i.jumlah, 0);
    },
    cocokCari(nama) {
      const q = (this.cariMenu || '').trim().toLowerCase();
      return q === '' || String(nama || '').toLowerCase().includes(q);
    },
    grupCocok(daftarNama) {
      const q = (this.cariMenu || '').trim().toLowerCase();
      if (q === '') return true;
      return (daftarNama || []).some(n => String(n).toLowerCase().includes(q));
    },
    jumlahHasilCari() {
      const q = (this.cariMenu || '').trim().toLowerCase();
      return this.menuTerkini.filter(m =>
        (this.kategori === 'semua' || m.kategori === this.kategori)
        && (q === '' || m.nama.toLowerCase().includes(q))
      ).length;
    },
    tanganiShortcut(e) {
      const tag = (e.target?.tagName || '').toLowerCase();
      const sedangKetik = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable;
      if (this.modalBayar || this.modalPromo || this.modalSukses) return;

      if (e.key === '/' && !sedangKetik && !e.ctrlKey && !e.metaKey && !e.altKey) {
        e.preventDefault();
        this.$refs.inputCari?.focus();
      } else if (e.key === 'F9') {
        e.preventDefault();
        if (this.keranjang.length > 0) this.bukaModalBayar();
      }
    },
    lihatPesananMobile() {
      document.getElementById('panel-pesanan')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    tambah(id, nama, harga) {
      const ada = this.keranjang.find(i => i.id === id);
      ada ? ada.jumlah++ : this.keranjang.push({ id, nama, harga, jumlah: 1 });
      this.keranjangPop = true;
      clearTimeout(this.keranjangPopTimer);
      this.keranjangPopTimer = setTimeout(() => { this.keranjangPop = false; }, 160);
      if (this.promoTerpilih) this.hitungDiskon();
    },
    kurang(id) {
      const idx = this.keranjang.findIndex(i => i.id === id);
      if (idx < 0) return;
      this.keranjang[idx].jumlah > 1 ? this.keranjang[idx].jumlah-- : this.keranjang.splice(idx, 1);
      if (this.keranjang.length === 0) this.promoTerpilih = null;
      if (this.promoTerpilih) this.hitungDiskon();
    },

    subtotalKeranjang() { return this.keranjang.reduce((s, i) => s + i.harga * i.jumlah, 0); },
    hadiahMenuAktif() {
      if (this.modeTukarPoin !== 'hadiah' || !this.hadiahTerpilih?.menu) return null;
      return this.hadiahTerpilih.menu;
    },
    hadiahTambahan() {
      const m = this.hadiahMenuAktif();
      if (!m) return null;
      return this.keranjang.some(i => i.id === m.id) ? null : m;
    },
    subtotalBerbayar() {
      const m = this.hadiahMenuAktif();
      if (!m) return this.subtotalKeranjang();
      const ada = this.keranjang.some(i => i.id === m.id);
      return ada ? Math.max(0, this.subtotalKeranjang() - parseInt(m.harga)) : this.subtotalKeranjang();
    },
    itemGratisTambahan() {
      const p = this.promoTerpilih;
      if (!p || p.jenis !== 'gratis_item' || !p.menu_gratis) return null;
      const qtyAda = this.keranjang
        .filter(i => i.id === p.menu_gratis.id)
        .reduce((s, i) => s + i.jumlah, 0);
      const hadiahMenu = this.hadiahMenuAktif();
      const butuhQty = (hadiahMenu && hadiahMenu.id === p.menu_gratis.id) ? 2 : 1;
      return qtyAda < butuhQty ? p.menu_gratis : null;
    },
    subtotal() {
      const bonusPromo = this.itemGratisTambahan();
      const bonusHadiah = this.hadiahTambahan();
      return this.subtotalKeranjang()
        + (bonusPromo ? parseInt(bonusPromo.harga) : 0)
        + (bonusHadiah ? parseInt(bonusHadiah.harga) : 0);
    },
    diskonPromo() {
      if (!this.promoTerpilih) return 0;
      const p = this.promoTerpilih;
      const basis = this.subtotalBerbayar();
      if (p.jenis === 'persentase') return Math.round(basis * p.nilai / 100);
      if (p.jenis === 'nominal') {
        if (p.min_total_belanja && basis < p.min_total_belanja) return 0;
        return Math.min(parseInt(p.nilai), basis);
      }
      if (p.jenis === 'gratis_item') return p.menu_gratis ? parseInt(p.menu_gratis.harga) : 0;
      return 0;
    },
    tagihanSetelahPromo() {
      return Math.max(0, this.subtotal() - this.diskonPromo());
    },
    maksPoinPotongan() {
      if (!this.memberTerpilih) return 0;
      const saldo = Number(this.memberTerpilih.poin ?? 0);
      const step = this.kelipatanTukarPoin;
      const minRp = step * this.nilaiTukarPoin;
      const tagihan = this.tagihanSetelahPromo();
      if (saldo < step || tagihan < minRp) return 0;
      return Math.min(Math.floor(saldo / step) * step, Math.floor(tagihan / minRp) * step);
    },
    opsiPoinPotongan() {
      const maks = this.maksPoinPotongan();
      if (maks < this.kelipatanTukarPoin) return [];
      const kandidat = [10, 20, 30, 50].filter(v => v <= maks);
      if (!kandidat.includes(maks)) kandidat.push(maks);
      return kandidat;
    },
    diskonPoin() {
      if (!this.memberTerpilih) return 0;
      if (this.modeTukarPoin === 'potongan') return Math.max(0, Number(this.poinDipakai || 0)) * this.nilaiTukarPoin;
      if (this.modeTukarPoin === 'hadiah' && this.hadiahTerpilih?.menu) return parseInt(this.hadiahTerpilih.menu.harga);
      return 0;
    },
    poinTerpakaiSekarang() {
      if (!this.memberTerpilih) return 0;
      if (this.modeTukarPoin === 'potongan') return Math.max(0, Number(this.poinDipakai || 0));
      if (this.modeTukarPoin === 'hadiah' && this.hadiahTerpilih) return Number(this.hadiahTerpilih.poin_dibutuhkan || 0);
      return 0;
    },
    diskon() { return Math.min(this.subtotal(), this.diskonPromo() + this.diskonPoin()); },
    total() { return Math.max(0, this.subtotal() - this.diskon()); },
    penukaranBelumLengkap() {
      if (!this.memberTerpilih) return false;
      if (this.modeTukarPoin === 'potongan') {
        const maks = this.maksPoinPotongan();
        return this.poinDipakai < this.kelipatanTukarPoin || this.poinDipakai > maks;
      }
      if (this.modeTukarPoin === 'hadiah') return !this.hadiahTerpilih;
      return false;
    },
    opsiNominalTunai() {
      const tot = this.total();
      const daftar = [{ label: 'Uang Pas', nilai: tot }];
      const pecahan = [5000, 10000, 15000, 20000, 25000, 30000, 50000, 100000];
      let tambah = 0;
      for (const p of pecahan) {
        if (p > tot) {
          daftar.push({ label: `${p / 1000}K`, nilai: p });
          tambah++;
          if (tambah >= 4) break;
        }
      }
      return daftar;
    },
    estimasiPoin() { return Math.floor(this.total() / {{ \App\Models\Member::RUPIAH_PER_POIN }}); },

    resetPenukaranPoin() {
      this.modeTukarPoin = 'tidak';
      this.poinDipakai = 0;
      this.hadiahTerpilih = null;
    },
    pilihModeTukarPoin(mode) {
      if (this.transaksiPending) return;
      this.modeTukarPoin = mode;
      this.errorPesan = '';
      if (mode === 'tidak') {
        this.poinDipakai = 0;
        this.hadiahTerpilih = null;
      } else if (mode === 'potongan') {
        this.hadiahTerpilih = null;
        const maks = this.maksPoinPotongan();
        this.poinDipakai = maks >= this.kelipatanTukarPoin ? this.kelipatanTukarPoin : 0;
      } else if (mode === 'hadiah') {
        this.poinDipakai = 0;
        this.hadiahTerpilih = null;
        if (this.hadiahPoinList.length === 0 || this.hadiahPoinError) {
          this.muatHadiahPoin();
        }
      }
      if (this.total() === 0 && this.metode === 'qris') {
        this.metode = 'tunai';
        this.nominal = 0;
      }
    },
    pilihPoinPotongan(poin) {
      if (this.transaksiPending) return;
      this.poinDipakai = poin;
      if (this.total() === 0 && this.metode === 'qris') {
        this.metode = 'tunai';
        this.nominal = 0;
      }
    },
    pilihHadiahPoin(hadiah) {
      if (this.transaksiPending) return;
      const saldo = Number(this.memberTerpilih?.poin ?? 0);
      if (!hadiah?.menu?.tersedia || saldo < Number(hadiah.poin_dibutuhkan)) return;
      this.hadiahTerpilih = hadiah;
      if (this.total() === 0 && this.metode === 'qris') {
        this.metode = 'tunai';
        this.nominal = 0;
      }
    },
    async muatHadiahPoin() {
      this.hadiahPoinLoading = true;
      this.hadiahPoinError = '';
      try {
        const r = await fetch('{{ route("kasir.hadiah_poin") }}', { headers: { 'Accept': 'application/json' } });
        if (!r.ok) throw new Error('fetch_failed');
        this.hadiahPoinList = await r.json();
      } catch (e) {
        this.hadiahPoinError = 'Gagal memuat katalog hadiah poin. Ketuk Muat Ulang untuk mencoba lagi.';
      } finally {
        this.hadiahPoinLoading = false;
      }
    },
    resetMember() {
      this.memberNoHp = '';
      this.memberNoHpNormal = '';
      this.memberTerpilih = null;
      this.memberHasilCari = [];
      this.memberLoading = false;
      this.memberError = '';
      this.memberBelumTerdaftar = false;
      this.daftarKilatNama = '';
      this.daftarKilatLoading = false;
      this.resetPenukaranPoin();
    },
    lepasMember() {
      this.resetMember();
    },
    pilihMember(member) {
      this.memberTerpilih = member;
      this.memberHasilCari = [];
      this.memberBelumTerdaftar = false;
      this.memberError = '';
      this.resetPenukaranPoin();
    },
    cariMemberOtomatis() {
      const input = (this.memberNoHp || '').trim();
      if (input.length < 2) {
        this.memberHasilCari = [];
        this.memberError = '';
        this.memberBelumTerdaftar = false;
        return;
      }
      if (/[a-zA-Z]/.test(input)) {
        this.cariMember(true);
      }
    },
    async cariMember(otomatis = false) {
      const input = (this.memberNoHp || '').trim();
      this.memberError = '';
      this.memberBelumTerdaftar = false;
      this.memberHasilCari = [];
      if (!input) {
        if (!otomatis) this.memberError = 'Masukkan nama atau nomor HP member terlebih dahulu.';
        return;
      }
      this.memberLoading = true;
      try {
        const r = await fetch(`{{ route("kasir.member.cari") }}?q=${encodeURIComponent(input)}`, {
          headers: { 'Accept': 'application/json' },
        });
        const json = await r.json();
        if (r.ok && json.status === 'daftar' && Array.isArray(json.members)) {
          this.memberHasilCari = json.members;
          this.memberError = '';
        } else if (r.ok && json.member) {
          if (otomatis && Array.isArray(json.members)) {
            this.memberHasilCari = json.members;
          } else {
            this.pilihMember(json.member);
          }
        } else if (r.status === 404 && json.status === 'tidak_ditemukan') {
          if (json.no_hp) {
            this.memberNoHpNormal = json.no_hp;
            this.memberBelumTerdaftar = true;
            this.daftarKilatNama = '';
          } else {
            this.memberError = json.message ?? 'Member tidak ditemukan.';
          }
        } else {
          this.memberError = json.message ?? 'Member tidak dapat digunakan.';
        }
      } catch (e) {
        if (!otomatis) this.memberError = 'Gagal mencari member.';
      } finally {
        this.memberLoading = false;
      }
    },
    async daftarMemberKilat() {
      const nama = (this.daftarKilatNama || '').trim();
      const noHp = (this.memberNoHpNormal || this.memberNoHp || '').trim();
      this.memberError = '';
      if (!nama) {
        this.memberError = 'Nama member wajib diisi untuk daftar kilat.';
        return;
      }
      this.daftarKilatLoading = true;
      try {
        const token = document.querySelector('meta[name=csrf-token]').content;
        const r = await fetch('{{ route("kasir.member.daftar") }}', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
          body: JSON.stringify({ nama, no_hp: noHp }),
        });
        const json = await r.json();
        if (!r.ok) {
          const firstErr = json.errors ? Object.values(json.errors)[0]?.[0] : null;
          this.memberError = firstErr ?? json.message ?? 'Gagal mendaftarkan member.';
          return;
        }
        this.memberTerpilih = json.member;
        this.memberBelumTerdaftar = false;
        this.daftarKilatNama = '';
        this.memberError = '';
        this.tampilToast(`Member ${json.member.nama} terdaftar`);
      } catch (e) {
        this.memberError = 'Gagal terhubung ke server saat mendaftar member.';
      } finally {
        this.daftarKilatLoading = false;
      }
    },

    hitungDiskon() {
      // validasi syarat promo masih terpenuhi
      const p = this.promoTerpilih;
      if (!p) return;
      const totalItem = this.keranjang.reduce((s,i) => s + i.jumlah, 0);
      if (p.jenis === 'nominal' && p.min_total_belanja && this.subtotalKeranjang() < p.min_total_belanja) this.promoTerpilih = null;
      if (p.jenis === 'gratis_item' && p.min_jumlah_item && totalItem < p.min_jumlah_item) this.promoTerpilih = null;
    },

    async bukaModalPromo() {
      this.modalPromo = true;
      this.promoTemp = this.promoTerpilih;
      this.promoError = '';
      this.loadingPromo = true;
      try {
        const r = await fetch('{{ route("kasir.promos") }}', { headers: { 'Accept': 'application/json' } });
        if (!r.ok) throw new Error('fetch_failed');
        this.promoList = await r.json();
      } catch (e) {
        this.promoError = 'Gagal memuat daftar promo. Coba buka ulang.';
      } finally {
        this.loadingPromo = false;
      }
    },
    tutupModalPromo() { this.modalPromo = false; },
    terapkanPromo(p) {
      if (!p) { this.promoTerpilih = null; this.modalPromo = false; return; }
      const kurang = this.kekuranganPromo(p);
      if (kurang) { this.tampilToast(`Promo gagal dipasang: ${kurang}`, 'gagal'); return; }
      this.promoTerpilih = p;
      this.modalPromo = false;
      this.tampilToast(`Promo dipasang: ${p.nama}`);
    },

    syaratPromo(p) {
      let parts = [];
      if (p.berlaku_hingga) parts.push(`s.d. ${this.fmtTanggal(p.berlaku_hingga)}`);
      if (p.min_total_belanja) parts.push(`Min. belanja Rp${this.fmt(p.min_total_belanja)}`);
      if (p.min_jumlah_item) parts.push(`Min. ${p.min_jumlah_item} item`);
      return parts.join(' · ') || 'Semua menu';
    },

    bukaModalBayar() {
      if (this.transaksiPending) {
        this.lanjutkanPendingModal();
        return;
      }
      this.nominal = 0; this.errorPesan = ''; this.metode = 'tunai';
      this.cekStatusLoading = false; this.batalLoading = false;
      this.konfirmasiBatalQris = false; this.midtransPesan = '';
      this.resetMember();
      this.muatHadiahPoin();
      // preview invoice: INV-YYMMDD-??? sebagai placeholder sebelum server respond
      const now = new Date();
      const ymd = String(now.getFullYear()).slice(2)
        + String(now.getMonth()+1).padStart(2,'0')
        + String(now.getDate()).padStart(2,'0');
      this.invoicePreview = `#INV-${ymd}-???`;
      this.modalBayar = true;
    },
    lanjutkanPendingModal() {
      if (!this.transaksiPending) return;
      this.metode = 'qris';
      this.errorPesan = '';
      this.konfirmasiBatalQris = false;
      this.modalBayar = true;
      this.mulaiPollingStatus();
    },
    tutupModalBayar() {
      if (this.prosesLoading || this.cekStatusLoading || this.batalLoading) return;
      this.hentikanPollingStatus();
      this.konfirmasiBatalQris = false;
      this.modalBayar = false;
    },

    async prosesTransaksi() {
      if (this.prosesLoading) return;
      this.errorPesan = ''; this.midtransPesan = ''; this.prosesLoading = true;
      const payload = {
        keranjang: this.keranjang.map(i => ({ menu_id: i.id, jumlah: i.jumlah })),
        promo_id: this.promoTerpilih?.id ?? null,
        member_id: this.memberTerpilih?.id ?? null,
        mode_tukar_poin: this.memberTerpilih ? this.modeTukarPoin : 'tidak',
        poin_dipakai: this.memberTerpilih && this.modeTukarPoin === 'potongan' ? this.poinDipakai : 0,
        hadiah_poin_id: this.memberTerpilih && this.modeTukarPoin === 'hadiah' ? (this.hadiahTerpilih?.id ?? null) : null,
        metode_pembayaran: this.metode,
        jumlah_dibayar: this.metode === 'tunai' ? this.nominal : null,
        _token: document.querySelector('meta[name=csrf-token]').content,
      };
      try {
        const r = await fetch('{{ route("kasir.transaksi") }}', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': payload._token },
          body: JSON.stringify(payload),
        });
        const json = await r.json();
        if (!r.ok) { this.errorPesan = json.message ?? 'Terjadi kesalahan.'; return; }

        if (this.metode === 'qris') {
          this.transaksiPending = { ...json.transaksi, snap_token: json.snap_token };
          this.midtransPesan = 'Popup Midtrans dibuka. Status diperiksa otomatis setelah pembayaran selesai.';
          this.bukaSnap(json.snap_token);
          this.mulaiPollingStatus();
          return;
        }

        this.hasilTransaksi = json.transaksi;
        this.poinDidapat = Number(json.poin_didapat ?? 0);
        this.poinDipakaiHasil = Number(json.poin_dipakai ?? json.transaksi?.poin_dipakai ?? 0);
        this.jamSekarang = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        this.modalBayar = false;
        this.modalSukses = true;
      } catch(e) {
        this.errorPesan = 'Gagal terhubung ke server.';
      } finally {
        this.prosesLoading = false;
      }
    },

    bukaSnapUlang() {
      if (!this.transaksiPending?.snap_token) return;
      this.errorPesan = '';
      this.bukaSnap(this.transaksiPending.snap_token);
      this.mulaiPollingStatus();
    },

    mulaiPollingStatus() {
      this.hentikanPollingStatus();
      this.pollTimer = setInterval(() => {
        if (!this.transaksiPending || !this.modalBayar) {
          this.hentikanPollingStatus();
          return;
        }
        this.cekStatusMidtrans(true);
      }, 4000);
    },

    hentikanPollingStatus() {
      if (this.pollTimer) {
        clearInterval(this.pollTimer);
        this.pollTimer = null;
      }
    },

    bukaSnap(token) {
      if (!window.snap || typeof window.snap.pay !== 'function') {
        this.errorPesan = 'Script Midtrans Snap belum termuat. Periksa koneksi internet atau konfigurasi Client Key.';
        return;
      }
      window.snap.pay(token, {
        onSuccess: () => {
          this.midtransPesan = 'Pembayaran diterima. Memverifikasi status ke server...';
          this.cekStatusMidtrans(true);
        },
        onPending: () => {
          this.midtransPesan = 'Menunggu pelanggan menyelesaikan pembayaran. Tekan Cek Status setelah dibayar.';
        },
        onError: () => {
          this.errorPesan = 'Pembayaran gagal diproses di Midtrans.';
          this.cekStatusMidtrans(false);
        },
        onClose: () => {
          this.midtransPesan = 'Popup ditutup. Tekan Buka Pembayaran untuk lanjut atau Cek Status jika sudah dibayar.';
        },
      });
    },

    async cekStatusMidtrans(otomatis = false) {
      if (!this.transaksiPending || this.cekStatusLoading) return;
      this.cekStatusLoading = true;
      this.errorPesan = '';
      try {
        const csrf = document.querySelector('meta[name=csrf-token]').content;
        const r = await fetch(`{{ url('/kasir/transaksi') }}/${this.transaksiPending.id}/cek-status`, {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        });
        const json = await r.json();
        if (!r.ok) {
          if (!otomatis) this.errorPesan = json.message ?? 'Gagal memeriksa status pembayaran.';
          return;
        }

        if (json.status === 'lunas') {
          this.hentikanPollingStatus();
          try { if (window.snap?.hide) window.snap.hide(); } catch (e) {}
          this.hasilTransaksi = json.transaksi;
          this.poinDidapat = Number(json.poin_didapat ?? 0);
          this.poinDipakaiHasil = Number(json.poin_dipakai ?? json.transaksi?.poin_dipakai ?? 0);
          this.jamSekarang = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
          this.transaksiPending = null;
          this.midtransPesan = '';
          this.modalBayar = false;
          this.modalSukses = true;
          this.tampilToast('Pembayaran QRIS terkonfirmasi lunas');
        } else if (json.status === 'batal') {
          this.hentikanPollingStatus();
          try { if (window.snap?.hide) window.snap.hide(); } catch (e) {}
          this.transaksiPending = null;
          this.midtransPesan = '';
          this.errorPesan = 'Pembayaran kedaluwarsa atau dibatalkan. Silakan buat transaksi baru.';
        } else {
          this.midtransPesan = json.message ?? 'Pembayaran masih menunggu konfirmasi di Midtrans.';
          if (!otomatis) {
            this.tampilToast('Pembayaran belum lunas', 'gagal');
          }
        }
      } catch (e) {
        if (!otomatis) this.errorPesan = 'Gagal terhubung ke server saat memeriksa status pembayaran.';
      } finally {
        this.cekStatusLoading = false;
      }
    },

    async batalPendingMidtrans() {
      if (!this.transaksiPending || this.batalLoading || this.cekStatusLoading) return;
      if (!this.konfirmasiBatalQris) {
        this.konfirmasiBatalQris = true;
        clearTimeout(this.konfirmasiBatalTimer);
        this.konfirmasiBatalTimer = setTimeout(() => { this.konfirmasiBatalQris = false; }, 3500);
        return;
      }
      this.batalLoading = true;
      this.errorPesan = '';
      try {
        const csrf = document.querySelector('meta[name=csrf-token]').content;
        const r = await fetch(`{{ url('/kasir/transaksi') }}/${this.transaksiPending.id}/batal`, {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        });
        const json = await r.json();
        if (!r.ok) {
          this.errorPesan = json.message ?? 'Gagal membatalkan transaksi.';
          return;
        }
        this.hentikanPollingStatus();
        try { if (window.snap?.hide) window.snap.hide(); } catch (e) {}
        this.transaksiPending = null;
        this.midtransPesan = '';
        this.konfirmasiBatalQris = false;
        this.metode = 'tunai';
        this.tampilToast('Transaksi QRIS dibatalkan');
      } catch (e) {
        this.errorPesan = 'Gagal terhubung ke server saat membatalkan transaksi.';
      } finally {
        this.batalLoading = false;
      }
    },

    teksStruk() {
      const t = this.hasilTransaksi;
      if (!t) return '';
      const baris = [
        '3 Berkah Esteh Desa dan Kletikan',
        `Invoice : #${t.nomor_invoice}`,
        `Waktu   : ${this.jamSekarang}`,
        '--------------------------------',
        ...(t.detail ?? []).map(d => `${d.nama_menu} x${d.jumlah}  Rp${this.fmt(d.subtotal)}`),
        '--------------------------------',
        `Subtotal: Rp${this.fmt(t.subtotal)}`,
      ];
      const diskonPoin = Number(t.diskon_poin ?? 0);
      const diskonPromo = Math.max(0, Number(t.total_diskon ?? 0) - diskonPoin);
      if (diskonPromo > 0) {
        baris.push(`${t.promo ? t.promo.nama : 'Diskon'}: -Rp${this.fmt(diskonPromo)}`);
      }
      if (diskonPoin > 0) {
        const labelPoin = t.hadiah_poin?.menu?.nama
          ? `Hadiah Poin (${t.hadiah_poin.menu.nama})`
          : `Potongan Poin (${this.fmt(t.poin_dipakai ?? 0)} poin)`;
        baris.push(`${labelPoin}: -Rp${this.fmt(diskonPoin)}`);
      }
      baris.push(`Total   : Rp${this.fmt(t.total_bayar)}`);
      if (t.metode_pembayaran === 'tunai') {
        baris.push(`Bayar   : Rp${this.fmt(t.jumlah_dibayar ?? 0)}`);
        baris.push(`Kembali : Rp${this.fmt(t.kembalian ?? 0)}`);
      } else {
        baris.push(`Metode  : ${String(t.metode_pembayaran || '').toUpperCase()}`);
      }
      if (t.member) {
        baris.push('--------------------------------');
        baris.push(`Member  : ${t.member.nama}`);
        if (this.poinDipakaiHasil > 0) {
          baris.push(`Dipakai : -${this.fmt(this.poinDipakaiHasil)} poin`);
        }
        baris.push(`Didapat : +${this.fmt(this.poinDidapat)} poin (Saldo ${this.fmt(t.member.poin)})`);
      }
      baris.push('Terima kasih!');
      return baris.join('\n');
    },
    async salinStruk() {
      const teks = this.teksStruk();
      if (!teks) return;
      try {
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(teks);
        } else {
          const area = document.createElement('textarea');
          area.value = teks;
          area.setAttribute('readonly', '');
          area.style.position = 'fixed';
          area.style.opacity = '0';
          document.body.appendChild(area);
          area.select();
          const ok = document.execCommand('copy');
          document.body.removeChild(area);
          if (!ok) throw new Error('copy_failed');
        }
        this.strukDisalin = true;
        clearTimeout(this.strukDisalinTimer);
        this.strukDisalinTimer = setTimeout(() => { this.strukDisalin = false; }, 2500);
        this.tampilToast('Struk berhasil disalin');
      } catch (e) {
        this.tampilToast('Gagal menyalin struk di browser ini', 'gagal');
      }
    },
    cetakStruk() {
      window.print();
    },

    transaksiBaruReset() {
      this.hentikanPollingStatus();
      this.keranjang = []; this.promoTerpilih = null; this.promoTemp = null;
      this.promoList = []; this.hasilTransaksi = null; this.poinDidapat = 0; this.poinDipakaiHasil = 0;
      this.transaksiPending = null; this.midtransPesan = ''; this.cekStatusLoading = false;
      this.strukDisalin = false; clearTimeout(this.strukDisalinTimer);
      this.resetMember();
      this.modalSukses = false; this.nominal = 0; this.invoicePreview = '';
      this.hapusSimpanan();
    },
  };
}
</script>
