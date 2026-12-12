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
- **Warna utama**: zaitun — gunakan kelas `green-600` / `green-700` untuk aksi utama (nama kelas tetap `green`, nilainya ditimpa lewat token di bawah)
- **Target sentuh minimal 44 × 44 px** untuk semua tombol interaktif (class `h-11 min-w-[44px]` atau lebih besar)
- **Interaktivitas**: Alpine.js (`x-data`, `@click`, `:class`) — tidak ada Vue/React
- **Layout kasir**: bottom nav sticky (`resources/views/layouts/bottom_nav_kasir.blade.php`)
- **Layout admin**: bottom nav sticky (`resources/views/layouts/bottom_nav_admin.blade.php`)
- **Modal**: Alpine.js show/hide, selalu ada tombol tutup dan overlay klik-tutup
- **Pesan sukses/error**: session flash `pesan_sukses` / `pesan_error`, ditampilkan di layout

## Token Desain

Semua warna tema didefinisikan di blok `@theme` `resources/css/app.css`. **Jangan** menambah kelas warna baru di view — ubah token di sini.

Skala `green-*` ditimpa menjadi zaitun (nama kelas tetap `green`, supaya view tidak perlu diubah):

| Token | Hex | | Token | Hex |
|-------|-----|-|-------|-----|
| `--color-green-50` | `#F1F5EC` | | `--color-green-600` | `#2E6B41` |
| `--color-green-100` | `#E1EAD6` | | `--color-green-700` | `#374A2B` |
| `--color-green-200` | `#C5D5B0` | | `--color-green-800` | `#2C3A22` |
| `--color-green-300` | `#A3BB88` | | `--color-green-900` | `#212B1A` |
| `--color-green-400` | `#7F9C60` | | `--color-ink` | `#1F2A18` (teks di atas aksen terang) |
| `--color-green-500` | `#5E7D44` | | | |

Aksen lain: `--color-amber-400` / `--color-amber-500` = `#D49837` (badge Terlaris, promo), `--color-red-500` = `#B3382C`, `--color-red-600` = `#9A2F25` (badge Habis, error).

Latar halaman: `#E8E8E8` (kelas `bg-[#E8E8E8]` di `layouts/app.blade.php`); kartu tetap putih.

### Nama semantik (pakai ini di view)

| Kelas | Token | Hex |
|-------|-------|-----|
| `bg-primary` / `text-primary` | `--color-primary` | `#2E6B41` (= `green-600`) |
| `bg-primary-hover` / `hover:bg-primary-hover` | `--color-primary-hover` | `#374A2B` (= `green-700`) |
| `bg-primary-soft` | `--color-primary-soft` | `#F1F5EC` (= `green-50`) |
| `bg-aksen` / `text-aksen` | `--color-aksen` | `#D49837` (= `amber-400`) |
| `bg-bahaya` / `text-bahaya` | `--color-bahaya` | `#B3382C` (= `red-500`) |
| `text-ink` | `--color-ink` | `#1F2A18` |
| `bg-halaman` | `--color-halaman` | `#E8E8E8` |

**Aturan pemakaian:**

- Aksi utama (tombol primer, tombol Bayar, tab aktif) → `bg-primary` / `hover:bg-primary-hover`.
- Amber **hanya** untuk: badge (teks `text-ink`), penanda aktif, dan ikon. Jangan untuk tombol aksi utama.
- Merah **hanya** untuk: badge Habis, tombol hapus, badge diskon, dan pesan error.
- **Dilarang** hex literal di view, dan dilarang warna di luar keluarga green, amber, red, gray, dan ink.
- Kontras teks minimal **4,5:1** terhadap latarnya.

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

