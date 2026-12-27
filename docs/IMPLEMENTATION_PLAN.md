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

> **Catatan:** Skema ini menggunakan penamaan Bahasa Indonesia sesuai titik tengah yang disepakati. Lihat `docs/koreksi_rancangan.md` untuk daftar lengkap perubahan dari laporan.

### `pengguna`

| Kolom          | Tipe                        | Keterangan          |
|----------------|-----------------------------|---------------------|
| id             | bigint PK auto              |                     |
| nama           | varchar(100)                | nama lengkap        |
| username       | varchar(50) unique          | credential login    |
| peran          | enum('admin','kasir')       |                     |
| password       | varchar                     | bcrypt              |
| remember_token | varchar(100) nullable       |                     |
| created_at / updated_at | timestamps         |                     |

> Kolom `email` dan `email_verified_at` dari migrasi default **dihapus**; login pakai `username`.

### `menu`

| Kolom    | Tipe                                    | Keterangan                           |
|----------|-----------------------------------------|--------------------------------------|
| id       | bigint PK auto                          |                                      |
| nama     | varchar(100)                            |                                      |
| kategori | enum('ES TEH','KLETIKAN','SUSU','SNACK')|                                      |
| harga    | unsignedInteger                         | dalam Rupiah                         |
| gambar   | varchar nullable                        | path gambar                          |
| terlaris | boolean default false                   | badge "Terlaris"                     |
| tersedia | boolean default true                    | lihat aturan di bawah                |
| created_at / updated_at | timestamps             |                                      |

**Aturan `tersedia`:**
- `true` = menu bisa dipesan, tampil normal.
- `false` = badge "Habis", tombol + disabled, **tidak bisa masuk keranjang**.
- Kolom ini diset **manual** oleh admin via edit menu (Bagian 5). Sistem **tidak** mengubah `tersedia` otomatis berdasarkan stok bahan, karena stok bahan dikurangi saat transaksi berhasil — bukan saat menu dipilih.
- Jika stok bahan tidak mencukupi saat `POST /kasir/transaksi`, transaksi ditolak (error 422) tanpa mengubah `tersedia`.

### `bahan` (bahan baku & kemasan)

| Kolom          | Tipe                           | Keterangan              |
|----------------|--------------------------------|-------------------------|
| id             | bigint PK auto                 |                         |
| nama           | varchar(100)                   | contoh: Serbuk Mangga   |
| jenis          | enum('bahan_baku','kemasan')   |                         |
| satuan         | varchar(20)                    | gr / ml / pcs           |
| stok           | decimal(10,2) default 0        |                         |
| stok_minimum   | decimal(10,2) default 0        | threshold "Menipis"     |
| created_at / updated_at | timestamps          |                         |

### `komposisi_menu` (resep — pivot menu ↔ bahan)

| Kolom    | Tipe            | Keterangan              |
|----------|-----------------|-------------------------|
| id       | bigint PK auto  |                         |
| menu_id  | FK → menu.id    |                         |
| bahan_id | FK → bahan.id   |                         |
| jumlah   | decimal(10,2)   | jumlah bahan per 1 menu |

### `promo`

| Kolom               | Tipe                                       | Keterangan                              |
|---------------------|--------------------------------------------|-----------------------------------------|
| id                  | bigint PK auto                             |                                         |
| nama                | varchar(100)                               | contoh: Diskon 10%                      |
| jenis               | enum('persentase','nominal','gratis_item') |                                         |
| nilai               | decimal(10,2) default 0                    | lihat aturan per-jenis di bawah         |
| min_jumlah_item     | unsignedInteger nullable                   | min item (untuk gratis_item)            |
| min_total_belanja   | unsignedInteger nullable                   | min belanja dalam Rupiah (untuk nominal)|
| menu_gratis_id      | FK → menu.id nullable                      | item gratis (hanya gratis_item)         |
| berlaku_dari        | date nullable                              |                                         |
| berlaku_hingga      | date nullable                              |                                         |
| aktif               | boolean default true                       |                                         |
| created_at / updated_at | timestamps                           |                                         |

**Aturan kalkulasi diskon per jenis:**
- `'persentase'` — `total_diskon = round(subtotal * nilai / 100)`. Kolom `min_jumlah_item`, `min_total_belanja`, `menu_gratis_id` diabaikan.
- `'nominal'` — `total_diskon = nilai`. Promo **hanya berlaku** jika `subtotal >= min_total_belanja`. `min_jumlah_item` dan `menu_gratis_id` diabaikan.
- `'gratis_item'` — `total_diskon = harga menu_gratis_id` (item gratis ditambah ke keranjang dengan harga 0). Promo **hanya berlaku** jika jumlah item dalam keranjang `>= min_jumlah_item`. `min_total_belanja` diabaikan.

> `total_diskon` yang disimpan di `transaksi` selalu dalam Rupiah bulat, terlepas dari jenis promo.

### `transaksi`

| Kolom              | Tipe                        | Keterangan                               |
|--------------------|-----------------------------|------------------------------------------|
| id                 | bigint PK auto              |                                          |
| nomor_invoice      | varchar(20) unique          | format: INV-YYMMDD-NNN                   |
| pengguna_id        | FK → pengguna.id            | kasir yang memproses                     |
| promo_id           | FK → promo.id nullable      |                                          |
| subtotal           | unsignedInteger             |                                          |
| total_diskon       | unsignedInteger default 0   |                                          |
| total_bayar        | unsignedInteger             |                                          |
| metode_pembayaran  | enum('tunai','qris')        |                                          |
| jumlah_dibayar     | unsignedInteger nullable    | nominal tunai diterima                   |
| kembalian          | unsignedInteger nullable    |                                          |
| status             | enum('lunas') default 'lunas' | saat ini hanya lunas                   |
| created_at / updated_at | timestamps             |                                          |

### `detail_transaksi`

| Kolom        | Tipe                   | Keterangan                  |
|--------------|------------------------|-----------------------------|
| id           | bigint PK auto         |                             |
| transaksi_id | FK → transaksi.id      |                             |
| menu_id      | FK → menu.id           |                             |
| nama_menu    | varchar(100)           | snapshot nama saat bayar    |
| harga_satuan | unsignedInteger        | snapshot harga              |
| jumlah       | unsignedSmallInteger   |                             |
| subtotal     | unsignedInteger        |                             |

### `riwayat_stok`

| Kolom             | Tipe                                | Keterangan                          |
|-------------------|-------------------------------------|-------------------------------------|
| id                | bigint PK auto                      |                                     |
| bahan_id          | FK → bahan.id                       |                                     |
| pengguna_id       | FK → pengguna.id                    | siapa yang ubah stok                |
| jenis             | enum('masuk','keluar','koreksi')    | lihat keterangan di bawah           |
| jumlah_perubahan  | decimal(10,2)                       | positif = tambah, negatif = kurang  |
| stok_sebelum      | decimal(10,2)                       |                                     |
| stok_sesudah      | decimal(10,2)                       |                                     |
| keterangan        | varchar(255) nullable               | catatan opsional                    |
| dibuat_pada       | timestamp                           |                                     |

**Aturan pengisian `riwayat_stok.jenis`:**
- `'masuk'` — input manual kasir/admin melalui modal Ubah Stok (pilih "Tambah", alasan "Stok Masuk")
- `'keluar'` — **otomatis oleh sistem** saat transaksi selesai (Bagian 3), bukan dari input kasir
- `'koreksi'` — input manual kasir/admin melalui modal Ubah Stok (pilih "Tambah" atau "Kurangi", alasan "Koreksi")

> Kasir hanya bisa menghasilkan log bertipe `'masuk'` atau `'koreksi'`. Jenis `'keluar'` **tidak pernah dipilih manual** — hanya ditulis otomatis oleh `TransaksiController` setelah transaksi berhasil.

---

## 3. Pembagian 5 Bagian Pengerjaan

---

### Bagian 1 — Pondasi Database, Migrasi Inti, Model & Seeder Awal

**Cakupan:** Semua migrasi database, Model Eloquent, relasi, dan seeder data awal.
**TIDAK termasuk:** views, routes aplikasi, auth.

