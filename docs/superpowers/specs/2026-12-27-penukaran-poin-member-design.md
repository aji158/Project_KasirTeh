# Rancangan Fitur Penukaran Poin Member (Redeem, Katalog Hadiah & Koreksi Admin)

**Tanggal:** 2026-12-27  
**Proyek:** Project KasirTeh — 3 Berkah Esteh Desa & Kletikan  
**Status:** Draft (menunggu persetujuan pengguna sebelum perencanaan & implementasi)

---

## 1. Latar Belakang & Tujuan

Saat ini sistem loyalitas member sudah mengumpulkan poin otomatis (`1 poin` per `Rp3.000` di `TransaksiController`), menampilkan saldo & riwayat di `/member`, dan memantau member di `/admin/member`, tetapi poin tersebut **belum dapat ditukarkan**. Tabel `riwayat_poin` sebenarnya sudah memiliki enum `jenis` (`masuk`, `keluar`, `koreksi`), namun baru `masuk` yang terpakai.

Tujuan fitur ini adalah membuat poin member benar-benar bermanfaat di kasir maupun transparan bagi pelanggan dan admin:
1. Member yang bertransaksi di kasir diberi pilihan eksplisit: **kumpulkan poin dulu** (default), **pakai potongan harga**, atau **tukar 1 menu gratis** dari katalog hadiah.
2. Admin memiliki kendali penuh atas daftar hadiah poin dan dapat melakukan koreksi saldo poin manual dengan alasan tercatat.
3. Pelanggan dapat melihat aturan tukar poin, katalog hadiah aktif, dan kecukupan saldonya secara mandiri di `/member`.

---

## 2. Tujuan, Non-Tujuan & Anti-Tujuan

### Tujuan (Goals)
- Penukaran poin di modal bayar POS cepat digunakan saat antrean ramai (target sentuh ≥ 44px, tanpa mengubah alur kasir untuk transaksi tamu).
- Mendukung dua mekanisme tukar poin secara opsional per transaksi: **Potongan Harga** (`1 poin = Rp300`, kelipatan `10 poin = Rp3.000`) dan **Tukar Menu Gratis** (maksimal 1 hadiah per transaksi dari katalog Admin).
- Semua perhitungan harga, diskon, stok bahan, dan mutasi poin dihitung ulang di server dalam `DB::transaction()` dengan `lockForUpdate`.
- Aman untuk pembayaran **Tunai** (termasuk total `Rp0`) maupun **QRIS Midtrans** (tidak mungkin double-spend saldo poin dan poin kembali otomatis bila QRIS batal/kedaluwarsa).
- Koreksi poin manual oleh Admin wajib menyertakan alasan dan terekam di `riwayat_poin`.
- Laporan Admin menampilkan poin ditukar dan memisahkan diskon promo dari diskon poin.

### Non-Tujuan (Non-Goals)
- Tidak ada verifikasi OTP / SMS / WhatsApp saat penukaran poin.
- Tidak ada masa berlaku (expiry) poin otomatis.
- Tidak ada penukaran lebih dari 1 hadiah menu sekaligus atau kombinasi Potongan Harga + Tukar Menu Gratis dalam satu transaksi yang sama.
- Tidak ada tier/level membership (Silver/Gold) atau pengaturan nilai rupiah-per-poin dinamis dari DB (konstanta tetap di kode).
- Tidak mengubah route, nama tabel, atau nama kolom yang sudah ada.

### Anti-Tujuan (Anti-Goals)
- **Jangan** memotong poin member secara otomatis tanpa konfirmasi kasir/pelanggan — default harus selalu `Kumpulkan Dulu`.
- **Jangan** membuat saldo poin member menjadi negatif pada kondisi apa pun (termasuk koreksi admin atau race condition transaksi bersamaan).
- **Jangan** membiarkan poin member hangus ketika transaksi QRIS dibatalkan, kedaluwarsa, atau gagal membuka Snap Midtrans.
- **Jangan** merusak akurasi stok bahan baku ketika hadiah menu gratis ditukar (komposisi resep menu hadiah tetap wajib memotong stok bahan).

---

## 3. Batasan Teknis & Konvensi Proyek

