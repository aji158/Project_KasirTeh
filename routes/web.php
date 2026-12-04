<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\Kasir\PosController;
use App\Http\Controllers\Kasir\TransaksiController;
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

    // Placeholder routes Bagian 4 — agar bottom nav tidak error
    Route::get('/menu',    fn () => abort(404))->name('menu');
    Route::get('/stok',    fn () => abort(404))->name('stok');
    Route::get('/riwayat', fn () => abort(404))->name('riwayat');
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
