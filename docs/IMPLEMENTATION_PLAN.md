# IMPLEMENTATION PLAN — Project KasirTeh

> **WAJIB DIBACA di awal setiap sesi** sebelum menulis kode apapun.
> Kerjakan hanya satu Bagian per sesi sesuai permintaan pengguna.

---

## 1. Inventaris UI

### Halaman Kasir

| Kode   | File                       | Halaman / Fitur                                          |
|--------|----------------------------|----------------------------------------------------------|
| K-00   | K-00_Login                 | Halaman login — username + password, tombol Masuk Admin & Masuk Kasir |
| K-01   | K-01_Kasir_Utama           | POS utama — grid menu, filter kategori, panel pesanan, tombol Bayar |
| K-02   | K-02_Pilih_Promo           | Modal pilih promo (1 per transaksi), tombol Tanpa Promo & Terapkan |
| K-03a  | K-03a_Pembayaran_Tunai     | Modal bayar tunai — nominal diterima, tombol cepat, kembalian otomatis |
| K-03b  | K-03b_Pembayaran_QRIS      | Modal bayar QRIS — tampil QR code + nomor invoice        |
| K-04   | K-04_Transaksi_Berhasil    | Struk sukses — detail item, diskon, total, tombol Transaksi Baru |
| K-05   | K-05_Riwayat_Kasir         | Riwayat transaksi milik kasir login (read-only, detail panel kanan) |
| K-06   | K-06_Menu                  | Daftar menu — nama, kategori, harga, status (read-only kasir) |
| K-07   | K-07_Stok                  | Cek stok bahan baku/kemasan/histori — kasir bisa tekan +/- |
| K-08   | K-08_Ubah_Stok             | Modal ubah stok — Tambah/Kurangi, jumlah, alasan wajib (Stok Masuk/Koreksi) |
| K-09a  | K-09_Akun 1                | Akun kasir — nama, role, username, Ganti Password, Keluar |
| K-09b  | K-09_Akun 2                | Akun admin — sama, menampilkan role Admin                |

### Halaman Admin

| Kode   | File                       | Halaman / Fitur                                          |
|--------|----------------------------|----------------------------------------------------------|
| A-01   | A-01_Laporan               | Laporan harian/mingguan/bulanan — 4 KPI, bar chart, metode bayar, menu terlaris, Unduh PDF/Excel |
| A-02   | A-02_Stok_Admin            | Kelola stok — sama K-07 + tombol edit per item + tombol Tambah Item |
| A-03   | A-03_Menu_Resep            | Kelola menu & resep — tampil bahan+kemasan per menu, Edit, Tambah Menu |
| A-04   | A-04_Semua_Transaksi       | Semua transaksi seluruh kasir (sama K-05, scope lebih luas) |

**Bottom Nav Kasir:** Kasir · Menu · Stok · Riwayat · Akun
**Bottom Nav Admin:** Laporan · Menu · Stok · Transaksi · Akun

---

## 2. Skema Database Terpusat

Semua tabel dirancang di sini sebelum migrasi dibuat. Jangan tambah kolom baru di Bagian lebih akhir tanpa update dokumen ini.

### `users` (modifikasi dari default Laravel)

| Kolom          | Tipe                        | Keterangan          |
|----------------|-----------------------------|---------------------|
| id             | bigint PK auto              |                     |
| name           | varchar(100)                | nama lengkap        |
| username       | varchar(50) unique          | credential login    |
| role           | enum('admin','kasir')       |                     |
| password       | varchar                     | bcrypt              |
| remember_token | varchar(100) nullable       |                     |
| created_at / updated_at | timestamps         |                     |

> Kolom `email` dan `email_verified_at` dari migrasi default **dihapus**; login pakai `username`.

### `menus`