- **Stack:** PHP 8.4 (WSL), Laravel 13, MySQL 8, Tailwind CSS v4 (token warna di `resources/css/app.css`, tanpa hex literal di view), Alpine.js 3.14.8.
- **Penamaan:** Tabel, kolom, model, controller, variabel view, pesan validasi, dan teks UI seluruhnya Bahasa Indonesia.
- **Kompatibilitas:** Route lama (`kasir.pos`, `kasir.transaksi`, `admin.member`, `admin.laporan`, `member.index`) dan seluruh test PHPUnit eksisting harus tetap lulus.
- **UI/UX:** Target sentuh tombol minimal 44×44 px (`min-h-11` / `h-11`), modal pakai Alpine.js dengan tombol tutup + klik overlay + tombol `Esc`, warna mengikuti token zaitun (`primary`), amber (`aksen` untuk badge/penanda), merah (`bahaya` untuk hapus/diskon/error), kontras ≥ 4,5:1.

---

## 4. Pendekatan yang Dipertimbangkan

### Pendekatan 1 — Katalog Hadiah di Admin + Potongan Harga Kelipatan 10 Poin *(Dipilih)*
- Menambah tabel `hadiah_poin` (`menu_id`, `poin_dibutuhkan`, `aktif`) yang dikelola Admin di `/admin/member?tab=hadiah`.
- **Kelebihan:** Admin bebas memilih menu yang boleh ditukar dengan angka poin bulat & menarik (mis. *Es Teh Original = 15 poin*, *Snack Kerupuk = 10 poin*, *Es Teh Mangga = 20 poin*); halaman `/member` bisa menampilkan katalog hadiah nyata; mudah dipakai strategi promosi kedai.
- **Trade-off:** Menambah 1 tabel baru + CRUD sederhana di Admin.

### Pendekatan 2 — Konversi Otomatis dari Harga Menu (Tanpa Katalog)
- Semua menu aktif otomatis bisa ditukar dengan `ceil(harga / 300)` poin tanpa tabel hadiah baru.
- **Kelebihan:** Skema DB lebih sedikit.
- **Trade-off (alasan tidak dipilih):** Menghasilkan angka poin ganjil (`17`, `24`, `27` poin) yang sulit diingat pelanggan dan Admin tidak bisa membatasi menu tertentu.

---

## 5. Spesifikasi Rancangan Detail

### 5.1 Aturan Bisnis Poin

| Aturan | Nilai / Perilaku |
| :--- | :--- |
| Perolehan poin | `1 poin` per `Rp3.000` (`Member::RUPIAH_PER_POIN = 3000`), dihitung dari `total_bayar` akhir (`intdiv($totalBayar, 3000)`) |
| Nilai tukar potongan harga | `1 poin = Rp300` (`Member::NILAI_TUKAR_POIN = 300`), kelipatan `10 poin = Rp3.000` (`Member::KELIPATAN_TUKAR_POIN = 10`) |
| Pilihan default saat member dipilih | **Kumpulkan Dulu** (`mode_tukar_poin = 'tidak'`), 0 poin dipakai |
| Pilihan penukaran per transaksi | Salah satu: `tidak` (Kumpulkan Dulu), `potongan` (Potongan Harga), atau `hadiah` (Tukar 1 Menu Gratis) |
| Gabung dengan Promo | **Diperbolehkan.** Pada mode `potongan`, promo dihitung dari subtotal lalu potongan poin diterapkan pada sisa tagihan. Pada mode `hadiah`, basis subtotal & syarat minimal promo (`persentase`/`nominal`) dihitung dari **subtotal berbayar (tanpa 1 pcs menu hadiah)** agar item gratis tidak kena diskon promo ganda dan total selalu konsisten baik menu hadiah sudah maupun belum ada di keranjang |
| Perolehan poin baru saat menukar poin | **Tetap dapat**, dihitung dari `total_bayar` akhir (uang tunai/QRIS yang benar-benar dibayar). Jika `total_bayar = Rp0`, poin baru `0` |
| Batas potongan harga | Tidak boleh melebihi sisa tagihan setelah promo (`$tagihanSetelahPromo`). Jika `poin_dipakai × 300 > $tagihanSetelahPromo`, server menolak (422) — kasir hanya bisa memilih kelipatan 10 poin yang nilainya `<= $tagihanSetelahPromo` (kecuali sisa tagihan `< Rp3.000` tidak bisa pakai mode potongan) |

