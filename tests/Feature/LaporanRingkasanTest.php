<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Pengguna;
use App\Models\Promo;
use App\Models\Transaksi;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaporanRingkasanTest extends TestCase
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

    private function buatTransaksi(CarbonInterface $waktu, int $total, string $metode = 'tunai', ?int $promoId = null, int $diskon = 0): void
    {
        $this->kasir ??= $this->pengguna('kasir');

        $transaksi = Transaksi::create([
            'nomor_invoice' => 'INV-'.uniqid(),
            'pengguna_id' => $this->kasir->id,
            'promo_id' => $promoId,
            'subtotal' => $total + $diskon,
            'total_diskon' => $diskon,
            'total_bayar' => $total,
            'metode_pembayaran' => $metode,
            'jumlah_dibayar' => $total,
            'kembalian' => 0,
            'status' => 'lunas',
        ]);

        $transaksi->forceFill(['created_at' => $waktu])->save();
    }

    private function buatBahan(string $nama, float $stok, float $min): void
    {
        Bahan::create([
            'nama' => $nama,
            'jenis' => 'bahan_baku',
            'satuan' => 'gr',
            'stok' => $stok,
            'stok_minimum' => $min,
        ]);
    }

    public function test_selisih_omzet_dibanding_kemarin(): void
    {
        $this->travelTo(Carbon::today()->setTime(23, 0));

        $this->buatTransaksi(Carbon::today()->setTime(10, 0), 12000);
        $this->buatTransaksi(Carbon::yesterday()->setTime(10, 0), 10000);

        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/laporan')
            ->assertOk()
            ->assertViewHas('banding', fn ($b) => $b['omzet']['arah'] === 'naik' && $b['omzet']['teks'] === 'naik 20%');
    }

    public function test_periode_sebelumnya_kosong_ditandai_baru(): void
    {
        $this->travelTo(Carbon::today()->setTime(23, 0));

        $this->buatTransaksi(Carbon::today()->setTime(10, 0), 5000);

        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/laporan')
            ->assertOk()
            ->assertViewHas('banding', fn ($b) => $b['omzet'] === ['arah' => 'baru', 'teks' => 'baru']);
    }

    public function test_jam_tersibuk_dan_rentang_jam(): void
    {
        $this->travelTo(Carbon::today()->setTime(23, 0));

        $this->buatTransaksi(Carbon::today()->setTime(10, 5), 5000);
        $this->buatTransaksi(Carbon::today()->setTime(10, 30), 6000);
        $this->buatTransaksi(Carbon::today()->setTime(15, 0), 7000);

        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/laporan')
            ->assertOk()
            ->assertViewHas('jam_tersibuk', 10)
            ->assertViewHas('jam', fn ($jam) => $jam->count() === 6
                && $jam->first()['label'] === '10'
                && $jam->first()['jumlah'] === 2
                && $jam->last()['label'] === '15');
    }

    public function test_stok_menipis_hanya_yang_di_bawah_minimum(): void
    {
        $this->buatBahan('Serbuk Matcha', 5, 10);
        $this->buatBahan('Gula', 50, 10);

        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/laporan')
            ->assertOk()
            ->assertViewHas('stok_menipis', fn ($stok) => $stok->count() === 1
                && $stok->first()->nama === 'Serbuk Matcha')
            ->assertSee('Kelola stok');
    }

    public function test_pemakaian_promo_dihitung_dari_transaksi_berpromo(): void
    {
        $this->travelTo(Carbon::today()->setTime(23, 0));

        $promo = Promo::create([
            'nama' => 'Diskon Uji', 'jenis' => 'persentase', 'nilai' => 10, 'aktif' => true,
        ]);

        $this->buatTransaksi(Carbon::today()->setTime(10, 0), 9000, 'tunai', $promo->id, 1000);
        $this->buatTransaksi(Carbon::today()->setTime(11, 0), 5000);

        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/laporan')
            ->assertOk()
            ->assertViewHas('promo_jumlah', 1)
            ->assertViewHas('promo_diskon', 1000);
    }

    public function test_ringkasan_aman_tanpa_transaksi(): void
    {
        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/laporan')
            ->assertOk()
            ->assertViewHas('ringkasan', 'Belum ada transaksi pada periode ini.')
            ->assertViewHas('banding', fn ($b) => $b['omzet']['arah'] === 'sama')
            ->assertSee('Semua stok aman');
    }
}
