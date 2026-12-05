<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\Kasir\PosController;
use App\Http\Controllers\Kasir\TransaksiController;
use App\Http\Controllers\Kasir\RiwayatController;
use App\Http\Controllers\Kasir\MenuKasirController;
use App\Http\Controllers\Kasir\StokController;
use App\Http\Controllers\Admin\LaporanController;
use Illuminate\Support\Facades\Route;

// Redirect root ke login
Route::get('/', fn () => redirect()->route('login'));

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
    Route::get('/akun',    [AkunController::class, 'tampil'])->name('akun');
    Route::post('/akun/password', [AkunController::class, 'gantiPassword'])->name('akun.password');

    // Placeholder routes Bagian 5
    Route::get('/menu',      fn () => abort(404))->name('menu');
    Route::get('/stok',      fn () => abort(404))->name('stok');
    Route::get('/transaksi', fn () => abort(404))->name('transaksi');
});
