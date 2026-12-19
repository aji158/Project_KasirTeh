<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Member;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Promo;
use App\Models\RiwayatPoin;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberIntegrasiTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran, ?string $username = null): Pengguna
    {
        return Pengguna::create([
            'nama' => ucfirst($peran).' Integrasi',
            'username' => $username ?? ($peran.'.integrasi.'.uniqid()),
            'peran' => $peran,
            'password' => Hash::make('rahasia123'),
        ]);
    }

    private function buatMenuDenganBahan(int $harga = 5000, float $stokAwal = 10, float $butuh = 1): array
    {
        $bahan = Bahan::create([
            'nama' => 'Teh Uji '.uniqid(),
            'jenis' => 'bahan_baku',
            'satuan' => 'gelas',
            'stok' => $stokAwal,
            'stok_minimum' => 2,
        ]);

        $menu = Menu::create([
            'nama' => 'Es Teh Uji '.uniqid(),
            'kategori' => 'ES TEH',
            'harga' => $harga,
            'tersedia' => true,
        ]);

        $menu->bahan()->attach($bahan->id, ['jumlah' => $butuh]);

        return [$menu, $bahan];
    }

    public function test_daftar_mandiri_di_portal_member_berhasil_dan_normalisasi_nomor(): void
    {
        $response = $this->post('/member/daftar', [
            'nama' => 'Rina Kartika',
            'no_hp' => '+62 812-3456-7890',
        ]);

        $response->assertRedirect(route('member.index', ['no_hp' => '081234567890']));
        $response->assertSessionHas('pesan_sukses');

        $this->assertDatabaseHas('member', [
            'nama' => 'Rina Kartika',
            'no_hp' => '081234567890',
            'poin' => 0,
            'aktif' => true,
        ]);

        // Duplikat dengan format 628 harus ditolak validasi
        $this->from('/member')
            ->post('/member/daftar', [
                'nama' => 'Duplikat Rina',
                'no_hp' => '6281234567890',
            ])
            ->assertRedirect('/member')
            ->assertSessionHasErrors('no_hp');

        $this->assertSame(1, Member::count());
        $this->assertGuest();
    }

    public function test_daftar_mandiri_menolak_input_tidak_valid_dengan_pesan_indonesia(): void
    {
        $this->from('/member')
            ->post('/member/daftar', [
                'nama' => '',
                'no_hp' => 'abc123',
            ])
            ->assertRedirect('/member')
            ->assertSessionHasErrors(['nama', 'no_hp']);
    }

    public function test_kasir_dapat_cari_member_dan_daftar_kilat(): void
    {
        $kasir = $this->buatPengguna('kasir');

        // Nomor belum terdaftar -> 404 dengan no_hp ternormalisasi
        $this->actingAs($kasir)
            ->getJson('/kasir/member/cari?no_hp='.urlencode('+62 813-1111-2222'))
            ->assertStatus(404)
            ->assertJson([
                'status' => 'tidak_ditemukan',
                'no_hp' => '081311112222',
            ]);

        // Daftar kilat -> 201
        $daftar = $this->actingAs($kasir)
            ->postJson('/kasir/member/daftar', [
                'nama' => 'Agus Pratama',
                'no_hp' => '62 813-1111-2222',
            ])
            ->assertCreated()
            ->assertJsonPath('member.nama', 'Agus Pratama')
            ->assertJsonPath('member.no_hp', '081311112222')
            ->assertJsonPath('member.poin', 0);

        $memberId = $daftar->json('member.id');

        // Cari ulang dengan format 08 + spasi -> 200 ditemukan
        $this->actingAs($kasir)
            ->getJson('/kasir/member/cari?no_hp='.urlencode('0813 1111 2222'))
            ->assertOk()
            ->assertJson([
                'status' => 'ditemukan',
                'member' => [
                    'id' => $memberId,
                    'nama' => 'Agus Pratama',
                    'no_hp' => '081311112222',
                    'poin' => 0,
                ],
            ]);

        // Daftar kilat duplikat -> 422
        $this->actingAs($kasir)
            ->postJson('/kasir/member/daftar', [
                'nama' => 'Agus Lain',
                'no_hp' => '0813-1111-2222',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('no_hp');

        // Cari member nonaktif -> 422
        Member::whereKey($memberId)->update(['aktif' => false]);
        $this->actingAs($kasir)
            ->getJson('/kasir/member/cari?no_hp=081311112222')
            ->assertStatus(422)
            ->assertJson(['status' => 'nonaktif']);
    }

    public function test_transaksi_dengan_member_aktif_menambah_poin_dan_mencatat_riwayat(): void
    {
        $kasir = $this->buatPengguna('kasir');
        [$menu] = $this->buatMenuDenganBahan(5000, 20, 1);

        $promo = Promo::create([
            'nama' => 'Potongan 2000',
            'jenis' => 'nominal',
            'nilai' => 2000,
            'aktif' => true,
        ]);

        $member = Member::create([
            'nama' => 'Sari Wulandari',
            'no_hp' => '081512345678',
            'poin' => 4,
            'aktif' => true,
        ]);

        // 3 x 5000 = 15000 - diskon 2000 = total_bayar 13000 -> intdiv(13000, 3000) = 4 poin
        $response = $this->actingAs($kasir)->postJson('/kasir/transaksi', [
            'keranjang' => [
                ['menu_id' => $menu->id, 'jumlah' => 3],
            ],
            'promo_id' => $promo->id,
            'member_id' => $member->id,
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar' => 15000,
        ]);

        $response->assertOk()
            ->assertJsonPath('poin_didapat', 4)
            ->assertJsonPath('transaksi.member_id', $member->id)
            ->assertJsonPath('transaksi.member.poin', 8);

        $member->refresh();
        $this->assertSame(8, $member->poin);

        $transaksiId = $response->json('transaksi.id');
        $this->assertDatabaseHas('riwayat_poin', [
            'member_id' => $member->id,
            'transaksi_id' => $transaksiId,
            'jenis' => 'masuk',
            'jumlah_poin' => 4,
            'poin_sebelum' => 4,
            'poin_sesudah' => 8,
        ]);
    }

    public function test_transaksi_gagal_stok_kurang_tidak_mengubah_poin_maupun_riwayat(): void
    {
        $kasir = $this->buatPengguna('kasir');
        [$menu, $bahan] = $this->buatMenuDenganBahan(6000, 1, 2); // stok 1, butuh 2 -> gagal

        $member = Member::create([
            'nama' => 'Dedi Kurniawan',
            'no_hp' => '081677778888',
            'poin' => 10,
            'aktif' => true,
        ]);

        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [
                    ['menu_id' => $menu->id, 'jumlah' => 1],
                ],
                'member_id' => $member->id,
                'metode_pembayaran' => 'qris',
            ])
            ->assertStatus(422);

        $member->refresh();
        $bahan->refresh();

        $this->assertSame(10, $member->poin);
        $this->assertSame(1.0, (float) $bahan->stok);
        $this->assertSame(0, Transaksi::count());
        $this->assertSame(0, RiwayatPoin::count());
    }

    public function test_transaksi_dengan_member_nonaktif_ditolak_tanpa_mutasi(): void
    {
        $kasir = $this->buatPengguna('kasir');
        [$menu, $bahan] = $this->buatMenuDenganBahan(6000, 10, 1);

        $member = Member::create([
            'nama' => 'Nonaktif Uji',
            'no_hp' => '081799990000',
            'poin' => 5,
            'aktif' => false,
        ]);

        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [
                    ['menu_id' => $menu->id, 'jumlah' => 1],
                ],
                'member_id' => $member->id,
                'metode_pembayaran' => 'qris',
            ])
            ->assertStatus(422);

        $member->refresh();
        $bahan->refresh();

        $this->assertSame(5, $member->poin);
        $this->assertSame(10.0, (float) $bahan->stok);
        $this->assertSame(0, Transaksi::count());
        $this->assertSame(0, RiwayatPoin::count());
    }

    public function test_transaksi_tamu_tanpa_member_tetap_berjalan_normal(): void
    {
        $kasir = $this->buatPengguna('kasir');
        [$menu, $bahan] = $this->buatMenuDenganBahan(5000, 10, 1);

        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [
                    ['menu_id' => $menu->id, 'jumlah' => 2],
                ],
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 10000,
            ])
            ->assertOk()
            ->assertJsonPath('poin_didapat', 0)
            ->assertJsonPath('transaksi.member_id', null);

        $bahan->refresh();
        $this->assertSame(8.0, (float) $bahan->stok);
        $this->assertSame(1, Transaksi::count());
        $this->assertSame(0, RiwayatPoin::count());
    }

    public function test_admin_dapat_mengakses_dan_toggle_status_member_sedangkan_kasir_dan_tamu_ditolak(): void
    {
        $admin = $this->buatPengguna('admin');
        $kasir = $this->buatPengguna('kasir');
        $member = Member::create([
            'nama' => 'Hendra Wijaya',
            'no_hp' => '081800009999',
            'poin' => 25,
            'aktif' => true,
        ]);

        // Tamu -> redirect login
        $this->get('/admin/member')->assertRedirect(route('login'));
        $this->post("/admin/member/{$member->id}/toggle")->assertRedirect(route('login'));

        // Kasir -> redirect ke kasir.pos
        $this->actingAs($kasir)->get('/admin/member')->assertRedirect(route('kasir.pos'));
        $this->actingAs($kasir)->post("/admin/member/{$member->id}/toggle")->assertRedirect(route('kasir.pos'));

        // Admin -> 200, tampil nama & poin
        $this->actingAs($admin)
            ->get('/admin/member')
            ->assertOk()
            ->assertSee('Kelola Member')
            ->assertSee('Hendra Wijaya')
            ->assertSee('081800009999')
            ->assertSee('25 poin');

        // Admin toggle nonaktif
        $this->actingAs($admin)
            ->post("/admin/member/{$member->id}/toggle")
            ->assertRedirect(route('admin.member'));

        $member->refresh();
        $this->assertFalse($member->aktif);

        // Admin toggle aktif kembali
        $this->actingAs($admin)
            ->post("/admin/member/{$member->id}/toggle")
            ->assertRedirect(route('admin.member'));

        $member->refresh();
        $this->assertTrue($member->aktif);
    }
}