#### Perilaku Khusus Mode `potongan`
- Pelanggan harus punya minimal `10 poin` dan sisa tagihan setelah promo minimal `Rp3.000`.
- Jumlah poin yang ditukar harus kelipatan `10` (`10, 20, 30, ...`), maksimal `min(floor(saldo / 10) * 10, floor($tagihanSetelahPromo / 3000) * 10)`.
- `diskon_poin = $poinDipakai * 300`.
- Contoh: Tagihan Rp10.000, saldo 25 poin → opsi cepat: `10 poin (-Rp3.000)`, `20 poin (-Rp6.000)`, `30 poin (-Rp9.000)` (hanya tampil yang `<= saldo` dan `<= tagihan`, sehingga di sini `10`, `20`, dan `Maks: 20 poin`). Sisa bayar Rp4.000 → dapat `intdiv(4000, 3000) = 1 poin` baru.

#### Perilaku Khusus Mode `hadiah` (Tukar Menu Gratis)
- Maksimal **1 hadiah** per transaksi, dipilih dari `hadiah_poin` yang `aktif = true` dan menu terkaitnya `tersedia = true`.
- Saldo member harus `>= hadiah_poin.poin_dibutuhkan`.
- Mekanisme keranjang & subtotal mengikuti pola `promo gratis_item` yang sudah ada di `TransaksiController`:
  - `diskon_poin = $menuHadiah->harga`.
  - **Basis promo berbayar (konsisten & anti diskon ganda):**
    - Jika menu hadiah **belum ada** di keranjang: `subtotal_berbayar = subtotal_keranjang_awal`; 1 pcs menu hadiah ditambahkan ke keranjang & `subtotal` (`subtotal = subtotal_berbayar + harga_hadiah`).
    - Jika menu hadiah **sudah ada** di keranjang: `subtotal_berbayar = subtotal_keranjang_awal - harga_hadiah` (1 pcs-nya dialokasikan sebagai hadiah gratis, tanpa menambah qty baru) — **kecuali** jika di transaksi yang sama juga aktif `promo gratis_item` untuk `menu_id` yang sama dan qty di keranjang hanya `1`, maka 1 pcs tambahan ditambahkan ke keranjang & `subtotal` agar pelanggan menerima 2 item gratis (1 promo + 1 poin) dan stok bahan terpotong untuk keduanya.
    - Promo `persentase` dan `nominal` (termasuk pengecekan `min_total_belanja`) dihitung terhadap `subtotal_berbayar`, lalu `diskon_promo = min($diskonPromoMentah, $subtotalBerbayar)` sehingga `total_diskon = diskon_promo + diskon_poin` **tidak pernah melebihi `subtotal`**.
  - Transaksi khusus tukar hadiah saja: kasir memasukkan menu hadiah ke keranjang, memilih member + mode Tukar Menu Gratis → `subtotal_berbayar = 0`, `diskon_promo = 0`, `diskon_poin = harga_hadiah`, `total_bayar = Rp0` → diselesaikan dengan metode **Tunai** (`jumlah_dibayar = 0`, `kembalian = 0`).

### 5.2 Skema Database & Model

Dua migrasi baru (tanpa mengubah migrasi lama):

1. **Tabel `hadiah_poin`**
   - `id` (PK)
   - `menu_id` (`foreignId('menu_id')->unique()->constrained('menu')->cascadeOnDelete()`) — satu menu maksimal punya 1 entri katalog hadiah agar tidak duplikat.
   - `poin_dibutuhkan` (`unsignedInteger`) — minimal `1`.
   - `aktif` (`boolean`, default `true`)
   - `timestamps`

2. **Penambahan kolom pada tabel `transaksi`**
   - `hadiah_poin_id` (`foreignId('hadiah_poin_id')->nullable()->after('member_id')->constrained('hadiah_poin')->nullOnDelete()`)
   - `poin_dipakai` (`unsignedInteger`, default `0`, after `hadiah_poin_id`)
   - `diskon_poin` (`unsignedInteger`, default `0`, after `total_diskon`)

