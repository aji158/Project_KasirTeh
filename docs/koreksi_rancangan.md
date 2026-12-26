# Koreksi & Catatan Rancangan — Project KasirTeh

> File ini mencatat perbedaan, koreksi teknis, dan keputusan desain dibanding laporan asli (`docs/laporan.txt`).  
> Laporan asli **tidak diubah**. Semua koreksi diterapkan di kode (migrasi, model, seeder).

---

## 1. Perbandingan Tiga Kolom

| Aspek | Laporan (`laporan.txt`) | Implementasi Lama (English) | Titik Tengah — Bahasa Indonesia |
|---|---|---|---|
| Tabel pengguna | `USER` → `id_user`, `nama`, `username`, `password`, `role` | `users` → `id`, `name`, `username`, `role`, `password` | `pengguna` → `id`, `nama`, `username`, `peran`, `password` |
| Tabel menu | `MENU` → `id_menu`, `nama_menu`, `harga`, `status_ketersediaan`, `id_kategori` | `menus` → `id`, `name`, `category`, `price`, `is_available`, `is_featured` | `menu` → `id`, `nama`, `kategori`, `harga`, `tersedia`, `terlaris` |
| Tabel bahan/kemasan | Dua tabel terpisah: `BAHAN_BAKU` + `KEMASAN` | Satu tabel `ingredients` → `name`, `type`, `unit`, `stock`, `min_stock` | Satu tabel `bahan` → `nama`, `jenis`, `satuan`, `stok`, `stok_minimum` |
| Tabel riwayat stok | Dua tabel terpisah: `RIWAYAT_STOK_BAHAN` + `RIWAYAT_STOK_KEMASAN` | Satu tabel `stock_logs` → `type`, `qty_change`, `qty_before`, `qty_after` | Satu tabel `riwayat_stok` → `jenis`, `jumlah_perubahan`, `stok_sebelum`, `stok_sesudah` |
| Tabel resep/komposisi | **Tidak ada** di laporan | `menu_ingredients` → `menu_id`, `ingredient_id`, `qty` | `komposisi_menu` → `menu_id`, `bahan_id`, `jumlah` |
| Tabel transaksi | `TRANSAKSI` → `id_transaksi`, `tanggal_waktu`, `total_harga`, `total_diskon`, `total_bayar`, `metode_pembayaran`, `jumlah_bayar`, `kembalian` | `transactions` → `invoice_number`, `subtotal`, `discount_amount`, `total`, `amount_paid`, `change_amount`, `status` | `transaksi` → `nomor_invoice`, `subtotal`, `total_diskon`, `total_bayar`, `metode_pembayaran`, `jumlah_dibayar`, `kembalian`, `status` |
| Tabel detail transaksi | `DETAIL_TRANSAKSI` → `id_detail`, `id_transaksi`, `id_menu`, `jumlah`, `harga_satuan`, `subtotal` | `transaction_items` → `menu_name`, `price`, `qty`, `subtotal` (+ snapshot nama) | `detail_transaksi` → `transaksi_id`, `menu_id`, `nama_menu`, `harga_satuan`, `jumlah`, `subtotal` |
| Tabel promo | `PROMO` → `id_promo`, `nama_promo`, `jenis_promo`, `nilai_promo`, `min_belanja`, `tgl_mulai`, `tgl_selesai`, `status_promo` | `promos` → `name`, `type`, `value`, `min_qty`, `min_total`, `free_menu_id`, `valid_from`, `valid_until`, `is_active` | `promo` → `nama`, `jenis`, `nilai`, `min_jumlah_item`, `min_total_belanja`, `menu_gratis_id`, `berlaku_dari`, `berlaku_hingga`, `aktif` |

---

## 2. Koreksi Teknis terhadap Laporan

