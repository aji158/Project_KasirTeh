# PROGRESS — Project KasirTeh

Aplikasi kasir berbasis web untuk warung minuman "3 Berkah Esteh".
Dua peran: **Kasir** (operasional harian) dan **Admin** (kelola & laporan).

---

## Status Fitur

### Publik

| Kode | Halaman / Fitur              | Status     | Catatan |
|------|------------------------------|------------|---------|
| P-01 | Landing Page Publik (`/`)    | SELESAI    | hero, promo aktif, filter menu favorit, lokasi kedai, FAQ accordion, footer |
| P-02 | Portal Member (`/member`)    | SELESAI    | cek poin & 20 riwayat terakhir read-only (`throttle:30,1`), daftar mandiri (`throttle:5,1`) |

### Kasir

| Kode | Halaman / Fitur              | Status     | Catatan |
|------|------------------------------|------------|---------|
| K-00 | Login                        | SELESAI    | layout 1 layar 2 sisi (teks kiri putih + kurva organik + form kanan zaitun gelap), username + password, redirect by peran, rate-limit `POST /login` (`throttle:5,1`) |
| K-01 | POS Utama                    | SELESAI    | grid menu, filter kategori, panel pesanan, cari member (nama & no. HP) + daftar kilat member |
| K-02 | Pilih Promo                  | SELESAI    | modal, fetch `/kasir/promos`, 1 promo per trx |
| K-03a| Bayar Tunai                  | SELESAI    | nominal, tombol cepat, kembalian otomatis |
| K-03b| Bayar QRIS                   | SELESAI    | Midtrans Snap (Sandbox/Production via `Http` Laravel), status `pending`/`lunas`/`batal`, cek status manual & webhook |
| K-04 | Struk Berhasil               | SELESAI    | detail item, diskon, total, info poin member, Cetak Struk (`window.print()`), Salin Struk, Transaksi Baru |
| K-05 | Riwayat Kasir                | SELESAI    | transaksi milik kasir dengan filter tanggal (default hari ini), detail panel kanan + nama member |
| K-06 | Menu (read-only)             | SELESAI    | nama, kategori, harga, status |
| K-07 | Stok (cek & ubah)            | SELESAI    | tab Bahan Baku / Kemasan / Histori, tombol +/- |
| K-08 | Modal Ubah Stok              | SELESAI    | Tambah/Kurangi, jumlah, alasan wajib |
| K-09 | Akun Kasir & Admin           | SELESAI    | nama, role, username, ganti password, logout |

### Admin

| Kode | Halaman / Fitur              | Status     | Catatan |
|------|------------------------------|------------|---------|
| A-01 | Laporan                      | SELESAI    | tab Ringkasan Kedai \| Kinerja Kasir, 4 KPI kompak, grafik area halus (Hari Ini/7 Hari/30 Hari) dengan headroom & tooltip kursor + Kalender/Akumulasi, donut + jam ramai + terlaris, stok menipis, promo & member, export CSV |
| A-02 | Stok Admin                   | SELESAI    | sama K-07 + edit per item + tombol Tambah Bahan |
| A-03 | Menu & Resep Admin           | SELESAI    | CRUD menu, upload foto + validasi error ID & pratinjau instan, cari & filter kategori/status, sync komposisi bahan, tombol aksi 44×44px |
| A-04 | Semua Transaksi              | SELESAI    | seluruh kasir, filter preset & rentang tanggal + filter kasir, ringkasan omzet terfilter, detail panel kanan + nama member |
| A-05 | Akun Kasir                   | SELESAI    | tab Kasir di akun admin: tambah, ubah nama, reset password, aktif/nonaktif |
| A-06 | Promo Admin                  | SELESAI    | daftar + modal tambah/edit, validasi per jenis, toggle aktif/nonaktif, tab Menu \| Promo |
| A-07 | Kelola Member                | SELESAI    | pencarian, daftar member, koreksi poin manual wajib alasan, toggle aktif/nonaktif, tab katalog Hadiah Poin CRUD (`/admin/member`) |

---

## Skema Database

| Tabel           | Kolom Penting |
|-----------------|---------------|
| `pengguna`      | id, nama, username, peran (enum admin/kasir), password, aktif (boolean, default true) |
| `menu`          | id, nama, kategori (VARCHAR(50): TEA SERIES / SIGNATURE / MACCHIATO / FRUIT SERIES / KLETIKAN / SNACK), harga, gambar, terlaris, tersedia |
| `bahan`         | id, nama, jenis (bahan_baku/kemasan), satuan, stok, stok_minimum |
| `komposisi_menu`| id, menu_id FK, bahan_id FK, jumlah (pivot resep) |
| `promo`         | id, nama, jenis (persentase/nominal/gratis_item), nilai, min_jumlah_item, min_total_belanja, menu_gratis_id FK, berlaku_dari, berlaku_hingga, aktif |
| `transaksi`     | id, nomor_invoice (INV-YYMMDD-NNN), midtrans_order_id (nullable unique), snap_token (nullable), pengguna_id FK, promo_id FK nullable, member_id FK nullable, hadiah_poin_id FK nullable, poin_dipakai (default 0), subtotal, total_diskon, diskon_poin (default 0), total_bayar, metode_pembayaran (tunai/qris), jumlah_dibayar, kembalian, status (pending/lunas/batal) |
| `hadiah_poin`   | id, menu_id FK unique, poin_dibutuhkan (unsignedInteger), aktif (boolean default true) |
| `detail_transaksi` | id, transaksi_id FK, menu_id FK, nama_menu, harga_satuan, jumlah, subtotal |
| `riwayat_stok`  | id, bahan_id FK, pengguna_id FK, jenis (masuk/keluar/koreksi), jumlah_perubahan, stok_sebelum, stok_sesudah, keterangan, dibuat_pada |
| `member`        | id, nama, no_hp (unique, dinormalisasi), poin (unsignedInteger default 0), aktif (boolean default true) |
| `riwayat_poin`  | id, member_id FK, transaksi_id FK nullable, jenis (masuk/keluar/koreksi), jumlah_poin, poin_sebelum, poin_sesudah, keterangan |

---

## Daftar Route

### Publik
| Method | URL | Fungsi |
|--------|-----|--------|
| GET | `/` | Landing page publik (`landing`) |
| GET | `/member` | Portal cek poin & riwayat member read-only (`member.index`, `throttle:30,1`) |
| POST | `/member/daftar` | Pendaftaran mandiri member baru (`member.daftar`, `throttle:5,1`) |
| POST | `/midtrans/callback` | Webhook notifikasi Midtrans (verifikasi `signature_key` SHA-512, tanpa CSRF) |

### Auth
| Method | URL | Fungsi |
|--------|-----|--------|
| GET | `/login` | Tampilkan form login |
| POST | `/login` | Proses login, redirect by peran (`throttle:5,1`) |
| POST | `/logout` | Logout |

### Kasir (`/kasir`, middleware: auth + peran:kasir)
| Method | URL | Fungsi |
|--------|-----|--------|
| GET | `/kasir` | POS utama (pos.index) |
| GET | `/kasir/promos` | Daftar promo aktif hari ini (JSON) |
| GET | `/kasir/hadiah-poin` | Daftar katalog hadiah poin aktif (JSON) |
| GET | `/kasir/member/cari` | Cari member aktif by nama atau `no_hp` (`?q=` / `?no_hp=`, JSON) |
| POST | `/kasir/member/daftar` | Daftar kilat member baru dari POS (JSON) |
| POST | `/kasir/transaksi` | Simpan transaksi (tunai langsung lunas; QRIS pending + Snap token Midtrans) |
| POST | `/kasir/transaksi/{transaksi}/cek-status` | Verifikasi status Midtrans Status API & pelunasan idempoten |
| GET | `/kasir/menu` | Daftar menu read-only |
| GET | `/kasir/stok` | Halaman stok + histori |
| POST | `/kasir/stok/{bahan}` | Ubah stok manual (tambah/kurangi) |
| GET | `/kasir/riwayat` | Riwayat transaksi kasir (filter `?tanggal=YYYY-MM-DD`, default hari ini) |
| GET | `/kasir/akun` | Halaman akun |
| POST | `/kasir/akun/password` | Ganti password |

