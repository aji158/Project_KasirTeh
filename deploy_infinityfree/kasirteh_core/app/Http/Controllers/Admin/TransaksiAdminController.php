<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;

class TransaksiAdminController extends Controller
{
    public function index()
    {
        $transaksi = Transaksi::with(['pengguna', 'detail', 'promo', 'member'])
            ->latest()
            ->paginate(50);

        return view('admin.transaksi', compact('transaksi'));
    }
}
