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
            'kategori' => 'ES TEH',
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
}
