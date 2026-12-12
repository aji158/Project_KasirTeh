<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KasirAdminTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(string $peran, bool $aktif = true, string $username = ''): Pengguna
    {
        return Pengguna::create([
            'nama'     => ucfirst($peran),
            'username' => $username ?: $peran.'.uji',
            'peran'    => $peran,
            'password' => Hash::make('rahasia123'),
            'aktif'    => $aktif,
        ]);
    }

    private function sebagaiAdmin(): static
    {
        return $this->actingAs($this->pengguna('admin'));
    }

    public function test_kasir_tidak_bisa_membuka_kelola_akun(): void
    {
        $this->actingAs($this->pengguna('kasir'))
            ->get('/admin/akun')
            ->assertRedirect(route('kasir.pos'));

        $this->sebagaiAdmin()
            ->get('/admin/akun')
            ->assertOk()
            ->assertSee('Akun Kasir');
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $this->pengguna('kasir', false, 'kasir.mati');

        $this->post('/login', ['username' => 'kasir.mati', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('username');

        $this->assertStringContainsString('dinonaktifkan', session('errors')->first('username'));
        $this->assertGuest();
    }

    public function test_sesi_kasir_yang_dinonaktifkan_diputus(): void
    {
        $kasir = $this->pengguna('kasir');
        $this->actingAs($kasir);

        $kasir->update(['aktif' => false]);

        $this->get('/kasir')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_admin_menambah_kasir(): void
    {
        $this->sebagaiAdmin()
            ->post('/admin/akun/kasir', [
                'nama' => 'Kasir Baru',
                'username' => 'kasir.baru',
                'password' => 'rahasia123',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $kasir = Pengguna::where('username', 'kasir.baru')->firstOrFail();
        $this->assertSame('kasir', $kasir->peran);
        $this->assertTrue($kasir->aktif);
        $this->assertTrue(Hash::check('rahasia123', $kasir->password));
    }

    public function test_admin_mengubah_nama_kasir(): void
    {
        $kasir = $this->pengguna('kasir');

        $this->sebagaiAdmin()
            ->put("/admin/akun/kasir/{$kasir->id}", ['nama' => 'Nama Baru'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $kasir->fresh()->nama);
    }

    public function test_admin_mereset_password_kasir(): void
    {
        $kasir = $this->pengguna('kasir');

        $this->sebagaiAdmin()
            ->post("/admin/akun/kasir/{$kasir->id}/reset", ['password' => 'password.baru'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('password.baru', $kasir->fresh()->password));
    }

    public function test_admin_menonaktifkan_dan_mengaktifkan_kasir(): void
    {
        $kasir = $this->pengguna('kasir');
        $this->actingAs($this->pengguna('admin'));

        $this->post("/admin/akun/kasir/{$kasir->id}/toggle")->assertRedirect();
        $this->assertFalse($kasir->fresh()->aktif);

        $this->post("/admin/akun/kasir/{$kasir->id}/toggle")->assertRedirect();
        $this->assertTrue($kasir->fresh()->aktif);
    }

    public function test_admin_tidak_bisa_menonaktifkan_dirinya_sendiri(): void
    {
        $admin = $this->pengguna('admin');

        $this->actingAs($admin)
            ->post("/admin/akun/kasir/{$admin->id}/toggle")
            ->assertNotFound();

        $this->assertTrue($admin->fresh()->aktif);
    }

    public function test_validasi_tambah_kasir_bahasa_indonesia(): void
    {
        $this->pengguna('kasir', true, 'kasir.ada');

        $this->sebagaiAdmin()
            ->post('/admin/akun/kasir', [
                'nama' => '',
                'username' => 'kasir.ada',
                'password' => 'pendek',
            ])
            ->assertSessionHasErrors(['nama', 'username', 'password']);

        $errors = session('errors')->toArray();
        $this->assertStringContainsString('wajib diisi', $errors['nama'][0]);
        $this->assertStringContainsString('sudah dipakai', $errors['username'][0]);
        $this->assertStringContainsString('minimal 8 karakter', $errors['password'][0]);
    }
}