| Kolom       | Tipe                           | Keterangan                           |
|-------------|--------------------------------|--------------------------------------|
| id          | bigint PK auto                 |                                      |
| name        | varchar(100)                   |                                      |
| category    | enum('ES TEH','KLETIKAN','SUSU','SNACK') |                           |
| price       | unsignedInteger                | dalam Rupiah                         |
| image       | varchar nullable               | path gambar                          |
| is_featured | boolean default false          | badge "Terlaris"                     |
| is_available| boolean default true           | lihat aturan di bawah                |
| created_at / updated_at | timestamps           |                                      |

**Aturan `is_available`:**
- `true` = menu bisa dipesan, tampil normal.
- `false` = badge "Habis", tombol + disabled, **tidak bisa masuk keranjang**.
- Kolom ini diset **manual** oleh admin via edit menu (Bagian 5). Sistem **tidak** mengubah `is_available` otomatis berdasarkan stok bahan, karena stok bahan dikurangi saat transaksi berhasil — bukan saat menu dipilih.
- Jika stok bahan tidak mencukupi saat `POST /kasir/transaksi`, transaksi ditolak (error 422) tanpa mengubah `is_available`.

### `ingredients` (bahan baku & kemasan)

| Kolom        | Tipe                           | Keterangan              |
|--------------|--------------------------------|-------------------------|
| id           | bigint PK auto                 |                         |
| name         | varchar(100)                   | contoh: Serbuk Mangga   |
| type         | enum('bahan_baku','kemasan')   |                         |
| unit         | varchar(20)                    | gr / ml / pcs           |
| stock        | decimal(10,2) default 0        |                         |
| min_stock    | decimal(10,2) default 0        | threshold "Menipis"     |
| created_at / updated_at | timestamps          |                         |

### `menu_ingredients` (resep — pivot menus ↔ ingredients)

| Kolom         | Tipe            | Keterangan              |
|---------------|-----------------|-------------------------|
| id            | bigint PK auto  |                         |
| menu_id       | FK → menus.id   |                         |
| ingredient_id | FK → ingredients.id |                     |
| qty           | decimal(10,2)   | jumlah bahan per 1 menu |

### `promos`

| Kolom        | Tipe                              | Keterangan                   |
|--------------|-----------------------------------|------------------------------|
| id           | bigint PK auto                    |                              |
| name         | varchar(100)                      | contoh: Diskon 10%           |
| type         | enum('percent','fixed','free_item') |                            |
| value        | decimal(10,2)                     | lihat aturan per-tipe di bawah |
| min_qty      | unsignedInteger nullable          | min item (untuk free_item)   |
| min_total    | unsignedInteger nullable          | min belanja dalam Rupiah (untuk fixed) |
| free_menu_id | FK → menus.id nullable            | item gratis (hanya free_item)|
| valid_from   | date nullable                     |                              |
| valid_until  | date nullable                     |                              |
| is_active    | boolean default true              |                              |
| created_at / updated_at | timestamps             |                              |

**Aturan kalkulasi diskon per tipe:**
- `'percent'` — `discount_amount = round(subtotal * value / 100)`. Kolom `min_qty`, `min_total`, `free_menu_id` diabaikan.
- `'fixed'` — `discount_amount = value`. Promo **hanya berlaku** jika `subtotal >= min_total`. `min_qty` dan `free_menu_id` diabaikan.
- `'free_item'` — `discount_amount = harga free_menu_id` (item gratis ditambah ke keranjang dengan harga 0). Promo **hanya berlaku** jika jumlah item dalam keranjang `>= min_qty`. `min_total` diabaikan.

> `discount_amount` yang disimpan di `transactions` selalu dalam Rupiah bulat, terlepas dari tipe promo.

### `transactions`

| Kolom          | Tipe                        | Keterangan                               |
|----------------|-----------------------------|------------------------------------------|
| id             | bigint PK auto              |                                          |
| invoice_number | varchar(20) unique          | format: INV-YYMMDD-NNN                   |
| user_id        | FK → users.id               | kasir yang memproses                     |
| promo_id       | FK → promos.id nullable     |                                          |
| subtotal       | unsignedInteger             |                                          |
| discount_amount| unsignedInteger default 0   |                                          |
| total          | unsignedInteger             |                                          |
| payment_method | enum('tunai','qris')        |                                          |
| amount_paid    | unsignedInteger nullable    | nominal tunai diterima                   |
| change_amount  | unsignedInteger nullable    | kembalian                                |
| status         | enum('lunas') default 'lunas' | saat ini hanya lunas                  |
| created_at / updated_at | timestamps           |                                          |

