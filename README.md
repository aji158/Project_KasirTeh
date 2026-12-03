# Project_KasirTeh — Sistem Informasi Kasir Kedai Es Teh

Pondasi awal aplikasi Point of Sale (POS) berbasis Laravel untuk kedai/booth es teh, dibangun di lingkungan WSL2 (Ubuntu) dengan MySQL 8.

## Lingkungan & Tools yang Diinstal
- **OS / Environment:** Windows Subsystem for Linux 2 (WSL2) — Ubuntu
- **Database Server:** MySQL 8 (`caching_sha2_password`)
- **Framework:** Laravel (koneksi MySQL via TCP/IP `127.0.0.1:3306`)
- **CLI AI Assistant:** Claude Code (`~/.local/bin/claude`)

## Tahapan Pondasi yang Sudah Selesai
1. **Setup WSL2 & Ubuntu:** Konfigurasi akun UNIX, pembaruan paket sistem (`apt`), dan penambahan `~/.local/bin` ke `PATH`.
2. **Instalasi Claude Code CLI:** Pemasangan *native* dan verifikasi perintah `claude` di terminal Ubuntu.
3. **Konfigurasi MySQL & Hak Akses:** Pembuatan/verifikasi user `laravel_user@localhost` (`caching_sha2_password`) dengan hak akses penuh ke database.
4. **Koneksi Laravel & Migrasi Awal:** Penyesuaian `.env`, pembersihan cache (`php artisan config:clear`), dan eksekusi `php artisan migrate`.

## Catatan Keamanan
- File `.env` berisi kredensial lokal tidak disertakan dalam repository (dikecualikan oleh `.gitignore`).