**Langkah:**
1. Buat migrasi `pengguna` — hapus `email/email_verified_at`, tambah `username` + `peran`.
2. Buat migrasi `menu`, `bahan`, `komposisi_menu`, `promo`, `transaksi`, `detail_transaksi`, `riwayat_stok` (urutan sesuai FK).
3. Buat Model: `Pengguna`, `Menu`, `Bahan`, `KomposisiMenu`, `Promo`, `Transaksi`, `DetailTransaksi`, `RiwayatStok` dengan relasi `belongsTo`/`hasMany`/`belongsToMany`.
4. Buat seeder: 1 admin (Sari.Admin), 1 kasir (budi.kasir), menu sample, bahan baku/kemasan, komposisi menu, 1 promo aktif.
5. Jalankan `php artisan migrate:fresh --seed`.

**Checklist:**
- [x] Migrasi `pengguna` berhasil dengan `username` + `peran`
- [x] Semua 7 migrasi baru berjalan tanpa error
- [x] `php artisan migrate:fresh --seed` sukses
- [x] `Pengguna::count()` = 2, `Menu::count()` ≥ 5, `Bahan::count()` ≥ 5
- [x] Relasi `Menu::bahan()` mengembalikan data komposisi resep yang benar

---

### Bagian 2 — Autentikasi & Hak Akses

**Cakupan:** Login/logout, guard role, middleware, halaman Akun + Ganti Password.
**TIDAK termasuk:** Fitur POS, stok, laporan.

**Langkah:**
1. Route `GET /login`, `POST /login`, `POST /logout`.
2. View login sesuai K-00: satu form, dua tombol Masuk Admin & Masuk Kasir — keduanya submit ke endpoint yang sama dengan parameter `role`.
3. Middleware `RoleMiddleware` — cek `auth()->user()->peran`, redirect jika salah.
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
- [x] Login dengan budi.kasir redirect ke `/kasir`
- [x] Login dengan Sari.Admin redirect ke `/admin/laporan`
- [x] Kasir tidak bisa akses `/admin/*` (redirect ke kasir.pos)
- [x] Admin tidak bisa akses `/kasir` (redirect ke admin.laporan)
- [x] Logout bersihkan session, redirect ke login
- [x] Ganti password memvalidasi current password sebelum update

---

### Bagian 3 — Halaman Kasir Utama (POS), Promo & Pembayaran

**Cakupan:** K-01 s/d K-04 — grid menu, keranjang, modal promo, modal bayar, struk sukses.
**TIDAK termasuk:** Riwayat, stok, menu list kasir.

**Langkah:**
1. `GET /kasir` — load semua menu dengan status; kirim ke view.
2. Filter kategori (Semua / ES TEH / KLETIKAN / SUSU / SNACK) via tab tanpa reload (Alpine.js atau Livewire).
3. Keranjang di panel kanan — tambah/kurang jumlah, hapus item, hitung subtotal + diskon.
4. Modal Pilih Promo (K-02) — query promo aktif + valid tanggal, validasi syarat (min_jumlah_item / min_total_belanja), hanya 1 promo.
5. Modal Bayar (K-03a tunai, K-03b QRIS) — hitung kembalian real-time.
6. `POST /kasir/transaksi` — simpan `Transaksi` + `DetailTransaksi`, kurangi stok bahan via resep, generate `nomor_invoice`.
7. Struk sukses (K-04) — tampilkan detail, tombol Transaksi Baru reset keranjang.

**Kontrak route:**
```
kasir.pos            GET   /kasir
kasir.transaksi      POST  /kasir/transaksi
kasir.promos         GET   /kasir/promos        (JSON untuk modal)
```

**Aturan keamanan stok:**
- Sebelum simpan transaksi, cek `bahan.stok >= jumlah_dibutuhkan` untuk semua bahan.
- Jika stok tidak cukup, kembalikan error 422 — jangan proses transaksi.
- Kurangi stok dalam satu DB transaction (`DB::transaction`).

**Checklist:**
- [x] Menu dengan `tersedia=false` tampil badge Habis, tombol + disabled
- [x] Promo `persentase` — diskon = round(subtotal × nilai / 100)
- [x] Promo `nominal` — diskon = nilai, hanya jika subtotal ≥ min_total_belanja
- [x] Promo `gratis_item` — item gratis masuk keranjang jumlah 1 harga 0, hanya jika total item ≥ min_jumlah_item; item gratis juga mengurangi stok bahan saat transaksi
- [x] Server memvalidasi ulang promo saat POST transaksi (tidak percaya data client)
- [x] Nomor invoice format INV-YYMMDD-NNN, unik per hari
- [x] Stok bahan berkurang setelah transaksi berhasil
- [x] Transaksi gagal jika stok bahan tidak cukup (tidak ada data tersimpan setengah)
- [x] Kembalian tunai dihitung benar; QRIS tidak perlu input nominal

---

### Bagian 4 — Operasional Kasir (Riwayat, Stok, Daftar Menu)

**Cakupan:** K-05 Riwayat, K-06 Menu, K-07 Stok, K-08 Ubah Stok.
**TIDAK termasuk:** Panel admin.

**Langkah:**
1. `GET /kasir/riwayat` — transaksi milik `auth()->id()` hari ini, stat card, detail panel.
2. `GET /kasir/menu` — daftar menu read-only, badge status.
3. `GET /kasir/stok` — daftar bahan, tab Bahan Baku / Kemasan / Histori.
4. Modal Ubah Stok (K-08) — `POST /kasir/stok/{bahan}` — validasi: `jumlah > 0`, alasan wajib (`stok_masuk` / `koreksi`), simpan `RiwayatStok`, update `bahan.stok`.
5. Pastikan kasir tidak bisa hapus/tambah menu atau bahan baru.

**Kontrak route:**
```
kasir.riwayat       GET   /kasir/riwayat
kasir.menu          GET   /kasir/menu
kasir.stok          GET   /kasir/stok
kasir.stok.update   POST  /kasir/stok/{bahan}
```

**Checklist:**
- [x] Riwayat hanya menampilkan transaksi kasir yang login
- [x] Stat card "Transaksi Hari Ini" dan "Total Saya" akurat
- [x] Ubah stok menyimpan RiwayatStok dengan stok_sebelum & stok_sesudah benar
- [x] Tab Histori menampilkan log stok terbaru

---

### Bagian 5 — Panel Admin (Laporan, Kelola Stok, Menu & Resep, Semua Transaksi)

**Cakupan:** A-01 s/d A-04 — semua halaman admin.
**TIDAK termasuk:** Tidak ada perubahan pada halaman kasir.

**Langkah:**
1. `GET /admin/laporan` — KPI (omzet, jumlah transaksi, produk terjual, rata-rata), bar chart 7 hari, metode bayar, menu terlaris, tombol Unduh PDF/Excel.
2. `GET /admin/stok` — sama K-07 + kolom edit (edit nama, satuan, stok_minimum) + `POST /admin/stok` tambah item baru.
3. `GET /admin/menu` — daftar menu+resep, tombol Edit (nama, kategori, harga, bahan, kemasan), `POST /admin/menu` tambah menu baru.
4. `GET /admin/transaksi` — semua transaksi semua kasir, sama layout K-05.
5. PDF/Excel unduh via route `GET /admin/laporan/export?type=pdf&period=harian`.

**Kontrak route:**
```
admin.laporan           GET   /admin/laporan
admin.laporan.export    GET   /admin/laporan/export
admin.stok              GET   /admin/stok
admin.stok.store        POST  /admin/stok
admin.stok.update       PUT   /admin/stok/{bahan}
admin.menu              GET   /admin/menu
admin.menu.store        POST  /admin/menu
admin.menu.update       PUT   /admin/menu/{menu}
admin.transaksi         GET   /admin/transaksi
```

**Checklist:**
- [x] KPI laporan akurat (cocok dengan data di tabel transaksi)
- [x] Bar chart 7 hari menggunakan data transaksi nyata
- [x] Edit menu memperbarui resep (komposisi_menu di-sync, bukan duplikat)
- [x] Tambah bahan baru langsung muncul di halaman stok kasir
- [x] Export CSV mengandung data transaksi dan total (PDF/Excel tidak dipakai — tidak ada library, diganti CSV native PHP)

---

## 4. Aturan Anti-Error Antar-Bagian

### Kontrak nama kolom (jangan pernah rename setelah Bagian 1)
- `pengguna.peran` — enum `'admin'` / `'kasir'`
- `pengguna.username` — dipakai di semua auth
- `menu.tersedia` — boolean, bukan `status` string
- `bahan.stok` — decimal, satuan di `satuan`
- `transaksi.nomor_invoice` — format `INV-YYMMDD-NNN`
- `transaksi.metode_pembayaran` — enum `'tunai'` / `'qris'`