### `transaction_items`

| Kolom          | Tipe             | Keterangan              |
|----------------|------------------|-------------------------|
| id             | bigint PK auto   |                         |
| transaction_id | FK → transactions.id |                     |
| menu_id        | FK → menus.id    |                         |
| menu_name      | varchar(100)     | snapshot nama saat bayar|
| price          | unsignedInteger  | snapshot harga           |
| qty            | unsignedSmallInteger |                     |
| subtotal       | unsignedInteger  |                         |

### `stock_logs`

| Kolom         | Tipe                             | Keterangan                    |
|---------------|----------------------------------|-------------------------------|
| id            | bigint PK auto                   |                               |
| ingredient_id | FK → ingredients.id              |                               |
| user_id       | FK → users.id                    | siapa yang ubah stok          |
| type          | enum('in','out','correction')    | lihat keterangan di bawah     |
| qty_change    | decimal(10,2)                    | positif = tambah, negatif = kurang |
| qty_before    | decimal(10,2)                    |                               |
| qty_after     | decimal(10,2)                    |                               |
| note          | varchar(255) nullable            | catatan opsional              |
| created_at    | timestamp                        |                               |

**Aturan pengisian `stock_logs.type`:**
- `'in'` — input manual kasir/admin melalui modal Ubah Stok (pilih "Tambah", alasan "Stok Masuk")
- `'out'` — **otomatis oleh sistem** saat transaksi selesai (Bagian 3), bukan dari input kasir
- `'correction'` — input manual kasir/admin melalui modal Ubah Stok (pilih "Tambah" atau "Kurangi", alasan "Koreksi")

> Kasir hanya bisa menghasilkan log bertipe `'in'` atau `'correction'`. Tipe `'out'` **tidak pernah dipilih manual** — hanya ditulis otomatis oleh `TransactionController` setelah transaksi berhasil.

---

## 3. Pembagian 5 Bagian Pengerjaan

---

### Bagian 1 — Pondasi Database, Migrasi Inti, Model & Seeder Awal

**Cakupan:** Semua migrasi database, Model Eloquent, relasi, dan seeder data awal.
**TIDAK termasuk:** views, routes aplikasi, auth.

**Langkah:**
1. Modifikasi migrasi `users` — hapus `email/email_verified_at`, tambah `username` + `role`.
2. Buat migrasi `menus`, `ingredients`, `menu_ingredients`, `promos`, `transactions`, `transaction_items`, `stock_logs` (urutan sesuai FK).
3. Buat Model: `User`, `Menu`, `Ingredient`, `MenuIngredient`, `Promo`, `Transaction`, `TransactionItem`, `StockLog` dengan relasi `belongsTo`/`hasMany`/`belongsToMany`.
4. Buat seeder: 1 admin (Sari.Admin), 1 kasir (budi.kasir), menu sample, bahan baku/kemasan, resep, 1 promo aktif.
5. Jalankan `php artisan migrate:fresh --seed`.

**Checklist:**
- [x] Migrasi `users` berhasil dengan `username` + `role`
- [x] Semua 7 migrasi baru berjalan tanpa error
- [x] `php artisan migrate:fresh --seed` sukses
- [x] `User::count()` = 2, `Menu::count()` ≥ 5, `Ingredient::count()` ≥ 5
- [x] Relasi `Menu::ingredients()` mengembalikan data resep yang benar

---

### Bagian 2 — Autentikasi & Hak Akses

**Cakupan:** Login/logout, guard role, middleware, halaman Akun + Ganti Password.
**TIDAK termasuk:** Fitur POS, stok, laporan.