### Admin (`/admin`, middleware: auth + peran:admin)
| Method | URL | Fungsi |
|--------|-----|--------|
| GET | `/admin/laporan` | Laporan + KPI + chart area halus (`?period=harian\|mingguan\|bulanan`, `?tab=ringkasan\|kasir`) |
| GET | `/admin/laporan/export` | Export CSV |
| GET | `/admin/menu` | Kelola menu |
| POST | `/admin/menu` | Tambah menu |
| PUT | `/admin/menu/{menu}` | Edit menu |
| DELETE | `/admin/menu/{menu}` | Hapus menu + foto + komposisi |
| GET | `/admin/stok` | Kelola stok |
| POST | `/admin/stok` | Tambah bahan |
| PUT | `/admin/stok/{bahan}` | Edit bahan |
| GET | `/admin/transaksi` | Semua transaksi (filter `?tanggal_dari=`, `?tanggal_sampai=`, `?kasir_id=`) |
| GET | `/admin/akun` | Halaman akun admin (tab Profil saya \| Kasir) |
| POST | `/admin/akun/password` | Ganti password admin |
| POST | `/admin/akun/kasir` | Tambah akun kasir |
| PUT | `/admin/akun/kasir/{pengguna}` | Ubah nama kasir |
| POST | `/admin/akun/kasir/{pengguna}/reset` | Reset password kasir |
| POST | `/admin/akun/kasir/{pengguna}/toggle` | Aktifkan/nonaktifkan kasir |
| GET | `/admin/promo` | Kelola promo (`admin.promo`) |
| POST | `/admin/promo` | Tambah promo (`admin.promo.store`) |
| PUT | `/admin/promo/{promo}` | Edit promo (`admin.promo.update`) |
| POST | `/admin/promo/{promo}/nonaktifkan` | Toggle aktif/nonaktif promo (`admin.promo.nonaktifkan`) |
| GET | `/admin/member` | Kelola member & katalog hadiah poin (`admin.member`, `?tab=daftar\|hadiah`) |
| POST | `/admin/member/{member}/koreksi-poin` | Koreksi saldo poin manual dengan alasan wajib (`admin.member.koreksi_poin`) |
| POST | `/admin/member/hadiah` | Tambah katalog hadiah poin (`admin.member.hadiah.store`) |
| PUT | `/admin/member/hadiah/{hadiahPoin}` | Ubah poin dibutuhkan hadiah (`admin.member.hadiah.update`) |
| POST | `/admin/member/hadiah/{hadiahPoin}/toggle` | Toggle aktif/nonaktif hadiah poin (`admin.member.hadiah.toggle`) |
| DELETE | `/admin/member/hadiah/{hadiahPoin}` | Hapus hadiah poin (`admin.member.hadiah.destroy`) |
| POST | `/admin/member/{member}/toggle` | Toggle aktif/nonaktif member (`admin.member.toggle`) |

---

## Keputusan Desain

- **Login pakai `username`**, bukan email. Kolom email dihapus dari tabel `pengguna`.
- **`tersedia` di-set manual** oleh admin. Sistem tidak auto-ubah berdasarkan stok; jika stok tidak cukup saat transaksi, hasilnya 422 bukan ubah flag.
- **Nomor invoice** format `INV-YYMMDD-NNN`, diambil dari `MAX(nomor_invoice)` bukan `COUNT` agar aman jika ada invoice yang dihapus.
- **Stok bahan dikurangi di dalam DB transaction** yang sama dengan simpan transaksi (lockForUpdate), sehingga tidak ada race condition.
- **Item gratis promo** ditambah ke keranjang dengan `harga_satuan = 0` dan `subtotal = 0`; diskon dicatat sebagai `total_diskon = harga menu gratis`.
- **Riwayat stok** otomatis dibuat saat transaksi (jenis: `keluar`) maupun saat ubah stok manual (jenis: `masuk` atau `koreksi`).
- **Layout**: Tailwind CSS v4 + Alpine.js. Bottom nav sticky untuk kasir & admin. POS dua kolom di desktop, stack di mobile.
- **Frontend**: Vite + Tailwind CSS v4 (tanpa config file), Alpine.js di-inline via CDN.
- **Zona waktu**: `Asia/Jakarta` — diset di `config/app.php` via `env('APP_TIMEZONE')`, `.env`, dan `.env.example`.

---

## Bug / Masalah Ditemukan

1. ~~**`riwayat_stok.dibuat_pada` tidak pernah terisi (selalu NULL)**~~ — **DIPERBAIKI**: hapus `$timestamps = false` di model `RiwayatStok`, sehingga `CREATED_AT = 'dibuat_pada'` aktif dan Eloquent mengisi otomatis. Record lama yang sudah NULL tidak ikut terisi.
2. ~~**Modal POS tidak muncul (promo, bayar, sukses)**~~ — **DIPERBAIKI**: ketiga modal berada di luar scope `<div x-data="pos()">` karena root ditutup tepat setelah `</aside>`. Fix: pisahkan root `x-data` dari flex container, pindahkan penutup root ke setelah modal terakhir. Juga tambahkan guard `nominal < total()` pada tombol Selesai tunai.
3. ~~**Grafik "Omzet 7 Hari Terakhir" kosong padahal KPI berisi**~~ — **DIPERBAIKI**: tinggi batang memakai `style="height:X%"` pada div yang parent-nya tidak bertinggi pasti, sehingga persentase diresolusi ke `auto` dan batang 0 px. Data, status (`lunas`), dan pembagi maksimum bukan penyebabnya.

---

## Tugas 6-0 — Refactor POS ke Partials

| Item | Status |
|------|--------|
| Langkah 1: Bug scope Alpine (modal di luar x-data) | SUDAH DIPERBAIKI (commit 25f3907) |
| Langkah 2: Pecah pos.blade.php ke 7 partial di `kasir/pos/` | SELESAI |
| Langkah 3: Update instruksi CLAUDE.md | SELESAI |

---

## Tugas 6-1 — Layout Viewport-Lock & Baris Keranjang Ringkas

| Item | Status |
|------|--------|
| Hapus semua inline style (grid, panel width, max-height) | SELESAI |
| Layout lg: `h-[calc(100dvh-108px)]` (header 48px + bottom nav 60px) | SELESAI |
| Panel kanan: flex-col, header/footer shrink-0, daftar flex-1 overflow-y-auto | SELESAI |
| Mobile: `pb-16`, daftar `max-h-[40dvh]` | SELESAI |
| Gradient atas/bawah daftar item | SELESAI |
| Baris keranjang ringkas 1-baris, maks 64px | SELESAI |
| Tombol − → trash icon saat jumlah=1 | SELESAI |
| Semua tombol interaktif ≥ 44px | SELESAI |
| Bar promo min-h 44px, tombol Bayar h-12 (48px) | SELESAI |
| Grid menu responsif `auto-fill,minmax(150px,1fr)` | SELESAI |
| Tab filter sticky di desktop, h-11 | SELESAI |
| Tabel Penyesuaian UI diperbarui (11 baris baru) | SELESAI |
| Checklist Bagian 6: 3/7 dicentang (1,4,7) | SELESAI |

## Tugas 6-1b — Poles Layout Panel Pesanan

| Item | Status |
|------|--------|
| Container height: `100dvh-108px` (header+bottom nav) | SELESAI |
| Panel: `lg:h-full flex-col`, footer `mt-auto shrink-0`, hapus `lg:pb-[68px]` | SELESAI |
| Baris item lebih padat (py-1.5), subtotal `pr-2` | SELESAI |
| Jarak vertikal header/footer dirapatkan | SELESAI |

---

## Tugas 7 — Tema Warna Zaitun

| Item | Status |
|------|--------|
| Skala `green-*` 50–900 ditimpa zaitun di `@theme` (`app.css`) | SELESAI |
| `amber-400`/`amber-500` `#D49837`, `red-500` `#B3382C`, `red-600` `#9A2F25` | SELESAI |
| Token `--color-ink` `#1F2A18` + badge Terlaris `text-ink` | SELESAI |
| Latar halaman `bg-[#E8E8E8]` di `layouts/app.blade.php`, kartu tetap putih | SELESAI |
| Palet dicatat di CLAUDE.md (Token Desain) & Tabel Penyesuaian UI | SELESAI |
| `npm run build` + `php artisan view:clear` | SELESAI |

---

## Tugas 8 — Token Semantik Warna

| Item | Status |
|------|--------|
| `@theme`: `primary`, `primary-hover`, `primary-soft`, `aksen`, `bahaya`, `ink`, `halaman` | SELESAI |
| Verifikasi `bg-primary`, `text-primary`, `hover:bg-primary-hover`, `bg-aksen`, `bg-bahaya`, `text-ink`, `bg-halaman`, `bg-primary-soft` ada di CSS build | SELESAI |
| CLAUDE.md "Token Desain": tabel semantik + aturan pakai (amber/merah/hex/kontras 4,5:1) | SELESAI |
| Grep hex literal & kelas emerald/teal/lime/indigo/blue/purple/pink/orange di `resources/views` | SELESAI — 0 temuan di view aplikasi; hanya `welcome.blade.php` (view bawaan Laravel, tidak dipakai) |
| `npm run build` + `php artisan view:clear` | SELESAI |

---

## Tugas 6-2a — Kartu Menu, Badge Jumlah, Kosongkan, Tinggi POS

