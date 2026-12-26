<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\RiwayatPoin;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminShellDanLoginTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran, ?string $username = null): Pengguna
    {
        return Pengguna::create([
            'nama' => ucfirst($peran).' Shell',
            'username' => $username ?? ($peran.'.shell.'.uniqid()),
            'peran' => $peran,
            'password' => Hash::make('rahasia123'),
            'aktif' => true,
        ]);
    }

    public function test_halaman_login_tampil_dengan_form_username_password_dan_tautan_beranda(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke Sistem')
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertSee('Lihat password')
            ->assertSee(route('landing'), false)
            ->assertDontSee('Google');
    }

    public function test_login_admin_dan_kasir_tetap_redirect_sesuai_peran(): void
    {
        $this->buatPengguna('admin', 'admin.login.test');
        $this->post('/login', [
            'username' => 'admin.login.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('admin.laporan'));

        $this->post('/logout')->assertRedirect(route('login'));

        $this->buatPengguna('kasir', 'kasir.login.test');
        $this->post('/login', [
            'username' => 'kasir.login.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('kasir.pos'));
    }

    public function test_dashboard_admin_menampilkan_sidebar_terkelompok_dan_aktivitas_member(): void
    {
        $admin = $this->buatPengguna('admin');
        $kasir = $this->buatPengguna('kasir');

        $member = Member::create([
            'nama' => 'Tono Member',
            'no_hp' => '081212121212',
            'poin' => 5,
            'aktif' => true,
        ]);

        $transaksi = Transaksi::create([
            'nomor_invoice' => 'INV-261219-901',
            'pengguna_id' => $kasir->id,
            'member_id' => $member->id,
            'subtotal' => 15000,
            'total_diskon' => 0,
            'total_bayar' => 15000,
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar' => 15000,
            'kembalian' => 0,
            'status' => 'lunas',
        ]);

        RiwayatPoin::create([
            'member_id' => $member->id,
            'transaksi_id' => $transaksi->id,
            'jenis' => 'masuk',
            'jumlah_poin' => 5,
            'poin_sebelum' => 0,
            'poin_sesudah' => 5,
            'keterangan' => 'Transaksi INV-261219-901',
        ]);

        $this->actingAs($admin)
            ->get('/admin/laporan')
            ->assertOk()
            ->assertSee('OPERASIONAL')
            ->assertSee('KATALOG')
            ->assertSee('PENGGUNA &amp; LOYALITAS', false)
            ->assertSee('Dashboard Laporan')
            ->assertSee('5 Menu terlaris')
            ->assertSee('Stok menipis')
            ->assertSee('Pemakaian promo')
            ->assertSee('Aktivitas member')
            ->assertViewHas('member_transaksi', 1)
            ->assertViewHas('member_poin_masuk', 5)
            ->assertViewHas('member_aktif_total', 1);
    }

    public function test_halaman_akun_kasir_profil_admin_dan_member_terpisah_rapi(): void
    {
        $admin = $this->buatPengguna('admin');

        $this->actingAs($admin)
            ->get('/admin/akun')
            ->assertOk()
            ->assertSee('Akun Kasir')
            ->assertSee('+ Tambah Kasir')
            ->assertDontSee('Keluar dari Panel Admin');

        $this->actingAs($admin)
            ->get('/admin/akun?tab=profil')
            ->assertOk()
            ->assertSee($admin->nama)
            ->assertSee('Ganti Password')
            ->assertSee('Keluar dari Panel Admin')
            ->assertDontSee('+ Tambah Kasir');

        $this->actingAs($admin)
            ->get('/admin/member')
            ->assertOk()
            ->assertSee('Kelola Member')
            ->assertSee('PENGGUNA &amp; LOYALITAS', false);
    }

    public function test_halaman_pos_kasir_tetap_utuh_tanpa_sidebar_admin(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $menu = Menu::create([
            'nama' => 'Es Teh Manis',
            'kategori' => 'ES TEH',
            'harga' => 5000,
            'tersedia' => true,
        ]);

        $this->actingAs($kasir)
            ->get('/kasir')
            ->assertOk()
            ->assertSee('Es Teh Manis')
            ->assertSee("@click.stop=\"kurang({$menu->id})\"", false)
            ->assertDontSee('PENGGUNA &amp; LOYALITAS', false);
    }
}