### K-01 — Tabel KATEGORI dihilangkan
**Laporan:** Mendefinisikan entitas `KATEGORI` terpisah dengan FK `id_kategori` di tabel `MENU`.  
**Koreksi:** Awalnya memakai kolom `ENUM`, kemudian diperluas lewat migrasi `2026_12_25_000002` menjadi `VARCHAR(50)` dengan 6 kategori resmi terpusat di konstanta `Menu::KATEGORI` (`TEA SERIES`, `SIGNATURE`, `MACCHIATO`, `FRUIT SERIES`, `KLETIKAN`, `SNACK`).  
**Alasan:** Kategori tetap dikelola ringkas tanpa tabel JOIN terpisah, sekaligus lebih fleksibel dan kompatibel lintas MySQL & SQLite saat daftar seri menu berkembang.

### K-02 — Tabel BAHAN_BAKU dan KEMASAN digabung
**Laporan:** Dua entitas terpisah — `BAHAN_BAKU` dan `KEMASAN` — dengan struktur hampir identik.  
**Koreksi:** Digabung menjadi satu tabel `bahan` dengan kolom `jenis ENUM('bahan_baku','kemasan')`.  
**Alasan:** Menghindari duplikasi logika pengelolaan stok. Filter per jenis cukup dengan `WHERE jenis = ?`.

### K-03 — Tabel RIWAYAT_STOK_BAHAN dan RIWAYAT_STOK_KEMASAN digabung
**Laporan:** Dua tabel riwayat stok terpisah, tipe jumlah_perubahan berbeda (`DECIMAL` vs `INT`).  
**Koreksi:** Satu tabel `riwayat_stok` dengan FK `bahan_id` → `bahan.id`. Semua jumlah pakai `DECIMAL(10,2)`.  
**Alasan:** Konsisten dengan penggabungan bahan/kemasan. INT untuk kemasan bisa kehilangan presisi jika satuan berubah.

### K-04 — Tabel komposisi_menu (resep) tidak ada di laporan
**Laporan:** Tidak mendefinisikan relasi antara `MENU` dengan `BAHAN_BAKU`/`KEMASAN`.  
**Koreksi (kritis):** Ditambahkan tabel `komposisi_menu` sebagai pivot (`menu_id`, `bahan_id`, `jumlah`).  
**Alasan:** Tanpa tabel ini, sistem tidak bisa mengotomatiskan pengurangan stok saat transaksi (kebutuhan fungsional inti — Bagian 3).

### K-05 — Enum jenis promo diselaraskan
**Laporan:** `jenis_promo ENUM('nominal','persentase','gratis_item')`  
**Implementasi lama:** `type ENUM('percent','fixed','free_item')`  
**Titik tengah:** `jenis ENUM('persentase','nominal','gratis_item')` — mengikuti bahasa laporan.

### K-06 — Promo gratis_item membutuhkan kolom tambahan
**Laporan:** Tidak mendefinisikan `min_qty` (syarat jumlah item minimum) dan `free_menu_id` (FK ke menu yang digratiskan).  
**Koreksi:** Ditambahkan `min_jumlah_item` (nullable) dan `menu_gratis_id FK → menu.id` (nullable).  
**Alasan:** Tanpa keduanya, promo `gratis_item` tidak bisa divalidasi dan diproses.

### K-07 — Kolom snapshot harga/nama di detail transaksi
**Laporan:** `DETAIL_TRANSAKSI` hanya menyimpan `id_menu` dan `harga_satuan`.  
**Koreksi:** Ditambahkan `nama_menu VARCHAR(100)` sebagai snapshot nama saat transaksi.  
**Alasan:** Jika nama menu diubah admin di kemudian hari, riwayat transaksi tetap menampilkan nama yang benar.

### K-08 — Kolom nomor_invoice tidak ada di laporan
**Laporan:** Tabel `TRANSAKSI` tidak mendefinisikan nomor unik invoice.  
**Koreksi:** Ditambahkan `nomor_invoice VARCHAR(20) UNIQUE` dengan format `INV-YYMMDD-NNN`.  
**Alasan:** Diperlukan untuk tampilan struk (K-04), riwayat transaksi, dan identifikasi transaksi oleh kasir/admin.