### Kontrak route (jangan rename setelah Bagian 2)
Lihat tabel per-bagian di atas. Gunakan `route('kasir.pos')` dll, jangan hardcode URL.

### Validasi input wajib
- Jumlah stok: `required|numeric|min:0.01`
- Alasan ubah stok: `required|in:stok_masuk,koreksi`
  - `stok_masuk` → simpan `riwayat_stok.jenis = 'masuk'`, `jumlah_perubahan` selalu positif
  - `koreksi` → simpan `riwayat_stok.jenis = 'koreksi'`, `jumlah_perubahan` positif jika Tambah, negatif jika Kurangi
- Metode pembayaran: `required|in:tunai,qris`
- Nominal tunai (jika tunai): `required|integer|min:{total_bayar}` — tidak boleh lebih kecil dari total tagihan
- Promo saat checkout: validasi ulang di server (jangan hanya percaya data dari client):
  - Cek `promo.aktif = true`
  - Cek `today >= promo.berlaku_dari` dan `today <= promo.berlaku_hingga` (jika tidak null)
  - Cek syarat `min_total_belanja` / `min_jumlah_item` terpenuhi berdasarkan data server

### Aturan scope per sesi
- Kasir **hanya** bisa baca/ubah data miliknya atau data global (menu, stok).
- Kasir **tidak bisa** melihat transaksi kasir lain.
- Admin **tidak bisa** membuat transaksi baru dari panel admin.
- Setiap operasi DB yang multi-step (transaksi + kurangi stok) **wajib** dalam `DB::transaction()`.

### Urutan migrasi yang aman
```
pengguna → menu → bahan → komposisi_menu → promo → transaksi → detail_transaksi → riwayat_stok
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
| 3      | K-01       | Layout POS   | `flex-col md:flex-row` — panel pesanan di bawah grid di mobile | Mencegah overflow horizontal di layar sempit |
| 3      | K-01       | Panel pesanan | `w-full md:w-80` — full-width di mobile | Konsekuensi layout responsif |
| 3      | K-01       | Tombol + menu kartu | `w-11 h-11` (dari `w-8 h-8`) | Min. tappable 44px untuk touchscreen |
| 3      | K-01       | Tombol ±/+ keranjang | `w-11 h-11` (dari `w-6 h-6`) | Min. tappable 44px untuk jari kasir |
| 3      | K-03a/b    | Modal bayar  | Tambah tombol ×, overlay `@click` tutup modal | Kasir bisa batal tanpa refresh |
| 3      | K-03b      | QRIS invoice ref | Hapus baris `invoiceTemp` yang selalu kosong | Invoice belum ada sebelum server respond |
| 4      | K-05       | Panel detail | Klik baris tabel tampilkan detail di panel kanan (Alpine x-data), bukan halaman baru | Lebih cepat untuk kasir yang ingin cek riwayat |
| 4      | K-07/08    | Tombol ±     | `w-9 h-9 rounded-xl` — ukuran tappable, sudut persegi panjang vs bulat di ref | Konsistensi dengan tombol keranjang POS |
| 5      | K-01       | Layout POS breakpoint | `md:flex-row` → `lg:flex-row`, border panel kanan mobile: `border-t lg:border-t-0 lg:border-l` | Desain referensi dua kolom baru muat di tablet landscape ke atas |
| 5      | K-01       | Panel pesanan lebar | `w-80` → `lg:w-[380px] xl:w-[410px]` | Sesuai referensi ~380px; tombol Bayar lebih lebar |
| 5      | K-01       | Area gambar kartu Habis | `bg-green-50` → `bg-gray-100` saat `tersedia=false` | Membedakan visual menu aktif vs habis sesuai referensi |
| 5      | K-01       | Badge Habis posisi | Kanan atas → kiri atas, badge Terlaris disembunyikan jika menu Habis | Konsisten dengan desain referensi; menghindari overlap dua badge |
| 5      | Seeder     | Data sample menu | Tambah Es Teh Melon, Keripik Pisang; Susu Coklat jadi `tersedia=false` | Grid K-01 perlu min 1 Habis dan min 8 item lintas kategori |
| 5      | K-01       | Struktur layout POS | Hapus `height:calc+overflow-hidden`, ganti ke scroll halaman biasa; panel kanan `sticky top-16`; wrapper `flex-col lg:flex-row items-start gap-4 px-4 py-3` | Kelas arbitrary `w-[380px]` tidak ter-generate Tailwind sebelum build; `overflow-hidden` collapse panel kiri |
| 6      | K-01       | Layout POS viewport-lock | lg: container `h-[calc(100dvh-48px)]`, kolom kiri `overflow-y-auto`, panel `h-full flex-col`; mobile: `pb-16`, daftar `max-h-[40dvh]` | Halaman POS tidak boleh punya scrollbar global; header+bottom-nav tinggi tetap |
| 6      | K-01       | Inline style → Tailwind | Panel `style="width:380px"` → `lg:w-[380px]`; grid `style="display:grid;..."` → `grid grid-cols-[repeat(auto-fill,minmax(150px,1fr))]`; daftar item hapus `style="max-height:calc(...)"` → `flex-1 min-h-0 overflow-y-auto` | Tailwind v4 men-generate kelas arbitrary saat build |
| 6      | K-01       | Baris keranjang ringkas | Satu baris: nama+harga / stepper / subtotal; maks 64px. Tombol − jadi trash saat jumlah=1 | Hemat ruang vertikal; kasir langsung paham hapus item |
| 6      | K-01       | Gradient daftar item | `pointer-events-none` gradient `h-4` di atas dan bawah daftar keranjang | Petunjuk visual bahwa daftar bisa di-scroll |
| 6      | K-01       | Tombol ± keranjang | `w-8 h-8` → `w-11 h-11` (44px min tappable) | Standar WCAG touch target |
| 6      | K-01       | Tombol + kartu menu | `w-9 h-9` → `w-11 h-11` | Standar WCAG touch target |
| 6      | K-01       | Tab filter kategori | `py-1.5` → `h-11`; sticky di desktop | 44px min tappable; tetap terlihat saat scroll grid |
| 6      | K-01       | Bar promo | `py-2.5` → `min-h-11`; tombol Pilih/Ganti `h-11` | 44px min tappable |
| 6      | K-01       | Tombol Bayar | `py-3` → `h-12` (48px) | Tombol utama lebih besar dari target minimum |
| 6      | K-01       | Grid menu kolom | `repeat(5,...)` → `repeat(auto-fill,minmax(150px,1fr))` | Responsif; plan minta 180px tapi 150px lebih cocok agar 2 kolom muat di 390px |
| 7      | Semua      | Palet warna | Skala `green-*` ditimpa zaitun lewat `@theme` (50 `#F1F5EC` … 900 `#212B1A`), nama kelas di view tidak diubah | Ganti tema cukup di satu file CSS, 122 pemakaian `green-*` ikut berubah |
| 7      | Semua      | Warna aksen | `amber-400` & `amber-500` `#D49837`, `red-500` `#B3382C`, `red-600` `#9A2F25` | Menyamakan aksen dengan tema zaitun |
| 7      | Semua      | Token teks | Tambah `--color-ink` `#1F2A18` (kelas `text-ink`) | Teks gelap yang menyatu dengan latar zaitun |
| 7      | K-01       | Badge Terlaris | `text-white` → `text-ink` | Kontras teks di atas amber `#D49837` lebih baik dari putih |
| 7      | Semua      | Latar halaman | `bg-gray-100` → `bg-[#E8E8E8]` di `layouts/app.blade.php`; kartu tetap `bg-white` | Latar netral sesuai tema; abu-abu Tailwind terlalu kebiruan |
| 18     | Semua      | Logo merek (`logo-icon.svg`, `logo-utama.svg`) | Kotak latar hijau & `ring-*` dihapus; logo tampil bebas dan diperbesar di hero, footer, login, dan topbar/sidebar | Logo gelas es teh lebih jelas terbaca dan menyatu di latar gelap maupun terang |
| 18     | K-00       | Halaman Login (`auth/login.blade.php`) | Bingkai hampir penuh 1 layar desktop (`max-w-7xl`, `lg:h-screen`, `rounded-[28px]`), 2 sisi dipisah kurva organik: kiri putih berbasis teks + logo, kanan zaitun gelap untuk form masuk | Menyelaraskan identitas visual dengan landing page tanpa meluber vertikal dan tanpa foto mengganggu |
| 18     | A-01       | Dashboard Laporan (`admin/laporan.blade.php`) | 4 kartu KPI dibuat kompak; grafik Hari Ini/7 Hari/30 Hari diseragamkan menjadi kurva area halus ber-headroom ~22% dengan overlay HTML untuk sumbu Y/X, garis rata-rata, & hover tooltip `@mousemove`; tambah tab `Ringkasan Kedai \| Kinerja Kasir` | Menghindari puncak mentok atas, mengatasi keterbatasan `<template>` Alpine di dalam `<svg>`, memuat grafik penuh dalam 1 layar, dan memantau setoran per kasir tanpa menambah menu sidebar baru |
| 18     | A-03       | Kelola Menu Admin (`admin/menu.blade.php`) | Tambah pencarian, filter status & kategori, thumbnail 56px, indikator resep, alert validasi `$errors` + cek file instan 2 MB, tombol aksi `w-11 h-11` | Katalog 35 menu mudah disaring, error upload tidak gagal diam-diam, dan target sentuh >= 44px |
| 18     | A-04       | Transaksi Admin (`admin/transaksi.blade.php`) | Tambah preset tanggal cepat, input `tanggal_dari` - `tanggal_sampai`, dropdown filter `kasir_id`, dan ringkasan omzet terfilter | Memudahkan audit transaksi harian & drill-down langsung dari tab Kinerja Kasir |
| 18     | K-03       | Pencarian Member POS (`_modal_bayar.blade.php`) | Input member menerima nama maupun nomor HP dengan daftar pilih otomatis | Kasir tetap bisa menemukan member meski pembeli lupa nomor HP |
| 18     | P-01       | Landing Page (`landing.blade.php`, `app.css`) | 5 seksi full-bleed tanpa kotak `rounded-[28px]` dengan CSS scroll-snap desktop (`lg:snap-start`), dot nav vertikal kanan, FAQ+Footer digabung di layar terakhir, dan seksi Menu 1 layar tetap (search bar + sidebar kategori vertikal kiri + scroll mandiri 35 menu di kanan) | Tampilan lebih lapang, perpindahan antar bagian rapi otomatis saat scroll, dan jelajah 35 menu nyaman tanpa menggeser halaman |