> **Catatan `total_diskon`:** Kolom `total_diskon` tetap menyimpan `diskon_promo + diskon_poin` agar rumus `total_bayar = max(0, subtotal - total_diskon)` dan seluruh tampilan riwayat/export CSV yang sudah ada tetap konsisten. Bagian promo murni dapat dihitung sebagai `max(0, total_diskon - diskon_poin)`.

3. **Model**
   - **`App\Models\HadiahPoin`**: relasi `menu()` (`belongsTo(Menu::class)`), `transaksi()` (`hasMany(Transaksi::class)`), scope/filter aktif.
   - **`App\Models\Member`**: tambah konstanta `NILAI_TUKAR_POIN = 300`, `KELIPATAN_TUKAR_POIN = 10`, serta helper `hitungPotonganPoin(int $poin): int` dan `maksPoinPotongan(int $saldo, int $tagihan): int`.
   - **`App\Models\Transaksi`**: tambahkan `hadiah_poin_id`, `poin_dipakai`, `diskon_poin` ke `$fillable` & casts integer, serta relasi `hadiahPoin()`.

### 5.3 Alur Kasir POS & Keamanan Transaksi (Tunai & QRIS)

#### Endpoint Kasir
- `GET /kasir/hadiah-poin` (`kasir.hadiah_poin`, di `PosController` atau `MemberKasirController`) — mengembalikan semua `hadiah_poin` yang `aktif = true` beserta relasi `menu:id,nama,harga,tersedia` (termasuk yang `menu.tersedia = false` agar Modal Bayar dapat menampilkannya nonaktif berlabel *"Menu habis"*, sementara validasi server di `TransaksiController::simpan()` tetap menolak `422` bila menu hadiah tidak tersedia).
- `POST /kasir/transaksi` (`TransaksiController::simpan`) menerima field opsional tambahan:
  - `mode_tukar_poin`: `nullable|in:tidak,potongan,hadiah` (default `'tidak'`)
  - `poin_dipakai`: `nullable|integer|min:0` (wajib kelipatan 10 & `>= 10` saat `mode_tukar_poin === 'potongan'`)
  - `hadiah_poin_id`: `nullable|integer|exists:hadiah_poin,id` (wajib saat `mode_tukar_poin === 'hadiah'`)

#### Validasi & Eksekusi Atomik di `TransaksiController::simpan()`
- Jika `mode_tukar_poin` bukan `'tidak'` tetapi `member_id` kosong → tolak `422`.
- Semua validasi saldo member, potongan harga, hadiah aktif/tersedia, stok bahan, pembuatan transaksi, dan mutasi poin dijalankan dalam **satu `DB::transaction()`** dengan `Member::lockForUpdate()` dan `Bahan::lockForUpdate()`.
- **Alur Tunai:**
  1. Validasi `jumlah_dibayar >= total_bayar` (untuk `total_bayar = 0`, `jumlah_dibayar = 0` valid).
  2. Jika `poin_dipakai > 0`: kurangi `member.poin` sebesar `poin_dipakai` dan catat `RiwayatPoin` (`jenis = 'keluar'`, `jumlah_poin = -$poinDipakai`, `poin_sebelum`, `poin_sesudah`, keterangan menyebut nomor invoice & jenis tukar: potongan harga atau nama menu hadiah).
  3. Hitung `poin_didapat = Member::hitungPoin($totalBayar)`. Jika `> 0`: tambah `member.poin` (memakai saldo terbaru setelah pengurangan poin dipakai agar `poin_sebelum`/`poin_sesudah` berurutan akurat!) dan catat `RiwayatPoin` (`jenis = 'masuk'`).
  4. Response JSON menyertakan `poin_dipakai`, `diskon_poin`, `poin_didapat`, dan `transaksi` lengkap dengan relasi `detail`, `promo`, `member`, `hadiahPoin.menu`.