### K-09 — Kolom terlaris (is_featured) tidak ada di laporan
**Laporan:** Tidak mendefinisikan atribut untuk menu yang ditandai "Terlaris".  
**Koreksi:** Ditambahkan `terlaris BOOLEAN DEFAULT false` di tabel `menu`.  
**Alasan:** Diperlukan untuk fitur rekomendasi/badge "Terlaris" di halaman kasir utama (K-01) dan laporan menu terlaris (A-01).

### K-10 — Kolom tanggal_waktu di transaksi
**Laporan:** Kolom `tanggal_waktu DATETIME` didefinisikan eksplisit.  
**Implementasi:** Menggunakan `created_at` dari `timestamps()` Laravel (setara).  
**Keputusan:** Tetap pakai `timestamps()` — `created_at` sudah DATETIME dan diisi otomatis, tidak perlu kolom terpisah.

---

## 3. Pemetaan Nama Kolom (Laporan → Titik Tengah)

| Laporan | Titik Tengah (kode) |
|---|---|
| `id_user` | `pengguna.id` (auto bigint) |
| `role` | `peran` |
| `id_menu` | `menu.id` |
| `nama_menu` | `nama` |
| `status_ketersediaan` | `tersedia` |
| `harga` | `harga` |
| `id_bahan` | `bahan.id` |
| `nama_bahan` | `nama` |
| `jumlah_stok` | `stok` |
| `stok_minimum` | `stok_minimum` |
| `id_transaksi` | `transaksi.id` |
| `total_harga` | `subtotal` |
| `total_diskon` | `total_diskon` |
| `total_bayar` | `total_bayar` |
| `jumlah_bayar` | `jumlah_dibayar` |
| `jenis_perubahan` (stok) | `jenis` (`masuk`/`keluar`/`koreksi`) |
| `jumlah_perubahan` | `jumlah_perubahan` |
| `tanggal_waktu` (stok) | `dibuat_pada` |

---

## 4. Enum — Pemetaan Nilai

| Kolom | Laporan | Titik Tengah |
|---|---|---|
| `pengguna.peran` | `'admin','kasir'` | `'admin','kasir'` ✓ |
| `menu.kategori` | *(tidak eksplisit)* | `VARCHAR(50)` — 6 seri di `Menu::KATEGORI`: `'TEA SERIES','SIGNATURE','MACCHIATO','FRUIT SERIES','KLETIKAN','SNACK'` |
| `bahan.jenis` | *(implisit dua tabel)* | `'bahan_baku','kemasan'` |
| `promo.jenis` | `'nominal','persentase','gratis_item'` | `'persentase','nominal','gratis_item'` |
| `transaksi.metode_pembayaran` | `'tunai','qris'` | `'tunai','qris'` ✓ |
| `riwayat_stok.jenis` | `'masuk','keluar','penyesuaian'` | `'masuk','keluar','koreksi'` ¹ |

> ¹ Laporan memakai `'penyesuaian'`, diubah menjadi `'koreksi'` agar lebih ringkas dan konsisten dengan terminologi di UI (K-08: alasan "Koreksi").

---

## 5. Struktur Model Eloquent Final

| Model | Tabel | Relasi Utama |
|---|---|---|
| `Pengguna` | `pengguna` | `hasMany(Transaksi)`, `hasMany(RiwayatStok)` |
| `Menu` | `menu` | `belongsToMany(Bahan)` via `komposisi_menu`, `hasMany(DetailTransaksi)` |
| `Bahan` | `bahan` | `belongsToMany(Menu)` via `komposisi_menu`, `hasMany(RiwayatStok)` |
| `KomposisiMenu` | `komposisi_menu` | `belongsTo(Menu)`, `belongsTo(Bahan)` |
| `Promo` | `promo` | `belongsTo(Menu, 'menu_gratis_id')`, `hasMany(Transaksi)` |
| `Transaksi` | `transaksi` | `belongsTo(Pengguna)`, `belongsTo(Promo)`, `hasMany(DetailTransaksi)` |
| `DetailTransaksi` | `detail_transaksi` | `belongsTo(Transaksi)`, `belongsTo(Menu)` |
| `RiwayatStok` | `riwayat_stok` | `belongsTo(Bahan)`, `belongsTo(Pengguna)` |