### Aturan Sesi

- Setiap sesi **hanya mengerjakan satu Bagian** yang diminta pengguna.
- Jangan melompat ke Bagian lain tanpa instruksi eksplisit.
- Tandai checklist `[x]` di Bagian yang dikerjakan setelah setiap item selesai.

### Bagian 6 — Penyempurnaan UI/UX Halaman POS (K-01)

**Cakupan:** resources/views/kasir/pos.blade.php dan CSS terkait.
**TIDAK termasuk:** controller, route, skema database, halaman lain.

**Langkah:**
1. Pastikan Tailwind ter-build; hapus inline style (lebar panel, grid) jika kelas sudah ter-generate.
2. Seluruh kartu menu bisa diketuk untuk menambah ke keranjang (menu Habis: nonaktif).
3. Badge jumlah di kartu jika item sudah ada di keranjang.
4. Semua tombol interaktif min. 44x44px (+/- keranjang, + kartu, tombol tab).
5. Grid menu responsif: repeat(auto-fill, minmax(180px, 1fr)).
6. Keranjang: tombol hapus item, tombol "Kosongkan", efek gradient di tepi daftar yang bisa di-scroll.
7. Keranjang: gabungkan baris "harga x jumlah" agar lebih padat; perkuat hierarki tipografi.
8. Bar promo: tinggi min. 44px, ikon label, teks lebih terbaca.
9. Tombol Bayar menampilkan total: "Bayar · Rp29.000".
10. Perbaiki posisi/kontras badge Terlaris dan Habis; kategori text-gray-500.
11. Catat setiap penyimpangan dari docs/ui/ di Tabel Penyesuaian UI.

**Checklist:**
- [x] Tidak ada inline style baru di pos.blade.php
- [x] Tap seluruh kartu menambah item; menu Habis tidak bisa
- [x] Badge jumlah muncul dan berkurang saat item dikurangi
- [x] Semua tombol >= 44px
- [x] Hapus item dan Kosongkan keranjang berfungsi, promo di-reset jika keranjang kosong
- [ ] Layout tidak rusak di lebar tablet (768px) dan HP (390px)
- [x] Logika pos() (hitung subtotal/diskon, fetch) tidak berubah perilakunya

#### Bagian 6-2a — Kartu Menu, Badge Jumlah, Kosongkan, dan Tinggi POS

**Cakupan:** `pos/_grid_menu`, `pos/_panel_pesanan`, `pos/_script` (hanya menambah state/fungsi), `pos.blade.php`.
**TIDAK termasuk:** modal, controller, route, layout, rumus subtotal/diskon/total, fungsi tambah/kurang yang ada.

**Langkah:**
1. Seluruh permukaan kartu menu dapat diketuk untuk menambah item (`role="button"`, `tabindex="0"`, `@keydown.enter`); menu Habis tidak dapat diketuk. Tombol `+` dijadikan elemen visual (tanpa handler) agar satu ketukan hanya menambah satu item. Nama menu dikirim dengan `@js($m->nama)`, bukan `addslashes()`.
2. Badge jumlah di pojok kiri atas kartu (`bg-primary`) dan ring `ring-primary` selama item ada di keranjang; helper `jumlahDi(id)` mengembalikan jumlah item (0 bila tidak ada).
3. Tombol "Kosongkan" di header panel, hanya tampil bila keranjang terisi, tinggi `h-11`. Konfirmasi dua ketukan tanpa `alert`: ketukan pertama mengubah label menjadi "Yakin?" dan kembali normal setelah 3 detik; `kosongkan()` ikut mereset `promoTerpilih` dan `promoTemp`.
4. Hasil ukur: header = **56px** (py-3 24 + tombol h-8 32), bottom nav = **65px** (py-2 16 + ikon 24 + gap 4 + label 16 + indikator 4 + border 1); `main` layout memakai `pb-20` (80px). Calc lg diubah dari `100dvh-108px` ke `calc(100dvh-136px)` (56 + 80) sehingga halaman POS tidak punya scrollbar dan tombol Bayar tidak terpotong bottom nav. Layout tidak diubah.
5. Gradient tepi atas daftar item hanya tampil saat daftar digulir (`daftarScrolled` diisi dari `@scroll` saat `scrollTop > 0`), sehingga tidak menutupi tombol baris pertama saat daftar di posisi atas.

**Checklist:**
- [x] Kartu menu bisa diketuk; Habis tidak; tombol `+` tidak menambah ganda
- [x] Badge jumlah + ring primary pada kartu yang ada di keranjang
- [x] Tombol Kosongkan dengan konfirmasi dua ketukan dan reset promo
- [x] Tinggi area POS lg = `calc(100dvh-136px)` (header 56 + pb 80; nav 65)
- [x] Gradient atas hanya tampil saat daftar digulir

#### Bagian 6-2b — Keranjang Persisten, Toast, dan Validasi Promo

**Cakupan:** `pos/_script`, `pos.blade.php` (markup toast), dokumen.
**TIDAK termasuk:** modal, controller, route, layout, rumus subtotal/diskon/total.

**Langkah:**
1. Keranjang disimpan ke `localStorage` dengan kunci `keranjang_{auth()->id()}` berisi `{tanggal, keranjang, promoId}` lewat `$watch` pada `keranjang` dan `promoTerpilih`; semua akses `localStorage` dibungkus `try/catch`.
2. Saat halaman dimuat (`init()`): simpanan dibuang bila `tanggal` bukan hari ini; item dicocokkan dengan data menu terkini yang dikirim via `@json` (item Habis atau sudah tidak ada dibuang, harga dan nama memakai data terbaru); promo hanya dipulihkan bila id-nya masih ada di `/kasir/promos` dan syaratnya terpenuhi; lalu `hitungDiskon()`.
3. Penyimpanan dihapus di `transaksiBaruReset()` dan `kosongkan()`; keranjang kosong tidak menulis simpanan.
4. Toast kecil `aria-live="polite"` di atas bottom nav, hilang sendiri setelah 3 detik, ada tombol tutup: sukses "Promo dipasang: <nama>", gagal menampilkan alasan.
5. `terapkanPromo(p)`: syarat `min_total_belanja` dan `min_jumlah_item` dicek lebih dulu; bila belum terpenuhi promo tidak dipasang, modal tetap terbuka, dan toast gagal menyebut kekurangan (mis. "Kurang Rp5.000 dari minimal belanja").
6. Temuan (tidak diubah): di frontend, promo `gratis_item` **tidak** menambahkan item ke keranjang; `diskon()` hanya mengembalikan `menu_gratis.harga` sehingga total berkurang dan tampil sebagai baris Diskon. Perlakuan sisi server tidak diperiksa pada tugas ini.