| Item | Status |
|------|--------|
| Kartu menu utuh bisa diketuk (`role="button"`, `tabindex="0"`, `@keydown.enter`); Habis nonaktif; tombol `+` hanya visual | SELESAI |
| Nama menu pakai `@js()` (bukan `addslashes()`) | SELESAI |
| Badge jumlah di pojok kiri kartu + ring primary saat ada di keranjang; helper `jumlahDi(id)` | SELESAI |
| Tombol "Kosongkan" di header panel (hanya saat keranjang terisi, `h-11`), konfirmasi 2 ketukan "Yakin?" auto-reset 3 detik, reset `promoTerpilih`/`promoTemp` | SELESAI |
| Tinggi header terukur 56px, bottom nav 65px (`main` pb-20 = 80px); calc lg `100dvh-136px` | SELESAI |
| Gradient atas daftar hanya saat digulir (`daftarScrolled`) | SELESAI |
| `php artisan view:clear` + checklist Bagian 6 diperbarui | SELESAI |

Catatan: angka 48/60 pada Tugas 6-1/6-1b hanya perkiraan; hasil hitung kelas sebenarnya 56/65. Verifikasi visual di browser belum dilakukan (Chromium WSL gagal load `libnspr4.so`).

---

## Tugas 6-2b — Keranjang Persisten, Toast, Validasi Promo

| Item | Status |
|------|--------|
| Simpan keranjang + promoId ke `localStorage` (`keranjang_{user_id}`) via `$watch`, try/catch | SELESAI |
| Pulihkan saat load: buang beda tanggal, buang item Habis/hilang, harga terbaru via `@json`, promo dicek ke `/kasir/promos` + syarat, lalu `hitungDiskon()` | SELESAI |
| Hapus simpanan di `transaksiBaruReset()` dan `kosongkan()` | SELESAI |
| Toast `aria-live` (sukses/gagal), auto-hilang 3 detik, tombol tutup | SELESAI |
| `terapkanPromo` menolak promo yang syaratnya belum terpenuhi + alasan kekurangan | SELESAI |
| `php artisan view:clear` + render `/kasir` dicek via HTTP (200, menuTerkini terisi) | SELESAI |

Catatan: `@json()` dengan arrow function ber-array gagal dikompilasi Blade (ParseError), jadi data menu dibentuk di blok `@php` lalu di-`@json`. Verifikasi tampilan di browser belum dilakukan.

---

## Tugas 9 — Admin Kelola Promo

| Item | Status |
|------|--------|
| `PromoAdminController`: index, store, update, nonaktifkan (toggle) | SELESAI |
| Route `admin.promo`, `.store`, `.update`, `.nonaktifkan` di grup admin | SELESAI |
| View `admin/promo.blade.php`: tabel + modal tambah/edit, status Aktif/Nonaktif/Kedaluwarsa, syarat ringkas | SELESAI |
| Validasi per jenis (persentase 1–100, nominal > 0, gratis_item wajib menu + min item, tanggal) dengan pesan Indonesia | SELESAI |
| Tab Menu | Promo di `admin/menu.blade.php` dan `admin/promo.blade.php`; tanpa tombol hapus | SELESAI |
| Test `PromoAdminTest`: kasir dialihkan, admin 200 | SELESAI — 4 test lulus total |
| `php artisan view:clear` + `npm run build` | SELESAI |

Catatan: `menu.blade.php` yang lama memakai `x-show` pada input hidden `_method`, sehingga `_method=PUT` tetap terkirim saat tambah; form promo memakai `<template x-if>` agar tidak meniru bug itu (halaman menu tidak diubah).

---

---

## Perbaikan Kecil — Tanggal Promo & `_method` Form Menu

| Item | Status |
|------|--------|
| `Promo`: cast `berlaku_dari`/`berlaku_hingga` jadi `date:Y-m-d` agar JSON tidak terkonversi ke UTC | SELESAI |
| `pos/_script.blade.php`: `syaratPromo()` format tanggal via `fmtTanggal()` (pecah string Y-m-d) | SELESAI |
| `admin/promo.blade.php`: kolom Periode pakai `$fmtTanggal` lokal (PHP, Y-m-d → "31 Des 2026") | SELESAI |
| `admin/menu.blade.php`: input hidden `_method=PUT` dipindah ke `<template x-if="form.id">` agar tidak terkirim saat Tambah | SELESAI |
| `php artisan view:clear` + `php artisan test` | SELESAI — 4 test lulus |

Catatan: bug lama di `menu.blade.php` yang disebut di catatan Tugas 9 (sebelumnya pakai `x-show`) sudah diperbaiki di sesi ini.

---

## Perbaikan Kecil — Bug Radio Promo & Tanggal Promo Opsional

| Item | Status |
|------|--------|
| Bug dikonfirmasi: `<input type="radio" class="hidden">` tanpa `name`, klik ulang radio yang sudah tercentang tidak memicu `@change` | VERIFIKASI |
| `_modal_promo.blade.php`: radio diganti `<button type="button" role="radio" aria-checked @click="promoTemp=p">`, tinggi min 44px, bisa fokus/klik keyboard | SELESAI |
| `PromoAdminController`: `berlaku_dari`/`berlaku_hingga` jadi `nullable`; `after_or_equal` hanya diterapkan bila keduanya terisi | SELESAI |
| Kolom `promo.berlaku_dari`/`berlaku_hingga` sudah nullable di DB — tidak perlu migrasi baru | DICEK |
| `admin/promo.blade.php`: label "(opsional)", kolom Periode tampil "Tanpa batas waktu"; badge Kedaluwarsa tetap hanya bila `berlaku_hingga` terisi dan lewat (logika lama sudah benar) | SELESAI |
| `PosController::promos` dan validasi promo di `TransaksiController` sudah menangani null sebagai tanpa batas — tidak diubah | DICEK |
| Test baru `PromoTanpaTanggalTest`: promo tanpa tanggal muncul di `/kasir/promos`; transaksi dengan promo tanpa tanggal diterima | SELESAI — 6 test lulus total |

Catatan: rumus diskon dan modal bayar/sukses tidak disentuh.

---

## Perbaikan — Form Promo `gratis_item` Tidak Bisa Disimpan

| Item | Status |
|------|--------|
| Bug: input `nilai` hanya `x-show` (tetap di DOM) dengan `min="1"`; saat edit promo gratis_item nilainya `0` → `rangeUnderflow` pada kontrol tersembunyi → browser memblokir submit tanpa pesan | SELESAI |
| `admin/promo.blade.php`: kolom Nilai dan Menu Gratis dibungkus `<template x-if>` sesuai `form.jenis`, jadi node tidak dirender/divalidasi/dikirim saat tidak relevan | SELESAI |
| Test baru `PromoJenisTest`: store & update persentase/nominal/gratis_item berhasil; persentase >100, nominal 0, gratis_item tanpa menu/min item ditolak dengan pesan Indonesia | SELESAI — 14 test lulus |
| `php artisan view:clear` + `php artisan test` | SELESAI |

Catatan: kolom Min. Belanja dan Min. Jumlah Item tetap tampil untuk semua jenis (opsional, kecuali min item wajib untuk gratis_item) — server sudah menerimanya untuk semua jenis.

---

## Bagian 10 — Admin Kelola Akun Kasir

| Item | Status |
|------|--------|
| Migrasi baru `pengguna.aktif` boolean default true; akun lama otomatis aktif | SELESAI |
| `KasirAdminController`: index, store, update (nama), reset password, toggle | SELESAI |
| Route `admin.akun.kasir.store/update/reset/toggle`; GET `admin.akun` kini ke `KasirAdminController@index` | SELESAI |
| `admin/akun.blade.php` (baru): tab Profil saya \| Kasir, daftar kasir + modal tambah/ubah/reset | SELESAI |
| Validasi Indonesia: username unik, password min 8, hanya `peran=kasir` yang dikelola (404 selain itu) | SELESAI |
| Login akun nonaktif ditolak; sesi berjalan diputus di `PastikanPeran` (logout + invalidate) | SELESAI |
| `Pengguna`: `aktif` di fillable, cast boolean, default atribut true | SELESAI |
| Test `KasirAdminTest` (9 test) | SELESAI — 23 test lulus total |
| `php artisan migrate` (tanpa fresh/rollback) + `php artisan view:clear` | SELESAI |

Catatan: `admin/akun.blade.php` baru dibuat karena view admin sebelumnya memakai view bersama `akun.blade.php` (dipakai kasir juga dan tidak boleh diubah); tab Profil saya menyalin markup profil admin ke view baru.

---

## Bagian 11 — Grafik Laporan 1

| Item | Status |
|------|--------|
| Diagnosa: batang 0 px karena `height:%` pada parent tanpa tinggi pasti; bukan masalah data/status/pembagi | SELESAI |
| Grafik harian = 24 batang per jam, mingguan = 7 hari, bulanan = 30 hari; judul dinamis | SELESAI |
| Batang SVG server-rendered, tanpa library, tanpa style inline; nilai lewat `<title>` saat disorot | SELESAI |
| Hari/jam tanpa transaksi = 0 (batang abu `Rp0`); pembagi dijaga `max(1, ...)` | SELESAI |
| Label sumbu dipangkas `ceil(n/7)` agar muat di 390px | SELESAI |
| Metode bayar: largest remainder (jumlah 100%) + jumlah transaksi per metode | SELESAI |
| Test `LaporanGrafikTest` (4 test) | SELESAI — 27 test lulus total |
| `npm run build` untuk kelas `fill-*`/`stroke-*` + `php artisan view:clear` | SELESAI |