**Langkah:**
1. Route `GET /login`, `POST /login`, `POST /logout`.
2. View login sesuai K-00: satu form, dua tombol Masuk Admin & Masuk Kasir — keduanya submit ke endpoint yang sama dengan parameter `role`.
3. Middleware `RoleMiddleware` — cek `auth()->user()->role`, redirect jika salah.
4. Route group `kasir.*` dan `admin.*` dengan prefix dan middleware.
5. View Akun (K-09) — tampil nama, role, username; form Ganti Password (current + new + confirm).
6. Redirect setelah login: admin → `admin.laporan`, kasir → `kasir.pos`.

**Perilaku `RoleMiddleware` dan redirect — wajib konsisten:**
- Pengguna **belum login** mengakses route `kasir.*` atau `admin.*` → redirect ke `route('login')` dengan pesan flash `'Silakan login terlebih dahulu.'`
- Pengguna **sudah login sebagai kasir** mengakses route `admin.*` → redirect ke `route('kasir.pos')` dengan pesan flash `'Akses ditolak.'`
- Pengguna **sudah login sebagai admin** mengakses route `kasir.*` → redirect ke `route('admin.laporan')` dengan pesan flash `'Akses ditolak.'`
- Pengguna **sudah login** mengakses `GET /login` → redirect ke home sesuai role (admin → `admin.laporan`, kasir → `kasir.pos`).

**Kontrak route (jangan diubah di Bagian selanjutnya):**
```
login            GET/POST  /login
logout           POST      /logout
kasir.pos        GET       /kasir
kasir.akun       GET       /kasir/akun
kasir.akun.password  POST  /kasir/akun/password
admin.laporan    GET       /admin/laporan
admin.akun       GET       /admin/akun
admin.akun.password  POST  /admin/akun/password
```

**Checklist:**
- [ ] Login dengan budi.kasir redirect ke `/kasir`
- [ ] Login dengan Sari.Admin redirect ke `/admin/laporan`
- [ ] Kasir tidak bisa akses `/admin/*` (redirect ke login)
- [ ] Admin tidak bisa akses `/kasir` (redirect ke login)
- [ ] Logout bersihkan session, redirect ke login
- [ ] Ganti password memvalidasi current password sebelum update

---

### Bagian 3 — Halaman Kasir Utama (POS), Promo & Pembayaran

**Cakupan:** K-01 s/d K-04 — grid menu, keranjang, modal promo, modal bayar, struk sukses.
**TIDAK termasuk:** Riwayat, stok, menu list kasir.

**Langkah:**
1. `GET /kasir` — load semua menu dengan status; kirim ke view.
2. Filter kategori (Semua / ES TEH / KLETIKAN / SUSU / SNACK) via tab tanpa reload (Alpine.js atau Livewire).
3. Keranjang di panel kanan — tambah/kurang qty, hapus item, hitung subtotal + diskon.
4. Modal Pilih Promo (K-02) — query promo aktif + valid tanggal, validasi syarat (min_qty / min_total), hanya 1 promo.
5. Modal Bayar (K-03a tunai, K-03b QRIS) — hitung kembalian real-time.
6. `POST /kasir/transaksi` — simpan `Transaction` + `TransactionItems`, kurangi stok bahan via resep, generate `invoice_number`.
7. Struk sukses (K-04) — tampilkan detail, tombol Transaksi Baru reset keranjang.

**Kontrak route:**
```
kasir.pos            GET   /kasir
kasir.transaksi      POST  /kasir/transaksi
kasir.promos         GET   /kasir/promos        (JSON untuk modal)
```

**Aturan keamanan stok:**
- Sebelum simpan transaksi, cek `ingredient.stock >= qty_dibutuhkan` untuk semua bahan.
- Jika stok tidak cukup, kembalikan error 422 — jangan proses transaksi.
- Kurangi stok dalam satu DB transaction (`DB::transaction`).