**Checklist:**
- [x] Keranjang + promo tersimpan dan dipulihkan hanya untuk hari yang sama
- [x] Item Habis/hilang dibuang dan harga memakai data menu terkini saat dipulihkan
- [x] Promo dipulihkan hanya bila id masih ada dan syarat terpenuhi
- [x] Simpanan dihapus di `transaksiBaruReset()` dan `kosongkan()`
- [x] Toast sukses/gagal dengan `aria-live`, auto-hilang 3 detik, tombol tutup
- [x] Promo ditolak dengan alasan kekurangan bila syarat belum terpenuhi

### Bagian 9 — Admin Kelola Promo

**Cakupan:** `Admin/PromoAdminController`, `admin/promo.blade.php`, tab Menu | Promo, route grup admin, satu test.
**TIDAK termasuk:** kasir/POS, `TransaksiController`, migrasi lama, bottom nav, hapus promo.

**Langkah:**
1. Ikuti pola `MenuAdminController` dan `admin/menu.blade.php`: daftar promo + modal tambah/edit. Tidak ada hapus karena promo bisa sudah dipakai transaksi; status nonaktif lewat toggle.
2. Validasi per jenis dengan pesan Bahasa Indonesia: `persentase` nilai 1–100; `nominal` nilai > 0 dan `min_total_belanja` opsional; `gratis_item` wajib `menu_gratis_id` dan `min_jumlah_item` ≥ 1; `berlaku_hingga` tidak boleh sebelum `berlaku_dari`.
3. Daftar menampilkan status (Aktif / Nonaktif / Kedaluwarsa) dan syarat ringkas (potongan, minimal belanja, minimal item).
4. Tab "Menu | Promo" di halaman admin menu dan promo.
5. Satu test: kasir tidak bisa membuka `/admin/promo` (dialihkan), admin bisa (200).
6. Kelas semantik (`bg-primary`, `text-bahaya`, `text-ink`), tombol minimal 44px, tanpa hex dan tanpa style inline.

**Kontrak route (grup admin):**
```
admin.promo               GET   /admin/promo
admin.promo.store         POST  /admin/promo
admin.promo.update        PUT   /admin/promo/{promo}
admin.promo.nonaktifkan   POST  /admin/promo/{promo}/nonaktifkan   (toggle aktif)
```

**Checklist:**
- [x] Halaman `/admin/promo` menampilkan daftar + modal tambah/edit
- [x] Validasi per jenis dengan pesan Bahasa Indonesia
- [x] Status Aktif / Nonaktif / Kedaluwarsa + syarat ringkas tampil
- [x] Toggle aktif/nonaktif tanpa hapus data
- [x] Test: kasir ditolak, admin 200 (`PromoAdminTest`)
- [x] Tab Menu | Promo di kedua halaman admin

### Bagian 10 — Admin Kelola Akun Kasir

**Cakupan:** migrasi baru (`pengguna.aktif`), `Admin/KasirAdminController`, `admin/akun.blade.php` (tab Profil saya | Kasir), `Pengguna`, `PastikanPeran`, `AuthController`, route grup admin, satu file test.
**TIDAK termasuk:** `AkunController` (dipakai bersama kasir), view `akun.blade.php` bersama, `Kasir/*`, bottom nav, hapus akun.

**Langkah:**
1. Migrasi baru menambah `pengguna.aktif` boolean default `true`; akun lama otomatis aktif. Tanpa mengubah migrasi lama.
2. `admin/akun` dirender `KasirAdminController@index` dengan dua tab Alpine: Profil saya dan Kasir. Tab Kasir: daftar kasir (nama, username, status Aktif/Nonaktif), tombol Tambah, Ubah nama, Reset password, Aktifkan/Nonaktifkan.
3. Tambah kasir: nama wajib, username unik, password awal minimal 8 karakter. Password di-hash lewat `Hash::make`, sama seperti `AkunController::gantiPassword`; tidak pernah ditampilkan.
4. Reset password: admin mengisi password baru (minimal 8), disimpan ter-hash.
5. Nonaktif: login ditolak dengan pesan "Akun ini dinonaktifkan. Hubungi admin."; sesi yang sedang berjalan diputus di `PastikanPeran` (logout + invalidate) pada permintaan berikutnya.
6. Hanya `peran = kasir` yang dikelola; id admin lain menghasilkan 404 sehingga admin tidak bisa menonaktifkan dirinya sendiri. Tidak ada hapus.
7. Kolom tambah (username, password awal) dibungkus `<template x-if="!form.id">` agar tidak ikut DOM saat mode ubah.
8. Kelas semantik (`bg-primary`, `text-bahaya`), tombol minimal 44px, tanpa hex dan tanpa style inline.

**Kontrak route (grup admin):**
```
admin.akun                  GET   /admin/akun                        (view admin/akun)
admin.akun.kasir.store      POST  /admin/akun/kasir
admin.akun.kasir.update     PUT   /admin/akun/kasir/{pengguna}       (ubah nama)
admin.akun.kasir.reset      POST  /admin/akun/kasir/{pengguna}/reset
admin.akun.kasir.toggle     POST  /admin/akun/kasir/{pengguna}/toggle
```

**Checklist:**
- [x] Migrasi `pengguna.aktif` default true, akun lama aktif
- [x] Tab Profil saya | Kasir di `admin/akun.blade.php`
- [x] Daftar kasir + tambah + ubah nama + reset password + toggle aktif
- [x] Username unik, password awal minimal 8 karakter, tersimpan ter-hash
- [x] Login akun nonaktif ditolak, sesi aktifnya diputus di `PastikanPeran`
- [x] Admin tidak bisa menonaktifkan akunnya sendiri; hanya peran kasir yang dikelola
- [x] Test `KasirAdminTest`: akses kasir ditolak, login nonaktif gagal, sesi diputus, CRUD admin, validasi Indonesia

### Bagian 11 — Grafik Laporan 1

**Cakupan:** `Admin/LaporanController`, `admin/laporan.blade.php`, satu file test.
**TIDAK termasuk:** skema database, konversi data lama, `Kasir/*`, library/CDN baru.

**Diagnosa awal:** grafik kosong karena tinggi batang ditulis `style="height:X%"` pada elemen yang parent-nya tidak bertinggi pasti, sehingga persentase diresolusi ke `auto` dan batang menjadi 0 px. Data dan pembagi maksimum aman; semua transaksi berstatus `lunas` sehingga tidak ada filter status yang diperlukan.

**Langkah:**
1. Grafik mengikuti filter: `harian` = 24 batang per jam hari ini; `mingguan` = 7 batang per hari; `bulanan` = 30 batang per hari. Judul kartu menyesuaikan filter.
2. Batang dirender server sebagai SVG (`viewBox` + `preserveAspectRatio="none"`), tanpa library dan tanpa style inline; nilai ditampilkan lewat `<title>` saat disorot. Hari tanpa transaksi tetap jadi batang 0 (warna abu) dengan nilai `Rp0`.
3. Pembagi tinggi maksimum dijaga `max(1, ...)` sehingga tidak ada pembagian nol.
4. Label sumbu dipangkas otomatis (`step = ceil(n/7)`) agar muat sampai lebar 390px.
5. Metode pembayaran memakai largest remainder sehingga total persentase tepat 100%, dan menampilkan jumlah transaksi per metode.
6. Data lama tidak diubah; `whereDate` diganti pengelompokan di PHP agar konsisten lintas driver.

**Checklist:**
- [x] Grafik mengikuti filter dan judul dinamis
- [x] Batang SVG server-rendered, tanpa library dan tanpa style inline
- [x] Hari/jam tanpa transaksi bernilai 0 dan tetap terlihat sebagai batang nol
- [x] Nilai tampil saat disorot (`<title>`)
- [x] Label sumbu tidak meluber di 390px
- [x] Persentase metode bayar berjumlah tepat 100% + jumlah transaksi
- [x] Test `LaporanGrafikTest`: omzet per hari, filter per jam/30 hari, hari kosong 0, persentase 100

