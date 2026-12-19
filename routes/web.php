<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\Kasir\PosController;
use App\Http\Controllers\Kasir\TransaksiController;
use App\Http\Controllers\Kasir\RiwayatController;
use App\Http\Controllers\Kasir\MenuKasirController;
use App\Http\Controllers\Kasir\StokController;
use App\Http\Controllers\Admin\KasirAdminController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\MenuAdminController;
use App\Http\Controllers\Admin\PromoAdminController;
use App\Http\Controllers\Admin\StokAdminController;
use App\Http\Controllers\Admin\TransaksiAdminController;
use Illuminate\Support\Facades\Route;

// Redirect root ke login
// Redirect root: tamu ke login, yang sudah login ke halaman sesuai perannya
Route::get('/', function () {
    $pengguna = auth()->user();

    if (! $pengguna) {
        return redirect()->route('login');
    }

    return redirect()->route($pengguna->peran === 'admin' ? 'admin.laporan' : 'kasir.pos');
});

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'tampilLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'prosesLogin']);
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Route kasir
Route::prefix('kasir')->name('kasir.')->middleware(['auth', 'peran:kasir'])->group(function () {
    Route::get('/',        [PosController::class, 'index'])->name('pos');
    Route::get('/promos',  [PosController::class, 'promos'])->name('promos');
    Route::post('/transaksi', [TransaksiController::class, 'simpan'])->name('transaksi');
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
});
