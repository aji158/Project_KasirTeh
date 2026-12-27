<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\HadiahPoin;
use App\Models\Member;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Promo;
use App\Models\RiwayatPoin;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PenukaranPoinTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.merchant_id' => 'G123456789',
            'services.midtrans.client_key' => 'SB-Mid-client-test',
            'services.midtrans.server_key' => 'SB-Mid-server-secret-test',
            'services.midtrans.is_production' => false,
        ]);
    }

    private function buatPengguna(string $peran, ?string $username = null): Pengguna
    {
        return Pengguna::create([
            'nama' => ucfirst($peran).' Poin',
            'username' => $username ?? ($peran.'.poin.'.uniqid()),
            'peran' => $peran,
            'password' => Hash::make('rahasia123'),
            'aktif' => true,
        ]);
    }

    private function buatMenuDenganBahan(string $nama, int $harga, float $stokAwal = 20, float $butuh = 1, bool $tersedia = true): array
    {
        $bahan = Bahan::create([
            'nama' => 'Bahan '.$nama.' '.uniqid(),
            'jenis' => 'bahan_baku',
            'satuan' => 'pcs',
            'stok' => $stokAwal,
            'stok_minimum' => 2,
        ]);

        $menu = Menu::create([
            'nama' => $nama,
            'kategori' => 'ES TEH',
            'harga' => $harga,
            'tersedia' => $tersedia,
        ]);

        $menu->bahan()->attach($bahan->id, ['jumlah' => $butuh]);

        return [$menu, $bahan];
    }

    private function buatMember(int $poin = 30, string $nama = 'Rina Member', string $noHp = '081234567890'): Member
    {
        return Member::create([
            'nama' => $nama,
            'no_hp' => $noHp,
            'poin' => $poin,
            'aktif' => true,
        ]);
    }

    public function test_default_kumpulkan_dulu_tidak_memotong_poin_dan_tetap_menambah_poin(): void
    {
        $kasir = $this->buatPengguna('kasir');
        [$menu] = $this->buatMenuDenganBahan('Es Teh Original', 5000);
        $member = $this->buatMember(25);

        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 2]],
                'member_id' => $member->id,
                'mode_tukar_poin' => 'tidak',
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 10000,
            ])
            ->assertOk()
            ->assertJsonPath('poin_dipakai', 0)
            ->assertJsonPath('diskon_poin', 0)
            ->assertJsonPath('poin_didapat', 3)
            ->assertJsonPath('transaksi.total_bayar', 10000);

        $this->assertSame(28, $member->fresh()->poin);
        $this->assertSame(1, RiwayatPoin::where('member_id', $member->id)->where('jenis', 'masuk')->count());
        $this->assertSame(0, RiwayatPoin::where('member_id', $member->id)->where('jenis', 'keluar')->count());
    }

    public function test_tukar_potongan_harga_kelipatan_10_poin_dan_poin_baru_dari_sisa_bayar(): void
    {
        $kasir = $this->buatPengguna('kasir');
        [$menu] = $this->buatMenuDenganBahan('Kletikan Original', 10000);
        $member = $this->buatMember(25);

        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 1]],
                'member_id' => $member->id,
                'mode_tukar_poin' => 'potongan',
                'poin_dipakai' => 20,
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 5000,
            ])
            ->assertOk()
            ->assertJsonPath('poin_dipakai', 20)
            ->assertJsonPath('diskon_poin', 6000)
            ->assertJsonPath('poin_didapat', 1)
            ->assertJsonPath('transaksi.total_diskon', 6000)
            ->assertJsonPath('transaksi.total_bayar', 4000)
            ->assertJsonPath('transaksi.kembalian', 1000);

        // 25 - 20 + 1 = 6 poin
        $this->assertSame(6, $member->fresh()->poin);

        $riwayat = RiwayatPoin::where('member_id', $member->id)->orderBy('id')->get();
        $this->assertCount(2, $riwayat);
        $this->assertSame('keluar', $riwayat[0]->jenis);
        $this->assertSame(-20, $riwayat[0]->jumlah_poin);
        $this->assertSame(25, $riwayat[0]->poin_sebelum);
        $this->assertSame(5, $riwayat[0]->poin_sesudah);
        $this->assertSame('masuk', $riwayat[1]->jenis);
        $this->assertSame(1, $riwayat[1]->jumlah_poin);
        $this->assertSame(5, $riwayat[1]->poin_sebelum);
        $this->assertSame(6, $riwayat[1]->poin_sesudah);
    }

    public function test_validasi_penukaran_potongan_menolak_input_tidak_sah(): void
    {
        $kasir = $this->buatPengguna('kasir');
        [$menu] = $this->buatMenuDenganBahan('Es Teh Original', 5000);
        $member = $this->buatMember(15);

        // Tanpa member
        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 1]],
                'mode_tukar_poin' => 'potongan',
                'poin_dipakai' => 10,
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 2000,
            ])
            ->assertStatus(422);

        // Bukan kelipatan 10
        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 1]],
                'member_id' => $member->id,
                'mode_tukar_poin' => 'potongan',
                'poin_dipakai' => 15,
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 500,
            ])
            ->assertStatus(422);

        // Potongan melebihi tagihan (20 poin = 6000 > 5000)
        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 1]],
                'member_id' => $member->id,
                'mode_tukar_poin' => 'potongan',
                'poin_dipakai' => 20,
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 0,
            ])
            ->assertStatus(422);

        // Saldo kurang (tagihan 10000, minta 20 poin tapi saldo 15)
        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 2]],
                'member_id' => $member->id,
                'mode_tukar_poin' => 'potongan',
                'poin_dipakai' => 20,
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 4000,
            ])
            ->assertStatus(422);

        $this->assertSame(15, $member->fresh()->poin);
    }

    public function test_tukar_hadiah_menu_gratis_memotong_stok_dan_konsisten_dengan_promo_persentase(): void
    {
        $kasir = $this->buatPengguna('kasir');
        [$kletikan, $bahanKletikan] = $this->buatMenuDenganBahan('Kletikan Original', 10000, 10, 1);
        [$esTeh, $bahanTeh] = $this->buatMenuDenganBahan('Es Teh Original', 5000, 10, 1);
        $hadiah = HadiahPoin::create(['menu_id' => $esTeh->id, 'poin_dibutuhkan' => 15, 'aktif' => true]);
        $promo = Promo::create(['nama' => 'Diskon 10%', 'jenis' => 'persentase', 'nilai' => 10, 'aktif' => true]);
        $member = $this->buatMember(40);

        // Kasus 1: Menu hadiah BELUM ada di keranjang -> subtotal 15000, promo 10% dari 10000 = 1000, diskon poin 5000 -> bayar 9000
        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $kletikan->id, 'jumlah' => 1]],
                'promo_id' => $promo->id,
                'member_id' => $member->id,
                'mode_tukar_poin' => 'hadiah',
                'hadiah_poin_id' => $hadiah->id,
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 10000,
            ])
            ->assertOk()
            ->assertJsonPath('transaksi.subtotal', 15000)
            ->assertJsonPath('transaksi.diskon_poin', 5000)
            ->assertJsonPath('transaksi.total_diskon', 6000)
            ->assertJsonPath('transaksi.total_bayar', 9000)
            ->assertJsonPath('poin_dipakai', 15)
            ->assertJsonPath('poin_didapat', 3);

        $this->assertSame(9.0, (float) $bahanKletikan->fresh()->stok);
        $this->assertSame(9.0, (float) $bahanTeh->fresh()->stok);
        // 40 - 15 + 3 = 28
        $this->assertSame(28, $member->fresh()->poin);

        // Kasus 2: Menu hadiah SUDAH ada di keranjang -> hasil total_bayar HARUS SAMA PERSIS (9000)
        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [
                    ['menu_id' => $kletikan->id, 'jumlah' => 1],
                    ['menu_id' => $esTeh->id, 'jumlah' => 1],
                ],
                'promo_id' => $promo->id,
                'member_id' => $member->id,
                'mode_tukar_poin' => 'hadiah',
                'hadiah_poin_id' => $hadiah->id,
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 9000,
            ])
            ->assertOk()
            ->assertJsonPath('transaksi.subtotal', 15000)
            ->assertJsonPath('transaksi.diskon_poin', 5000)
            ->assertJsonPath('transaksi.total_diskon', 6000)
            ->assertJsonPath('transaksi.total_bayar', 9000);

        $this->assertSame(8.0, (float) $bahanTeh->fresh()->stok);
    }

    public function test_tukar_hadiah_saja_tunai_nol_rupiah_dan_gabung_promo_gratis_menu_sama(): void
    {
        $kasir = $this->buatPengguna('kasir');
        [$esTeh, $bahanTeh] = $this->buatMenuDenganBahan('Es Teh Original', 5000, 10, 1);
        $hadiah = HadiahPoin::create(['menu_id' => $esTeh->id, 'poin_dibutuhkan' => 15, 'aktif' => true]);
        $member = $this->buatMember(35);

        // Tukar hadiah saja (tunai Rp0)
        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $esTeh->id, 'jumlah' => 1]],
                'member_id' => $member->id,
                'mode_tukar_poin' => 'hadiah',
                'hadiah_poin_id' => $hadiah->id,
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('transaksi.total_bayar', 0)
            ->assertJsonPath('transaksi.jumlah_dibayar', 0)
            ->assertJsonPath('transaksi.kembalian', 0)
            ->assertJsonPath('poin_didapat', 0);

        $this->assertSame(9.0, (float) $bahanTeh->fresh()->stok);
        $this->assertSame(20, $member->fresh()->poin);

        // Gabung Promo gratis_item + Hadiah Poin menunjuk menu yang SAMA (qty awal 1 -> jadi 2 cup gratis)
        $promoGratis = Promo::create([
            'nama' => 'Gratis Es Teh',
            'jenis' => 'gratis_item',
            'nilai' => 0,
            'min_jumlah_item' => 1,
            'menu_gratis_id' => $esTeh->id,
            'aktif' => true,
        ]);

        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $esTeh->id, 'jumlah' => 1]],
                'promo_id' => $promoGratis->id,
                'member_id' => $member->id,
                'mode_tukar_poin' => 'hadiah',
                'hadiah_poin_id' => $hadiah->id,
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('transaksi.subtotal', 10000)
            ->assertJsonPath('transaksi.total_diskon', 10000)
            ->assertJsonPath('transaksi.diskon_poin', 5000)
            ->assertJsonPath('transaksi.total_bayar', 0);

        // 2 cup lagi terpotong dari stok (9 - 2 = 7)
        $this->assertSame(7.0, (float) $bahanTeh->fresh()->stok);
        $this->assertSame(5, $member->fresh()->poin);
    }

    public function test_qris_dengan_tukar_poin_potong_saat_buat_dan_refund_otomatis_idempoten_saat_batal_atau_expire(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-poin-123'], 201),
        ]);

        $kasir = $this->buatPengguna('kasir');
        [$kletikan] = $this->buatMenuDenganBahan('Kletikan Original', 10000);
        $member = $this->buatMember(20);

        // QRIS total Rp0 ditolak (harus Tunai)
        $hadiahKletikan = HadiahPoin::create(['menu_id' => $kletikan->id, 'poin_dibutuhkan' => 20, 'aktif' => true]);
        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $kletikan->id, 'jumlah' => 1]],
                'member_id' => $member->id,
                'mode_tukar_poin' => 'hadiah',
                'hadiah_poin_id' => $hadiahKletikan->id,
                'metode_pembayaran' => 'qris',
            ])
            ->assertStatus(422);

        // QRIS dengan sisa bayar Rp7.000 (pakai 10 poin = Rp3.000)
        $res = $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $kletikan->id, 'jumlah' => 1]],
                'member_id' => $member->id,
                'mode_tukar_poin' => 'potongan',
                'poin_dipakai' => 10,
                'metode_pembayaran' => 'qris',
            ])
            ->assertOk()
            ->assertJsonPath('transaksi.status', 'pending')
            ->assertJsonPath('transaksi.total_bayar', 7000)
            ->assertJsonPath('poin_dipakai', 10)
            ->assertJsonPath('poin_didapat', 0);

        $trxId = $res->json('transaksi.id');

        // Poin langsung berkurang 10 (20 -> 10) agar tidak double-spend
        $this->assertSame(10, $member->fresh()->poin);

        // Kasir batalkan QRIS -> poin kembali 20
        $this->actingAs($kasir)
            ->postJson("/kasir/transaksi/{$trxId}/batal")
            ->assertOk()
            ->assertJsonPath('status', 'batal');

        $this->assertSame(20, $member->fresh()->poin);
        $this->assertSame(1, RiwayatPoin::where('transaksi_id', $trxId)->where('jenis', 'koreksi')->count());

        // Buat lagi QRIS lalu expire via webhook Midtrans -> poin kembali otomatis & tidak dobel saat webhook ulang
        $res2 = $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $kletikan->id, 'jumlah' => 1]],
                'member_id' => $member->id,
                'mode_tukar_poin' => 'potongan',
                'poin_dipakai' => 10,
                'metode_pembayaran' => 'qris',
            ])
            ->assertOk();

        $trx2 = Transaksi::findOrFail($res2->json('transaksi.id'));
        $this->assertSame(10, $member->fresh()->poin);

        $grossAmount = number_format((float) $trx2->total_bayar, 2, '.', '');
        $sig = hash('sha512', $trx2->midtrans_order_id.'202'.$grossAmount.'SB-Mid-server-secret-test');

        $payload = [
            'order_id' => $trx2->midtrans_order_id,
            'status_code' => '202',
            'gross_amount' => $grossAmount,
            'signature_key' => $sig,
            'transaction_status' => 'expire',
        ];

        $this->postJson('/midtrans/callback', $payload)->assertOk()->assertJsonPath('status', 'batal');
        $this->postJson('/midtrans/callback', $payload)->assertOk()->assertJsonPath('status', 'batal');

        $this->assertSame(20, $member->fresh()->poin);
        $this->assertSame(1, RiwayatPoin::where('transaksi_id', $trx2->id)->where('jenis', 'koreksi')->count());
    }

    public function test_qris_lunas_tidak_memotong_poin_dua_kali_dan_menambah_poin_baru(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-lunas-123'], 201),
        ]);

        $kasir = $this->buatPengguna('kasir');
        [$kletikan] = $this->buatMenuDenganBahan('Kletikan Original', 10000);
        $member = $this->buatMember(20);

        $res = $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $kletikan->id, 'jumlah' => 1]],
                'member_id' => $member->id,
                'mode_tukar_poin' => 'potongan',
                'poin_dipakai' => 10,
                'metode_pembayaran' => 'qris',
            ])
            ->assertOk();

        $trx = Transaksi::findOrFail($res->json('transaksi.id'));
        $this->assertSame(10, $member->fresh()->poin);

        $grossAmount = number_format((float) $trx->total_bayar, 2, '.', '');
        $sig = hash('sha512', $trx->midtrans_order_id.'200'.$grossAmount.'SB-Mid-server-secret-test');

        $this->postJson('/midtrans/callback', [
            'order_id' => $trx->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => $sig,
            'transaction_status' => 'settlement',
        ])->assertOk()->assertJsonPath('status', 'lunas');

        // 20 - 10 + floor(7000/3000)=2 => 12 poin
        $this->assertSame(12, $member->fresh()->poin);
        $this->assertSame(1, RiwayatPoin::where('transaksi_id', $trx->id)->where('jenis', 'keluar')->count());
        $this->assertSame(1, RiwayatPoin::where('transaksi_id', $trx->id)->where('jenis', 'masuk')->count());
    }

    public function test_endpoint_kasir_hadiah_poin_menyertakan_menu_habis_untuk_label_ui(): void
    {
        $kasir = $this->buatPengguna('kasir');
        [$esTeh] = $this->buatMenuDenganBahan('Es Teh Original', 5000, 10, 1, true);
        [$susuHabis] = $this->buatMenuDenganBahan('Susu Coklat', 8000, 0, 1, false);
        [$nonaktifMenu] = $this->buatMenuDenganBahan('Snack Nonaktif', 3000, 10, 1, true);

        HadiahPoin::create(['menu_id' => $esTeh->id, 'poin_dibutuhkan' => 15, 'aktif' => true]);
        HadiahPoin::create(['menu_id' => $susuHabis->id, 'poin_dibutuhkan' => 25, 'aktif' => true]);
        HadiahPoin::create(['menu_id' => $nonaktifMenu->id, 'poin_dibutuhkan' => 10, 'aktif' => false]);

        $this->actingAs($kasir)
            ->getJson('/kasir/hadiah-poin')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.menu.nama', 'Es Teh Original')
            ->assertJsonPath('0.menu.tersedia', true)
            ->assertJsonPath('1.menu.nama', 'Susu Coklat')
            ->assertJsonPath('1.menu.tersedia', false);
    }

    public function test_admin_koreksi_poin_manual_dan_crud_katalog_hadiah_poin(): void
    {
        $admin = $this->buatPengguna('admin');
        $kasir = $this->buatPengguna('kasir');
        $member = $this->buatMember(10);
        [$esTeh] = $this->buatMenuDenganBahan('Es Teh Original', 5000);

        // Kasir ditolak akses koreksi & hadiah (diarahkan kembali ke POS kasir)
        $this->actingAs($kasir)
            ->post("/admin/member/{$member->id}/koreksi-poin", [
                'arah' => 'tambah',
                'jumlah_poin' => 5,
                'alasan' => 'Coba akses kasir',
            ])
            ->assertRedirect(route('kasir.pos'));
        $this->assertSame(10, $member->fresh()->poin);

        // Admin koreksi tambah
        $this->actingAs($admin)
            ->post("/admin/member/{$member->id}/koreksi-poin", [
                'arah' => 'tambah',
                'jumlah_poin' => 5,
                'alasan' => 'Kompensasi transaksi salah input',
            ])
            ->assertRedirect(route('admin.member'))
            ->assertSessionHas('pesan_sukses');

        $this->assertSame(15, $member->fresh()->poin);
        $this->assertDatabaseHas('riwayat_poin', [
            'member_id' => $member->id,
            'jenis' => 'koreksi',
            'jumlah_poin' => 5,
            'poin_sebelum' => 10,
            'poin_sesudah' => 15,
        ]);

        // Admin koreksi kurangi melebihi saldo ditolak (tidak boleh minus)
        $this->actingAs($admin)
            ->post("/admin/member/{$member->id}/koreksi-poin", [
                'arah' => 'kurangi',
                'jumlah_poin' => 20,
                'alasan' => 'Pengurangan berlebih',
            ])
            ->assertRedirect(route('admin.member'))
            ->assertSessionHas('pesan_error');

        $this->assertSame(15, $member->fresh()->poin);

        // Admin CRUD katalog hadiah
        $this->actingAs($admin)
            ->post('/admin/member/hadiah', [
                'menu_id' => $esTeh->id,
                'poin_dibutuhkan' => 15,
            ])
            ->assertRedirect(route('admin.member', ['tab' => 'hadiah']))
            ->assertSessionHas('pesan_sukses');

        $hadiah = HadiahPoin::firstOrFail();

        $this->actingAs($admin)
            ->put("/admin/member/hadiah/{$hadiah->id}", ['poin_dibutuhkan' => 18])
            ->assertRedirect(route('admin.member', ['tab' => 'hadiah']));
        $this->assertSame(18, $hadiah->fresh()->poin_dibutuhkan);

        $this->actingAs($admin)
            ->post("/admin/member/hadiah/{$hadiah->id}/toggle")
            ->assertRedirect(route('admin.member', ['tab' => 'hadiah']));
        $this->assertFalse($hadiah->fresh()->aktif);

        $this->actingAs($admin)
            ->delete("/admin/member/hadiah/{$hadiah->id}")
            ->assertRedirect(route('admin.member', ['tab' => 'hadiah']));
        $this->assertSame(0, HadiahPoin::count());
    }

    public function test_laporan_admin_dan_csv_memisahkan_diskon_promo_dari_diskon_poin(): void
    {
        $admin = $this->buatPengguna('admin');
        $kasir = $this->buatPengguna('kasir');
        [$kletikan] = $this->buatMenuDenganBahan('Kletikan Original', 10000);
        $promo = Promo::create(['nama' => 'Diskon 10%', 'jenis' => 'persentase', 'nilai' => 10, 'aktif' => true]);
        $member = $this->buatMember(20);

        // Promo 10% = 1000, Potongan 10 poin = 3000, total_diskon = 4000, total_bayar = 6000
        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $kletikan->id, 'jumlah' => 1]],
                'promo_id' => $promo->id,
                'member_id' => $member->id,
                'mode_tukar_poin' => 'potongan',
                'poin_dipakai' => 10,
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 6000,
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/laporan')
            ->assertOk()
            ->assertViewHas('promo_diskon', 1000)
            ->assertViewHas('member_poin_keluar', 10)
            ->assertViewHas('member_diskon_poin', 3000);

        $csv = $this->actingAs($admin)
            ->get('/admin/laporan/export')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Poin Dipakai,Diskon Poin', $csv);
        $this->assertStringContainsString(',10,3000', $csv);
    }

    public function test_portal_member_menampilkan_katalog_hadiah_dan_status_kecukupan_saldo(): void
    {
        [$esTeh] = $this->buatMenuDenganBahan('Es Teh Original', 5000);
        [$esMangga] = $this->buatMenuDenganBahan('Es Teh Mangga', 7000);
        HadiahPoin::create(['menu_id' => $esTeh->id, 'poin_dibutuhkan' => 15, 'aktif' => true]);
        HadiahPoin::create(['menu_id' => $esMangga->id, 'poin_dibutuhkan' => 25, 'aktif' => true]);

        $member = $this->buatMember(18, 'Budi Loyal', '081277778888');

        $this->get('/member?no_hp=081277778888')
            ->assertOk()
            ->assertSee('Pilihan Penukaran Poin di Kasir')
            ->assertSee('Es Teh Original')
            ->assertSee('Siap ditukar')
            ->assertSee('Es Teh Mangga')
            ->assertSee('Kurang 7 poin');
    }

    public function test_halaman_pos_dan_admin_member_memuat_kontrol_penukaran_poin(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $admin = $this->buatPengguna('admin');
        [$esTeh] = $this->buatMenuDenganBahan('Es Teh Original', 5000);
        HadiahPoin::create(['menu_id' => $esTeh->id, 'poin_dibutuhkan' => 15, 'aktif' => true]);

        $this->actingAs($kasir)
            ->get('/kasir')
            ->assertOk()
            ->assertSee('Kumpulkan Dulu')
            ->assertSee('Potongan Harga')
            ->assertSee('Menu Gratis');

        $this->actingAs($admin)
            ->get('/admin/member')
            ->assertOk()
            ->assertSee('Koreksi Poin')
            ->assertSee('Hadiah Poin');

        $this->actingAs($admin)
            ->get('/admin/member?tab=hadiah')
            ->assertOk()
            ->assertSee('Tambah Hadiah Poin')
            ->assertSee('Es Teh Original');
    }
}
