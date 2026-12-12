<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Promo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PromoTanpaTanggalTest extends TestCase
{
    use RefreshDatabase;

    private function kasir(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Kasir', 'username' => 'kasir.uji', 'peran' => 'kasir',
            'password' => Hash::make('rahasia123'),
        ]);
    }

    public function test_promo_tanpa_tanggal_muncul_di_daftar_promo_kasir(): void
    {
        Promo::create([
            'nama' => 'Promo Abadi', 'jenis' => 'nominal', 'nilai' => 1000,
            'berlaku_dari' => null, 'berlaku_hingga' => null, 'aktif' => true,
        ]);

        $this->actingAs($this->kasir())
            ->get('/kasir/promos')
            ->assertOk()
            ->assertJsonFragment(['nama' => 'Promo Abadi']);
    }

    public function test_transaksi_dengan_promo_tanpa_tanggal_diterima(): void
    {
        $bahan = Bahan::create([
            'nama' => 'Gula', 'jenis' => 'bahan_baku', 'satuan' => 'gram',
            'stok' => 1000, 'stok_minimum' => 10,
        ]);
        $menu = Menu::create([
            'nama' => 'Es Teh', 'kategori' => 'ES TEH', 'harga' => 5000, 'tersedia' => true,
        ]);
        $menu->bahan()->attach($bahan->id, ['jumlah' => 10]);

        $promo = Promo::create([
            'nama' => 'Promo Abadi', 'jenis' => 'nominal', 'nilai' => 1000,
            'berlaku_dari' => null, 'berlaku_hingga' => null, 'aktif' => true,
        ]);

        $this->actingAs($this->kasir())
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 1]],
                'promo_id' => $promo->id,
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 4000,
            ])
            ->assertOk();
    }
}
