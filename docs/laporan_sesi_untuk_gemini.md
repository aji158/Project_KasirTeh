# Laporan Lengkap Sesi Pengembangan: Project KasirTeh (3 Berkah Esteh Desa dan Kletikan)

Dokumen ini merangkum seluruh pekerjaan, keputusan teknis, perbaikan bug, perubahan file, status database, hasil pengujian, serta daftar tugas lanjutan dari awal hingga akhir sesi ini agar siap dilanjutkan langsung di sesi Gemini berikutnya.

---

## 1. Ringkasan Konteks Proyek

- **Nama Kedai:** 3 Berkah Esteh Desa dan Kletikan
- **Alamat Resmi:** Baru, Banyon, Pendowoharjo, Kec. Sewon, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55185 (Buka setiap hari, 09.00 - 21.00 WIB)
- **Stack:** PHP 8.4+ (wajib via WSL: `wsl php ...`), Laravel 13.x, MySQL 8 (`127.0.0.1:3306`, DB lokal `tes_laravel`), Vite 8, Tailwind CSS v4 (token warna zaitun/amber/merah di `resources/css/app.css`), Alpine.js 3.14.8 (CDN), PHPUnit 12.
- **Target Hosting:** InfinityFree (`3berkahesteh.rf.gd`, core di `/htdocs/kasirteh_core/`, DB live terpisah dari DB lokal WSL). Karena hosting shared tanpa Composer CLI, fitur baru dibangun tanpa menambah package Composer/npm baru.
- **Status Build & Test Terakhir:**
  - `wsl npm run build`: sukses (`public/build/assets/app-C-lK6np7.css`, 2,12s)
  - `wsl php artisan test`: **83 passed, 0 failed (527 assertions)**

---

## 2. Kronologi Pekerjaan (Dari Atas ke Bawah)

### Tahap 1: Integrasi Pembayaran Midtrans Snap (Mode Sandbox/Production)
**Tujuan:** Mengaktifkan pembayaran QRIS/non-tunai memakai Midtrans Snap tanpa menginstall SDK/package Composer baru (memakai `Illuminate\Support\Facades\Http` bawaan Laravel agar folder `vendor/` di InfinityFree tidak perlu di-upload ulang).