- **Alur QRIS (Midtrans):**
  1. Jika `total_bayar < 1` (termasuk jika poin membuat total jadi `Rp0`), tolak `422` dengan pesan agar kasir memilih metode **Tunai** (di UI modal bayar, tombol QRIS/Bayar Midtrans juga memberi petunjuk jelas seperti kondisi total Rp0 yang sudah ada).
  2. Saat transaksi QRIS `pending` dibuat di dalam `DB::transaction()`, jika `poin_dipakai > 0`, **saldo poin langsung dikurangi** (`jenis = 'keluar'`, `jumlah_poin = -$poinDipakai`, keterangan `"Tukar poin transaksi {$invoice}"`). Ini mencegah double-spend saldo poin di dua QRIS pending sekaligus karena tagihan Midtrans sudah dipotong.
  3. **Pengembalian poin otomatis (idempoten):** Buat helper privat `kembalikanPoinTransaksi(Transaksi $trx, string $alasan)` yang dipanggil dalam `DB::transaction()` dengan `Transaksi::lockForUpdate()` dan `Member::lockForUpdate()` pada tiga jalur kegagalan QRIS:
     - Gagal membuat Snap token di `simpan()` (`catch (\Throwable $e)`),
     - Pembatalan manual oleh kasir di `batal()`,
     - Status Midtrans `expire` / `cancel` / `deny` di `prosesStatusMidtrans()`.
     Helper mengecek bahwa `poin_dipakai > 0`, ada riwayat `keluar` untuk transaksi tersebut, dan **belum ada** riwayat pengembalian (`koreksi` positif) untuk `transaksi_id` tersebut; jika memenuhi, kembalikan `poin_dipakai` ke `member.poin` dan catat `RiwayatPoin` (`jenis = 'koreksi'`, `jumlah_poin = +$poinDipakai`, `keterangan = "Pengembalian poin ({$alasan}) {$invoice}"`).
  4. Saat QRIS terkonfirmasi `lunas` di `prosesStatusMidtrans()`: stok bahan dipotong dan **poin baru didapat (`masuk`)** dihitung dari `total_bayar` akhir (tidak memotong `poin_dipakai` lagi). Response `cekStatus()` ikut mengembalikan `poin_dipakai` dan `poin_didapat`.

#### UI Modal Bayar & Struk Sukses POS
- **`_modal_bayar.blade.php` & `_script.blade.php`:**
  - Ketika `memberTerpilih` aktif, tampilkan blok **Pilihan Poin** dengan 3 tombol segmen (`Kumpulkan Dulu` default, `Potongan Harga`, `Tukar Menu Gratis`).
  - Saat memilih `Potongan Harga`: tampilkan chip cepat kelipatan 10 poin (`10`, `20`, `30`, ..., `Maksimal`) yang valid terhadap saldo & tagihan, serta preview potongan `-RpX` dan sisa saldo. Jika saldo `< 10` atau sisa tagihan `< Rp3.000`, tampilkan pesan informatif singkat mengapa belum bisa dipakai.
  - Saat memilih `Tukar Menu Gratis`: tampilkan daftar kartu hadiah aktif dari katalog (nama menu, harga normal, poin dibutuhkan). Hadiah yang poinnya tidak cukup atau menunya sedang habis ditampilkan nonaktif dengan label jelas (*"Kurang X poin"* / *"Menu habis"*).
  - Mengganti atau melepas member otomatis mereset pilihan penukaran ke `Kumpulkan Dulu`.
  - Nilai `total()`, `opsiNominalTunai()`, `estimasiPoin()` langsung memperhitungkan potongan/hadiah poin secara real-time.
- **`_modal_sukses.blade.php` & `salinStruk()`:**
  - Pisahkan tampilan baris diskon promo (`diskon_promo = max(0, total_diskon - diskon_poin)`) dan baris penukaran poin (`Potongan Poin (X poin)` atau `Hadiah Poin: Nama Menu (X poin)`).
  - Pada kotak info member di struk, tampilkan badge poin dipakai (`-X poin`, jika ada), poin didapat (`+Y poin`), dan saldo poin terkini.
