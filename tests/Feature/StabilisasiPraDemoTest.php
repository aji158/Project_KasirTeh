<?php

namespace Tests\Feature;

use App\Models\DetailTransaksi;
use App\Models\Member;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Promo;
use App\Models\RiwayatPoin;
use App\Models\Transaksi;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StabilisasiPraDemoTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran, string $username, string $nama): Pengguna
    {
        return Pengguna::create([
            'nama'     => $nama,
            'username' => $username,
            'peran'    => $peran,
            'password' => Hash::make('rahasia123'),
            'aktif'    => true,
        ]);
    }

    public function test_rate_limit_login_memblokir_percobaan_keenam(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'username' => 'tidak.ada',
                'password' => 'salah',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'username' => 'tidak.ada',
            'password' => 'salah',
        ])->assertStatus(429);
    }

    public function test_rate_limit_daftar_member_memblokir_percobaan_keenam(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->from('/member')->post('/member/daftar', [
                'nama'  => "Member Uji {$i}",
                'no_hp' => "08120000000{$i}",
            ])->assertRedirect();
        }

        $this->from('/member')->post('/member/daftar', [
            'nama'  => 'Member Uji 6',
            'no_hp' => '081200000006',
        ])->assertStatus(429);
    }

    public function test_rate_limit_portal_member_memblokir_permintaan_ke_31(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $this->get('/member')->assertOk();
        }

        $this->get('/member')->assertStatus(429);
    }

    public function test_proxy_https_memaksa_skema_https_pada_url(): void
    {
        $this->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/login')
            ->assertOk();

        $this->assertStringStartsWith('https://', route('login'));
        $this->assertStringStartsWith('https://', url('/member'));
    }

    public function test_env_production_memaksa_skema_https_pada_url(): void
    {
        config(['app.env' => 'production']);

        $this->get('/login')->assertOk();

        $this->assertStringStartsWith('https://', route('login'));
    }

    public function test_filter_tanggal_riwayat_kasir_default_hari_ini_dan_bisa_pilih_tanggal(): void
    {
        $kasir = $this->buatPengguna('kasir', 'kasir.riwayat', 'Budi Kasir');
        $kasirLain = $this->buatPengguna('kasir', 'kasir.lain', 'Siti Kasir');

        $hariIni = Carbon::today()->setTime(10, 0);
        $kemarin = Carbon::yesterday()->setTime(14, 30);

        $trxHariIni = Transaksi::create([
            'nomor_invoice'     => 'INV-HARI-001',
            'pengguna_id'       => $kasir->id,
            'subtotal'          => 5000,
            'total_diskon'      => 0,
            'total_bayar'       => 5000,
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar'    => 10000,
            'kembalian'         => 5000,
            'status'            => 'lunas',
        ]);
        $trxHariIni->forceFill(['created_at' => $hariIni, 'updated_at' => $hariIni])->save();

        $trxKemarin = Transaksi::create([
            'nomor_invoice'     => 'INV-KMRN-001',
            'pengguna_id'       => $kasir->id,
            'subtotal'          => 12000,
            'total_diskon'      => 0,
            'total_bayar'       => 12000,
            'metode_pembayaran' => 'qris',
            'status'            => 'lunas',
        ]);
        $trxKemarin->forceFill(['created_at' => $kemarin, 'updated_at' => $kemarin])->save();

        $trxKasirLain = Transaksi::create([
            'nomor_invoice'     => 'INV-LAIN-001',
            'pengguna_id'       => $kasirLain->id,
            'subtotal'          => 8000,
            'total_diskon'      => 0,
            'total_bayar'       => 8000,
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar'    => 10000,
            'kembalian'         => 2000,
            'status'            => 'lunas',
        ]);
        $trxKasirLain->forceFill(['created_at' => $kemarin, 'updated_at' => $kemarin])->save();

        // Default: hanya transaksi hari ini milik kasir yang login, filter auto-submit tanpa tombol Tampilkan
        $this->actingAs($kasir)
            ->get('/kasir/riwayat')
            ->assertOk()
            ->assertSee('#INV-HARI-001')
            ->assertDontSee('#INV-KMRN-001')
            ->assertDontSee('#INV-LAIN-001')
            ->assertSee('onchange="this.form.submit()"', false)
            ->assertDontSee('>Tampilkan<', false)
            ->assertViewHas('jumlah_hari_ini', 1)
            ->assertViewHas('total_saya', 5000)
            ->assertViewHas('adalah_hari_ini', true);

        // Filter tanggal kemarin: tampil transaksi kemarin milik kasir saja
        $this->actingAs($kasir)
            ->get('/kasir/riwayat?tanggal='.$kemarin->toDateString())
            ->assertOk()
            ->assertSee('#INV-KMRN-001')
            ->assertDontSee('#INV-HARI-001')
            ->assertDontSee('#INV-LAIN-001')
            ->assertSee('Hari Ini')
            ->assertViewHas('jumlah_hari_ini', 1)
            ->assertViewHas('total_saya', 12000)
            ->assertViewHas('adalah_hari_ini', false);

        // Format tanggal tidak valid: fallback aman ke hari ini
        $this->actingAs($kasir)
            ->get('/kasir/riwayat?tanggal=bukan-tanggal')
            ->assertOk()
            ->assertSee('#INV-HARI-001')
            ->assertViewHas('adalah_hari_ini', true);
    }

    public function test_info_member_dan_quoting_kutip_aman_di_riwayat_kasir_dan_admin(): void
    {
        $kasir = $this->buatPengguna('kasir', 'kasir.member', 'Budi Kasir');
        $admin = $this->buatPengguna('admin', 'admin.member', 'Sari Admin');

        $member = Member::create([
            'nama'  => "Rina O'Connor",
            'no_hp' => '081233334444',
            'poin'  => 10,
            'aktif' => true,
        ]);

        $menu = Menu::create([
            'nama'     => 'Teh "O" Es\'s Spesial',
            'kategori' => 'ES TEH',
            'harga'    => 10000,
            'tersedia' => true,
        ]);

        $promo = Promo::create([
            'nama'  => 'Promo "Jum\'at" Berkah',
            'jenis' => 'nominal',
            'nilai' => 2000,
            'aktif' => true,
        ]);

        $trx = Transaksi::create([
            'nomor_invoice'     => 'INV-MBR-001',
            'pengguna_id'       => $kasir->id,
            'promo_id'          => $promo->id,
            'member_id'         => $member->id,
            'subtotal'          => 10000,
            'total_diskon'      => 2000,
            'total_bayar'       => 8000,
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar'    => 10000,
            'kembalian'         => 2000,
            'status'            => 'lunas',
        ]);

        DetailTransaksi::create([
            'transaksi_id' => $trx->id,
            'menu_id'      => $menu->id,
            'nama_menu'    => $menu->nama,
            'harga_satuan' => 10000,
            'jumlah'       => 1,
            'subtotal'     => 10000,
        ]);

        // Riwayat kasir: relasi member dimuat, panel detail memuat member, @js memakai JSON.parse
        $resKasir = $this->actingAs($kasir)->get('/kasir/riwayat');
        $resKasir->assertOk()
            ->assertSee('pilihan.member.nama', false)
            ->assertSee('JSON.parse(', false);

        $koleksiKasir = $resKasir->viewData('transaksi');
        $this->assertTrue($koleksiKasir->first()->relationLoaded('member'));
        $this->assertSame("Rina O'Connor", $koleksiKasir->first()->member->nama);

        // Transaksi admin: relasi member dimuat, panel detail memuat member, @js memakai JSON.parse
        $resAdmin = $this->actingAs($admin)->get('/admin/transaksi');
        $resAdmin->assertOk()
            ->assertSee('pilihan.member.nama', false)
            ->assertSee('JSON.parse(', false);

        $paginatorAdmin = $resAdmin->viewData('transaksi');
        $this->assertTrue($paginatorAdmin->first()->relationLoaded('member'));
        $this->assertSame("Rina O'Connor", $paginatorAdmin->first()->member->nama);
    }

    public function test_modal_sukses_pos_memuat_tombol_cetak_dan_salin_struk(): void
    {
        $kasir = $this->buatPengguna('kasir', 'kasir.struk', 'Budi Kasir');

        $this->actingAs($kasir)
            ->get('/kasir')
            ->assertOk()
            ->assertSee('Cetak Struk')
            ->assertSee('Salin Struk')
            ->assertSee('struk-modal-bungkus', false)
            ->assertSee('cetakStruk()', false)
            ->assertSee('salinStruk()', false);
    }

    public function test_seeder_menambahkan_member_demo_aktif_dan_riwayat_poin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('member', [
            'no_hp' => '081234567890',
            'nama'  => 'Rina Pelanggan',
            'poin'  => 15,
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('member', [
            'no_hp' => '081298765432',
            'nama'  => 'Dimas Setia',
            'poin'  => 8,
            'aktif' => true,
        ]);
        $this->assertSame(2, RiwayatPoin::where('keterangan', 'Poin awal demo member')->count());
    }
}
