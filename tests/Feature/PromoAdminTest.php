<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PromoAdminTest extends TestCase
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

    public function test_hanya_admin_yang_bisa_membuka_halaman_promo(): void
    {
        $this->actingAs($this->pengguna('kasir'))
            ->get('/admin/promo')
            ->assertRedirect();

        $this->actingAs($this->pengguna('admin'))
            ->get('/admin/promo')
            ->assertOk()
            ->assertSee('Kelola Promo');
    }
}
