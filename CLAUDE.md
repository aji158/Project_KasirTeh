## Project KasirTeh — Instruksi Wajib

**Setiap sesi dibuka, baca `docs/IMPLEMENTATION_PLAN.md` terlebih dahulu.**
Hanya kerjakan satu Bagian yang diminta pengguna. Jangan melompat ke Bagian lain.
Tandai checklist (`[x]`) di `IMPLEMENTATION_PLAN.md` setiap item selesai dikerjakan.
**Selalu perbarui `PROGRESS.md` setelah menyelesaikan tugas.**

---

## Stack & Versi

- **PHP** 8.3+, **Laravel** 13.x
- **Database** MySQL 8 — koneksi via TCP `127.0.0.1:3306`
- **Frontend** Vite 8 + Tailwind CSS v4 + Alpine.js (CDN inline di layout)
- **Testing** PHPUnit 12 via `php artisan test`
- **Dev tools** laravel/pint (linter), laravel/pail (log viewer), laravel/boost (dev)

## Perintah Penting

```sh
composer run dev          # jalankan server + vite bersamaan
npm run build             # build aset produksi
php artisan test          # jalankan test suite
php artisan migrate       # jalankan migrasi
php artisan db:seed       # seed data awal
./vendor/bin/pint         # format kode (PSR-12)
```

## Struktur Folder Penting

```
app/Http/Controllers/
  Admin/   — LaporanController, MenuAdminController, StokAdminController, TransaksiAdminController
  Kasir/   — PosController, TransaksiController, RiwayatController, MenuKasirController, StokController
  AkunController, AuthController
app/Models/            — Bahan, DetailTransaksi, KomposisiMenu, Menu, Pengguna, Promo, RiwayatStok, Transaksi
app/Http/Middleware/   — PastikanPeran (cek kolom `peran` di tabel pengguna)
resources/views/
  layouts/   — app.blade.php, bottom_nav_kasir.blade.php, bottom_nav_admin.blade.php
  kasir/     — pos, menu, stok, riwayat, akun + partial _stok_item
  admin/     — laporan, menu, stok, transaksi, akun
  auth/      — login
database/migrations/   — semua migrasi bernama bahasa Inggris tapi tabel/kolom Bahasa Indonesia
docs/                  — IMPLEMENTATION_PLAN.md (wajib baca), koreksi_rancangan.md
```

## Konvensi Penamaan (Bahasa Indonesia)

- **Tabel & kolom** seluruhnya Bahasa Indonesia: `pengguna`, `bahan`, `komposisi_menu`, `riwayat_stok`, `nomor_invoice`, `total_bayar`, dst.
- **Model** PascalCase BI: `Pengguna`, `Bahan`, `KomposisiMenu`, `RiwayatStok`
- **Controller** PascalCase + suffix `Controller`: `PosController`, `MenuAdminController`
- **Route name** snake_case dengan prefix peran: `kasir.pos`, `admin.laporan`
- **View variable** camelCase / snake_case BI: `$menu`, `$bahan`, `$riwayat`, `$jumlah_hari_ini`
- **Blade partial** diawali `_`: `_stok_item.blade.php`

## Aturan UI

- **Framework**: Tailwind CSS v4 (tidak ada `tailwind.config.js` — konfigurasi via CSS)
- **Warna utama**: hijau — gunakan kelas `green-600` / `green-700` untuk aksi utama
- **Target sentuh minimal 44 × 44 px** untuk semua tombol interaktif (class `h-11 min-w-[44px]` atau lebih besar)
- **Interaktivitas**: Alpine.js (`x-data`, `@click`, `:class`) — tidak ada Vue/React
- **Layout kasir**: bottom nav sticky (`resources/views/layouts/bottom_nav_kasir.blade.php`)
- **Layout admin**: bottom nav sticky (`resources/views/layouts/bottom_nav_admin.blade.php`)
- **Modal**: Alpine.js show/hide, selalu ada tombol tutup dan overlay klik-tutup
- **Pesan sukses/error**: session flash `pesan_sukses` / `pesan_error`, ditampilkan di layout

