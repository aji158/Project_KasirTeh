<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Pengguna;
use App\Models\RiwayatPoin;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberPortalTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran): Pengguna
    {
        return Pengguna::create([
            'nama' => ucfirst($peran).' Portal',
            'username' => $peran.'.member.test',
            'peran' => $peran,
            'password' => Hash::make('rahasia123'),
        ]);
    }

    public function test_halaman_member_dapat_diakses_tamu_kasir_dan_admin(): void
    {
        $this->get('/member')
            ->assertOk()
            ->assertSee('Cek Poin Member')
            ->assertSee(route('login'), false);

        $kasir = $this->buatPengguna('kasir');
        $this->actingAs($kasir)
            ->get('/member')
            ->assertOk()
            ->assertSee(route('kasir.pos'), false)
            ->assertDontSee('Login Karyawan');

        $admin = $this->buatPengguna('admin');
        $this->actingAs($admin)
            ->get('/member')
            ->assertOk()
            ->assertSee(route('admin.laporan'), false)
            ->assertDontSee('Login Karyawan');
    }

    public function test_pencarian_nomor_terdaftar_dengan_normalisasi_menampilkan_nama_poin_dan_riwayat(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $member = Member::create([
            'nama' => 'Siti Rahma',
            'no_hp' => '0812-3456-7890',
            'poin' => 15,
            'aktif' => true,
        ]);

        $this->assertSame('081234567890', $member->no_hp);

        $transaksi = Transaksi::create([
            'nomor_invoice' => 'INV-261219-001',
            'pengguna_id' => $kasir->id,
            'member_id' => $member->id,
            'subtotal' => 30000,
            'total_diskon' => 0,
            'total_bayar' => 30000,
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar' => 30000,
            'kembalian' => 0,
            'status' => 'lunas',
        ]);

        RiwayatPoin::create([
            'member_id' => $member->id,
            'transaksi_id' => $transaksi->id,
            'jenis' => 'masuk',
            'jumlah_poin' => 10,
            'poin_sebelum' => 7,
            'poin_sesudah' => 17,
            'keterangan' => 'Poin belanja Cabang Desa',
        ]);

        RiwayatPoin::create([
            'member_id' => $member->id,
            'transaksi_id' => null,
            'jenis' => 'keluar',
            'jumlah_poin' => 2,
            'poin_sebelum' => 17,
            'poin_sesudah' => 15,
            'keterangan' => 'Penyesuaian penukaran',
        ]);

        $this->get('/member?no_hp='.urlencode(' 0812 3456-7890 '))
            ->assertOk()
            ->assertSee('Member Aktif')
            ->assertSee('Siti Rahma')
            ->assertSee('081234567890')
            ->assertSee('15')
            ->assertSee('Poin Masuk')
            ->assertSee('Poin Keluar')
            ->assertSee('INV-261219-001')
            ->assertSee('Poin belanja Cabang Desa')
            ->assertSee('Penyesuaian penukaran');
    }

    public function test_nomor_tidak_terdaftar_menampilkan_pesan_belum_terdaftar(): void
    {
        $this->get('/member?no_hp=0899-0000-1111')
            ->assertOk()
            ->assertSee('Nomor belum terdaftar')
            ->assertSee('089900001111')
            ->assertDontSee('Member Aktif');
    }

    public function test_nomor_kosong_menampilkan_pesan_peringatan(): void
    {
        $this->get('/member?no_hp='.urlencode(' - '))
            ->assertOk()
            ->assertSee('Nomor HP belum diisi')
            ->assertDontSee('Member Aktif');
    }

    public function test_member_nonaktif_tidak_menampilkan_saldo_aktif_maupun_riwayat(): void
    {
        $member = Member::create([
            'nama' => 'Andi Nonaktif',
            'no_hp' => '081355556666',
            'poin' => 777,
            'aktif' => false,
        ]);

        RiwayatPoin::create([
            'member_id' => $member->id,
            'transaksi_id' => null,
            'jenis' => 'masuk',
            'jumlah_poin' => 777,
            'poin_sebelum' => 0,
            'poin_sesudah' => 777,
            'keterangan' => 'Catatan Rahasia Nonaktif',
        ]);

        $this->get('/member?no_hp=0813-5555-6666')
            ->assertOk()
            ->assertSee('Keanggotaan sedang nonaktif')
            ->assertDontSee('Andi Nonaktif')
            ->assertDontSee('777')
            ->assertDontSee('Catatan Rahasia Nonaktif')
            ->assertDontSee('Member Aktif');
    }

    public function test_isolasi_akses_admin_dan_kasir_tetap_aman_setelah_akses_member(): void
    {
        Member::create([
            'nama' => 'Budi Santoso',
            'no_hp' => '081122334455',
            'poin' => 5,
            'aktif' => true,
        ]);

        // Tamu cek member tidak memperoleh sesi login kasir/admin
        $this->get('/member?no_hp=081122334455')->assertOk();
        $this->assertGuest();
        $this->get('/kasir')->assertRedirect(route('login'));
        $this->get('/admin/laporan')->assertRedirect(route('login'));

        // Kasir cek member tidak kehilangan sesi kasir dan tetap ditolak di admin
        $kasir = $this->buatPengguna('kasir');
        $this->actingAs($kasir)->get('/member?no_hp=081122334455')->assertOk();
        $this->assertAuthenticatedAs($kasir);
        $this->get('/kasir')->assertOk();
        $this->get('/admin/laporan')->assertRedirect(route('kasir.pos'));

        // Admin cek member tidak kehilangan sesi admin dan tetap ditolak di kasir
        $admin = $this->buatPengguna('admin');
        $this->actingAs($admin)->get('/member?no_hp=081122334455')->assertOk();
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin/laporan')->assertOk();
        $this->get('/kasir')->assertRedirect(route('admin.laporan'));
    }

    public function test_landing_page_menghubungkan_cek_poin_member_ke_route_member(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('member.index'), false)
            ->assertDontSee('Segera Hadir');
    }

    public function test_rumus_poin_server_dan_relasi_transaksi_member(): void
    {
        $this->assertSame(0, Member::hitungPoin(-3000));
        $this->assertSame(0, Member::hitungPoin(0));
        $this->assertSame(0, Member::hitungPoin(2999));
        $this->assertSame(1, Member::hitungPoin(3000));
        $this->assertSame(3, Member::hitungPoin(10500));

        $kasir = $this->buatPengguna('kasir');
        $member = Member::create([
            'nama' => 'Dewi Lestari',
            'no_hp' => '085566778899',
        ]);

        $transaksi = Transaksi::create([
            'nomor_invoice' => 'INV-261219-002',
            'pengguna_id' => $kasir->id,
            'member_id' => $member->id,
            'subtotal' => 9000,
            'total_diskon' => 0,
            'total_bayar' => 9000,
            'metode_pembayaran' => 'qris',
            'status' => 'lunas',
        ]);

        $this->assertTrue($transaksi->member->is($member));
        $this->assertCount(1, $member->transaksi);
    }
}