### Bagian 12 — Laporan 2: Tampilan dan Ringkasan

**Cakupan:** `Admin/LaporanController`, `admin/laporan.blade.php`, satu file test.
**TIDAK termasuk:** skema database, konversi data lama, `Kasir/*`, library/CDN baru.

**Langkah:**
1. Perbandingan periode sebelumnya dengan panjang sama: `harian` vs kemarin, `mingguan` vs 7 hari sebelumnya, `bulanan` vs 30 hari sebelumnya. Bila periode sebelumnya 0, tampilkan "baru" tanpa pembagian nol.
2. Kartu Omzet berlatar `bg-primary` dengan badge `bg-aksen text-ink`; tiga kartu lain memakai badge kecil (`naik` hijau, `turun` merah, `baru`/`tetap` abu).
3. Grafik omzet: tiga label sumbu (0, tengah, maks), gridline tipis, batang tertinggi `bg-primary` + badge nilai, batang lain `bg-green-200`, hari kosong garis tipis, keterangan "Hari tertinggi: ..." (atau "Jam tertinggi" untuk filter harian).
4. Metode bayar berbentuk donut SVG dengan jumlah transaksi di tengah + legenda; persentase tetap largest remainder (tepat 100%).
5. Menu terlaris menjadi batang horizontal top 5 (nama, batang, pcs), bukan tabel.
6. Jam ramai: batang per jam pada rentang jam yang ada data, memakai jam lokal Asia/Jakarta, jam tersibuk disorot + keterangan "Tersibuk HH.00 sampai HH.00".
7. Kartu "Stok menipis": `stok <= stok_minimum`, maksimal 5, tautan ke `admin.stok`; kosong tampil "Semua stok aman".
8. Satu kalimat ringkasan otomatis (arah omzet, hari/jam tersibuk, menu terlaris); tanpa transaksi menampilkan kalimat netral tanpa tebakan.
9. Tata letak: 4 kartu sejajar (tumpuk 2 kolom di mobile), grafik + donut satu baris di `lg`, kartu bawah 2 kolom; tinggi kartu sejajar; tanpa hex; style inline hanya untuk lebar/tinggi batang yang dinamis.

**Checklist:**
- [x] Selisih periode sebelumnya (panjang sama), "baru" saat pembanding 0
- [x] Kartu Omzet `bg-primary` + badge `bg-aksen`; tiga kartu lain badge naik/turun
- [x] Grafik: 3 label sumbu, gridline, batang tertinggi primary + nilai, hari kosong garis tipis, keterangan tertinggi
- [x] Donut metode bayar + jumlah transaksi di tengah + legenda, total persen 100%
- [x] Menu terlaris batang horizontal top 5
- [x] Jam ramai + jam tersibuk disorot + keterangan rentang jam
- [x] Kartu stok menipis + tautan `admin.stok` + empty state
- [x] Ringkasan otomatis aman saat data kosong
- [x] Tata letak responsif, tanpa hex, style inline hanya nilai dinamis
- [x] Test `LaporanRingkasanTest`: selisih, pembanding 0, jam tersibuk, stok menipis, ringkasan tanpa transaksi

### Bagian 13 — Laporan 3: tooltip grafik

**Cakupan:** `Admin/LaporanController`, `admin/laporan.blade.php`, satu file test.
**TIDAK termasuk:** skema database, library/CDN baru, `Kasir/*`.

**Langkah:**
1. Tooltip Alpine lokal (tanpa library) pada komponen `laporanTooltip()`: tampil saat hover, fokus keyboard, dan tap di layar sentuh; tutup saat mouseleave, klik di luar, atau Esc. Posisi mengikuti elemen pemicu dan diklem agar tidak keluar kartu.
2. Teks tooltip disiapkan di controller dan dikirim lewat `@js` per elemen (bukan dihitung ulang di klien):
   - batang omzet: hari+tanggal lengkap, omzet, jumlah transaksi, rata-rata per transaksi
   - jam ramai: rentang jam, jumlah transaksi, omzet
   - donut metode bayar: nama metode, jumlah transaksi, persen, omzet
   - menu terlaris: nama menu, pcs, persen dari total item periode
3. Elemen interaktif: `tabindex="0"`, `aria-label` berisi teks tooltip yang sama, hover sedikit menggelap + `cursor-pointer`.
4. Hari/jam tanpa transaksi tetap bisa difokus dan menampilkan "Tidak ada transaksi".
5. Kartu opsional "Pemakaian promo": jumlah transaksi memakai promo dari total transaksi periode, dan total potongan (`total_diskon`).

**Checklist:**
- [x] Tooltip Alpine lokal: hover/fokus/tap, tutup leave/klik luar/Esc, posisi diklem dalam kartu
- [x] Data tooltip dari controller via `@js`, bukan dihitung ulang di klien
- [x] Tooltip batang omzet, jam ramai, donut metode, menu terlaris sesuai spesifikasi
- [x] `tabindex="0"` + `aria-label` pada semua elemen interaktif, hover menggelap
- [x] Hari/jam kosong tetap menampilkan "Tidak ada transaksi"
- [x] Kartu "Pemakaian promo" (jumlah transaksi promo + total potongan)
- [x] Test: data tooltip benar untuk satu hari contoh, aman tanpa transaksi

### Bagian 14 — Landing Page Publik (`/`)

**Cakupan:** `app/Http/Controllers/LandingController.php`, `routes/web.php` (route `GET /` bernama `landing`), `resources/views/landing.blade.php`, `tests/Feature/LandingPageTest.php`, dan penyesuaian `tests/Feature/ExampleTest.php`.
**TIDAK termasuk:** fitur Kasir (`/kasir/*`), Admin (`/admin/*`), autentikasi `/login`, maupun migrasi/model Member (Bagian 15).

**Langkah:**
1. Buat `LandingController::index()` (read-only) yang mengirim:
   - Daftar menu dengan `tersedia = true` (prioritaskan `terlaris = true`, urut rapi) beserta harga, kategori, dan gambar.
   - Daftar promo aktif hari ini (`aktif = true`, `berlaku_dari`/`berlaku_hingga` nullable ditangani seperti `PosController::promos()`, relasi `menuGratis`).
2. Ubah route `GET /` di `routes/web.php` ke `[LandingController::class, 'index']` dengan nama `landing` (bisa diakses tamu, kasir, maupun admin tanpa redirect loop).
3. Buat view mandiri publik `resources/views/landing.blade.php` (tanpa bottom nav kasir/admin, patuh token warna zaitun/amber tanpa hex literal, target sentuh >= 44px, responsif desktop & mobile 390px):
   - Navbar sticky gelap (`bg-green-900`): brand 3 Berkah Esteh, anchor `#menu`, `#promo`, `#cabang`, `#faq` (toggle mobile Alpine.js), tombol outline `Login Karyawan` (`route('login')`) atau `Dashboard` sesuai peran bila sudah login, serta tombol utama `Cek Poin Member` (modal info "Segera Hadir" sampai Bagian 15).
   - Hero full-bleed (`bg-green-900` + dukungan opsional `public/images/hero-esteh.jpg` dengan gradient overlay gelap agar kontras >= 4,5:1, atau fallback rapi tanpa gambar rusak), headline 2 baris dengan sorotan `text-aksen`, subjudul singkat, 2 CTA (`Lihat Menu` & `Cek Poin Member`), dan 3 poin singkat bercentang.
   - Seksi Promo Aktif (`#promo`): kartu promo aktif hari ini dengan badge jenis promo dan syarat ringkas, plus empty state rapi saat belum ada promo aktif.
   - Seksi Menu Favorit (`#menu`): grid kartu menu dengan tab filter kategori Alpine.js (`Semua`, `ES TEH`, `KLETIKAN`, `SUSU`, `SNACK`), badge `Terlaris` (`bg-aksen text-ink`), kategori, format harga Rupiah, dan fallback ikon rapi saat gambar kosong.
   - Seksi Lokasi & Cabang (`#cabang`): kartu Cabang Desa dan Cabang Kletikan dengan jam operasional (`Setiap hari, 09.00 – 21.00 WIB`) dan info pembayaran Tunai & QRIS.
   - Seksi FAQ Accordion (`#faq`): accordion interaktif Alpine.js (`+`/`×`, satu terbuka, target sentuh >= 44px) berisi 4 pertanyaan relevan pelanggan.
   - Footer multi-kolom (`bg-green-900`): Tentang, Navigasi, Cabang & Jam Buka, Akses Internal (`Login Karyawan`), dan baris copyright.
