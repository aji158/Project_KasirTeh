@php
  $menuTerkini = $menu->map(fn ($m) => ['id' => $m->id, 'nama' => $m->nama, 'harga' => $m->harga, 'tersedia' => (bool) $m->tersedia])->values();
@endphp
<script>
function pos() {
  return {
    kategori: 'semua',
    keranjang: [],
    promoTerpilih: null,
    promoTemp: null,
    promoList: [],
    loadingPromo: false,
    modalPromo: false,
    modalBayar: false,
    modalSukses: false,
    metode: 'tunai',
    nominal: 0,
    errorPesan: '',
    prosesLoading: false,
    hasilTransaksi: null,
    poinDidapat: 0,
    memberNoHp: '',
    memberNoHpNormal: '',
    memberTerpilih: null,
    memberLoading: false,
    memberError: '',
    memberBelumTerdaftar: false,
    daftarKilatNama: '',
    daftarKilatLoading: false,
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
      if (p.min_total_belanja && this.subtotal() < p.min_total_belanja)
        return `Kurang Rp${this.fmt(p.min_total_belanja - this.subtotal())} dari minimal belanja`;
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

    tambah(id, nama, harga) {
      const ada = this.keranjang.find(i => i.id === id);
      ada ? ada.jumlah++ : this.keranjang.push({ id, nama, harga, jumlah: 1 });
      if (this.promoTerpilih) this.hitungDiskon();
    },
    kurang(id) {
      const idx = this.keranjang.findIndex(i => i.id === id);
      if (idx < 0) return;
      this.keranjang[idx].jumlah > 1 ? this.keranjang[idx].jumlah-- : this.keranjang.splice(idx, 1);
      if (this.keranjang.length === 0) this.promoTerpilih = null;
      if (this.promoTerpilih) this.hitungDiskon();
    },

    subtotal() { return this.keranjang.reduce((s, i) => s + i.harga * i.jumlah, 0); },
    diskon() {
      if (!this.promoTerpilih) return 0;
      const p = this.promoTerpilih;
      if (p.jenis === 'persentase') return Math.round(this.subtotal() * p.nilai / 100);
      if (p.jenis === 'nominal')    return parseInt(p.nilai);
      if (p.jenis === 'gratis_item') return p.menu_gratis ? parseInt(p.menu_gratis.harga) : 0;
      return 0;
    },
    total() { return Math.max(0, this.subtotal() - this.diskon()); },
    estimasiPoin() { return Math.floor(this.total() / {{ \App\Models\Member::RUPIAH_PER_POIN }}); },

    resetMember() {
      this.memberNoHp = '';
      this.memberNoHpNormal = '';
      this.memberTerpilih = null;
      this.memberLoading = false;
      this.memberError = '';
      this.memberBelumTerdaftar = false;
      this.daftarKilatNama = '';
      this.daftarKilatLoading = false;
    },
    lepasMember() {
      this.resetMember();
    },
    async cariMember() {
      const input = (this.memberNoHp || '').trim();
      this.memberError = '';
      this.memberBelumTerdaftar = false;
      if (!input) {
        this.memberError = 'Masukkan nomor HP member terlebih dahulu.';
        return;
      }
      this.memberLoading = true;
      try {
        const r = await fetch(`{{ route("kasir.member.cari") }}?no_hp=${encodeURIComponent(input)}`, {
          headers: { 'Accept': 'application/json' },
        });
        const json = await r.json();
        if (r.ok && json.member) {
          this.memberTerpilih = json.member;
          this.memberBelumTerdaftar = false;
          this.memberError = '';
        } else if (r.status === 404 && json.status === 'tidak_ditemukan') {
          this.memberNoHpNormal = json.no_hp || input;
          this.memberBelumTerdaftar = true;
          this.daftarKilatNama = '';
        } else {
          this.memberError = json.message ?? 'Member tidak dapat digunakan.';
        }
      } catch (e) {
        this.memberError = 'Gagal mencari member.';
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
      if (p.jenis === 'nominal' && p.min_total_belanja && this.subtotal() < p.min_total_belanja) this.promoTerpilih = null;
      if (p.jenis === 'gratis_item' && p.min_jumlah_item && totalItem < p.min_jumlah_item) this.promoTerpilih = null;
    },

    async bukaModalPromo() {
      this.modalPromo = true;
      this.promoTemp = this.promoTerpilih;
      if (this.promoList.length === 0) {
        this.loadingPromo = true;
        const r = await fetch('{{ route("kasir.promos") }}');
        this.promoList = await r.json();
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
      this.nominal = 0; this.errorPesan = ''; this.metode = 'tunai';
      this.resetMember();
      // preview invoice: INV-YYMMDD-??? sebagai placeholder sebelum server respond
      const now = new Date();
      const ymd = String(now.getFullYear()).slice(2)
        + String(now.getMonth()+1).padStart(2,'0')
        + String(now.getDate()).padStart(2,'0');
      this.invoicePreview = `#INV-${ymd}-???`;
      this.modalBayar = true;
    },
    tutupModalBayar() { if (!this.prosesLoading) this.modalBayar = false; },

    async prosesTransaksi() {
      if (this.prosesLoading) return;
      this.errorPesan = ''; this.prosesLoading = true;
      const payload = {
        keranjang: this.keranjang.map(i => ({ menu_id: i.id, jumlah: i.jumlah })),
        promo_id: this.promoTerpilih?.id ?? null,
        member_id: this.memberTerpilih?.id ?? null,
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
        this.hasilTransaksi = json.transaksi;
        this.poinDidapat = Number(json.poin_didapat ?? 0);
        this.jamSekarang = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        this.modalBayar = false;
        this.modalSukses = true;
      } catch(e) {
        this.errorPesan = 'Gagal terhubung ke server.';
      } finally {
        this.prosesLoading = false;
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
      if (t.total_diskon > 0) {
        baris.push(`${t.promo ? t.promo.nama : 'Diskon'}: -Rp${this.fmt(t.total_diskon)}`);
      }
      baris.push(`Total   : Rp${this.fmt(t.total_bayar)}`);
      if (t.metode_pembayaran === 'tunai') {
        baris.push(`Bayar   : Rp${this.fmt(t.jumlah_dibayar)}`);
        baris.push(`Kembali : Rp${this.fmt(t.kembalian)}`);
      } else {
        baris.push(`Metode  : ${String(t.metode_pembayaran || '').toUpperCase()}`);
      }
      if (t.member) {
        baris.push('--------------------------------');
        baris.push(`Member  : ${t.member.nama}`);
        baris.push(`Poin    : +${this.fmt(this.poinDidapat)} (Saldo ${this.fmt(t.member.poin)})`);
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
      this.keranjang = []; this.promoTerpilih = null; this.promoTemp = null;
      this.promoList = []; this.hasilTransaksi = null; this.poinDidapat = 0;
      this.strukDisalin = false; clearTimeout(this.strukDisalinTimer);
      this.resetMember();
      this.modalSukses = false; this.nominal = 0; this.invoicePreview = '';
      this.hapusSimpanan();
    },
  };
}
</script>
