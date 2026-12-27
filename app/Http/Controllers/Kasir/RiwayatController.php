<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        $hariIni = Carbon::today();
        $inputTanggal = trim((string) $request->query('tanggal', ''));
        $tanggal = $hariIni->copy();

        if ($inputTanggal !== '') {
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', $inputTanggal);
                if ($parsed && $parsed->format('Y-m-d') === $inputTanggal) {
                    $tanggal = $parsed->startOfDay();
                }
            } catch (\Throwable) {
                // Format tanggal tidak valid: tetap tampilkan hari ini.
            }
        }

        $transaksi = Transaksi::with(['detail', 'promo', 'member', 'hadiahPoin.menu'])
            ->where('pengguna_id', auth()->id())
            ->whereDate('created_at', $tanggal)
            ->latest()
            ->get();

        $transaksiLunas = $transaksi->where('status', 'lunas');
        $adalahHariIni = $tanggal->isSameDay($hariIni);

        return view('kasir.riwayat', [
            'transaksi'       => $transaksi,
            'jumlah_hari_ini' => $transaksiLunas->count(),
            'total_saya'      => $transaksiLunas->sum('total_bayar'),
            'tanggal'         => $tanggal->toDateString(),
            'tanggal_label'   => $tanggal->locale('id')->translatedFormat('d M Y'),
            'adalah_hari_ini' => $adalahHariIni,
        ]);
    }
}
