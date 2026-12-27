<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\DetailTransaksi;
use App\Models\Member;
use App\Models\Pengguna;
use App\Models\RiwayatPoin;
use App\Models\Transaksi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index()
    {
        $hariIni = Carbon::today();
        $period = request('period', 'harian');
        $tab = request('tab', 'ringkasan') === 'kasir' ? 'kasir' : 'ringkasan';
        $periode = $this->rentangPeriode($period, $hariIni);

        $transaksi = Transaksi::where('status', 'lunas')
            ->whereBetween('created_at', [$periode['dari'], Carbon::now()])
            ->get();

        $kpi = [
            'omzet' => (int) $transaksi->sum('total_bayar'),
            'jumlah' => $transaksi->count(),
            'item' => (int) DetailTransaksi::whereIn('transaksi_id', $transaksi->pluck('id'))->sum('jumlah'),
        ];
        $kpi['rata'] = $kpi['jumlah'] ? intdiv($kpi['omzet'], $kpi['jumlah']) : 0;

        $lalu = $this->agregat($periode['lalu_dari'], $periode['lalu_sampai']);
        $banding = [
            'omzet' => $this->bandingkan($kpi['omzet'], $lalu['omzet']),
            'jumlah' => $this->bandingkan($kpi['jumlah'], $lalu['jumlah']),
            'item' => $this->bandingkan($kpi['item'], $lalu['item']),
            'rata' => $this->bandingkan($kpi['rata'], $lalu['rata']),
        ];

        [$chart, $judul_chart] = match ($period) {
            'mingguan' => [$this->chartPerHari($hariIni->copy()->subDays(6), 7), 'Omzet 7 Hari Terakhir'],
            'bulanan' => [$this->chartPerHari($hariIni->copy()->subDays(29), 30), 'Omzet 30 Hari Terakhir'],
            default => [$this->chartPerJam($hariIni), 'Omzet Hari Ini per Jam'],
        };

        $chart_max = (int) $chart->max('total');
        $chart_idx_max = $chart_max > 0 ? $chart->search(fn ($c) => $c['total'] === $chart_max) : false;
        $chart_idx_max = $chart_idx_max === false ? null : $chart_idx_max;
        $chart_y_max = $this->batasAtasGrafik($chart_max);
        $chart_rata = $chart->count() > 0 ? (int) round($chart->sum('total') / $chart->count()) : 0;
        $chart_hari_aktif = $chart->where('total', '>', 0)->count();
        $chart_rentang = $this->labelRentangGrafik($period, $hariIni);

        $chart_catatan = 'Belum ada omzet pada periode ini.';
        if ($chart_idx_max !== null) {
            $puncak = $chart[$chart_idx_max];
            $chart_catatan = $period === 'harian'
                ? 'Jam tertinggi: '.substr($puncak['label'], 0, 2).'.00 · Rp'.number_format($chart_max, 0, ',', '.')
                : 'Hari tertinggi: '.$puncak['hari'].', '.$puncak['label'].' · Rp'.number_format($chart_max, 0, ',', '.');
        }

        $metode = $transaksi->groupBy('metode_pembayaran')->map->sum('total_bayar');
        $metode_jumlah = $transaksi->groupBy('metode_pembayaran')->map->count();
        $metode_persen = $this->persenBulat($metode);
        $metode_tooltip = [
            'tunai' => 'Tunai · '.($metode_jumlah['tunai'] ?? 0).' trx · '.($metode_persen['tunai'] ?? 0).'% · Rp'.number_format($metode['tunai'] ?? 0, 0, ',', '.'),
            'qris' => 'QRIS · '.($metode_jumlah['qris'] ?? 0).' trx · '.($metode_persen['qris'] ?? 0).'% · Rp'.number_format($metode['qris'] ?? 0, 0, ',', '.'),
        ];

        $terlaris = DetailTransaksi::whereIn('transaksi_id', $transaksi->pluck('id'))
            ->select('nama_menu', DB::raw('SUM(jumlah) as total_qty'))
            ->groupBy('nama_menu')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();
        $terlaris_max = (int) $terlaris->max('total_qty');
        $terlaris->each(function ($t) use ($kpi) {
            $persen = $kpi['item'] > 0 ? round($t->total_qty / $kpi['item'] * 100) : 0;
            $t->tooltip = $t->nama_menu.' · '.(int) $t->total_qty.' pcs · '.$persen.'% dari total item';
        });

        $perJam = $transaksi->groupBy(fn ($t) => (int) $t->created_at->format('G'))->sortKeys();
        $jam = collect();
        $jam_max = 0;
        $jam_tersibuk = null;
        if ($perJam->isNotEmpty()) {
            $per_jam = $perJam->map->count();
            $jam_max = (int) $per_jam->max();
            $jam_tersibuk = (int) $per_jam->sortDesc()->keys()->first();
            $jam = collect(range($perJam->keys()->first(), $perJam->keys()->last()))
                ->map(function ($h) use ($per_jam, $perJam) {
                    $jumlah = (int) $per_jam->get($h, 0);
                    $omzet = (int) ($perJam->get($h)?->sum('total_bayar') ?? 0);

                    return [
                        'label' => sprintf('%02d', $h),
                        'jumlah' => $jumlah,
                        'tooltip' => $jumlah > 0
                            ? sprintf('%02d.00 sampai %02d.00', $h, $h + 1).' · '.$jumlah.' trx · Rp'.number_format($omzet, 0, ',', '.')
                            : sprintf('%02d.00 sampai %02d.00', $h, $h + 1).' · Tidak ada transaksi',
                    ];
                });
        }

        $stok_menipis = Bahan::whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('stok')
            ->take(5)
            ->get();

        $promo_jumlah = $transaksi->whereNotNull('promo_id')->count();
        $promo_diskon = (int) $transaksi->whereNotNull('promo_id')
            ->sum(fn ($t) => max(0, (int) $t->total_diskon - (int) $t->diskon_poin));

        $member_transaksi = $transaksi->whereNotNull('member_id')->count();
        $member_poin_masuk = (int) RiwayatPoin::whereIn('transaksi_id', $transaksi->pluck('id'))
            ->where('jenis', 'masuk')
            ->sum('jumlah_poin');
        $member_poin_keluar = (int) $transaksi->sum('poin_dipakai');
        $member_diskon_poin = (int) $transaksi->sum('diskon_poin');
        $member_aktif_total = Member::where('aktif', true)->count();

        $ringkasan = $this->ringkasan($kpi, $banding, $periode, $period, $chart, $chart_idx_max, $terlaris);
        $kinerja_kasir = $this->kinerjaKasir($periode['dari'], Carbon::now());
        $rentang_tanggal_filter = [
            'dari' => $periode['dari']->format('Y-m-d'),
            'sampai' => $hariIni->format('Y-m-d'),
        ];

        return view('admin.laporan', compact(
            'kpi', 'banding', 'chart', 'judul_chart', 'chart_max', 'chart_y_max', 'chart_idx_max', 'chart_catatan',
            'chart_rata', 'chart_hari_aktif', 'chart_rentang',
            'metode_jumlah', 'metode_persen', 'metode_tooltip', 'terlaris', 'terlaris_max',
            'jam', 'jam_max', 'jam_tersibuk', 'stok_menipis', 'ringkasan', 'period', 'tab',
            'promo_jumlah', 'promo_diskon', 'member_transaksi', 'member_poin_masuk',
            'member_poin_keluar', 'member_diskon_poin', 'member_aktif_total',
            'kinerja_kasir', 'rentang_tanggal_filter'
        ));
    }

    /** Rekap kinerja tiap kasir dalam periode terpilih dari transaksi nyata. */
    private function kinerjaKasir(Carbon $dari, Carbon $sampai): Collection
    {
        $semuaTrx = Transaksi::whereBetween('created_at', [$dari, $sampai])
            ->get(['id', 'pengguna_id', 'total_bayar', 'metode_pembayaran', 'status', 'member_id', 'created_at']);

        $trxLunasIds = $semuaTrx->where('status', 'lunas')->pluck('id');
        $itemPerTrx = DetailTransaksi::whereIn('transaksi_id', $trxLunasIds)
            ->select('transaksi_id', DB::raw('SUM(jumlah) as total_item'))
            ->groupBy('transaksi_id')
            ->pluck('total_item', 'transaksi_id');

        $idPenggunaTrx = $semuaTrx->pluck('pengguna_id')->filter()->unique();
        $daftarPengguna = Pengguna::where('peran', 'kasir')
            ->orWhereIn('id', $idPenggunaTrx)
            ->orderBy('nama')
            ->get(['id', 'nama', 'username', 'peran', 'aktif']);

        $trxPerPengguna = $semuaTrx->groupBy('pengguna_id');

        return $daftarPengguna->map(function (Pengguna $p) use ($trxPerPengguna, $itemPerTrx) {
            $milik = $trxPerPengguna->get($p->id, collect());
            $lunas = $milik->where('status', 'lunas');
            $batal = $milik->where('status', 'batal')->count();
            $jumlahLunas = $lunas->count();
            $omzet = (int) $lunas->sum('total_bayar');
            $tunai = (int) $lunas->where('metode_pembayaran', 'tunai')->sum('total_bayar');
            $qris = (int) $lunas->where('metode_pembayaran', 'qris')->sum('total_bayar');
            $item = (int) $lunas->sum(fn ($t) => (int) ($itemPerTrx[$t->id] ?? 0));
            $trxMember = $lunas->whereNotNull('member_id')->count();
            $urutWaktu = $lunas->sortBy('created_at');
            $pertama = $urutWaktu->first()?->created_at;
            $terakhir = $urutWaktu->last()?->created_at;

            return [
                'id' => $p->id,
                'nama' => $p->nama,
                'username' => $p->username,
                'peran' => $p->peran,
                'aktif' => (bool) $p->aktif,
                'jumlah_lunas' => $jumlahLunas,
                'jumlah_batal' => $batal,
                'item' => $item,
                'omzet' => $omzet,
                'tunai' => $tunai,
                'qris' => $qris,
                'rata' => $jumlahLunas > 0 ? intdiv($omzet, $jumlahLunas) : 0,
                'trx_member' => $trxMember,
                'waktu_pertama' => $pertama?->format('H:i'),
                'waktu_terakhir' => $terakhir?->format('H:i'),
            ];
        })->sortByDesc('omzet')->values();
    }

    /** Hitung batas atas sumbu Y yang rapi (~22% di atas puncak agar titik tertinggi tidak mentok). */
    private function batasAtasGrafik(int $maks): int
    {
        if ($maks <= 0) {
            return 100000;
        }

        $langkahMentah = ($maks * 1.22) / 5;
        $pangkat = 10 ** floor(log10($langkahMentah));
        $normal = $langkahMentah / $pangkat;

        $kelipatan = match (true) {
            $normal <= 1.0 => 1.0,
            $normal <= 2.0 => 2.0,
            $normal <= 2.5 => 2.5,
            $normal <= 4.0 => 4.0,
            $normal <= 5.0 => 5.0,
            $normal <= 8.0 => 8.0,
            default => 10.0,
        };

        return (int) round($kelipatan * $pangkat * 5);
    }

    private function labelRentangGrafik(string $period, Carbon $hariIni): string
    {
        $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $fmt = fn (Carbon $t) => $t->day.' '.$bulan[$t->month - 1];

        return match ($period) {
            'mingguan' => $fmt($hariIni->copy()->subDays(6)).' - '.$fmt($hariIni),
            'bulanan' => $fmt($hariIni->copy()->subDays(29)).' - '.$fmt($hariIni),
            default => $fmt($hariIni),
        };
    }

    /** Rentang periode terpilih dan periode pembanding sebelumnya. */
    private function rentangPeriode(string $period, Carbon $hariIni): array
    {
        return match ($period) {
            'mingguan' => [
                'dari' => $hariIni->copy()->subDays(6)->startOfDay(),
                'lalu_dari' => $hariIni->copy()->subDays(13)->startOfDay(),
                'lalu_sampai' => $hariIni->copy()->subDays(7)->endOfDay(),
                'label_lalu' => '7 hari sebelumnya',
            ],
            'bulanan' => [
                'dari' => $hariIni->copy()->subDays(29)->startOfDay(),
                'lalu_dari' => $hariIni->copy()->subDays(59)->startOfDay(),
                'lalu_sampai' => $hariIni->copy()->subDays(30)->endOfDay(),
                'label_lalu' => '30 hari sebelumnya',
            ],
            default => [
                'dari' => $hariIni->copy()->startOfDay(),
                'lalu_dari' => $hariIni->copy()->subDay()->startOfDay(),
                'lalu_sampai' => $hariIni->copy()->subDay()->endOfDay(),
                'label_lalu' => 'kemarin',
            ],
        };
    }

    private function agregat(Carbon $dari, Carbon $sampai): array
    {
        $trx = Transaksi::where('status', 'lunas')
            ->whereBetween('created_at', [$dari, $sampai])
            ->get();
        $omzet = (int) $trx->sum('total_bayar');
        $jumlah = $trx->count();

        return [
            'omzet' => $omzet,
            'jumlah' => $jumlah,
            'item' => (int) DetailTransaksi::whereIn('transaksi_id', $trx->pluck('id'))->sum('jumlah'),
            'rata' => $jumlah ? intdiv($omzet, $jumlah) : 0,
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
            default => ['arah' => 'sama', 'teks' => 'tetap'],
        };
    }

    private function ringkasan(array $kpi, array $banding, array $periode, string $period, Collection $chart, ?int $idx, Collection $terlaris): string
    {
        if ($kpi['jumlah'] === 0) {
            return 'Belum ada transaksi pada periode ini.';
        }

        $kalimat = [match ($banding['omzet']['arah']) {
            'baru' => 'Omzet baru tercatat karena periode sebelumnya kosong.',
            'naik', 'turun' => 'Omzet '.$banding['omzet']['teks'].' dari '.$periode['label_lalu'].'.',
            default => 'Omzet sama dengan '.$periode['label_lalu'].'.',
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
        $perJam = Transaksi::where('status', 'lunas')
            ->whereBetween('created_at', [$hari->copy()->startOfDay(), Carbon::now()])
            ->get(['created_at', 'total_bayar'])
            ->groupBy(fn ($t) => $t->created_at->format('H'))
            ->map(fn ($g) => ['total' => (int) $g->sum('total_bayar'), 'jumlah' => $g->count()]);

        return collect(range(0, 23))->map(function ($jam) use ($perJam) {
            $kunci = sprintf('%02d', $jam);
            $total = (int) ($perJam[$kunci]['total'] ?? 0);
            $cacah = (int) ($perJam[$kunci]['jumlah'] ?? 0);

            return [
                'label' => $kunci.':00',
                'total' => $total,
                'jumlah' => $cacah,
                'tooltip' => $cacah > 0
                    ? $kunci.'.00 · Rp'.number_format($total, 0, ',', '.').' · '.$cacah.' trx · rata Rp'.number_format(intdiv($total, $cacah), 0, ',', '.')
                    : $kunci.'.00 · Tidak ada transaksi',
            ];
        });
    }

    /** Omzet per hari, termasuk hari tanpa transaksi (0). */
    private function chartPerHari(Carbon $mulai, int $jumlah): Collection
    {
        $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        $perHari = Transaksi::where('status', 'lunas')
            ->whereBetween('created_at', [$mulai->copy()->startOfDay(), Carbon::now()])
            ->get(['created_at', 'total_bayar'])
            ->groupBy(fn ($t) => $t->created_at->format('Y-m-d'))
            ->map(fn ($g) => ['total' => (int) $g->sum('total_bayar'), 'jumlah' => $g->count()]);

        return collect(range(0, $jumlah - 1))->map(function ($i) use ($mulai, $perHari, $namaHari) {
            $tanggal = $mulai->copy()->addDays($i);
            $kunci = $tanggal->format('Y-m-d');
            $total = (int) ($perHari[$kunci]['total'] ?? 0);
            $cacah = (int) ($perHari[$kunci]['jumlah'] ?? 0);
            $tanggalLengkap = $namaHari[$tanggal->dayOfWeek].', '.$tanggal->format('d/m/Y');

            return [
                'label' => $tanggal->format('d/m'),
                'hari' => $namaHari[$tanggal->dayOfWeek],
                'total' => $total,
                'jumlah' => $cacah,
                'tooltip' => $cacah > 0
                    ? $tanggalLengkap.' · Rp'.number_format($total, 0, ',', '.').' · '.$cacah.' trx · rata Rp'.number_format(intdiv($total, $cacah), 0, ',', '.')
                    : $tanggalLengkap.' · Tidak ada transaksi',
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
        $total = $metode->sum();
        if ($total <= 0) {
            return $persen;
        }

        $sisa = 100;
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
        $today = Carbon::today();
        $from = match ($period) {
            'mingguan' => $today->copy()->subDays(6),
            'bulanan' => $today->copy()->subDays(29),
            default => $today->copy(),
        };

        $rows = Transaksi::with(['pengguna', 'detail'])
            ->where('status', 'lunas')
            ->whereBetween('created_at', [$from->startOfDay(), Carbon::now()])
            ->latest()->get();

        $csv = "No. Invoice,Kasir,Waktu,Metode,Subtotal,Diskon,Total,Poin Dipakai,Diskon Poin\n";
        foreach ($rows as $t) {
            $csv .= implode(',', [
                $t->nomor_invoice,
                $t->pengguna?->nama ?? '-',
                $t->created_at->format('d/m/Y H:i'),
                $t->metode_pembayaran,
                $t->subtotal,
                $t->total_diskon,
                $t->total_bayar,
                (int) $t->poin_dipakai,
                (int) $t->diskon_poin,
            ])."\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=laporan-{$period}.csv",
        ]);
    }
}
