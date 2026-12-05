<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use Illuminate\Support\Carbon;

class RiwayatController extends Controller
{
    public function index()
    {
        $transaksi = Transaksi::with('detail', 'promo')
            ->where('pengguna_id', auth()->id())
            ->whereDate('created_at', Carbon::today())
            ->latest()
            ->get();

        return view('kasir.riwayat', [
            'transaksi'       => $transaksi,
            'jumlah_hari_ini' => $transaksi->count(),
            'total_saya'      => $transaksi->sum('total_bayar'),
        ]);
    }
}
