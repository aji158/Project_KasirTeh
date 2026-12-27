<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MemberPortalController;
use App\Http\Controllers\Kasir\PosController;
use App\Http\Controllers\Kasir\TransaksiController;
use App\Http\Controllers\Kasir\RiwayatController;
use App\Http\Controllers\Kasir\MenuKasirController;
use App\Http\Controllers\Kasir\MemberKasirController;
use App\Http\Controllers\Kasir\StokController;
use App\Http\Controllers\Admin\KasirAdminController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\MemberAdminController;
use App\Http\Controllers\Admin\MenuAdminController;
use App\Http\Controllers\Admin\PromoAdminController;
use App\Http\Controllers\Admin\StokAdminController;
use App\Http\Controllers\Admin\TransaksiAdminController;
use Illuminate\Support\Facades\Route;

// Landing page publik
Route::get('/', [LandingController::class, 'index'])->name('landing');

// Portal member publik (terisolasi dari guard/sesi pengguna kasir & admin)
Route::prefix('member')->name('member.')->group(function () {
    Route::get('/', [MemberPortalController::class, 'index'])
        ->middleware('throttle:30,1')
        ->name('index');
    Route::post('/daftar', [MemberPortalController::class, 'daftar'])
        ->middleware('throttle:5,1')
        ->name('daftar');
});

// Webhook Midtrans (dikecualikan dari CSRF di bootstrap/app.php)
Route::post('/midtrans/callback', [TransaksiController::class, 'callback'])->name('midtrans.callback');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'prosesLogin'])->middleware('throttle:5,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Route kasir
Route::prefix('kasir')->name('kasir.')->middleware(['auth', 'peran:kasir'])->group(function () {
    Route::get('/',        [PosController::class, 'index'])->name('pos');
    Route::get('/promos',  [PosController::class, 'promos'])->name('promos');
    Route::get('/hadiah-poin', [PosController::class, 'hadiahPoin'])->name('hadiah_poin');
    Route::get('/member/cari', [MemberKasirController::class, 'cari'])->name('member.cari');
    Route::post('/member/daftar', [MemberKasirController::class, 'daftar'])->name('member.daftar');
    Route::post('/transaksi', [TransaksiController::class, 'simpan'])->name('transaksi');
    Route::post('/transaksi/{transaksi}/cek-status', [TransaksiController::class, 'cekStatus'])->name('transaksi.cek_status');
    Route::post('/transaksi/{transaksi}/batal', [TransaksiController::class, 'batal'])->name('transaksi.batal');
    Route::get('/akun',    [AkunController::class, 'tampil'])->name('akun');
    Route::post('/akun/password', [AkunController::class, 'gantiPassword'])->name('akun.password');

    // Bagian 4
    Route::get('/menu',    [MenuKasirController::class, 'index'])->name('menu');
    Route::get('/stok',    [StokController::class, 'index'])->name('stok');
    Route::post('/stok/{bahan}', [StokController::class, 'update'])->name('stok.update');
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat');
});

// Route admin
Route::prefix('admin')->name('admin.')->middleware(['auth', 'peran:admin'])->group(function () {
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
    Route::get('/laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
    Route::get('/akun',    [KasirAdminController::class, 'index'])->name('akun');
    Route::post('/akun/password', [AkunController::class, 'gantiPassword'])->name('akun.password');

    Route::post('/akun/kasir',                   [KasirAdminController::class, 'store'])->name('akun.kasir.store');
    Route::put('/akun/kasir/{pengguna}',         [KasirAdminController::class, 'update'])->name('akun.kasir.update');
    Route::post('/akun/kasir/{pengguna}/reset',  [KasirAdminController::class, 'reset'])->name('akun.kasir.reset');
    Route::post('/akun/kasir/{pengguna}/toggle', [KasirAdminController::class, 'toggle'])->name('akun.kasir.toggle');

    Route::get('/menu',         [MenuAdminController::class, 'index'])->name('menu');
    Route::post('/menu',        [MenuAdminController::class, 'store'])->name('menu.store');
    Route::put('/menu/{menu}',  [MenuAdminController::class, 'update'])->name('menu.update');
    Route::delete('/menu/{menu}', [MenuAdminController::class, 'destroy'])->name('menu.destroy');

    Route::get('/stok',              [StokAdminController::class, 'index'])->name('stok');
    Route::post('/stok',             [StokAdminController::class, 'store'])->name('stok.store');
    Route::put('/stok/{bahan}',      [StokAdminController::class, 'update'])->name('stok.update');

    Route::get('/transaksi', [TransaksiAdminController::class, 'index'])->name('transaksi');

    Route::get('/promo',                [PromoAdminController::class, 'index'])->name('promo');
    Route::post('/promo',               [PromoAdminController::class, 'store'])->name('promo.store');
    Route::put('/promo/{promo}',        [PromoAdminController::class, 'update'])->name('promo.update');
    Route::post('/promo/{promo}/nonaktifkan', [PromoAdminController::class, 'nonaktifkan'])->name('promo.nonaktifkan');

    Route::get('/member', [MemberAdminController::class, 'index'])->name('member');
    Route::post('/member/{member}/toggle', [MemberAdminController::class, 'toggle'])->name('member.toggle');
    Route::post('/member/{member}/koreksi-poin', [MemberAdminController::class, 'koreksiPoin'])->name('member.koreksi_poin');
    Route::post('/member/hadiah', [MemberAdminController::class, 'simpanHadiah'])->name('member.hadiah.store');
    Route::put('/member/hadiah/{hadiahPoin}', [MemberAdminController::class, 'ubahHadiah'])->name('member.hadiah.update');
    Route::post('/member/hadiah/{hadiahPoin}/toggle', [MemberAdminController::class, 'toggleHadiah'])->name('member.hadiah.toggle');
    Route::delete('/member/hadiah/{hadiahPoin}', [MemberAdminController::class, 'hapusHadiah'])->name('member.hadiah.destroy');
});