- **Riwayat Kasir & Transaksi Admin (`RiwayatController`, `TransaksiAdminController`, `kasir/riwayat.blade.php`, `admin/transaksi.blade.php`):**
  - Eager-load relasi `hadiahPoin.menu` dan `member`.
  - Pisahkan baris diskon promo vs potongan/hadiah poin pada panel detail, cetak ulang struk, dan salin teks struk agar transaksi gabungan promo + poin tidak melabeli seluruh diskon sebagai promo.
  - Perbaiki pengecekan `jumlah_dibayar !== null` (menggantikan cek truthy `&& jumlah_dibayar`) agar transaksi tunai `Rp0` (misal khusus tukar hadiah gratis) tetap menampilkan `Bayar: Rp0` dan `Kembali: Rp0` secara benar.

### 5.4 Admin: Kelola Member, Koreksi Poin, Katalog Hadiah & Laporan

#### Halaman `/admin/member` (`MemberAdminController` + `resources/views/admin/member.blade.php`)
Mengikuti pola tab di `/admin/akun?tab=...`:
- **Tab 1 — Daftar Member (`/admin/member`, default, `?tab=daftar`):**
  - Ringkasan: member aktif, total member, total poin beredar.
  - Pencarian nama / no. HP tetap bekerja seperti sekarang.
  - Pada setiap baris member, tambah tombol **Koreksi Poin** (target sentuh ≥ 44px) yang membuka modal Alpine.js:
    - Pilih arah: `Tambah Poin` atau `Kurangi Poin`.
    - Input `jumlah_poin` (integer `>= 1`).
    - Input `alasan` (`required|string|min:3|max:180`, contoh: *"Salah input transaksi #INV-..."* atau *"Kompensasi pesanan"*).
    - Endpoint: `POST /admin/member/{member}/koreksi-poin` (`admin.member.koreksi_poin`).
    - Validasi server dalam `DB::transaction()` + `Member::lockForUpdate()`: tolak jika pengurangan melebihi saldo saat ini (tidak boleh minus). Catat `RiwayatPoin` dengan `jenis = 'koreksi'`, `jumlah_poin = +N` atau `-N`, `keterangan = "Koreksi admin ({$namaAdmin}): {$alasan}"`.
- **Tab 2 — Hadiah Poin (`/admin/member?tab=hadiah`):**
  - Daftar hadiah poin (nama menu, kategori, harga normal, poin dibutuhkan, status aktif/nonaktif, status ketersediaan menu).
  - Form/modal **Tambah Hadiah Poin** (pilih menu yang belum terdaftar di katalog, isi `poin_dibutuhkan >= 1`) & **Edit Poin** (`PUT /admin/member/hadiah/{hadiahPoin}`), **Toggle Aktif/Nonaktif** (`POST /admin/member/hadiah/{hadiahPoin}/toggle`), dan **Hapus** (`DELETE /admin/member/hadiah/{hadiahPoin}`).
  - Route tetap berada di bawah grup `admin.` dengan middleware `['auth', 'peran:admin']`.

#### Halaman `/admin/laporan` (`LaporanController` + `resources/views/admin/laporan.blade.php`)
- Perbaiki perhitungan `$promo_diskon` agar tidak tercampur diskon poin: hitung potongan promo murni `sum(max(0, total_diskon - diskon_poin))` pada transaksi yang punya `promo_id`.
- Tambah metrik real pada periode terpilih:
  - `$member_poin_keluar`: total poin ditukar pada transaksi lunas periode terpilih (dari `sum('poin_dipakai')` atau `RiwayatPoin` `keluar` pada transaksi lunas).
  - `$member_diskon_poin`: total rupiah nilai tukar poin (`sum('diskon_poin')`) pada transaksi lunas periode terpilih.
- Tampilkan metrik tersebut di kartu **Pemakaian Promo & Aktivitas Member** pada `admin/laporan.blade.php`.
- **Export CSV (`LaporanController::export()`):** tambahkan 2 kolom di akhir (`Poin Dipakai,Diskon Poin`) agar rekap ekspor lengkap tanpa mengubah urutan 7 kolom lama.

### 5.5 Portal Member `/member` & Landing Page