4. Buat `tests/Feature/LandingPageTest.php` dan sesuaikan `tests/Feature/ExampleTest.php`, lalu jalankan `wsl npm run build`, `wsl php artisan view:clear`, dan `wsl php artisan test`.

**Checklist:**
- [x] Spesifikasi & checklist Bagian 14 tercatat di `docs/IMPLEMENTATION_PLAN.md`
- [x] `LandingController::index` + route `GET /` bernama `landing` (status 200 untuk tamu, kasir, admin)
- [x] View `resources/views/landing.blade.php` mandiri, patuh token zaitun/amber tanpa hex literal, target sentuh >= 44px, responsif desktop & 390px
- [x] Navbar sticky gelap, hero full-bleed (cek `public/images/hero-esteh.jpg` + fallback), modal Cek Poin Member "Segera Hadir"
- [x] Seksi Promo Aktif dinamis (tanggal nullable + empty state) dan Seksi Menu Favorit dinamis (`tersedia = true`, filter kategori Alpine.js)
- [x] Seksi Lokasi & Cabang (Desa & Kletikan), FAQ Accordion 4 pertanyaan, dan Footer multi-kolom
- [x] `LandingPageTest.php` & penyesuaian `ExampleTest.php` lulus via `wsl php artisan test`
- [x] `wsl npm run build`, `wsl php artisan view:clear`, dan pembaruan `PROGRESS.md` selesai

### Bagian 15 — Migrasi, Model & Portal Member (`/member`)

**Cakupan:** migrasi tabel `member`, `riwayat_poin`, dan kolom `transaksi.member_id`; model `Member`, `RiwayatPoin`, dan relasi pada `Transaksi`; controller `MemberPortalController`; route publik terisolasi `/member` (`member.index`); view `resources/views/member/index.blade.php`; penghubungan tombol "Cek Poin Member" di `resources/views/landing.blade.php`; dan test `tests/Feature/MemberPortalTest.php`.
**TIDAK termasuk:** integrasi input member atau penukaran poin di modal bayar POS kasir (Bagian 16), OTP/verifikasi SMS, maupun halaman admin kelola member.

**Keputusan Bisnis:**
- Identitas member memakai `no_hp` unik (normalisasi spasi dan tanda strip `-`, tanpa OTP untuk tahap ini).
- Rumus poin (dipakai penuh di transaksi Bagian 16): 1 poin per Rp3.000 (`intdiv(total_bayar, 3000)`), dihitung di server.
- Portal `/member` bersifat publik read-only tanpa mengubah guard/sesi `Pengguna` (`/kasir/*` dan `/admin/*`).

**Langkah:**
1. Buat 3 migrasi baru (tanpa mengubah migrasi lama):
   - Tabel `member`: `id`, `nama`, `no_hp` (unique), `poin` (`unsignedInteger`, default `0`), `aktif` (`boolean`, default `true`), `timestamps`.
   - Tabel `riwayat_poin`: `id`, `member_id` (FK ke `member`), `transaksi_id` (FK nullable ke `transaksi`, `nullOnDelete`), `jenis` (enum `masuk`, `keluar`, `koreksi`), `jumlah_poin` (`integer`), `poin_sebelum` (`unsignedInteger`), `poin_sesudah` (`unsignedInteger`), `keterangan` (nullable), `timestamps`.
   - Tambah `member_id` nullable (FK ke `member.id`, `nullOnDelete`) pada tabel `transaksi`.
2. Buat model `App\Models\Member` (beserta helper normalisasi `no_hp` dan konstanta/helper rumus poin), `App\Models\RiwayatPoin`, serta tambahkan relasi `member()` dan `riwayatPoin()` di `App\Models\Transaksi`.
3. Buat route terisolasi `GET /member` bernama `member.index` (`MemberPortalController::index`) tanpa middleware `auth`/`guest` agar tidak bentrok dengan sesi login kasir/admin:
   - Terima query `no_hp`, normalisasi spasi dan tanda strip.
   - Member aktif ditemukan: tampilkan nama, saldo poin, dan riwayat poin terakhir (read-only).
   - Member nonaktif: tidak menampilkan saldo aktif maupun riwayat poin.
   - Nomor tidak terdaftar: tampilkan pesan ramah bahwa nomor belum terdaftar.
4. Buat view `resources/views/member/index.blade.php` mandiri (token zaitun/amber/merah tanpa hex literal, target sentuh >= 44px, responsif mobile 390px & desktop, state awal/loading/kosong/tidak ditemukan/nonaktif lengkap).
5. Hubungkan tombol "Cek Poin Member" di `resources/views/landing.blade.php` ke `route('member.index')` dan hapus modal placeholder "Segera Hadir".
6. Buat `tests/Feature/MemberPortalTest.php` lalu jalankan `wsl php artisan migrate`, `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test`, dan perbarui `PROGRESS.md`.

**Checklist:**
- [x] Spesifikasi & checklist Bagian 15 tercatat di `docs/IMPLEMENTATION_PLAN.md`
- [x] Migrasi tabel `member`, `riwayat_poin`, dan penambahan `transaksi.member_id` (tanpa ubah migrasi lama)
- [x] Model `Member`, `RiwayatPoin`, dan pembaruan relasi di `Transaksi`
- [x] Route `/member` (`member.index`) dan `MemberPortalController` terisolasi dari sesi `Pengguna`
- [x] View `resources/views/member/index.blade.php` (normalisasi `no_hp`, saldo & riwayat poin, state belum terdaftar & nonaktif)
- [x] Tombol "Cek Poin Member" di `resources/views/landing.blade.php` mengarah ke `route('member.index')` tanpa modal placeholder
- [x] `tests/Feature/MemberPortalTest.php` lulus via `wsl php artisan test`
- [x] `wsl php artisan migrate`, `wsl npm run build`, `wsl php artisan view:clear`, dan pembaruan `PROGRESS.md` selesai

### Bagian 16 — Integrasi Poin, Daftar Kilat POS, Daftar Mandiri & Kelola Member Admin

**Cakupan:** peningkatan normalisasi `no_hp` di `Member`; pendaftaran mandiri di `/member` (`POST /member/daftar`, `member.daftar`) + pembaruan copy di `landing.blade.php`; endpoint kasir cari member aktif & daftar kilat (`GET /kasir/member/cari`, `POST /kasir/member/daftar`) + integrasi di modal bayar & struk sukses POS (`resources/views/kasir/pos/_modal_bayar.blade.php`, `_modal_sukses.blade.php`, `_script.blade.php`); mutasi poin & `RiwayatPoin` atomik di `TransaksiController::simpan()`; halaman kelola member ringkas di admin (`GET /admin/member`, `POST /admin/member/{member}/toggle`); serta feature test lengkap.
**TIDAK termasuk:** penukaran poin (redeem), OTP/verifikasi SMS, maupun edit saldo poin manual.

**Keputusan Bisnis:**
- Rumus poin dihitung ulang di server: 1 poin per Rp3.000 (`Member::hitungPoin($totalBayar)` = `intdiv(total_bayar, 3000)`).
- Normalisasi `no_hp`: hapus spasi & tanda strip (`-`), konsistenkan awalan `+62`/`62` menjadi `0`.
- Transaksi tamu tanpa `member_id` tetap berjalan normal.

**Langkah:**
1. Perkuat `Member::normalisasiNoHp()` untuk merapikan spasi, `-`, serta awalan `+62`/`62` ke `0`.
2. Tambah route `POST /member/daftar` (`member.daftar`) pada `MemberPortalController`: validasi Indonesia (`nama`, `no_hp` unik setelah normalisasi), buat member baru (`poin = 0`, `aktif = true`), redirect ke `/member?no_hp=...` dengan flash sukses; tampilkan tombol/form Daftar Member di `resources/views/member/index.blade.php` (termasuk saat nomor tidak ditemukan) dan perbarui teks FAQ di `landing.blade.php`.
3. Tambah `MemberKasirController` (`GET /kasir/member/cari`, `POST /kasir/member/daftar`) di grup kasir dan integrasikan pencarian member opsional, daftar kilat, serta tampilan poin didapat di `_modal_bayar.blade.php`, `_modal_sukses.blade.php`, dan `_script.blade.php`.
4. Perbarui `TransaksiController::simpan()`: validasi `member_id` nullable; dalam `DB::transaction` yang sama dengan `lockForUpdate` stok & invoice, kunci baris member, tolak bila nonaktif (422), simpan `member_id`, tambahkan poin jika `hitungPoin($totalBayar) > 0`, dan catat `RiwayatPoin` (`jenis = 'masuk'`). Rollback penuh bila stok kurang / gagal.
5. Tambah `MemberAdminController` (`GET /admin/member`, `POST /admin/member/{member}/toggle`), view `resources/views/admin/member.blade.php`, serta tautan tab `Member` di `admin/akun.blade.php` & penanda aktif di `bottom_nav_admin.blade.php`.
6. Tambah feature test (`MemberIntegrasiTest.php`), lalu jalankan `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test`, dan perbarui `PROGRESS.md`.