Catatan: data lama tidak diubah; tanggal dikelompokkan di PHP dari `created_at`, jadi data UTC lama hanya bergeser hari, tidak hilang dari grafik.

---

## Bagian 12 — Laporan 2: Tampilan dan Ringkasan

| Item | Status |
|------|--------|
| Selisih vs periode sebelumnya (kemarin / 7 hari / 30 hari sebelumnya); pembanding 0 → "baru" tanpa bagi nol | SELESAI |
| Kartu Omzet `bg-primary` + badge `bg-aksen text-ink`; Transaksi/Item/Rata-rata badge naik (hijau) / turun (merah) / baru (abu) | SELESAI |
| Grafik: 3 label sumbu, gridline, batang tertinggi primary + badge nilai, lainnya `bg-green-200`, hari kosong garis tipis, keterangan tertinggi | SELESAI |
| Donut SVG metode bayar + jumlah transaksi di tengah + legenda; persentase largest remainder | SELESAI |
| Menu terlaris batang horizontal top 5 (bukan tabel) | SELESAI |
| Jam ramai + jam tersibuk disorot + keterangan rentang jam | SELESAI |
| Kartu stok menipis (`stok <= stok_minimum`, maks 5, tautan `admin.stok`, empty state) | SELESAI |
| Ringkasan otomatis satu kalimat; aman saat tidak ada transaksi | SELESAI |
| Test `LaporanRingkasanTest` (5 test) | SELESAI — 32 test lulus total |
| `npm run build` (kelas `stroke-primary`/`stroke-aksen`/`stroke-gray-100`) + `view:clear` | SELESAI |

Catatan: kartu "Pemakaian promo" pada referensi desain tidak dibuat karena tidak diminta di tugas. Style inline hanya dipakai untuk tinggi/lebar batang yang nilainya dinamis.

---

## Bagian 13 — Laporan 3: Tooltip Grafik

| Item | Status |
|------|--------|
| Tooltip Alpine lokal `tooltipKartu()`: hover/fokus/tap, tutup mouseleave/blur/`@click.outside`/Esc, posisi diklem dalam kartu (`posisikan()`) | SELESAI |
| Teks tooltip dihitung di controller (`tooltip` per item chart/jam/terlaris, `metode_tooltip` untuk donut), dikirim lewat `data-tip`/`aria-label`, tidak dihitung ulang di klien | SELESAI |
| Batang omzet: hari+tanggal, omzet, jumlah transaksi, rata-rata; jam ramai: rentang jam, jumlah, omzet; donut: metode, jumlah, persen, omzet; menu terlaris: nama, pcs, persen dari total item | SELESAI |
| `tabindex="0"` + `aria-label` pada semua elemen interaktif; hover `brightness-90`/`brightness-95` + `cursor-pointer` | SELESAI |
| Hari/jam kosong tetap fokus-able, tooltip "Tidak ada transaksi" | SELESAI |
| Kartu "Pemakaian promo" (jumlah transaksi berpromo dari total + total `total_diskon`) di bawah grid Jam ramai/Menu terlaris/Stok menipis | SELESAI |
| Test tooltip chart (`LaporanGrafikTest`) + test pemakaian promo (`LaporanRingkasanTest`) | SELESAI — 34 test lulus total |
| `npm run build` + `php artisan view:clear` + `php artisan test` | SELESAI |

Catatan: bug ditemukan saat implementasi — akses `$per_jam[$h]` langsung melempar "Undefined array key" untuk jam yang tidak ada transaksi di rentang `$perJam->keys()->first()`–`last()`; diperbaiki pakai `->get($h, 0)`. Posisi tooltip dihitung relatif ke kartu pembungkus (`$el`), bukan viewport, agar tetap benar saat discroll.

---

## Perbaikan — Tooltip Grafik Meleset dari Elemen

| Item | Status |
|------|--------|
| Penyebab: posisi dihitung relatif kartu (`target.left - kartu.left`) lalu dipasang `absolute` + `-translate-x-1/2`, sementara lebar tooltip hanya ditebak 180px saat elemen masih `display:none` — teks `whitespace-nowrap` yang panjang membuat kotak melar jauh dan melewati kartu lain | SELESAI |
| Tooltip kini `position: fixed`, koordinat viewport dari `getBoundingClientRect()` elemen pemicu; diukur setelah tampil (`x-ref="tip"` + `$nextTick`), lalu diklem 8px; balik ke bawah elemen bila tidak muat di atas | SELESAI |
| Isi: judul tebal baris pertama + baris "label … nilai" rata kanan, `max-w-56` (14rem) | SELESAI |
| Tutup saat scroll (capture) dan resize; ketuk di luar dan Esc tetap berlaku; hover/fokus/tap tetap | SELESAI |
| Tidak ada leluhur ber-`transform`/`filter` di view ini; tooltip tetap di dalam kartu karena `fixed` tidak terpengaruh | SELESAI |
| `npm run build` + `php artisan view:clear` + `php artisan test` | SELESAI — 34 test lulus |

Catatan: tooltip masih dipecah dari string controller (`judul · a · b · c`) di klien karena perbaikan dibatasi ke satu file view; bila format string controller berubah, `uraikanTip()` ikut perlu disesuaikan.

---

## Bagian 14 — Landing Page Publik (`/`)

| Item | Status |
|------|--------|
| `LandingController::index`: query menu `tersedia = true` (prioritas `terlaris`), promo aktif hari ini (tanggal nullable + relasi `menuGratis`) | SELESAI |
| Route `GET /` diubah ke `LandingController@index` bernama `landing` (akses 200 untuk tamu, kasir, admin) | SELESAI |
| `resources/views/landing.blade.php` mandiri: navbar sticky `bg-green-900` + toggle mobile Alpine, hero full-bleed (`public/images/hero-esteh.jpg` opsional + overlay gelap & fallback info kedai), modal Cek Poin Member "Segera Hadir" | SELESAI |
| Seksi Promo Aktif (syarat ringkas + badge jenis + empty state), Seksi Menu Favorit (filter kategori Alpine `Semua`/`ES TEH`/`KLETIKAN`/`SUSU`/`SNACK` + empty state per kategori), Lokasi & Cabang (Desa & Kletikan), FAQ Accordion 4 pertanyaan, Footer multi-kolom | SELESAI |
| Patuh token warna zaitun/amber tanpa hex literal & tanpa warna di luar palet, target sentuh >= 44px, kontras WCAG AA terverifikasi | SELESAI |
| `LandingPageTest` (4 test) + penyesuaian `ExampleTest` (`GET /` 200) | SELESAI — 38 test lulus (130 assertions) |
| `npm run build` + `php artisan view:clear` + `php artisan test` | SELESAI |

Catatan: `public/images/hero-esteh.jpg` belum tersedia di repo sehingga hero otomatis memakai tampilan fallback panel info kedai hingga file gambar ditambahkan. Fitur Cek Poin Member masih berupa modal info "Segera Hadir" menunggu Bagian 15.

---

## Bagian 15 — Migrasi, Model & Portal Member (`/member`)

| Item | Status |
|------|--------|
| 3 migrasi baru: tabel `member`, tabel `riwayat_poin`, dan kolom nullable `transaksi.member_id` (`nullOnDelete`) tanpa ubah migrasi lama | SELESAI |
| Model `Member` (normalisasi `no_hp` spasi/strip, konstanta & rumus `hitungPoin` 1 poin/Rp3.000), model `RiwayatPoin`, dan relasi `member()`/`riwayatPoin()` di `Transaksi` | SELESAI |
| Route publik terisolasi `GET /member` (`member.index`) & `MemberPortalController`: cek saldo + 20 riwayat poin terakhir read-only tanpa menyentuh guard/sesi `Pengguna` | SELESAI |
| View `resources/views/member/index.blade.php` mandiri: token zaitun/amber/merah tanpa hex literal, target sentuh >= 44px, state awal/loading/kosong/belum terdaftar/nonaktif/ditemukan | SELESAI |
| Tombol "Cek Poin Member" di `resources/views/landing.blade.php` diarahkan ke `route('member.index')`, modal "Segera Hadir" dihapus, teks FAQ poin disesuaikan | SELESAI |
| `MemberPortalTest` (8 test): akses tamu/kasir/admin, pencarian + normalisasi `no_hp`, belum terdaftar, kosong, nonaktif (tanpa bocor saldo), isolasi `/kasir` & `/admin`, link landing, rumus poin & relasi | SELESAI — 46 test lulus (193 assertions) |
| `wsl php artisan migrate`, `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` | SELESAI |

