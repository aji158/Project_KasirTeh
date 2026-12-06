## Project KasirTeh — Instruksi Wajib

**Saat sesi dimulai, baca hanya Bagian yang diminta di `IMPLEMENTATION_PLAN.md`, bukan seluruh file.**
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

## Catatan Frontend

- Tailwind CSS v4 hanya men-generate kelas yang ditemukan saat build. Kelas arbitrary (misal `w-[380px]`) tidak tersedia jika belum di-build.
- Saat development: jalankan `composer run dev` (server + Vite HMR).
- Sebelum deploy/dipakai: jalankan `npm run build` agar semua kelas ter-generate.

## Batasan Kerja

- Hanya ubah file yang disebut di prompt. Tanya dulu jika perlu mengubah file lain.
- Jangan rename tabel, kolom, atau route yang sudah ada (lihat Kontrak di `IMPLEMENTATION_PLAN.md`).
- Jangan tambah dependency baru tanpa persetujuan eksplisit.

## Keamanan Transaksi

- Harga, diskon, dan total **selalu dihitung ulang di server** — jangan percaya data dari client.
- Simpan transaksi + kurangi stok bahan dalam satu `DB::transaction()` dengan `lockForUpdate`.
- Validasi promo ulang di server saat POST (cek aktif, tanggal, syarat minimum).

## Format Laporan

Setiap akhir tugas, laporkan dengan format:
1. **File diubah** — daftar file dan ringkasan perubahan (3–5 poin).
2. **Hal meragukan** — apa yang belum pasti atau perlu dicek manual.
3. **Cara uji manual** — langkah untuk memverifikasi. Jangan klaim sudah memeriksa tampilan visual; minta pengguna memeriksa lewat screenshot.

