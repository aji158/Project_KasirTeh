<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuAdminUploadTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin Uji',
            'username' => 'admin_uji',
            'password' => bcrypt('rahasia123'),
            'peran' => 'admin',
            'aktif' => true,
        ]);
    }

    private function buatMenu(): Menu
    {
        return Menu::create([
            'nama' => 'Basreng Pedas',
            'kategori' => 'KLETIKAN',
            'harga' => 2000,
            'tersedia' => true,
            'terlaris' => false,
        ]);
    }

    private function buatPngValid(string $nama = 'basreng.png'): UploadedFile
    {
        $png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($nama, $png1x1);
    }

    public function test_upload_gambar_menu_valid_berhasil(): void
    {
        Storage::fake('public');
        $admin = $this->buatAdmin();
        $menu = $this->buatMenu();

        $response = $this->actingAs($admin)->put(route('admin.menu.update', $menu), [
            'nama' => $menu->nama,
            'kategori' => $menu->kategori,
            'harga' => $menu->harga,
            'tersedia' => '1',
            'terlaris' => '0',
            'gambar' => $this->buatPngValid(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('pesan_sukses');

        $menu->refresh();
        $this->assertNotNull($menu->gambar);
        Storage::disk('public')->assertExists($menu->gambar);
    }

    public function test_upload_gambar_lebih_dari_2mb_menampilkan_error_bahasa_indonesia(): void
    {
        Storage::fake('public');
        $admin = $this->buatAdmin();
        $menu = $this->buatMenu();

        $pngBesar = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
            . str_repeat("\0", 2_200_000);

        $response = $this->actingAs($admin)
            ->from(route('admin.menu'))
            ->put(route('admin.menu.update', $menu), [
                'nama' => $menu->nama,
                'kategori' => $menu->kategori,
                'harga' => $menu->harga,
                'tersedia' => '1',
                'terlaris' => '0',
                'gambar' => UploadedFile::fake()->createWithContent('basreng-besar.png', $pngBesar),
            ]);

        $response->assertRedirect(route('admin.menu'));
        $response->assertSessionHasErrors([
            'gambar' => 'Ukuran gambar maksimal 2 MB.',
        ]);
        $this->assertNull($menu->fresh()->gambar);
    }

    public function test_upload_file_bukan_gambar_ditolak_dengan_pesan_jelas(): void
    {
        Storage::fake('public');
        $admin = $this->buatAdmin();
        $menu = $this->buatMenu();

        $response = $this->actingAs($admin)
            ->from(route('admin.menu'))
            ->put(route('admin.menu.update', $menu), [
                'nama' => $menu->nama,
                'kategori' => $menu->kategori,
                'harga' => $menu->harga,
                'tersedia' => '1',
                'terlaris' => '0',
                'gambar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]);

        $response->assertRedirect(route('admin.menu'));
        $response->assertSessionHasErrors([
            'gambar' => 'File gambar harus berformat JPG, JPEG, PNG, atau WEBP.',
        ]);
        $this->assertNull($menu->fresh()->gambar);
    }

    public function test_halaman_admin_menu_menampilkan_alert_error_validasi(): void
    {
        Storage::fake('public');
        $admin = $this->buatAdmin();
        $menu = $this->buatMenu();

        $response = $this->actingAs($admin)
            ->followingRedirects()
            ->from(route('admin.menu'))
            ->put(route('admin.menu.update', $menu), [
                'nama' => $menu->nama,
                'kategori' => $menu->kategori,
                'harga' => $menu->harga,
                'tersedia' => '1',
                'terlaris' => '0',
                'gambar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]);

        $response->assertOk();
        $response->assertSee('Gagal menyimpan menu:');
        $response->assertSee('File gambar harus berformat JPG, JPEG, PNG, atau WEBP.');
    }
}
