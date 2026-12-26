<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Promo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran): Pengguna
    {
        return Pengguna::create([
            'nama' => ucfirst($peran).' Uji',
            'username' => $peran.'.landing',
            'peran' => $peran,
            'password' => Hash::make('rahasia123'),
        ]);
    }

    public function test_halaman_landing_dapat_diakses_tamu_kasir_dan_admin(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('3 Berkah Esteh')
            ->assertSee('Baru, Banyon, Pendowoharjo, Kec. Sewon, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55185')
            ->assertDontSee('Cabang Kletikan')
            ->assertDontSee('Cabang Desa')
            ->assertSee(route('login'), false);

        $kasir = $this->buatPengguna('kasir');
        $this->actingAs($kasir)
            ->get('/')
            ->assertOk()
            ->assertSee(route('kasir.pos'), false)
            ->assertDontSee('Login Karyawan');

        $admin = $this->buatPengguna('admin');
        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee(route('admin.laporan'), false)
            ->assertDontSee('Login Karyawan');
    }

    public function test_menampilkan_menu_tersedia_dan_menyembunyikan_menu_tidak_tersedia(): void
    {
        Menu::create([
            'nama' => 'Es Teh Terlaris',
            'kategori' => 'TEA SERIES',
            'harga' => 5000,
            'terlaris' => true,
            'tersedia' => true,
        ]);

        Menu::create([
            'nama' => 'Kletikan Biasa',
            'kategori' => 'KLETIKAN',
            'harga' => 10000,
            'terlaris' => false,
            'tersedia' => true,
        ]);

        Menu::create([
            'nama' => 'Susu Habis',
            'kategori' => 'SUSU',
            'harga' => 8000,
            'terlaris' => false,
            'tersedia' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Es Teh Terlaris', 'Kletikan Biasa'])
            ->assertSee('Rp5.000')
            ->assertSee('Terlaris')
            ->assertDontSee('Susu Habis');
    }

    public function test_menampilkan_promo_aktif_hari_ini_dan_menyembunyikan_nonaktif_atau_kedaluwarsa(): void
    {
        $hariIni = Carbon::today();

        Promo::create([
            'nama' => 'Promo Tanpa Batas',
            'jenis' => 'persentase',
            'nilai' => 10,
            'berlaku_dari' => null,
            'berlaku_hingga' => null,
            'aktif' => true,
        ]);

        Promo::create([
            'nama' => 'Promo Hari Ini',
            'jenis' => 'nominal',
            'nilai' => 2000,
            'berlaku_dari' => $hariIni->copy()->subDay(),
            'berlaku_hingga' => $hariIni->copy()->addDay(),
            'aktif' => true,
        ]);

        Promo::create([
            'nama' => 'Promo Nonaktif',
            'jenis' => 'nominal',
            'nilai' => 3000,
            'berlaku_dari' => null,
            'berlaku_hingga' => null,
            'aktif' => false,
        ]);

        Promo::create([
            'nama' => 'Promo Kedaluwarsa',
            'jenis' => 'persentase',
            'nilai' => 15,
            'berlaku_dari' => $hariIni->copy()->subDays(5),
            'berlaku_hingga' => $hariIni->copy()->subDay(),
            'aktif' => true,
        ]);

        Promo::create([
            'nama' => 'Promo Belum Mulai',
            'jenis' => 'nominal',
            'nilai' => 1500,
            'berlaku_dari' => $hariIni->copy()->addDay(),
            'berlaku_hingga' => $hariIni->copy()->addDays(5),
            'aktif' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Promo Tanpa Batas')
            ->assertSee('Promo Hari Ini')
            ->assertDontSee('Promo Nonaktif')
            ->assertDontSee('Promo Kedaluwarsa')
            ->assertDontSee('Promo Belum Mulai');
    }

    public function test_menampilkan_empty_state_saat_tidak_ada_promo_aktif(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada promo aktif hari ini');
    }

    public function test_menu_katalog_seeder_mengisi_35_menu_dalam_7_kategori_secara_idempoten(): void
    {
        $this->seed(\Database\Seeders\MenuKatalogSeeder::class);
        $this->seed(\Database\Seeders\MenuKatalogSeeder::class);

        $this->assertSame(35, Menu::count());
        $this->assertSame(0, Menu::where('kategori', 'TEH RACIK')->count());
        $this->assertSame(9, Menu::where('kategori', 'TEA SERIES')->count());
        $this->assertSame(3, Menu::where('kategori', 'SIGNATURE')->count());
        $this->assertSame(4, Menu::where('kategori', 'MACCHIATO')->count());
        $this->assertSame(4, Menu::where('kategori', 'FRUIT SERIES')->count());
        $this->assertSame(6, Menu::where('kategori', 'KLETIKAN')->count());
        $this->assertSame(9, Menu::where('kategori', 'SNACK')->count());
    }

    public function test_hapus_menu_yang_tercatat_di_detail_transaksi_menjaga_riwayat(): void
    {
        $kasir = $this->buatPengguna('kasir');

        $menu = Menu::create([
            'nama' => 'Menu Lama Uji',
            'kategori' => 'TEA SERIES',
            'harga' => 4000,
            'tersedia' => true,
        ]);

        $transaksi = \App\Models\Transaksi::create([
            'nomor_invoice' => 'INV-261225-999',
            'pengguna_id' => $kasir->id,
            'subtotal' => 8000,
            'total_diskon' => 0,
            'total_bayar' => 8000,
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar' => 10000,
            'kembalian' => 2000,
            'status' => 'lunas',
        ]);

        $detail = \App\Models\DetailTransaksi::create([
            'transaksi_id' => $transaksi->id,
            'menu_id' => $menu->id,
            'nama_menu' => $menu->nama,
            'harga_satuan' => 4000,
            'jumlah' => 2,
            'subtotal' => 8000,
        ]);

        $menu->delete();

        $this->assertDatabaseMissing('menu', ['id' => $menu->id]);
        $this->assertDatabaseHas('detail_transaksi', [
            'id' => $detail->id,
            'menu_id' => null,
            'nama_menu' => 'Menu Lama Uji',
            'subtotal' => 8000,
        ]);
    }
}