Catatan: Integrasi input member pada modal bayar POS kasir serta penukaran poin belum termasuk tahap ini (dijadwalkan di Bagian 16). Verifikasi visual langsung di browser belum dilakukan.

---

## Bagian 16 — Integrasi Poin, Daftar Kilat POS, Daftar Mandiri & Kelola Member Admin

| Item | Status |
|------|--------|
| `Member::normalisasiNoHp()`: rapikan spasi, `-`, serta konversi awalan `+62`/`62` menjadi `0` | SELESAI |
| `POST /member/daftar` (`member.daftar`) & form Daftar Member di `member/index.blade.php` (muncul di state belum terdaftar & halaman awal, validasi Bahasa Indonesia); pembaruan FAQ di `landing.blade.php` | SELESAI |
| `MemberKasirController` (`GET /kasir/member/cari`, `POST /kasir/member/daftar`) + integrasi pencarian member opsional, daftar kilat, estimasi poin, dan info poin di modal bayar & modal sukses POS | SELESAI |
| `TransaksiController::simpan()`: validasi `member_id` nullable, `lockForUpdate` member aktif, tambah poin via `Member::hitungPoin($totalBayar)`, catat `RiwayatPoin` (`masuk`) dalam satu `DB::transaction` (rollback penuh saat gagal, transaksi tamu tetap normal) | SELESAI |
| `MemberAdminController` (`GET /admin/member`, `POST /admin/member/{member}/toggle`), view `admin/member.blade.php` (pencarian + daftar + toggle status), tab `Member` di `admin/akun.blade.php` & highlight bottom nav | SELESAI |
| `MemberIntegrasiTest` (8 test): daftar mandiri, validasi, cari & daftar kilat kasir, transaksi + mutasi poin/riwayat, rollback saat stok kurang, tolak member nonaktif, transaksi tamu, serta akses & toggle `/admin/member` | SELESAI — 54 test lulus (262 assertions) |
| `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` | SELESAI |

Catatan: Penukaran poin (redeem) dan OTP belum termasuk tahap ini. Verifikasi tampilan visual langsung di browser belum dilakukan.

---

## Bagian 17 — Redesign Shell & Dashboard Admin + Halaman Login

| Item | Status |
|------|--------|
| Redesign `auth/login.blade.php`: split-screen desktop (kiri hero hangat 3 Berkah Esteh Desa & Kletikan + fallback aman; kanan form `username`+`password` + toggle lihat password + tombol `Masuk` `bg-primary` + tautan kembali ke `/`); mobile `< lg` form di posisi utama; tanpa tombol Google/SaaS | SELESAI |
| Layout shell admin baru `layouts/admin.blade.php` (tanpa menyentuh `layouts/app.blade.php` & POS `/kasir/*`): sidebar kiri desktop (`lg+`) 3 kelompok (`OPERASIONAL`, `KATALOG`, `PENGGUNA & LOYALITAS`) + drawer mobile berlabel "Menu" & bottom nav mobile (`>= 44px`), patuh token zaitun/amber/merah tanpa hex literal | SELESAI |
| Semua halaman admin (`laporan`, `transaksi`, `stok`, `menu`, `promo`, `akun`, `member`) bermigrasi ke `layouts.admin` | SELESAI |
| Dashboard `admin/laporan.blade.php` & `LaporanController`: 4 KPI (Omzet `bg-primary`), grafik omzet + donut metode bayar + jam ramai, kartu bawah 5 Menu Terlaris, Stok Menipis, serta Pemakaian Promo & Aktivitas Member real | SELESAI |
| Pemisahan bersih tampilan `Akun Kasir` (`/admin/akun` & `?tab=kasir`), `Profil Admin` (`?tab=profil`), dan `Member` (`/admin/member`) sambil menjaga kompatibilitas route | SELESAI |
| `AdminShellDanLoginTest` (5 test): login view & redirect peran, sidebar 3 kelompok & metrik member di dashboard, pemisahan Akun Kasir / Profil Admin / Member, dan keutuhan POS Kasir | SELESAI — 59 test lulus (301 assertions) |
| `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` | SELESAI |

Catatan: `public/images/hero-esteh.jpg` masih opsional sehingga panel kiri halaman login otomatis menampilkan komposisi editorial zaitun gelap yang aman bila file foto belum tersedia. Verifikasi tampilan visual langsung di browser belum dilakukan.

---

## Polesan UI POS Kasir (`/kasir`)

| Item | Status |
|------|--------|
| `_grid_menu.blade.php`: tombol kurang (`-` / ikon hapus saat jumlah = 1, `44x44px`) dengan `@click.stop="kurang(id)"` & `@keydown.enter.stop` / `@keydown.space.stop` pada kartu menu yang sudah masuk keranjang, tanpa menabrak label harga | SELESAI |
| Nuansa zaitun kontras tinggi (`bg-primary-soft/70` + `border-primary` pada kartu aktif, border zaitun halus pada kartu & panel pesanan, header panel `bg-primary-soft`, latar sticky filter `lg:bg-halaman`) tanpa menggelapkan area baca menu | SELESAI |
| Transisi mikro ringan (`transition duration-150`, `motion-safe:active:scale-[0.98]`, `motion-safe:group-hover:scale-[1.03]` pada gambar dalam `overflow-hidden`) yang menghormati `prefers-reduced-motion` dan aman dari tabrakan grid | SELESAI |
| Logika keranjang, promo, `localStorage`, modal bayar/sukses, mutasi stok/poin, dan route tidak diubah | SELESAI |
| `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` | SELESAI |

Catatan: Verifikasi tampilan visual dan rasa interaksi langsung di browser belum dilakukan.

---

## Pembaruan Copy Lokasi & Merek Kedai

| Item | Status |
|------|--------|
| `memory/project_nama_kedai_cabang.md` & `memory/MEMORY.md`: catat bahwa "3 Berkah Es Teh Desa dan Kletikan" adalah nama merek (bukan 2 cabang) dan simpan alamat asli kedai di Pendowoharjo, Sewon, Bantul | SELESAI |
| `resources/views/landing.blade.php`: hapus teks 2 cabang (`Cabang Desa` / `Cabang Kletikan`), ganti anchor `#cabang` menjadi `#lokasi`, tampilkan 1 kartu lokasi dengan alamat asli (`Baru, Banyon, Pendowoharjo, Kec. Sewon, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55185`), serta perbarui FAQ, hero, dan footer | SELESAI |
| `resources/views/auth/login.blade.php`, `resources/views/member/index.blade.php`, & `resources/views/layouts/admin.blade.php`: selaraskan teks lokasi kedai tanpa rujukan 2 cabang | SELESAI |
| `tests/Feature/LandingPageTest.php` & `tests/Feature/MemberPortalTest.php`: tambah cek alamat asli dan pastikan `Cabang Desa`/`Cabang Kletikan` tidak muncul di landing | SELESAI |
| `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` | SELESAI — 59 test lulus (306 assertions) |

Catatan: Verifikasi tampilan visual langsung di browser belum dilakukan.

## Paket Stabilisasi Pra-Demo (Prioritas 1–5)

| Item | Status |
|------|--------|
| Keamanan & proxy: pasang `throttle:5,1` di `POST /login` & `POST /member/daftar`, `throttle:30,1` di `GET /member`; perkuat `AppServiceProvider` agar memaksa HTTPS saat `app.env === 'production'` atau request datang lewat proxy HTTPS (`isSecure()` / `X-Forwarded-Proto: https`) | SELESAI |
| Struk POS: tambah tombol `Cetak Struk` (`window.print()` + gaya cetak 1 halaman `.struk-modal-bungkus` / `.struk-cetak` / `.struk-tanpa-cetak` memakai `display: none` & `position: static` di `resources/css/app.css`) dan `Salin Struk` (Clipboard API + fallback `execCommand` + toast status) di `kasir/pos/_modal_sukses.blade.php`, `kasir/pos.blade.php`, & `_script.blade.php` | SELESAI |
| Relasi member riwayat: muat `member` di `RiwayatController` & `TransaksiAdminController` serta tampilkan nama member di panel detail `kasir/riwayat.blade.php` dan `admin/transaksi.blade.php` | SELESAI |
| Filter tanggal riwayat kasir: tambah filter `?tanggal=YYYY-MM-DD` auto-submit saat ganti tanggal (tanpa tombol Tampilkan, default hari ini, otomatis kembali ke hari ini saat pindah halaman/keluar, tombol cepat `Hari Ini`, fallback aman untuk format tidak valid) di `RiwayatController` & `kasir/riwayat.blade.php` | SELESAI |
| Quoting Alpine/Blade: ganti `{{ $t->toJson() }}` menjadi `@js($t)` di `kasir/riwayat.blade.php` dan `admin/transaksi.blade.php` agar aman saat nama menu/promo mengandung tanda kutip | SELESAI |
| Data demo: tambah 2 member aktif (`Rina Pelanggan`, `Dimas Setia`) + `RiwayatPoin` awal secara idempoten (`firstOrCreate`) di `DatabaseSeeder` | SELESAI |
| `StabilisasiPraDemoTest` (9 test): throttle login/member/portal, HTTPS proxy & production, filter tanggal riwayat kasir (auto-submit), relasi member & `@js` quoting, tombol & wrapper cetak/salin struk, dan seeder member demo | SELESAI — 68 test lulus (393 assertions) |
| `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` | SELESAI |

