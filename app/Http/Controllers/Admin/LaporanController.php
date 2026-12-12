<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index()
    {
        $hariIni = Carbon::today();
        $period  = request('period', 'harian');
        $periode = $this->rentangPeriode($period, $hariIni);

        $transaksi = Transaksi::whereBetween('created_at', [$periode['dari'], Carbon::now()])->get();

        $kpi = [
            'omzet'  => (int) $transaksi->sum('total_bayar'),
            'jumlah' => $transaksi->count(),
            'item'   => (int) DetailTransaksi::whereIn('transaksi_id', $transaksi->pluck('id'))->sum('jumlah'),
        ];
        $kpi['rata'] = $kpi['jumlah'] ? intdiv($kpi['omzet'], $kpi['jumlah']) : 0;

        $lalu    = $this->agregat($periode['lalu_dari'], $periode['lalu_sampai']);
        $banding = [
            'omzet'  => $this->bandingkan($kpi['omzet'], $lalu['omzet']),
            'jumlah' => $this->bandingkan($kpi['jumlah'], $lalu['jumlah']),
            'item'   => $this->bandingkan($kpi['item'], $lalu['item']),
            'rata'   => $this->bandingkan($kpi['rata'], $lalu['rata']),
        ];

        [$chart, $judul_chart] = match ($period) {
            'mingguan' => [$this->chartPerHari($hariIni->copy()->subDays(6), 7), 'Omzet 7 Hari Terakhir'],
            'bulanan'  => [$this->chartPerHari($hariIni->copy()->subDays(29), 30), 'Omzet 30 Hari Terakhir'],
            default    => [$this->chartPerJam($hariIni), 'Omzet Hari Ini per Jam'],
        };

        $chart_max     = (int) $chart->max('total');
        $chart_idx_max = $chart_max > 0 ? $chart->search(fn ($c) => $c['total'] === $chart_max) : false;
        $chart_idx_max = $chart_idx_max === false ? null : $chart_idx_max;

        $chart_catatan = 'Belum ada omzet pada periode ini.';
        if ($chart_idx_max !== null) {
            $puncak        = $chart[$chart_idx_max];
            $chart_catatan = $period === 'harian'
                ? 'Jam tertinggi: '.substr($puncak['label'], 0, 2).'.00 · Rp'.number_format($chart_max, 0, ',', '.')
                : 'Hari tertinggi: '.$puncak['hari'].' '.$puncak['label'].' · Rp'.number_format($chart_max, 0, ',', '.');
        }

        $metode        = $transaksi->groupBy('metode_pembayaran')->map->sum('total_bayar');
        $metode_jumlah = $transaksi->groupBy('metode_pembayaran')->map->count();
        $metode_persen = $this->persenBulat($metode);

        $terlaris = DetailTransaksi::whereIn('transaksi_id', $transaksi->pluck('id'))
            ->select('nama_menu', DB::raw('SUM(jumlah) as total_qty'))
            ->groupBy('nama_menu')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();
        $terlaris_max = (int) $terlaris->max('total_qty');

        $perJam   = $transaksi->groupBy(fn ($t) => (int) $t->created_at->format('G'))->sortKeys();
        $jam      = collect();
        $jam_max  = 0;
        $jam_tersibuk = null;
        if ($perJam->isNotEmpty()) {
            $per_jam      = $perJam->map->count();
            $jam_max      = (int) $per_jam->max();
            $jam_tersibuk = (int) $per_jam->sortDesc()->keys()->first();
            $jam          = collect(range($perJam->keys()->first(), $perJam->keys()->last()))
                ->map(fn ($h) => [
                    'label'  => sprintf('%02d', $h),
                    'jumlah' => (int) ($per_jam[$h] ?? 0),
                ]);
        }

        $stok_menipis = Bahan::whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('stok')
            ->take(5)
            ->get();

        $ringkasan = $this->ringkasan($kpi, $banding, $periode, $period, $chart, $chart_idx_max, $terlaris);

        return view('admin.laporan', compact(
            'kpi', 'banding', 'chart', 'judul_chart', 'chart_max', 'chart_idx_max', 'chart_catatan',
            'metode_jumlah', 'metode_persen', 'terlaris', 'terlaris_max',
            'jam', 'jam_max', 'jam_tersibuk', 'stok_menipis', 'ringkasan', 'period'
        ));
    }

    /** Rentang periode terpilih dan periode pembanding sebelumnya. */
    private function rentangPeriode(string $period, Carbon $hariIni): array
    {
        return match ($period) {
            'mingguan' => [
                'dari'        => $hariIni->copy()->subDays(6)->startOfDay(),
                'lalu_dari'   => $hariIni->copy()->subDays(13)->startOfDay(),
                'lalu_sampai' => $hariIni->copy()->subDays(7)->endOfDay(),
                'label_lalu'  => '7 hari sebelumnya',
            ],
            'bulanan' => [
                'dari'        => $hariIni->copy()->subDays(29)->startOfDay(),
                'lalu_dari'   => $hariIni->copy()->subDays(59)->startOfDay(),
                'lalu_sampai' => $hariIni->copy()->subDays(30)->endOfDay(),
                'label_lalu'  => '30 hari sebelumnya',
            ],
            default => [
                'dari'        => $hariIni->copy()->startOfDay(),
                'lalu_dari'   => $hariIni->copy()->subDay()->startOfDay(),
                'lalu_sampai' => $hariIni->copy()->subDay()->endOfDay(),
                'label_lalu'  => 'kemarin',
            ],
        };
    }

    private function agregat(Carbon $dari, Carbon $sampai): array
    {
        $trx    = Transaksi::whereBetween('created_at', [$dari, $sampai])->get();
        $omzet  = (int) $trx->sum('total_bayar');
        $jumlah = $trx->count();

        return [
            'omzet'  => $omzet,
            'jumlah' => $jumlah,
            'item'   => (int) DetailTransaksi::whereIn('transaksi_id', $trx->pluck('id'))->sum('jumlah'),
            'rata'   => $jumlah ? intdiv($omzet, $jumlah) : 0,
        ];
    }

    /** Selisih dibulatkan; periode sebelumnya 0 tidak dibagi (ditandai "baru"). */
    private function bandingkan(int $kini, int $lalu): array
    {
        if ($lalu <= 0) {
            return $kini > 0
                ? ['arah' => 'baru', 'teks' => 'baru']
                : ['arah' => 'sama', 'teks' => '0%'];
        }

        $persen = (int) round(($kini - $lalu) / $lalu * 100);

        return match (true) {
            $persen > 0 => ['arah' => 'naik', 'teks' => 'naik '.$persen.'%'],
            $persen < 0 => ['arah' => 'turun', 'teks' => 'turun '.abs($persen).'%'],
            default     => ['arah' => 'sama', 'teks' => 'tetap'],
        };
    }

    private function ringkasan(array $kpi, array $banding, array $periode, string $period, Collection $chart, ?int $idx, Collection $terlaris): string
    {
        if ($kpi['jumlah'] === 0) {
            return 'Belum ada transaksi pada periode ini.';
        }

        $kalimat = [match ($banding['omzet']['arah']) {
            'baru'          => 'Omzet baru tercatat karena periode sebelumnya kosong.',
            'naik', 'turun' => 'Omzet '.$banding['omzet']['teks'].' dari '.$periode['label_lalu'].'.',
            default         => 'Omzet sama dengan '.$periode['label_lalu'].'.',
        }];

        if ($idx !== null) {
            $puncak = $chart[$idx];
            $kalimat[] = $period === 'harian'
                ? 'Jam tersibuk '.substr($puncak['label'], 0, 2).'.00.'
                : 'Hari tersibuk '.$puncak['hari'].' '.$puncak['label'].'.';
        }

        if ($terlaris->isNotEmpty()) {
            $kalimat[] = 'Menu terlaris '.$terlaris->first()->nama_menu.', '.(int) $terlaris->first()->total_qty.' pcs.';
        }

        return implode(' ', $kalimat);
    }

    /** Omzet per jam untuk satu hari. */
    private function chartPerJam(Carbon $hari): Collection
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
    private function chartPerHari(Carbon $mulai, int $jumlah): Collection
    {
        $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        $perHari = Transaksi::whereBetween('created_at', [$mulai->copy()->startOfDay(), Carbon::now()])
            ->get(['created_at', 'total_bayar'])
            ->groupBy(fn ($t) => $t->created_at->format('Y-m-d'))
            ->map(fn ($g) => (int) $g->sum('total_bayar'));

        return collect(range(0, $jumlah - 1))->map(function ($i) use ($mulai, $perHari, $namaHari) {
            $tanggal = $mulai->copy()->addDays($i);

            return [
                'label' => $tanggal->format('d/m'),
                'hari'  => $namaHari[$tanggal->dayOfWeek],
                'total' => $perHari[$tanggal->format('Y-m-d')] ?? 0,
            ];
        });
    }

    /**
     * Persentase dibulatkan dengan largest remainder agar jumlahnya tepat 100%.
     * Kunci mengikuti enum metode_pembayaran: tunai, qris.
     */
    private function persenBulat(Collection $metode): array
    {
        $persen = ['tunai' => 0, 'qris' => 0];
        $total  = $metode->sum();
        if ($total <= 0) {
            return $persen;
        }

        $sisa    = 100;
        $pecahan = [];
        foreach (array_keys($persen) as $k) {
            $nilai      = (float) ($metode[$k] ?? 0);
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