**Checklist:**
- [ ] Menu dengan `is_available=false` tampil badge Habis, tombol + disabled
- [ ] Promo `percent` — diskon = round(subtotal × value / 100)
- [ ] Promo `fixed` — diskon = value, hanya jika subtotal ≥ min_total
- [ ] Promo `free_item` — item gratis masuk keranjang qty 1 harga 0, hanya jika total item ≥ min_qty; item gratis juga mengurangi stok bahan saat transaksi
- [ ] Server memvalidasi ulang promo saat POST transaksi (tidak percaya data client)
- [ ] Invoice number format INV-YYMMDD-NNN, unik per hari
- [ ] Stok bahan berkurang setelah transaksi berhasil
- [ ] Transaksi gagal jika stok bahan tidak cukup (tidak ada data tersimpan setengah)
- [ ] Kembalian tunai dihitung benar; QRIS tidak perlu input nominal

---

### Bagian 4 — Operasional Kasir (Riwayat, Stok, Daftar Menu)

**Cakupan:** K-05 Riwayat, K-06 Menu, K-07 Stok, K-08 Ubah Stok.
**TIDAK termasuk:** Panel admin.

**Langkah:**
1. `GET /kasir/riwayat` — transaksi milik `auth()->id()` hari ini, stat card, detail panel.
2. `GET /kasir/menu` — daftar menu read-only, badge status.
3. `GET /kasir/stok` — daftar ingredients, tab Bahan Baku / Kemasan / Histori.
4. Modal Ubah Stok (K-08) — `POST /kasir/stok/{ingredient}` — validasi: `qty > 0`, alasan wajib (`stok_masuk` / `koreksi`), simpan `StockLog`, update `ingredient.stock`.
5. Pastikan kasir tidak bisa hapus/tambah menu atau ingredient baru.

**Kontrak route:**
```
kasir.riwayat       GET   /kasir/riwayat
kasir.menu          GET   /kasir/menu
kasir.stok          GET   /kasir/stok
kasir.stok.update   POST  /kasir/stok/{ingredient}
```

**Checklist:**
- [ ] Riwayat hanya menampilkan transaksi kasir yang login
- [ ] Stat card "Transaksi Hari Ini" dan "Total Saya" akurat
- [ ] Ubah stok menyimpan StockLog dengan qty_before & qty_after benar
- [ ] Tab Histori menampilkan log stok terbaru

---

### Bagian 5 — Panel Admin (Laporan, Kelola Stok, Menu & Resep, Semua Transaksi)

**Cakupan:** A-01 s/d A-04 — semua halaman admin.
**TIDAK termasuk:** Tidak ada perubahan pada halaman kasir.

**Langkah:**
1. `GET /admin/laporan` — KPI (omzet, jumlah transaksi, produk terjual, rata-rata), bar chart 7 hari, metode bayar, menu terlaris, tombol Unduh PDF/Excel.
2. `GET /admin/stok` — sama K-07 + kolom edit (edit nama, unit, min_stock) + `POST /admin/stok` tambah item baru.
3. `GET /admin/menu` — daftar menu+resep, tombol Edit (nama, kategori, harga, bahan, kemasan), `POST /admin/menu` tambah menu baru.
4. `GET /admin/transaksi` — semua transaksi semua kasir, sama layout K-05.
5. PDF/Excel unduh via route `GET /admin/laporan/export?type=pdf&period=harian`.

**Kontrak route:**
```
admin.laporan           GET   /admin/laporan
admin.laporan.export    GET   /admin/laporan/export
admin.stok              GET   /admin/stok
admin.stok.store        POST  /admin/stok
admin.stok.update       PUT   /admin/stok/{ingredient}
admin.menu              GET   /admin/menu
admin.menu.store        POST  /admin/menu
admin.menu.update       PUT   /admin/menu/{menu}
admin.transaksi         GET   /admin/transaksi
```