- **Konfigurasi & Service:**
  - Menambahkan blok `midtrans` di `config/services.php` dan template variabel di `.env.example` (`MIDTRANS_MERCHANT_ID`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_IS_PRODUCTION`).
  - Membuat `app/Services/MidtransService.php` untuk `POST /snap/v1/transactions`, `GET /v2/{order_id}/status`, dan verifikasi `signature_key` SHA-512 webhook (`order_id . status_code . gross_amount . server_key`).
- **Model & Migrasi Aman:**
  - Memperbarui `app/Models/Transaksi.php` (`$fillable` memuat `midtrans_order_id`, `snap_token`, serta dukungan status `pending`, `lunas`, `batal`).
  - Membuat migrasi aman `2026_12_25_000001_add_midtrans_columns_and_status_to_transaksi_table.php` dengan pengecekan `Schema::hasColumn()` agar aman di semua environment.
- **Alur Transaksi & Endpoint:**
  - **Tunai:** Tetap langsung `lunas`, potong stok, dan tambah poin member.
  - **QRIS / Midtrans:** Simpan transaksi + `detail_transaksi` dengan status `pending` (belum potong stok dan belum tambah poin), minta `snap_token`, lalu kembalikan `{ transaksi, snap_token }`.
  - Menambahkan `POST /kasir/transaksi/{transaksi}/cek-status` (auth + `peran:kasir`) dan `POST /midtrans/callback` (dikecualikan dari CSRF di `bootstrap/app.php`) yang memanggil fungsi pelunasan idempoten di dalam `DB::transaction()` + `lockForUpdate()`.
  - Menambahkan **auto-polling tiap 4 detik** saat popup Snap terbuka/pending di POS agar begitu pembayaran selesai, modal struk langsung terbuka otomatis tanpa harus selalu menekan tombol cek status manual.
  - Memperbarui `LaporanController` dan `RiwayatController` agar omzet/ringkasan hanya menghitung transaksi `lunas`, serta menampilkan badge status `Menunggu` / `Batal` dan tombol buka ulang / cek status di UI Kasir & Admin.
- **Masalah yang Ditemukan & Diperbaiki Saat Uji:**
  1. `SQLSTATE[01000]: Data truncated for column 'status'`: kolom `transaksi.status` di DB lokal sebelumnya `ENUM('lunas')`. Diselesaikan dengan menjalankan migrasi aman `2026_12_25_000001` tanpa mereset database.
  2. Midtrans `HTTP 401 Unauthorized`: disebabkan typo `SSB-Mid-server-...` (dobel `S`) di `.env` lokal pengguna, plus menambahkan fallback parsing pesan error `$response->json('error')` di `MidtransService`.
- **Pengujian:** Menambahkan `tests/Feature/MidtransSnapTest.php` (7 test).

---

### Tahap 2: Audit Visual & Polesan Awal Landing Page + Halaman Login
- Meninjau live tampilan `http://localhost:8000/` dan `http://localhost:8000/login` via browser.
- Menambahkan animasi scroll-reveal ringan berbasis `IntersectionObserver` di `landing.blade.php` (tanpa library eksternal, menghormati `prefers-reduced-motion: reduce`), `scroll-mt`, transisi drawer mobile & accordion FAQ, tombol **Buka di Google Maps**, grid menu 2 kolom di mobile, ikon fallback khusus `SNACK`/`KLETIKAN`, serta menyeragamkan alamat resmi kedai.
- Menyempurnakan `resources/views/auth/login.blade.php` agar di mobile (`390x844`) pas 1 layar tanpa scroll berlebih, urutan heading `h1` tunggal, dan alamat seragam.

---

### Tahap 3: Katalog 35 Menu Resmi, Kategori Seri, & Pengelolaan Foto Produk
- **Struktur Kategori Resmi:**
  - Menyusun ulang konstanta `Menu::KATEGORI` di `app/Models/Menu.php` (awalnya 7 kategori lalu atas permintaan pengguna **`TEH RACIK` digabung ke `TEA SERIES`** sehingga menjadi **6 kategori resmi berurutan**):
    1. `TEA SERIES` (9 menu: Teh Original, Teh Kampul, Passion Fruit Tea, Lychee Tea, Jasmine Tea, Blueberry Tea, Thai Tea, Teh Tarik, Green Tea)
    2. `SIGNATURE` (3 menu: Signature Matcha, Signature Choco, Signature Coffee)
    3. `MACCHIATO` (4 menu: Choco Macchiato, Cappuccino Macchiato, Red Velvet Macchiato, Taro Macchiato)
    4. `FRUIT SERIES` (4 menu: Lychee Fruit, Mango Fruit, Grape Fruit, Strawberry Fruit)
    5. `KLETIKAN` (6 menu: Keripik Pedas, Makaroni Pedas, Basreng Pedas, Mie Lidi, Kerupuk Seblak, Keripik Kaca)
    6. `SNACK` (9 menu: Cireng Isi, Gorengan Bakwan, Gorengan Tempe, Tahu Isi, Pisang Goreng, Risol Mayo, Tahu Crispy, Sosis Goreng, Kentang Goreng)
  - Menambahkan helper `Menu::kelompokkan()` dan pembatas garis tipis berlabel tengah per seri (misalnya garis + `TEA SERIES` + garis) di POS Kasir (`_grid_menu.blade.php`), daftar menu kasir (`kasir/menu.blade.php`), dan Landing Page (`landing.blade.php`).
- **Migrasi & Seeder:**
  - `2026_12_25_000002_update_kategori_column_on_menu_table.php` (`menu.kategori` -> `VARCHAR(50)`).
  - `2026_12_25_000003_make_menu_id_nullable_on_detail_transaksi_table.php` (`detail_transaksi.menu_id` -> `nullable` + `nullOnDelete`) agar pembersihan 9 menu demo lama di DB lokal tidak menghapus 82 baris riwayat transaksi lama.
  - `database/seeders/MenuKatalogSeeder.php` (idempoten, otomatis menautkan file foto di `storage/app/public/menu/{slug}.{ext}`).
- **Pengelolaan & Kompresi Foto:**
  - Menautkan 18 foto minuman `.jpeg` buatan pengguna + `teh-original.jpg` + `keripik-pedas.jpg` (**total 20 dari 35 menu sudah bergambar**; 15 menu sisanya belum bergambar: `Signature Coffee` dan 14 menu `KLETIKAN`/`SNACK`).
  - Mengompresi ke-20 foto ke dimensi maks `800px` JPEG Q84 (ukuran total turun drastis dari **39,81 MB menjadi 1,42 MB**).
  - Menyetel titik crop foto ke `object-[50%_68%]` agar proporsi atas-bawah gelas & detail sendok di bawah tidak banyak terpotong, tetap mempertahankan bingkai landscape ringkas.

---

### Tahap 4: Peningkatan Menyeluruh Area Kasir (Desain, Sistem, Animasi)
Melakukan audit total area kasir dan mengeksekusi 3 paket perbaikan (kecuali pembuatan foto makanan baru):

- **Perbaikan Sistem & Keamanan Backend:**
  - Memperbaiki bug **diskon ganda** pada promo `gratis_item` di `TransaksiController`.
  - Menambahkan endpoint `POST /kasir/transaksi/{transaksi}/batal` untuk membatalkan transaksi QRIS `pending` secara aman (menolak batal jika sudah `lunas` atau milik kasir lain).
  - Menambahkan `DB::transaction()` + `lockForUpdate()` di `StokController` saat kasir mengubah stok bahan.
  - Menyelaraskan validasi ganti password di `AkunController` ke `Password::min(8)` dengan pesan Bahasa Indonesia.
- **Peningkatan Operasional & UX POS, Riwayat, dan Stok:**
  - POS (`pos.blade.php` & partials): search bar cepat + shortcut keyboard `/` (fokus cari) dan `F9` (buka bayar), empty state pencarian, floating sticky cart bar di mobile, chip nominal tunai adaptif, refresh promo selalu terbaru, tombol 2 ketukan batalkan QRIS `pending`, hapus label kategori ganda di kartu menu.
  - Riwayat (`kasir/riwayat.blade.php`): filter chip status cepat, tombol `Cetak Struk` (80mm) & `Salin Struk` untuk transaksi lunas, tombol 2 ketukan `Batalkan Transaksi` untuk QRIS pending.
  - Stok (`kasir/stok.blade.php`): tambahan kolom `Keterangan` & `Oleh` pada tab histori + transisi modal.
  - Animasi taktil ringan `150-260ms` (modal, toast, badge keranjang, pop centang sukses) yang patuh `prefers-reduced-motion`.
- **Pengujian:** Menambahkan `tests/Feature/KasirPeningkatanTest.php` (6 test).

---

### Tahap 5: Redesign & Animasi Bottom Navigation Bar Kasir (Gaya A)
- Memperbarui `resources/views/layouts/bottom_nav_kasir.blade.php`, `resources/views/layouts/app.blade.php`, dan `resources/css/app.css`:
  - Wrapper luar tetap full-width (`w-full bg-white border-t`), 5 tombol dibungkus container terpusat `max-w-5xl mx-auto grid grid-cols-5`.
  - Responsif adaptif: vertikal di mobile (`60px`, ikon `20px`, indikator amber tetap `w-12`) dan horizontal lega di desktop (`md+`: `64px`, ikon `24px`, teks `14px`, indikator amber tetap `w-16` tepat di tengah tiap tab).
  - Animasi **200ms `cubic-bezier(0.22, 1, 0.36, 1)`**: CSS Cross-Document View Transitions (`@view-transition { navigation: auto; }`) pada topbar/bottom-nav/indikator dengan fallback `sessionStorage`, sliding indicator + soft background highlight, icon pop & lift (`-translate-y-0.5`, scale `1.0 -> 1.1 -> 1.0`), dan tactile press (`active:scale-95`).

---

### Tahap 6: Optimasi Katalog 35 Menu di Landing Page
- Mengubah tab kategori menu menjadi 1 baris rapi di desktop dan horizontal scroll 1 baris di mobile (menghilangkan orphan tab `Snack`).
- Menambahkan lipatan cerdas pada tab `Semua`: secara default menampilkan 2 seri pertama (`Tea Series` & `Signature`, total 12 menu) ditambah tombol `Lihat Semua 35 Menu` / `Tampilkan Lebih Ringkas`, sehingga halaman tidak kepanjangan sebelum pengguna memilih membuka seluruh 35 menu.

---

### Tahap 7: Eksperimen & Penerapan Hero Showcase Animasi Melengkung + Sinkronisasi Penuh Landing Page
- **Observasi Referensi:** Menganalisis frame-by-frame video referensi YouTube Shorts (`https://youtube.com/shorts/edyXh0A-cdo`) via browser untuk menangkap koreografi persisnya:
  - Maju (`>`): produk aktif meluncur serong **ke kiri-atas** sambil mengecil & memudar di belakang pill nav (`0deg` tegak, tanpa rotasi); bersamaan produk berikutnya naik dari **kanan-bawah mengikuti lintasan melengkung** ke tengah sambil membesar (`520ms cubic-bezier(0.22, 1, 0.36, 1)`), diikuti crossfade warna latar mulus dan thumbnail kanan-bawah yang naik halus.
  - Mundur (`<`): kebalikan persis lintasannya.
- **Prototipe Percobaan:** Membuat `public/percobaan-hero.html` (HTML + CSS + JS mandiri) yang disetujui pengguna untuk diterapkan ke halaman utama.
- **Penerapan ke Produksi (`resources/views/landing.blade.php` & `resources/css/app.css`):**
  - **Tanpa hex literal di Blade:** Semua 5 palet showcase (`data-hero-tema`: `ori`, `matcha`, `mango`, `choco`, `berry`), keyframes curved-arc desktop & mobile, scroll-reveal, dan `.no-scrollbar` ditempatkan di `resources/css/app.css`.
  - **Dinamis dari Database:** 5 varian showcase (`Teh Original`, `Signature Matcha`, `Mango Fruit`, `Choco Macchiato`, `Strawberry Fruit`) mengambil nama, harga, dan path foto langsung dari tabel `menu` (otomatis sinkron dengan `/admin/menu`), dengan fallback aman untuk environment test/DB kosong.
  - **Navigasi:** Header menyatu di dalam kartu hero `rounded-[28px]` + **floating sticky pill nav** yang muncul halus saat scroll `> 460px` + drawer navigasi mobile (bisa ditutup klik overlay atau `Escape`).
  - **Sinkronisasi Penuh Seksi Bawah:**
    1. **Quick Info Bar** (`rounded-2xl` putih) langsung di bawah hero (Jam Buka, Pembayaran Kasir, jumlah menu & promo aktif).
    2. **Menu Favorit (`#menu`)** dipindah langsung setelah hero dalam kartu putih `rounded-[28px]`, filter pill dark-olive (`bg-green-900`), grid 2/3/4 kolom (mobile/tablet/desktop), garis pembatas seri, dan tombol lipatan `Lihat Semua 35 Menu`.
    3. **Promo Aktif (`#promo`)** di panel zaitun lembut `rounded-[28px]` dengan kartu bergaris putus-putus ala tiket.
    4. **Lokasi Kedai (`#lokasi`)** memakai kartu bookend gelap `bg-green-900 rounded-[28px]` yang menyambung estetika hero, tombol pill putih `Buka di Google Maps` & `Cek Poin Member`, serta panel info.
    5. **FAQ (`#faq`)** editorial 2 kolom terbuka di atas kanvas + **Footer** 3 kolom dalam kartu `bg-green-900 rounded-[28px]`.
- **Verifikasi Browser Live (`http://localhost:8000/`):**
  - Desktop (`1280x800`), Tablet (`768x1024`), dan Mobile (`390x844`): **0 console error**, **0 failed network request**, **0 horizontal overflow**, seluruh tombol/tab/drawer/accordion/showcase berfungsi penuh, dan target sentuh mobile `>= 44px`.
  - 3 temuan minor dari verifikasi langsung diperbaiki di kode dan di-build ulang (`app-C-lK6np7.css`): kolom kanan hero desktop dilebarkan agar 5 pill varian sejajar 1 baris, header mobile diubah ke `grid-cols-[1fr_auto]` agar teks `3 Berkah Esteh` tidak terpotong 2 baris, dan `.no-scrollbar` ditambahkan pada filter kategori menu mobile.

---

## 3. Ringkasan File Diubah & File Baru

### File Baru
- `app/Services/MidtransService.php`
- `database/migrations/2026_12_25_000001_add_midtrans_columns_and_status_to_transaksi_table.php`
- `database/migrations/2026_12_25_000002_update_kategori_column_on_menu_table.php`
- `database/migrations/2026_12_25_000003_make_menu_id_nullable_on_detail_transaksi_table.php`
- `database/seeders/MenuKatalogSeeder.php`
- `tests/Feature/MidtransSnapTest.php`
- `tests/Feature/KasirPeningkatanTest.php`
- `public/percobaan-hero.html` *(file percobaan sementara, belum dihapus)*
- `storage/app/public/menu/*` *(20 foto menu terkompresi, total ~1,42 MB)*

### File Utama yang Dimodifikasi
- **Backend & Config:** `.env.example`, `config/services.php`, `bootstrap/app.php`, `routes/web.php`, `app/Models/Menu.php`, `app/Models/Transaksi.php`, `app/Http/Controllers/LandingController.php`, `app/Http/Controllers/AkunController.php`, `app/Http/Controllers/Kasir/{PosController,TransaksiController,RiwayatController,MenuKasirController,StokController}.php`, `app/Http/Controllers/Admin/{LaporanController,MenuAdminController,KasirAdminController}.php`.
- **Frontend & Views:** `resources/css/app.css`, `resources/views/landing.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/layouts/{app,bottom_nav_kasir}.blade.php`, `resources/views/kasir/{pos,menu,riwayat,stok}.blade.php`, `resources/views/kasir/pos/{_filter_menu,_grid_menu,_modal_bayar,_modal_promo,_modal_sukses,_panel_pesanan,_script}.blade.php`, `resources/views/admin/{menu,transaksi}.blade.php`.
- **Test & Dokumentasi:** `tests/Feature/LandingPageTest.php`, `PROGRESS.md`.

---

## 4. Daftar Hal Belum Selesai & Tugas Lanjutan (Backlog untuk Sesi Berikutnya)

1. **Hapus file percobaan sementara:** `public/percobaan-hero.html` masih ada di folder `public/`. Hapus sebelum deploy produksi.
2. **Foto 15 menu yang masih kosong:** `Signature Coffee` (1 minuman) dan 14 menu `KLETIKAN`/`SNACK` (selain `Keripik Pedas`) masih memakai ikon placeholder. Pengguna berencana menyediakan foto makanannya sendiri nanti, lalu tinggal taruh di `storage/app/public/menu/{slug}.jpeg` (kompresi maks 800px) dan jalankan `wsl php artisan db:seed --class=MenuKatalogSeeder`.
3. **Cek foto `Choco Macchiato`:** File `/storage/menu/choco-macchiato.jpeg` saat ini bergambar kopi es dengan biji kopi. Jika ingin diganti foto cokelat atau menukar slot showcase ke-4 di `landing.blade.php` (`$konfigShowcase`), bisa langsung dilakukan.
4. **Cek visual ulang 3 polesan terakhir di `landing.blade.php`:** Memastikan langsung di layar bahwa 5 pill varian desktop kini 1 baris, judul `3 Berkah Esteh` di mobile tidak wrap, dan scrollbar tab kategori mobile sudah tersembunyi.
5. **Persiapan Deploy ke InfinityFree (`3berkahesteh.rf.gd`):**
   - Folder `deploy_infinityfree/` **belum disinkronkan** dengan seluruh perubahan sesi ini (termasuk build Vite terbaru `public/build/assets/app-C-lK6np7.css` dan 20 foto terkompresi).
   - Database live InfinityFree perlu menjalankan 3 migrasi aman baru (`2026_12_25_000001`, `000002`, `000003`) dan seeder `MenuKatalogSeeder` (atau SQL alter yang setara) serta memastikan 4 kredensial `MIDTRANS_*` terisi di `.env` produksi.
   - Jika ingin mengganti mode Midtrans dari Sandbox ke Production, ubah `MIDTRANS_IS_PRODUCTION=true` dan ganti key ke Production keys.
6. **Commit Git:** Seluruh perubahan di atas masih berstatus unstaged/untracked di working tree lokal (belum di-commit).
