<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Transaksi;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaporanGrafikTest extends TestCase
{
    use RefreshDatabase;

    private ?Pengguna $kasir = null;

    private function pengguna(string $peran): Pengguna
    {
        return Pengguna::create([
            'nama' => ucfirst($peran),
            'username' => $peran.'.uji',
            'peran' => $peran,
            'password' => Hash::make('rahasia123'),
        ]);
    }

    private function buatTransaksi(CarbonInterface $waktu, int $total, string $metode = 'tunai'): void
    {
        $this->kasir ??= $this->pengguna('kasir');

        $transaksi = Transaksi::create([
            'nomor_invoice' => 'INV-'.uniqid(),
            'pengguna_id' => $this->kasir->id,
            'subtotal' => $total,
            'total_diskon' => 0,
            'total_bayar' => $total,
            'metode_pembayaran' => $metode,
            'jumlah_dibayar' => $total,
            'kembalian' => 0,
            'status' => 'lunas',
        ]);

        $transaksi->forceFill(['created_at' => $waktu])->save();
    }

    public function test_omzet_per_hari_benar_dan_hari_kosong_nol(): void
    {
        $this->travelTo(Carbon::today()->setTime(23, 0));
        $hariIni = Carbon::today();

        $this->buatTransaksi($hariIni->copy()->setTime(10, 0), 10000);
        $this->buatTransaksi($hariIni->copy()->subDays(2)->setTime(9, 0), 20000);
        $this->buatTransaksi($hariIni->copy()->subDays(6)->setTime(8, 0), 30000);
        $this->buatTransaksi($hariIni->copy()->subDays(7)->setTime(8, 0), 99000);

        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/laporan?period=mingguan')
            ->assertOk()
            ->assertViewHas('judul_chart', 'Omzet 7 Hari Terakhir')
            ->assertViewHas('chart', fn ($chart) => $chart->count() === 7
                && $chart[0]['total'] === 30000
                && $chart[1]['total'] === 0
                && $chart[4]['total'] === 20000
                && $chart[5]['total'] === 0
                && $chart[6]['total'] === 10000);
    }

    public function test_filter_harian_membagi_per_jam(): void
    {
        $this->travelTo(Carbon::today()->setTime(23, 0));
        $hariIni = Carbon::today();

        $this->buatTransaksi($hariIni->copy()->setTime(10, 5), 5000);
        $this->buatTransaksi($hariIni->copy()->setTime(10, 45), 7000);
        $this->buatTransaksi($hariIni->copy()->subDay()->setTime(10, 0), 9000);

        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/laporan')
            ->assertOk()
            ->assertViewHas('judul_chart', 'Omzet Hari Ini per Jam')
            ->assertViewHas('chart', fn ($chart) => $chart->count() === 24
                && $chart[10]['total'] === 12000
                && $chart[9]['total'] === 0);
    }

    public function test_filter_bulanan_memakai_30_hari(): void
    {
        $this->travelTo(Carbon::today()->setTime(23, 0));
        $hariIni = Carbon::today();

        $this->buatTransaksi($hariIni->copy()->setTime(10, 0), 4000);
        $this->buatTransaksi($hariIni->copy()->subDays(28)->setTime(10, 0), 6000);
        $this->buatTransaksi($hariIni->copy()->subDays(30)->setTime(10, 0), 8000);

        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/laporan?period=bulanan')
            ->assertOk()
            ->assertViewHas('judul_chart', 'Omzet 30 Hari Terakhir')
            ->assertViewHas('chart', fn ($chart) => $chart->count() === 30
                && $chart[0]['total'] === 0
                && $chart[1]['total'] === 6000
                && $chart[29]['total'] === 4000);
    }

    public function test_persentase_metode_bayar_berjumlah_100(): void
    {
        $this->travelTo(Carbon::today()->setTime(23, 0));
        $hariIni = Carbon::today();

        $this->buatTransaksi($hariIni->copy()->setTime(10, 0), 3334, 'tunai');
        $this->buatTransaksi($hariIni->copy()->setTime(11, 0), 6666, 'qris');

        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/laporan')
            ->assertOk()
            ->assertViewHas('metode_persen', fn ($persen) => array_sum($persen) === 100
                && $persen['tunai'] === 33
                && $persen['qris'] === 67)
            ->assertViewHas('metode_jumlah', fn ($jumlah) => $jumlah['tunai'] === 1 && $jumlah['qris'] === 1);
    }

    public function test_tooltip_chart_benar_untuk_hari_dengan_dan_tanpa_transaksi(): void
    {
        $this->travelTo(Carbon::today()->setTime(23, 0));
        $hariIni = Carbon::today();

        $this->buatTransaksi($hariIni->copy()->subDays(2)->setTime(9, 0), 10000);
        $this->buatTransaksi($hariIni->copy()->subDays(2)->setTime(10, 0), 10000);

        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/laporan?period=mingguan')
            ->assertOk()
            ->assertViewHas('chart', function ($chart) {
                $terisi = $chart[4];
                $kosong = $chart[0];

                return str_contains($terisi['tooltip'], 'Rp20.000')
                    && str_contains($terisi['tooltip'], '2 trx')
                    && str_contains($terisi['tooltip'], 'rata Rp10.000')
                    && str_contains($kosong['tooltip'], 'Tidak ada transaksi');
            });
    }
}
