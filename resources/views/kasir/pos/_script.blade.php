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
    invoicePreview: '',
    jamSekarang: '',
    konfirmasiKosong: false,
    daftarScrolled: false,

    fmt(n) { return Number(n).toLocaleString('id-ID'); },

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
    terapkanPromo(p) { this.promoTerpilih = p; this.modalPromo = false; },

    syaratPromo(p) {
      let parts = [];
      if (p.berlaku_hingga) parts.push(`s.d. ${p.berlaku_hingga}`);
      if (p.min_total_belanja) parts.push(`Min. belanja Rp${this.fmt(p.min_total_belanja)}`);
      if (p.min_jumlah_item) parts.push(`Min. ${p.min_jumlah_item} item`);
      return parts.join(' · ') || 'Semua menu';
    },

    bukaModalBayar() {
      this.nominal = 0; this.errorPesan = ''; this.metode = 'tunai';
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
        this.jamSekarang = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        this.modalBayar = false;
        this.modalSukses = true;
      } catch(e) {
        this.errorPesan = 'Gagal terhubung ke server.';
      } finally {
        this.prosesLoading = false;
      }
    },

    transaksiBaruReset() {
      this.keranjang = []; this.promoTerpilih = null; this.promoTemp = null;
      this.promoList = []; this.hasilTransaksi = null;
      this.modalSukses = false; this.nominal = 0; this.invoicePreview = '';
    },
  };
}
</script>