Catatan: Verifikasi tampilan cetak/print preview dan interaksi klik langsung di browser belum dilakukan. `resources/views/admin/menu.blade.php` masih menggunakan `toJson()` di luar cakupan paket ini.

---

## Polesan Visual Menyeluruh Area Kasir (`/kasir/*`) & Profil Admin

| Item | Status |
|------|--------|
| `admin/akun.blade.php`: sembunyikan tab horizontal duplikat di desktop (`lg:hidden`) dan ubah Profil Admin menjadi grid 2 kolom (`max-w-4xl`, kartu identitas kiri + form Ganti Password terbuka langsung di kanan) | SELESAI |
| `layouts/app.blade.php` & `layouts/bottom_nav_kasir.blade.php`: selaraskan header zaitun gelap (`bg-green-900`) dengan emblem aksen amber, info kasir aktif, tombol keluar tenang, hapus hex literal `bg-[#E8E8E8]` ke `bg-halaman`, hormati `prefers-reduced-motion`, dan pertegas indikator aktif bottom nav (aksen `bg-aksen` + kontras teks `>= 4.5:1`) | SELESAI |
| POS Kasir (`kasir/pos.blade.php` + 6 partial UI): rapikan kepadatan grid 2 kolom mobile, tombol `-`/`+` `44x44px`, hierarki total bayar, modal promo/bayar (chip tunai `44px`, blok member & daftar kilat, Escape-to-close), serta modal sukses tanpa mengubah kelas cetak `@media print` 80mm maupun `_script.blade.php` | SELESAI |
| `kasir/menu.blade.php`, `kasir/stok.blade.php`, `kasir/_stok_item.blade.php`, `kasir/riwayat.blade.php`, & `akun.blade.php`: filter kategori + ringkasan menu, ringkasan & 3 status stok (Aman/Menipis/Habis) + tombol ubah stok `44x44px`, badge metode bayar & info member di riwayat (`@js($t)` & auto-submit tanggal tetap utuh), serta grid 2 kolom di Profil Kasir | SELESAI |
| `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` | SELESAI — 68 test lulus (393 assertions) |

Catatan: Verifikasi tampilan visual langsung di browser (desktop & 390px mobile) serta print preview struk 80mm belum dilakukan.

---

## Pemasangan Aset Logo & Favicon

| Item | Status |
|------|--------|
| `public/images/`: pindahkan `logo-icon.svg`, `logo-utama.svg`, dan `logo-monokrom.svg` dari `storage/app/preview-aset/`, lalu hapus folder preview sementara | SELESAI |
| Favicon `logo-icon.svg` dipasang di `<head>` pada `layouts/app.blade.php`, `layouts/admin.blade.php`, `landing.blade.php`, `auth/login.blade.php`, dan `member/index.blade.php` | SELESAI |
| `landing.blade.php` (navbar & footer), `auth/login.blade.php` (panel kiri & header mobile), dan `member/index.blade.php` (header): tampilkan `logo-utama.svg` dalam wadah putih (`bg-white`) di atas `bg-green-900` untuk menjaga kontras, serta `logo-icon.svg` di layar kecil (`< sm`) | SELESAI |
| `layouts/admin.blade.php` (sidebar desktop, drawer & topbar mobile) dan `layouts/app.blade.php` (header kasir): ganti ikon placeholder dengan `logo-icon.svg` (`ring-1 ring-green-700/70`) | SELESAI |
| `kasir/pos/_modal_sukses.blade.php`: tampilkan `logo-monokrom.svg` (`w-40`, rasio 8:3) di header cetak `@media print` 80mm menggantikan teks judul ganda | SELESAI |
| `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` | SELESAI — 68 test lulus (393 assertions) |

Catatan: Verifikasi visual di browser (kontras logo, proporsi mobile/desktop) dan hasil print preview struk 80mm belum dilakukan.

---

## Polesan Hero Landing Page & Foto Latar Login

| Item | Status |
|------|--------|
| `public/images/hero-esteh.jpg` (`1344×756`, ~158 KB): dipasang dari foto meja kasir, gelas es teh, dan toples kletikan | SELESAI |
| `resources/views/landing.blade.php`: navbar ganti ke `logo-icon.svg` + teks putih tanpa kotak putih; Hero full-viewport `min-h-[calc(100svh-4rem)] flex items-center`; foto latar diletakkan 82% sisi kanan (`lg:w-[82%]`) dengan gradasi zaitun gelap mulus dari tepi kiri agar gelas es teh & tablet kasir tampil jelas; kartu **Info Kedai Hari Ini** selalu tampil bergaya glassmorphism (`bg-green-900/65 backdrop-blur-md border-green-200/25`); kontras tombol sekunder `Cek Poin Member` diperkuat (`bg-green-900/75`) | SELESAI |
| `resources/views/auth/login.blade.php`: panel kiri gelap ganti ke `logo-icon.svg` + teks putih tanpa kotak putih, serta selaraskan dimensi (`1344×756`), fokus framing (`object-[58%_center]`), dan gradasi overlay `hero-esteh.jpg` | SELESAI |
| `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` | SELESAI — 68 test lulus (393 assertions) |

Catatan: Verifikasi tampilan visual langsung di browser (desktop 1280/1440px & mobile 390px) belum dilakukan.

---

## Integrasi Pembayaran Midtrans Snap (Sandbox/Production)

| Item | Status |
|------|--------|
| `config/services.php` & `.env.example`: konfigurasi `services.midtrans` (`merchant_id`, `client_key`, `server_key`, `is_production`) tanpa package Composer tambahan | SELESAI |
| `app/Models/Transaksi.php` & migrasi aman `2026_12_25_000001_add_midtrans_columns_and_status_to_transaksi_table.php` (`Schema::hasColumn()` untuk `midtrans_order_id`/`snap_token` + perluasan enum `status` ke `pending`, `lunas`, `batal`) | SELESAI |
| `app/Services/MidtransService.php`: integrasi Midtrans Snap API & Status API lewat `Http::withBasicAuth()` serta verifikasi `signature_key` SHA-512 (`hash_equals`) | SELESAI |
| `TransaksiController`: tunai tetap langsung lunas; QRIS menyimpan `pending` tanpa potong stok/tambah poin, meminta `snap_token`, lalu pelunasan idempoten di `DB::transaction` + `lockForUpdate` melalui `POST /kasir/transaksi/{transaksi}/cek-status` dan `POST /midtrans/callback` (dikecualikan dari CSRF di `bootstrap/app.php`) | SELESAI |
| Frontend POS (`kasir/pos.blade.php`, `_modal_bayar.blade.php`, `_script.blade.php`): muat `snap.js` dengan `defer`, buka popup `window.snap.pay()`, tombol `Buka Pembayaran` & `Cek Status`, verifikasi server sebelum buka modal struk | SELESAI |
| `RiwayatController`, `kasir/riwayat.blade.php`, `admin/transaksi.blade.php`, & `LaporanController`: badge status `Menunggu`/`Lunas`/`Batal`, tombol `Cek Status Pembayaran` di riwayat kasir, serta filter `status = 'lunas'` pada ringkasan kasir, KPI, grafik, dan export CSV laporan admin | SELESAI |
| `tests/Feature/MidtransSnapTest.php` (7 test): tunai tanpa Midtrans, QRIS pending + Snap token, gagal Snap token -> batal, cek-status settlement idempoten, expire + proteksi 403 kasir lain, webhook signature + nominal + idempoten, filter laporan/riwayat | SELESAI — 75 test lulus (469 assertions) |
| `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` | SELESAI |

Catatan: `php artisan migrate` tidak dijalankan terhadap DB lokal `tes_laravel` sesuai instruksi; kolom `transaksi.status` di DB lokal terdeteksi masih `enum('lunas')` sehingga perlu diperluas ke `ENUM('pending','lunas','batal')` (via `wsl php artisan migrate` yang kini aman atau SQL `ALTER TABLE`) sebelum uji transaksi QRIS lokal & di server live InfinityFree. Folder `deploy_infinityfree/` belum disinkronkan. Verifikasi visual & simulasi Midtrans Snap langsung di browser belum dilakukan.

---

## Polesan Animasi Scroll-Reveal Landing Page & Responsif Login

