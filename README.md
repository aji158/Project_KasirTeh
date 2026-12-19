# Project_KasirTeh — Sistem Informasi Kasir Kedai Es Teh

Aplikasi Point of Sale (POS) berbasis web untuk kedai minuman **3 Berkah Esteh Desa dan Kletikan** dengan dua peran: **Kasir** (operasional harian) dan **Admin** (kelola menu, promo, stok, akun kasir, dan laporan).

## Lingkungan & Prasyarat

Proyek ini dijalankan di **WSL2 (Ubuntu)** (bukan PHP Windows):

- **PHP:** `>= 8.4.1` (terpasang di WSL2 Ubuntu)
- **Framework:** Laravel 13.x
- **Database:** MySQL 8 (koneksi TCP `127.0.0.1:3306`)
- **Frontend:** Node.js & npm, Vite 8, Tailwind CSS v4, Alpine.js 3.14.8 (CDN)
- **Testing:** PHPUnit 12

## Setup Singkat (WSL2 Ubuntu)

Jalankan perintah berikut dari root proyek di terminal WSL2 Ubuntu:

```sh
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Sesuaikan kredensial database di `.env` (`127.0.0.1:3306`), lalu jalankan migrasi, seeder, build aset, dan test:

```sh
php artisan migrate --seed
npm run build
php artisan test
```

## Menjalankan Demo Lokal & Tunneling

Untuk menjalankan aplikasi secara lokal:

```sh
php artisan serve --host=127.0.0.1 --port=8000
```

Atau untuk mode development dengan Vite HMR bersamaan:

```sh
composer run dev
```

Untuk mengekspos demo lokal ke publik lewat tunneling (pilih salah satu):

```sh
# ngrok
ngrok http 8000

# Cloudflare Tunnel
cloudflared tunnel --url http://127.0.0.1:8000
```

## Catatan Keamanan

- File `.env` berisi kredensial lokal dan dikecualikan dari repository lewat `.gitignore`.
