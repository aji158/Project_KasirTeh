# Aturan Preview HTML via Link Lokal

Saat pengguna meminta gambaran/preview HTML sebelum menerapkan perubahan ke view Blade:
- **Jangan** hanya memberikan link `file:///...` (Windows/artifact), karena akses lintas WSL Ubuntu dan Windows sering tidak bisa langsung dibuka di browser pengguna.
- **Selalu** simpan file preview HTML sementara di `public/preview/<nama>.html` (folder `/public/preview` sudah di-gitignore) dan berikan link HTTP lokal `http://127.0.0.1:8000/preview/<nama>.html` (gunakan server Laravel lokal yang sudah berjalan di port `8000`, atau jalankan server lokal sementara jika belum aktif).
- Bersihkan file di `public/preview/` setelah desain disetujui dan diterapkan ke Blade.
