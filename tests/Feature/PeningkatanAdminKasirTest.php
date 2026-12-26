<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeningkatanAdminKasirTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran, ?string $username = null): Pengguna
    {
        return Pengguna::create([
            'nama' => ucfirst($peran).' Uji',
            'username' => $username ?? ($peran.'.uji.'.uniqid()),
            'peran' => $peran,
            'password' => Hash::make('rahasia123'),
            'aktif' => true,
        ]);
    }

    private function buatTransaksi(Pengguna $kasir, Carbon $waktu, int $total, string $invoice): void
    {
        $trx = Transaksi::create([
            'nomor_invoice' => $invoice,
            'pengguna_id' => $kasir->id,
            'subtotal' => $total,
            'total_diskon' => 0,
            'total_bayar' => $total,
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar' => $total,
            'kembalian' => 0,
            'status' => 'lunas',
        ]);
        $trx->forceFill(['created_at' => $waktu])->save();
    }

    public function test_grafik_30_hari_memiliki_ruang_atas_di_atas_omzet_tertinggi(): void
    {
        $this->travelTo(Carbon::today()->setTime(20, 0));
        $admin = $this->buatPengguna('admin');
        $kasir = $this->buatPengguna('kasir');

        $this->buatTransaksi($kasir, Carbon::today()->subDays(5)->setTime(12, 0), 199000, 'INV-PEAK-01');
        $this->buatTransaksi($kasir, Carbon::today()->subDays(2)->setTime(14, 0), 50000, 'INV-PEAK-02');

        $this->actingAs($admin)
            ->get('/admin/laporan?period=bulanan')
            ->assertOk()
            ->assertViewHas('chart_max', 199000)
            ->assertViewHas('chart_y_max', fn ($yMax) => $yMax > 199000 && $yMax === 250000)
            ->assertViewHas('chart_hari_aktif', 2)
            ->assertSee('Area Chart')
            ->assertSee('Kalender')
            ->assertSee('Akumulasi');
    }

    public function test_admin_transaksi_dapat_difilter_berdasarkan_rentang_tanggal(): void
    {
        $admin = $this->buatPengguna('admin');
        $kasir = $this->buatPengguna('kasir');

        $this->buatTransaksi($kasir, Carbon::parse('2026-12-10 10:00:00'), 15000, 'INV-DEC-10');
        $this->buatTransaksi($kasir, Carbon::parse('2026-12-20 11:00:00'), 25000, 'INV-DEC-20');
        $this->buatTransaksi($kasir, Carbon::parse('2026-12-25 12:00:00'), 35000, 'INV-DEC-25');

        $this->actingAs($admin)
            ->get('/admin/transaksi?tanggal_dari=2026-12-15&tanggal_sampai=2026-12-22')
            ->assertOk()
            ->assertSee('INV-DEC-20')
            ->assertDontSee('INV-DEC-10')
            ->assertDontSee('INV-DEC-25')
            ->assertViewHas('ringkasan', fn ($r) => $r['jumlah'] === 1 && $r['omzet'] === 25000);

        // Jika urutan tanggal terbalik, tetap dinormalisasi otomatis
        $this->actingAs($admin)
            ->get('/admin/transaksi?tanggal_dari=2026-12-22&tanggal_sampai=2026-12-15')
            ->assertOk()
            ->assertSee('INV-DEC-20')
            ->assertViewHas('tanggalDari', '2026-12-15')
            ->assertViewHas('tanggalSampai', '2026-12-22');
    }

    public function test_kasir_dapat_cari_member_berdasarkan_nama(): void
    {
        $kasir = $this->buatPengguna('kasir');

        $m1 = Member::create(['nama' => 'Budi Santoso', 'no_hp' => '081200000001', 'poin' => 12, 'aktif' => true]);
        $m2 = Member::create(['nama' => 'Budi Hartono', 'no_hp' => '081200000002', 'poin' => 5, 'aktif' => true]);
        Member::create(['nama' => 'Citra Nonaktif', 'no_hp' => '081200000003', 'poin' => 3, 'aktif' => false]);

        // Cocok beberapa nama -> status daftar
        $this->actingAs($kasir)
            ->getJson('/kasir/member/cari?q=Budi')
            ->assertOk()
            ->assertJsonPath('status', 'daftar')
            ->assertJsonCount(2, 'members');

        // Cocok satu nama spesifik -> status ditemukan
        $this->actingAs($kasir)
            ->getJson('/kasir/member/cari?q=Santoso')
            ->assertOk()
            ->assertJsonPath('status', 'ditemukan')
            ->assertJsonPath('member.id', $m1->id)
            ->assertJsonPath('member.nama', 'Budi Santoso');

        // Nama hanya cocok member nonaktif -> 422 nonaktif
        $this->actingAs($kasir)
            ->getJson('/kasir/member/cari?q=Citra')
            ->assertStatus(422)
            ->assertJsonPath('status', 'nonaktif');

        // Nama tidak ada -> 404 tidak_ditemukan
        $this->actingAs($kasir)
            ->getJson('/kasir/member/cari?q=ZakiTidakAda')
            ->assertStatus(404)
            ->assertJsonPath('status', 'tidak_ditemukan');

        $this->assertSame(5, $m2->poin);
    }

    public function test_tab_kinerja_kasir_menghitung_tunai_qris_dan_batal_per_kasir(): void
    {
        $this->travelTo(Carbon::today()->setTime(20, 0));
        $admin = $this->buatPengguna('admin');
        $kasirA = $this->buatPengguna('kasir', 'kasir.a');
        $kasirA->update(['nama' => 'Kasir Andi']);
        $kasirB = $this->buatPengguna('kasir', 'kasir.b');
        $kasirB->update(['nama' => 'Kasir Bela']);

        $this->buatTransaksi($kasirA, Carbon::today()->setTime(10, 0), 20000, 'INV-KA-01');
        $qrisA = Transaksi::create([
            'nomor_invoice' => 'INV-KA-02',
            'pengguna_id' => $kasirA->id,
            'subtotal' => 15000,
            'total_diskon' => 0,
            'total_bayar' => 15000,
            'metode_pembayaran' => 'qris',
            'jumlah_dibayar' => 15000,
            'kembalian' => 0,
            'status' => 'lunas',
        ]);
        $qrisA->forceFill(['created_at' => Carbon::today()->setTime(11, 0)])->save();

        $batalB = Transaksi::create([
            'nomor_invoice' => 'INV-KB-01',
            'pengguna_id' => $kasirB->id,
            'subtotal' => 10000,
            'total_diskon' => 0,
            'total_bayar' => 10000,
            'metode_pembayaran' => 'qris',
            'status' => 'batal',
        ]);
        $batalB->forceFill(['created_at' => Carbon::today()->setTime(12, 0)])->save();

        $this->actingAs($admin)
            ->get('/admin/laporan?period=harian&tab=kasir')
            ->assertOk()
            ->assertSee('Rekap Per Kasir')
            ->assertSee('Kasir Andi')
            ->assertSee('Kasir Bela')
            ->assertViewHas('kinerja_kasir', function ($list) use ($kasirA, $kasirB) {
                $a = $list->firstWhere('id', $kasirA->id);
                $b = $list->firstWhere('id', $kasirB->id);

                return $a && $a['omzet'] === 35000 && $a['tunai'] === 20000 && $a['qris'] === 15000 && $a['jumlah_lunas'] === 2
                    && $b && $b['omzet'] === 0 && $b['jumlah_batal'] === 1;
            });

        // Filter transaksi berdasarkan kasir_id
        $this->actingAs($admin)
            ->get('/admin/transaksi?kasir_id='.$kasirA->id)
            ->assertOk()
            ->assertSee('INV-KA-01')
            ->assertSee('INV-KA-02')
            ->assertDontSee('INV-KB-01');
    }
}
