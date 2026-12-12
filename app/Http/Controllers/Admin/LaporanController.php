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

        // Grafik mengikuti filter: harian per jam, mingguan/bulanan per hari
        [$chart, $judul_chart] = match ($period) {
            'mingguan' => [$this->chartPerHari($today->copy()->subDays(6), 7), 'Omzet 7 Hari Terakhir'],
            'bulanan'  => [$this->chartPerHari($today->copy()->subDays(29), 30), 'Omzet 30 Hari Terakhir'],
            default    => [$this->chartPerJam($today), 'Omzet Hari Ini per Jam'],
        };

        // Metode bayar
        $metode        = $transaksi->groupBy('metode_pembayaran')->map->sum('total_bayar');
        $metode_jumlah = $transaksi->groupBy('metode_pembayaran')->map->count();
        $metode_persen = $this->persenBulat($metode);

        // Menu terlaris
        $terlaris = DetailTransaksi::whereIn('transaksi_id', $transaksi->pluck('id'))
            ->select('nama_menu', DB::raw('SUM(jumlah) as total_qty'))
            ->groupBy('nama_menu')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();

        return view('admin.laporan', compact(
            'omzet', 'jumlah_trx', 'item_terjual', 'rata_rata',
            'chart', 'judul_chart', 'metode', 'metode_jumlah', 'metode_persen',
            'terlaris', 'period'
        ));
    }

    /** Omzet per jam untuk satu hari. */
    private function chartPerJam(Carbon $hari): \Illuminate\Support\Collection
    {
        $perJam = Transaksi::whereBetween('created_at', [$hari->copy()->startOfDay(), Carbon::now()])
            ->get(['created_at', 'total_bayar'])
            ->groupBy(fn ($t) => $t->created_at->format('H'))
            ->map(fn ($g) => (int) $g->sum('total_bayar'));

        return collect(range(0, 23))->map(function ($jam) use ($perJam) {
            $kunci = sprintf('%02d', $jam);

            return [
                'label' => $kunci.':00',
                'total' => $perJam[$kunci] ?? 0,
            ];
        });
    }

    /** Omzet per hari, termasuk hari tanpa transaksi (0). */
    private function chartPerHari(Carbon $mulai, int $jumlah): \Illuminate\Support\Collection
    {
        $perHari = Transaksi::whereBetween('created_at', [$mulai->copy()->startOfDay(), Carbon::now()])
            ->get(['created_at', 'total_bayar'])
            ->groupBy(fn ($t) => $t->created_at->format('Y-m-d'))
            ->map(fn ($g) => (int) $g->sum('total_bayar'));

        return collect(range(0, $jumlah - 1))->map(function ($i) use ($mulai, $perHari) {
            $tanggal = $mulai->copy()->addDays($i);

            return [
                'label' => $tanggal->format('d/m'),
                'total' => $perHari[$tanggal->format('Y-m-d')] ?? 0,
            ];
        });
    }

    /**
     * Persentase dibulatkan dengan largest remainder agar jumlahnya tepat 100%.
     * Kunci mengikuti enum metode_pembayaran: tunai, qris.
     */
    private function persenBulat(\Illuminate\Support\Collection $metode): array
    {
        $persen  = ['tunai' => 0, 'qris' => 0];
        $total   = $metode->sum();
        if ($total <= 0) {
            return $persen;
        }

        $sisa    = 100;
        $pecahan = [];
        foreach (array_keys($persen) as $k) {
            $nilai = (float) ($metode[$k] ?? 0);
            $persen[$k] = (int) floor($nilai * 100 / $total);
            $pecahan[$k] = ($nilai * 100 / $total) - $persen[$k];
            $sisa -= $persen[$k];
        }

        arsort($pecahan);
        foreach (array_keys($pecahan) as $k) {
            if ($sisa <= 0) {
                break;
            }
            $persen[$k]++;
            $sisa--;
        }

        return $persen;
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