**Checklist:**
- [ ] KPI laporan akurat (cocok dengan data di tabel transactions)
- [ ] Bar chart 7 hari menggunakan data transaksi nyata
- [ ] Edit menu memperbarui resep (menu_ingredients di-sync, bukan duplikat)
- [ ] Tambah bahan baru langsung muncul di halaman stok kasir
- [ ] Export PDF/Excel minimal mengandung data transaksi dan total

---

## 4. Aturan Anti-Error Antar-Bagian

### Kontrak nama kolom (jangan pernah rename setelah Bagian 1)
- `users.role` — enum `'admin'` / `'kasir'`
- `users.username` — dipakai di semua auth
- `menus.is_available` — boolean, bukan `status` string
- `ingredients.stock` — decimal, satuan di `unit`
- `transactions.invoice_number` — format `INV-YYMMDD-NNN`
- `transactions.payment_method` — enum `'tunai'` / `'qris'`

### Kontrak route (jangan rename setelah Bagian 2)
Lihat tabel per-bagian di atas. Gunakan `route('kasir.pos')` dll, jangan hardcode URL.

### Validasi input wajib
- Qty stok: `required|numeric|min:0.01`
- Alasan ubah stok: `required|in:stok_masuk,koreksi`
  - `stok_masuk` → simpan `stock_logs.type = 'in'`, `qty_change` selalu positif
  - `koreksi` → simpan `stock_logs.type = 'correction'`, `qty_change` positif jika Tambah, negatif jika Kurangi
- Payment method: `required|in:tunai,qris`
- Nominal tunai (jika tunai): `required|integer|min:{total}` — tidak boleh lebih kecil dari total tagihan
- Promo saat checkout: validasi ulang di server (jangan hanya percaya data dari client):
  - Cek `promo.is_active = true`
  - Cek `today >= promo.valid_from` dan `today <= promo.valid_until` (jika tidak null)
  - Cek syarat `min_total` / `min_qty` terpenuhi berdasarkan data server

### Aturan scope per sesi
- Kasir **hanya** bisa baca/ubah data miliknya atau data global (menu, stok).
- Kasir **tidak bisa** melihat transaksi kasir lain.
- Admin **tidak bisa** membuat transaksi baru dari panel admin.
- Setiap operasi DB yang multi-step (transaksi + kurangi stok) **wajib** dalam `DB::transaction()`.

### Urutan migrasi yang aman
```
users → menus → ingredients → menu_ingredients → promos → transactions → transaction_items → stock_logs
```
Jangan buat migrasi baru yang menambah FK ke tabel yang belum ada di urutan ini.

---

## 5. Aturan Desain UI

### Panduan Tone Warna & Komponen

Semua view **wajib** mengacu pada desain referensi di `docs/ui/` sebagai panduan utama:

- **Tone warna:** gunakan palet warna yang sama persis dengan desain di `docs/ui/` (warna primer, sekunder, background, teks, badge, border).
- **Bentuk komponen:** pertahankan radius sudut, shadow, ukuran font, padding, dan spacing dari desain referensi.
- **Komponen UI:** tombol, kartu, modal, input, badge, bottom nav — bentuk dan stylenya harus mencerminkan desain di `docs/ui/`.
- **Penyesuaian kecil diizinkan** jika diperlukan untuk kompatibilitas framework/responsive, namun **wajib dicatat** di tabel penyesuaian di bawah.
- Jangan ganti palet warna, font, atau bentuk komponen dengan alasan preferensi — hanya boleh untuk kebutuhan teknis yang tercatat.

### Tabel Penyesuaian UI

Setiap penyimpangan dari desain referensi wajib dicatat di sini:

| Bagian | Kode Layar | Komponen     | Penyesuaian                        | Alasan Teknis               |
|--------|------------|--------------|------------------------------------|------------------------------|
| —      | —          | —            | *(belum ada penyesuaian)*          | —                            |

### Aturan Sesi

- Setiap sesi **hanya mengerjakan satu Bagian** yang diminta pengguna.
- Jangan melompat ke Bagian lain tanpa instruksi eksplisit.
- Tandai checklist `[x]` di Bagian yang dikerjakan setelah setiap item selesai.