| Item | Status |
|------|--------|
| `resources/views/landing.blade.php`: animasi scroll-reveal ringan berbasis `IntersectionObserver` (tanpa library tambahan, `.reveal-siap [data-reveal]` + stagger `0–210ms`, hormati `prefers-reduced-motion: reduce`, otomatis aman saat ganti filter kategori) + `scroll-mt-16` di semua seksi anchor | SELESAI |
| `resources/views/landing.blade.php`: transisi `x-transition` halus pada drawer menu mobile & panel FAQ accordion (ikon `+` berotasi 45°), hover zoom halus pada foto menu, grid menu 2 kolom di mobile (tinggi seksi `#menu` mobile turun dari ~3.424px ke ~1.251px), ikon fallback pouch khusus `SNACK`/`KLETIKAN`, tombol **Buka di Google Maps**, penyeragaman alamat `Baru, Banyon, Pendowoharjo...`, serta lockup logo footer senada navbar tanpa kotak putih | SELESAI |
| `resources/views/auth/login.blade.php`: sembunyikan panel visual besar di `< lg` + ringkasan lokasi 1 baris agar halaman login mobile `390×844` pas 1 layar tanpa scroll, rapikan urutan semantik heading (`h1` tunggal), seragamkan alamat, dan tambah catatan bantuan lupa password | SELESAI |
| `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` (75 passed, 471 assertions) + verifikasi live desktop (`1280×800`) & mobile (`390×844`) di browser (0 error, 0 overflow, 17/17 elemen reveal tampil) | SELESAI |

---

## Katalog 35 Menu & 7 Kategori Seri (Opsi B) + 3 Foto Contoh

| Item | Status |
|------|--------|
| `app/Models/Menu.php`: konstanta tunggal `Menu::KATEGORI` berisi 7 kategori (`TEH RACIK`, `TEA SERIES`, `SIGNATURE`, `MACCHIATO`, `FRUIT SERIES`, `KLETIKAN`, `SNACK`) | SELESAI |
| Migrasi aman `2026_12_25_000002_update_kategori_column_on_menu_table.php` (`menu.kategori` -> `VARCHAR(50)` agar kompatibel MySQL & SQLite tanpa hapus data lama) + dijalankan via `wsl php artisan migrate` | SELESAI |
| Pembaruan validasi & filter kategori ke `Menu::KATEGORI` di `MenuAdminController`, `admin/menu.blade.php`, `kasir/menu.blade.php`, `kasir/pos/_filter_menu.blade.php`, dan `landing.blade.php` | SELESAI |
| `database/seeders/MenuKatalogSeeder.php`: seeder idempoten 35 menu (20 minuman + 15 cemilan) yang otomatis menautkan file foto di `storage/app/public/menu/{slug}.{ext}` | SELESAI |
| Foto produk di `storage/app/public/menu/`: 18 file `.jpeg` minuman baru dari pengguna dinormalisasi ke slug huruf kecil (aman URL/InfinityFree), file `:Zone.Identifier` & 5 `.jpg` minuman lama dibersihkan, `teh-original.jpg` disinkronkan dari unggahan terbaru; total **20/35 menu bergambar** (19/20 minuman + `Keripik Pedas`), tersisa `Signature Coffee` & 14 menu `KLETIKAN`/`SNACK` | SELESAI |
| Wadah foto kartu menu di `kasir/pos/_grid_menu.blade.php` (`h-28 sm:h-34`) dan `landing.blade.php` (`aspect-[4/3]`) tetap ringkas landscape dengan titik fokus digeser ke bawah (`object-[50%_68%]`) agar detail bawah seperti sendok tidak banyak terpotong | SELESAI |
| Penggabungan `TEH RACIK` ke `TEA SERIES` (tersisa 6 kategori resmi: `TEA SERIES`, `SIGNATURE`, `MACCHIATO`, `FRUIT SERIES`, `KLETIKAN`, `SNACK`) + helper `Menu::kelompokkan()` + garis pemisah berlabel tengah per seri di `_grid_menu.blade.php`, `landing.blade.php`, dan `kasir/menu.blade.php` | SELESAI |
| Migrasi aman `2026_12_25_000003_make_menu_id_nullable_on_detail_transaksi_table.php` (`detail_transaksi.menu_id` -> `nullable` + `nullOnDelete`) + pembersihan 9 menu demo lama di DB lokal (promo `menu_gratis_id` dipindah ke `Teh Original`, 82 baris `detail_transaksi` utuh, tersisa 35 menu resmi) | SELESAI |

---

## Peningkatan Area Kasir (Sistem, Operasional, Animasi & Kompresi Foto)

| Item | Status |
|------|--------|
| Kompresi 20 foto menu eksisting (`storage/app/public/menu/`) ke maks `800px` JPEG Q84 (`39,81 MB` -> `1,42 MB`) tanpa menambah foto makanan baru | SELESAI |
| Perbaikan backend: bug diskon ganda promo `gratis_item` di `TransaksiController`, endpoint `POST /kasir/transaksi/{transaksi}/batal` untuk membatalkan QRIS `pending`, `lockForUpdate()` di dalam `DB::transaction` pada `StokController`, dan penyelarasan `Password::min(8)` + pesan Indonesia di `AkunController` | SELESAI |
| Upgrade POS (`pos.blade.php`, `_filter_menu`, `_grid_menu`, `_panel_pesanan`, `_modal_promo`, `_modal_bayar`, `_modal_sukses`, `_script`, `app.css`): search bar cepat + shortcut `/` & `F9`, empty state pencarian, floating sticky cart bar mobile, tombol nominal tunai adaptif, refresh promo selalu terbaru, tombol 2 ketukan batalkan QRIS pending + banner pending, ikon pouch khusus `SNACK`/`KLETIKAN`, hapus teks kategori dobel di kartu, serta transisi taktil `150–260ms` (modal, toast, pop badge, centang sukses) yang hormati `prefers-reduced-motion` | SELESAI |
| Upgrade `kasir/riwayat.blade.php` & `kasir/stok.blade.php`: filter chip status cepat, tombol `Cetak Struk` (80mm) & `Salin Struk` untuk transaksi lunas, tombol 2 ketukan `Batalkan Transaksi` untuk QRIS pending; kolom `Keterangan` & `Oleh` di histori stok + transisi modal ubah stok | SELESAI |
| Pembaruan bottom nav kasir (`layouts/bottom_nav_kasir.blade.php`, `layouts/app.blade.php`, `resources/css/app.css`): Gaya A — wrapper luar full-width, container terpusat `max-w-5xl mx-auto grid grid-cols-5`, vertikal di mobile (`60px`, ikon `20px`, garis `w-12`) & horizontal di desktop (`md+`: `64px`, ikon `24px`, teks `14px`, garis `w-16`, hover tint + icon scale), ditambah CSS Cross-Document View Transitions (`@view-transition { navigation: auto; }`) pada topbar/bottom-nav/indikator dengan fallback `sessionStorage` 200ms `cubic-bezier(0.22, 1, 0.36, 1)`, icon pop & lift, serta `active:scale-95` (patuh `prefers-reduced-motion`) | SELESAI |
| Pembaruan katalog 35 menu Landing Page (`resources/views/landing.blade.php`): tab filter 7 item sejajar 1 baris di desktop & strip scroll horizontal 1 baris di mobile (tanpa orphan tab `Snack`), lipatan cerdas default 2 seri pertama (`Tea Series` & `Signature`) + tombol `Lihat Semua 35 Menu` / `Tampilkan Lebih Ringkas` sambil menjaga layout kartu foto penuh untuk semua 35 menu, hapus teks kategori dobel di dalam kartu, serta percepat scroll-reveal (`320ms`, `rootMargin: 80px`); terverifikasi di browser desktop (`#menu` `4.066px -> 1.695px`) & mobile (`#menu` `5.029px -> 1.976px`, 0 error, 0 overflow) | SELESAI |
| Redesign Hero Showcase & sinkronisasi penuh Landing Page (`resources/views/landing.blade.php`, `resources/css/app.css`): menerapkan koreografi curved-arc 520ms (keluar kiri-atas + masuk kanan-bawah melengkung, 0° tegak, crossfade warna latar 5 tema `ori`/`matcha`/`mango`/`choco`/`berry` via token CSS tanpa hex di view, mini-preview kanan-bawah, panah keyboard & swipe mobile, data harga/foto dinamis dari DB dengan fallback aman), ditambah floating sticky pill nav saat scroll melewati hero, Quick Info bar, katalog `#menu` di permukaan putih `rounded-[28px]` dengan pill filter dark-olive, `#promo` pada panel `bg-primary-soft` bergaya tiket, `#lokasi` pada kartu bookend `bg-green-900`, `#faq` editorial 2 kolom, dan footer `rounded-[28px]` 3 kolom; terverifikasi desktop (`1280×800`), tablet (`768×1024`), dan mobile (`390×844`) di browser (0 error, 0 overflow) | SELESAI |
| `tests/Feature/KasirPeningkatanTest.php` (6 test baru) + `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` (**83 passed, 527 assertions**) | SELESAI |

