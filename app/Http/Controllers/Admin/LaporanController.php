<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index()
    {
        $today  = Carbon::today();
        $period = request('period', 'harian');

        $from = match($period) {
            'mingguan' => $today->copy()->subDays(6),
            'bulanan'  => $today->copy()->subDays(29),
            default    => $today->copy(),
        };

        $transaksi = Transaksi::whereBetween('created_at', [$from->startOfDay(), Carbon::now()])
            ->get();

        $omzet       = $transaksi->sum('total_bayar');
        $jumlah_trx  = $transaksi->count();
        $item_terjual = DetailTransaksi::whereIn('transaksi_id', $transaksi->pluck('id'))->sum('jumlah');
        $rata_rata   = $jumlah_trx ? intval($omzet / $jumlah_trx) : 0;

        // Bar chart 7 hari
        $chart = collect(range(6, 0))->map(function ($i) {
            $d = Carbon::today()->subDays($i);
            return [
                'label'  => $d->format('d/m'),
                'total'  => Transaksi::whereDate('created_at', $d)->sum('total_bayar'),
            ];
        });

        // Metode bayar
        $metode = $transaksi->groupBy('metode_pembayaran')->map->sum('total_bayar');

        // Menu terlaris
        $terlaris = DetailTransaksi::whereIn('transaksi_id', $transaksi->pluck('id'))
            ->select('nama_menu', DB::raw('SUM(jumlah) as total_qty'))
            ->groupBy('nama_menu')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();

        return view('admin.laporan', compact(
            'omzet', 'jumlah_trx', 'item_terjual', 'rata_rata',
            'chart', 'metode', 'terlaris', 'period'
        ));
    }

    public function export()
    {
        $period = request('period', 'harian');
        $today  = Carbon::today();
        $from   = match($period) {
            'mingguan' => $today->copy()->subDays(6),
            'bulanan'  => $today->copy()->subDays(29),
            default    => $today->copy(),
        };

        $rows = Transaksi::with(['pengguna', 'detail'])
            ->whereBetween('created_at', [$from->startOfDay(), Carbon::now()])
            ->latest()->get();

        $csv = "No. Invoice,Kasir,Waktu,Metode,Subtotal,Diskon,Total\n";
        foreach ($rows as $t) {
            $csv .= implode(',', [
                $t->nomor_invoice,
                $t->pengguna?->nama ?? '-',
                $t->created_at->format('d/m/Y H:i'),
                $t->metode_pembayaran,
                $t->subtotal,
                $t->total_diskon,
                $t->total_bayar,
            ]) . "\n";
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=laporan-{$period}.csv",
        ]);
    }
}