- **`MemberPortalController::index()` & `resources/views/member/index.blade.php`:**
  - Kirim data tambahan: `nilaiTukarPoin` (`300`), `kelipatanTukarPoin` (`10`), dan `daftarHadiah` (katalog `HadiahPoin` aktif dengan relasi `menu` yang tersedia, diurutkan dari poin terendah).
  - Tampilkan blok **Cara Tukar Poin & Katalog Hadiah**:
    - Info potongan harga: *"Kelipatan 10 poin = potongan Rp3.000 langsung di kasir (1 poin = Rp300)"*.
    - Daftar hadiah menu aktif dengan jumlah poin yang dibutuhkan.
    - Bila member sedang dibuka (`statusPencarian === 'ditemukan'`), tampilkan indikator kesiapan di tiap kartu hadiah & potongan harga: badge `Siap ditukar` jika saldo cukup, atau `Kurang X poin` jika belum cukup.
  - Pertahankan label jenis riwayat poin yang sudah teruji (`Poin Masuk`, `Poin Keluar`, `Koreksi Poin`) agar 100% kompatibel dengan `MemberPortalTest.php`, sambil memperjelas warna badge dan keterangannya.
- **`resources/views/landing.blade.php`:**
  - Perbarui 1 jawaban FAQ poin member agar menyebutkan bahwa poin bisa ditukar potongan harga (`10 poin = Rp3.000`) atau menu gratis pilihan langsung di kasir.

### 5.6 Data Seeder & Pengujian

- **`DatabaseSeeder.php`:** Tambahkan 3 hadiah poin demo secara idempoten (`firstOrCreate`):
  - `Snack Kerupuk` → `10 poin`
  - `Es Teh Original` → `15 poin`
  - `Es Teh Mangga` → `20 poin`
- **PHPUnit Feature Tests (`tests/Feature/PenukaranPoinTest.php`):**
  - Transaksi member default (`Kumpulkan Dulu`) tidak memotong poin dan tetap menambah poin baru.
  - Tukar `Potongan Harga` (kelipatan 10 poin): subtotal, `diskon_poin`, `total_bayar`, pengurangan saldo, riwayat `keluar` & `masuk` berurutan akurat, poin baru dihitung dari `total_bayar` akhir.
  - Penolakan server (422) jika: bukan kelipatan 10, saldo tidak cukup, potongan melebihi tagihan, atau tukar poin tanpa member.
  - Tukar `Hadiah Menu Gratis`: baik menu sudah ada di keranjang maupun belum ada di keranjang (otomatis masuk `detail_transaksi` & stok bahan baku terpotong), serta transaksi tukar hadiah saja (`total_bayar = 0`, tunai `0`).
  - Kombinasi **Promo + Tukar Poin** (termasuk edge case Promo `gratis_item` & Hadiah Poin menunjuk menu yang sama).
  - Alur **QRIS Midtrans**: total Rp0 ditolak untuk QRIS; QRIS dengan sisa bayar `>= Rp1` langsung memotong poin saat dibuat, tidak memotong ulang saat lunas (hanya menambah poin baru), dan **mengembalikan poin otomatis** (idempoten, tidak dobel) saat `batal()` atau callback `expire`/`cancel`.
  - Admin: CRUD & toggle `Hadiah Poin`, koreksi poin manual (tambah, kurangi, tolak bila akan minus, wajib alasan, hanya role admin), serta metrik laporan (`promo_diskon` tidak tercampur `diskon_poin` & `member_poin_keluar` akurat).
  - Portal `/member`: menampilkan katalog hadiah aktif, status kesiapan tukar sesuai saldo member, dan riwayat `masuk`/`keluar`/`koreksi`.

---

## 6. Yang Diserahkan ke Pelaksana (Builder)

- Penamaan exact fungsi Alpine.js di `_script.blade.php`, pecahan partial Blade di `admin/member` jika diperlukan agar rapi, dan timestamp file migrasi.
- Tata letak micro-spacing & responsivitas mobile/desktop selama mengikuti token warna di `resources/css/app.css` dan target sentuh ≥ 44px.
- Penulisan checklist Bagian 18 di `docs/IMPLEMENTATION_PLAN.md` dan pembaruan `PROGRESS.md` saat implementasi selesai.