Catatan: verifikasi visual langsung di browser dibatalkan pengguna sebelum selesai; foto makanan/snack baru belum dibuat.

---

## Sesi 26–27 Desember 2026 — Validasi Upload Foto, 35/35 Foto Menu, Logo Bebas, Grafik Area Halus, Kinerja Kasir, Login 1 Layar, & Cari Nama Member

| Item | Status |
|------|--------|
| Perbaikan bug validasi upload foto menu (`MenuAdminController.php` & `admin/menu.blade.php`): menyatukan validasi `validasiMenu()` dengan pesan Bahasa Indonesia (`gambar.uploaded`, `gambar.image`, `gambar.max`), menampilkan alert `$errors` di atas halaman, validasi instan browser (maks 2 MB, JPG/PNG/WEBP), pratinjau langsung, serta test `MenuAdminUploadTest` (4 test) | SELESAI |
| Penyelarasan 35/35 foto menu (`storage/app/public/menu/` & tabel `menu`): 17 menu (6 Kletikan, 9 Snack/Gorengan, `Signature Coffee`, `Choco Macchiato`) ditautkan ke nama slug huruf kecil seragam, file duplikat & 15 `:Zone.Identifier` dibersihkan (`TOTAL=35 OK=35 BROKEN=0`) | SELESAI |
| Logo tanpa kotak (`public/images/logo-icon.svg`, `logo-utama.svg`) + diperbesar di `landing.blade.php`, `auth/login.blade.php`, `layouts/admin.blade.php`, `layouts/app.blade.php`, dan `member/index.blade.php` (tanpa ring/kotak pembungkus) | SELESAI |
| Redesign grafik omzet di `LaporanController.php` & `admin/laporan.blade.php`: grafik kurva area halus seragam untuk **Hari Ini**, **7 Hari**, dan **30 Hari** dengan skala Y ber-headroom ~22% (`batasAtasGrafik()`), garis rata-rata putus-putus, label sumbu Y & X berbasis HTML overlay (bebas bug namespace SVG Alpine), pelacakan kursor `@mousemove` + tooltip dinamis, switcher mode **Area Chart / Kalender / Akumulasi**, serta 4 kartu KPI kompak agar grafik tampil penuh 1 layar | SELESAI |
| Pemantauan kinerja kasir: tambah sub-tab **Ringkasan Kedai \| Kinerja Kasir** di `/admin/laporan` (rekap omzet, setoran Tunai laci vs QRIS, trx lunas & item, rata-rata, trx member, trx batal, jam transaksi aktif) + tautan langsung **Lihat Transaksi** ke `/admin/transaksi` | SELESAI |
| Filter tanggal & kasir di `/admin/transaksi` (`TransaksiAdminController.php` & `admin/transaksi.blade.php`): preset cepat (Semua / Hari Ini / 7 Hari / 30 Hari), rentang `tanggal_dari` - `tanggal_sampai` dengan normalisasi urutan otomatis, dropdown `kasir_id`, serta ringkasan jumlah transaksi & omzet lunas terfilter | SELESAI |
| Peningkatan halaman Kelola Menu Admin (`admin/menu.blade.php`): pencarian nama instan, filter status (Semua / Tersedia / Habis), tab kategori dengan jumlah item, thumbnail 56×56 px, indikator jumlah bahan resep, tombol edit/hapus 44×44 px, dan modal dengan tombol tutup `×` + `Escape` | SELESAI |
| Pencarian nama member di POS Kasir (`MemberKasirController.php`, `_modal_bayar.blade.php`, `_script.blade.php`): mendukung pencarian berdasarkan **nama** (auto-suggest daftar pilihan saat ketik >= 2 huruf atau tombol Cari) maupun **nomor HP** (tetap kompatibel dengan daftar kilat) | SELESAI |
| Redesign halaman Login (`auth/login.blade.php`): bingkai hampir penuh 1 layar (`max-w-7xl`, `lg:h-screen lg:overflow-hidden`, `rounded-[28px]`) selaras landing page, sisi kiri putih murni teks + logo besar tanpa kotak dipisah kurva organik ke sisi kanan zaitun gelap untuk form masuk | SELESAI |
| `tests/Feature/PeningkatanAdminKasirTest.php` (4 test baru) + `wsl npm run build` + `wsl php artisan test` (**91 passed, 0 failed, 581 assertions**) | SELESAI |
| Redesign Landing Page full-layar (`resources/views/landing.blade.php`, `resources/css/app.css`): hapus kotak `rounded-[28px]` menjadi 4 layar penuh edge-to-edge (`Hero`, `Menu`, `Promo & Lokasi/Maps`, `FAQ + Footer`) dengan CSS scroll-snap khusus desktop (`html.landing-snap`), indikator dot vertikal & tombol ke atas di kanan, serta seksi Menu 1 layar terkunci (search bar penuh, sidebar kategori vertikal kiri tetap, grid 4 kolom kompak 35 menu kanan dengan scroll mandiri) | SELESAI |
| Audit & poles menyeluruh desain, responsivitas, bug SVG grafik, serta animasi panel Admin (`resources/css/app.css`, `layouts/admin.blade.php`, dan 7 halaman `admin/{laporan,menu,stok,promo,transaksi,akun,member}.blade.php`): View Transitions indikator sidebar/bottom-nav + fallback `sessionStorage`, drawer & flash message `x-transition`, perbaikan bug SVG `:viewBox` lowercase -> `viewBox="0 0 720 196"`, perapian sumbu X & Jam Ramai mobile `390px`, tombol Edit/Hapus langsung terlihat di mobile `/admin/menu`, modernisasi modal (`rounded-2xl overflow-hidden`, `x-transition`, tombol `×`, `Escape`, `44x44px`), penyeragaman wrapper `max-w-7xl` & tinggi input `h-11`, serta verifikasi live Browser Agent desktop & mobile (0 console error, 0 broken image) | SELESAI |

---

## Bagian 18 — Penukaran Poin Member (Potongan Harga, Katalog Hadiah & Koreksi Admin)

| Item | Status |
|------|--------|
| Migrasi `2026_12_27_150000_create_hadiah_poin_table.php` & `2026_12_27_150001_add_penukaran_poin_columns_to_transaksi_table.php`, model `HadiahPoin`, konstanta/helper tukar poin di `Member` (`1 poin = Rp300`, kelipatan `10 poin = Rp3.000`), relasi `Transaksi`, & 3 hadiah demo idempoten di `DatabaseSeeder` | SELESAI |
| `TransaksiController`: 3 mode saat member dipilih (`tidak` / `potongan` / `hadiah`), penggabungan Promo berbasis subtotal berbayar, penanganan edge case promo `gratis_item` + hadiah menu sama, pemotongan poin langsung saat QRIS dibuat + pengembalian poin idempoten (`kembalikanPoinTransaksi`) jika Snap gagal/dibatalkan/expire/cancel/deny, serta `GET /kasir/hadiah-poin` | SELESAI |
| UI POS & Riwayat (`_modal_bayar`, `_modal_sukses`, `_script`, `kasir/riwayat`, `admin/transaksi`): modal bayar 2 kolom selayar (`max-w-4xl`, kiri Member & 3 mode pilihan poin, kanan Total/Metode/Nominal/Selesai), chip kelipatan 10 poin, kartu hadiah aktif/habis/poin kurang, pemisahan baris diskon promo vs poin di struk/cetak/salin/riwayat, dan perbaikan tampil tunai `Rp0` | SELESAI |
| Admin Member & Laporan (`MemberAdminController`, `admin/member`, `LaporanController`, `admin/laporan`): tab `Daftar Member` + modal **Koreksi Poin** (wajib alasan, anti minus), tab `Hadiah Poin` (CRUD + toggle + hapus 2 ketukan), metrik `Poin ditukar periode` & pemisahan `promo_diskon`, serta 2 kolom baru CSV (`Poin Dipakai,Diskon Poin`) | SELESAI |
| Portal Member `/member` & FAQ `landing.blade.php`: tata letak full-width 2 kolom (`max-w-6xl`, form pencarian sejajar, katalog hadiah langsung terlihat di kolom kanan layar pertama, status `Siap ditukar` / `Kurang X poin` sejajar riwayat poin) | SELESAI |
| `tests/Feature/PenukaranPoinTest.php` (12 test baru), `wsl php artisan migrate`, `wsl npm run build`, `wsl php artisan view:clear`, `wsl php artisan test` (**103 passed, 0 failed, 721 assertions**) | SELESAI |

---

## Tugas Berikutnya (Disarankan)

1. ~~**Halaman manajemen pengguna (admin)**: Tidak ada UI untuk tambah/nonaktifkan akun kasir.~~ **SELESAI** di Bagian 10.
2. ~~**Filter tanggal di riwayat kasir**: Saat ini hanya tampil hari ini. Bisa ditambahkan filter tanggal.~~ **SELESAI** di Paket Stabilisasi Pra-Demo.
