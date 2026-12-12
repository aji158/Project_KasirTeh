<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Promo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PromoJenisTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(string $peran): Pengguna
    {
        return Pengguna::create([
            'nama'     => ucfirst($peran),
            'username' => $peran.'.uji',
            'peran'    => $peran,
            'password' => Hash::make('rahasia123'),
        ]);
    }

    private function menu(string $nama = 'Teh Tarik'): Menu
    {
        return Menu::create([
            'nama'     => $nama,
            'kategori' => 'ES TEH',
            'harga'    => 8000,
            'tersedia' => true,
        ]);
    }

    private function sebagaiAdmin(): static
    {
        return $this->actingAs($this->pengguna('admin'));
    }

    public function test_store_persentase_berhasil(): void
    {
        $this->sebagaiAdmin()
            ->post('/admin/promo', [
                'nama' => 'Diskon 10%',
                'jenis' => 'persentase',
                'nilai' => 10,
                'aktif' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('promo', ['nama' => 'Diskon 10%', 'jenis' => 'persentase', 'nilai' => 10]);
    }

    public function test_store_nominal_berhasil(): void
    {
        $this->sebagaiAdmin()
            ->post('/admin/promo', [
                'nama' => 'Potongan 5000',
                'jenis' => 'nominal',
                'nilai' => 5000,
                'aktif' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('promo', ['nama' => 'Potongan 5000', 'jenis' => 'nominal', 'nilai' => 5000]);
    }

    public function test_store_gratis_item_tanpa_nilai_berhasil(): void
    {
        $menu = $this->menu();

        $this->sebagaiAdmin()
            ->post('/admin/promo', [
                'nama' => 'Gratis Teh Tarik',
                'jenis' => 'gratis_item',
                'menu_gratis_id' => $menu->id,
                'min_jumlah_item' => 5,
                'aktif' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('promo', [
            'nama' => 'Gratis Teh Tarik',
            'jenis' => 'gratis_item',
            'menu_gratis_id' => $menu->id,
            'min_jumlah_item' => 5,
        ]);
    }

    public function test_update_ketiga_jenis_berhasil(): void
    {
        $menu = $this->menu();
        $this->actingAs($this->pengguna('admin'));
        $persentase = Promo::create(['nama' => 'A', 'jenis' => 'persentase', 'nilai' => 5, 'aktif' => true]);
        $nominal = Promo::create(['nama' => 'B', 'jenis' => 'nominal', 'nilai' => 1000, 'aktif' => true]);
        $gratis = Promo::create([
            'nama' => 'C', 'jenis' => 'gratis_item', 'nilai' => 0,
            'menu_gratis_id' => $menu->id, 'min_jumlah_item' => 3, 'aktif' => true,
        ]);

        $this->put("/admin/promo/{$persentase->id}", [
                'nama' => 'A2', 'jenis' => 'persentase', 'nilai' => 20, 'aktif' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('promo', ['id' => $persentase->id, 'nama' => 'A2', 'nilai' => 20]);

        $this->put("/admin/promo/{$nominal->id}", [
                'nama' => 'B2', 'jenis' => 'nominal', 'nilai' => 2000, 'aktif' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('promo', ['id' => $nominal->id, 'nama' => 'B2', 'nilai' => 2000]);

        $this->put("/admin/promo/{$gratis->id}", [
                'nama' => 'C2', 'jenis' => 'gratis_item',
                'menu_gratis_id' => $menu->id, 'min_jumlah_item' => 7, 'aktif' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('promo', ['id' => $gratis->id, 'nama' => 'C2', 'min_jumlah_item' => 7]);
    }

    public function test_persentase_lebih_dari_100_ditolak(): void
    {
        $this->sebagaiAdmin()
            ->post('/admin/promo', [
                'nama' => 'Salah', 'jenis' => 'persentase', 'nilai' => 150, 'aktif' => 1,
            ])
            ->assertSessionHasErrors('nilai');

        $this->assertStringContainsString('Nilai promo', session('errors')->first('nilai'));
        $this->assertDatabaseMissing('promo', ['nama' => 'Salah']);
    }

    public function test_nominal_nol_ditolak(): void
    {
        $this->sebagaiAdmin()
            ->post('/admin/promo', [
                'nama' => 'Salah', 'jenis' => 'nominal', 'nilai' => 0, 'aktif' => 1,
            ])
            ->assertSessionHasErrors('nilai');

        $this->assertStringContainsString('Nilai promo', session('errors')->first('nilai'));
    }

    public function test_gratis_item_tanpa_menu_dan_minimal_item_ditolak(): void
    {
        $this->sebagaiAdmin()
            ->post('/admin/promo', [
                'nama' => 'Salah', 'jenis' => 'gratis_item', 'aktif' => 1,
            ])
            ->assertSessionHasErrors(['menu_gratis_id', 'min_jumlah_item']);

        $this->assertStringContainsString('Menu gratis', session('errors')->first('menu_gratis_id'));
        $this->assertStringContainsString('Minimal jumlah item', session('errors')->first('min_jumlah_item'));
    }

    public function test_update_gratis_item_tanpa_menu_ditolak(): void
    {
        $menu = $this->menu();
        $promo = Promo::create([
            'nama' => 'C', 'jenis' => 'gratis_item', 'nilai' => 0,
            'menu_gratis_id' => $menu->id, 'min_jumlah_item' => 3, 'aktif' => true,
        ]);

        $this->sebagaiAdmin()
            ->put("/admin/promo/{$promo->id}", [
                'nama' => 'C2', 'jenis' => 'gratis_item', 'min_jumlah_item' => 3, 'aktif' => 1,
            ])
            ->assertSessionHasErrors('menu_gratis_id');

        $this->assertDatabaseHas('promo', ['id' => $promo->id, 'nama' => 'C']);
    }
}