**Checklist:**
- [x] Spesifikasi & checklist Bagian 16 tercatat di `docs/IMPLEMENTATION_PLAN.md`
- [x] Normalisasi `no_hp` konsisten (`spasi`, `-`, `+62`/`62` -> `0`) di `Member`
- [x] Form & route `POST /member/daftar` (`member.daftar`) dengan validasi Indonesia di portal `/member` + penyesuaian `landing.blade.php`
- [x] Endpoint kasir `/kasir/member/cari` & `/kasir/member/daftar` serta integrasi modal bayar & modal sukses POS
- [x] Mutasi poin + `RiwayatPoin` atomik di `TransaksiController::simpan()` (rollback penuh saat gagal, transaksi tamu tetap normal)
- [x] Halaman kelola member ringkas `/admin/member` + toggle aktif/nonaktif (akses khusus admin)
- [x] Feature test Bagian 16 lulus via `wsl php artisan test`
- [x] `wsl npm run build`, `wsl php artisan view:clear`, dan pembaruan `PROGRESS.md` selesai

### Bagian 17 — Redesign Shell & Dashboard Admin + Halaman Login

**Cakupan:** redesign halaman login (`resources/views/auth/login.blade.php`); layout shell admin baru (`resources/views/layouts/admin.blade.php`) dengan sidebar kiri terkelompok di desktop (`lg+`) dan drawer + bottom nav mobile (`< lg`); pembaruan semua halaman admin (`laporan`, `transaksi`, `stok`, `menu`, `promo`, `akun`, `member`) ke shell baru; penyelarasan grid dashboard `admin/laporan.blade.php` + metrik aktivitas member real di `LaporanController`; pemisahan tampilan `Akun Kasir` vs `Profil Admin` di `KasirAdminController`/`admin/akun.blade.php`; serta feature test (`tests/Feature/AdminShellDanLoginTest.php`).
**TIDAK termasuk:** perubahan apa pun pada POS Kasir (`/kasir/*`), `layouts/app.blade.php`, route name, middleware `peran`, maupun alur auth `username` + `password`.

**Langkah:**
1. Redesign `resources/views/auth/login.blade.php`: layout split-screen (desktop kiri hero hangat bertema 3 Berkah Esteh Desa & Kletikan dengan dukungan opsional `public/images/hero-esteh.jpg` + fallback aman; kanan kartu form `username` + `password`, toggle lihat/sembunyi password Alpine.js, tombol `Masuk` `bg-primary`, tautan kembali ke `/`); mobile (`< lg`) menempatkan kartu login di posisi utama tanpa overflow horizontal; tanpa tombol login Google/elemen SaaS.
2. Buat `resources/views/layouts/admin.blade.php` memakai token warna zaitun/amber/merah/ink/halaman tanpa hex literal:
   - Sidebar kiri desktop (`lg+`) dengan kelompok `OPERASIONAL` (Laporan, Transaksi, Stok), `KATALOG` (Menu & Resep, Promo), dan `PENGGUNA & LOYALITAS` (Akun Kasir, Member, Profil Admin), indikator aktif jelas, info admin, tautan ke `/`, dan tombol Keluar.
   - Mobile (`< lg`): topbar ringkas dengan tombol drawer berlabel ("Menu", target sentuh >= 44px, tutup Esc/overlay) serta bottom nav utama (>= 44px).
   - Terapkan `@extends('layouts.admin')` ke semua view admin tanpa menyentuh `layouts/app.blade.php` maupun `/kasir/*`.
3. Perbarui `LaporanController::index()` (tambah metrik real aktivitas member pada periode terpilih tanpa mengubah variabel lama) dan selaraskan `resources/views/admin/laporan.blade.php`: 4 KPI (Omzet `bg-primary`), grafik omzet + donut metode bayar + jam ramai, serta baris kartu bawah 5 Menu Terlaris, Stok Menipis, dan Pemakaian Promo & Aktivitas Member.
4. Rapikan `KasirAdminController::index()` dan `resources/views/admin/akun.blade.php` agar tampilan `Akun Kasir` (`/admin/akun` & `?tab=kasir`), `Profil Admin` (`?tab=profil`), dan `Member` (`/admin/member`) terpisah fokus tanpa menumpuk di satu halaman panjang, sambil menjaga kompatibilitas route `admin.akun` dan `admin.member`.
5. Tambah feature test `tests/Feature/AdminShellDanLoginTest.php`, jalankan `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test`, dan perbarui `PROGRESS.md`.

**Checklist:**
- [x] Spesifikasi & checklist Bagian 17 tercatat di `docs/IMPLEMENTATION_PLAN.md`
- [x] Redesign halaman login split-screen & mobile-first di `resources/views/auth/login.blade.php`
- [x] Layout shell admin (`resources/views/layouts/admin.blade.php`) dengan sidebar terkelompok desktop + drawer/bottom nav mobile (>= 44px), tanpa mengubah `/kasir/*`
- [x] Semua halaman admin memakai `layouts.admin` dan grid dashboard `admin/laporan.blade.php` selaras (4 KPI, grafik, donut, jam ramai, 5 menu terlaris, stok menipis, pemakaian promo & aktivitas member)
- [x] Akses Akun Kasir, Profil Admin, dan Member terpisah rapi dengan kompatibilitas route `admin.akun` & `admin.member`
- [x] Feature test `/login`, `/admin/laporan`, `/admin/akun`, `/admin/member` + seluruh test lama lulus via `wsl php artisan test`
- [x] `wsl npm run build`, `wsl php artisan view:clear`, dan pembaruan `PROGRESS.md` selesai

### Bagian 18 — Penukaran Poin Member (Potongan Harga, Katalog Hadiah & Koreksi Admin)

**Spesifikasi:** `docs/superpowers/specs/2026-12-27-penukaran-poin-member-design.md`
**Cakupan:** migrasi `hadiah_poin` & kolom penukaran poin di `transaksi`; model `HadiahPoin`, helper tukar poin `Member`, relasi `Transaksi`; logika tukar poin atomik Tunai & QRIS (termasuk refund otomatis saat QRIS gagal/batal/expire) di `TransaksiController`; endpoint `GET /kasir/hadiah-poin`; integrasi UI 3 mode di modal bayar, struk sukses, riwayat kasir & transaksi admin; koreksi poin manual & CRUD katalog hadiah di `/admin/member`; metrik poin ditukar & export CSV di `/admin/laporan`; tampilan katalog hadiah & kecukupan saldo di `/member` + pembaruan FAQ `landing.blade.php`; seeder hadiah demo; dan `tests/Feature/PenukaranPoinTest.php`.

**Checklist:**
- [x] Migrasi tabel `hadiah_poin` & penambahan kolom `hadiah_poin_id`, `poin_dipakai`, `diskon_poin` pada `transaksi`, model `HadiahPoin`, helper `Member`, & seeder demo
- [x] Logika penukaran poin (`tidak`/`potongan`/`hadiah`) + promo stacking + refund QRIS idempoten di `TransaksiController` & endpoint `GET /kasir/hadiah-poin`
- [x] Route & controller Admin Member (koreksi poin manual & CRUD katalog hadiah), Laporan (metrik poin ditukar & CSV), Riwayat/Transaksi eager-load, & Portal Member
- [x] UI Modal Bayar POS (3 mode), Struk Sukses, Riwayat Kasir, Transaksi Admin, Admin Member (tab Daftar Member + Hadiah Poin + modal Koreksi Poin), Laporan Admin, Portal `/member`, & FAQ Landing
- [x] `tests/Feature/PenukaranPoinTest.php` + seluruh test eksisting lulus via `wsl php artisan test`
- [x] `wsl php artisan migrate`, `wsl npm run build`, `wsl php artisan view:clear`, dan pembaruan `PROGRESS.md` selesai
