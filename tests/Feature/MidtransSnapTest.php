<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Member;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\RiwayatPoin;
use App\Models\RiwayatStok;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransSnapTest extends TestCase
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

    private function buatPengguna(string $peran = 'kasir', ?string $username = null): Pengguna
    {
        return Pengguna::create([
            'nama' => ucfirst($peran).' Midtrans',
            'username' => $username ?? ($peran.'.midtrans.'.uniqid()),
            'peran' => $peran,
            'password' => Hash::make('rahasia123'),
            'aktif' => true,
        ]);
    }

    private function buatMenuDenganBahan(int $harga = 5000, float $stokAwal = 20, float $butuh = 1): array
    {
        $bahan = Bahan::create([
            'nama' => 'Teh Midtrans '.uniqid(),
            'jenis' => 'bahan_baku',
            'satuan' => 'gelas',
            'stok' => $stokAwal,
            'stok_minimum' => 2,
        ]);

        $menu = Menu::create([
            'nama' => 'Es Teh Midtrans '.uniqid(),
            'kategori' => 'ES TEH',
            'harga' => $harga,
            'tersedia' => true,
        ]);

        $menu->bahan()->attach($bahan->id, ['jumlah' => $butuh]);

        return [$menu, $bahan];
    }

    public function test_transaksi_tunai_tetap_langsung_lunas_tanpa_panggil_midtrans(): void
    {
        Http::fake();

        $kasir = $this->buatPengguna('kasir');
        [$menu, $bahan] = $this->buatMenuDenganBahan(5000, 10, 1);

        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 2]],
                'metode_pembayaran' => 'tunai',
                'jumlah_dibayar' => 15000,
            ])
            ->assertOk()
            ->assertJsonPath('transaksi.status', 'lunas')
            ->assertJsonPath('transaksi.kembalian', 5000);

        Http::assertNothingSent();
        $this->assertSame(8.0, (float) $bahan->fresh()->stok);
        $this->assertSame(1, RiwayatStok::count());
    }

    public function test_transaksi_qris_simpan_pending_tanpa_potong_stok_dan_kembalikan_snap_token(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-sandbox-abc',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-sandbox-abc',
            ], 201),
        ]);

        $kasir = $this->buatPengguna('kasir');
        [$menu, $bahan] = $this->buatMenuDenganBahan(6000, 15, 2);
        $member = Member::create([
            'nama' => 'Budi Member',
            'no_hp' => '081211112222',
            'poin' => 5,
            'aktif' => true,
        ]);

        $response = $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 2]],
                'member_id' => $member->id,
                'metode_pembayaran' => 'qris',
            ]);

        $response->assertOk()
            ->assertJsonPath('snap_token', 'snap-token-sandbox-abc')
            ->assertJsonPath('transaksi.status', 'pending')
            ->assertJsonPath('transaksi.snap_token', 'snap-token-sandbox-abc')
            ->assertJsonPath('poin_didapat', 0);

        $trx = Transaksi::firstOrFail();
        $this->assertSame('pending', $trx->status);
        $this->assertNotNull($trx->midtrans_order_id);
        $this->assertStringStartsWith($trx->nomor_invoice.'-', $trx->midtrans_order_id);
        $this->assertSame('snap-token-sandbox-abc', $trx->snap_token);

        // Stok dan poin belum berubah saat status masih pending
        $this->assertSame(15.0, (float) $bahan->fresh()->stok);
        $this->assertSame(5, $member->fresh()->poin);
        $this->assertSame(0, RiwayatStok::count());
        $this->assertSame(0, RiwayatPoin::count());

        Http::assertSent(function (HttpRequest $req) use ($trx) {
            return $req->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $req['transaction_details']['order_id'] === $trx->midtrans_order_id
                && $req['transaction_details']['gross_amount'] === 12000;
        });
    }

    public function test_transaksi_qris_gagal_minta_snap_token_ditandai_batal(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'error_messages' => ['Access denied due to unauthorized transaction'],
            ], 401),
        ]);

        $kasir = $this->buatPengguna('kasir');
        [$menu, $bahan] = $this->buatMenuDenganBahan(5000, 10, 1);

        $this->actingAs($kasir)
            ->postJson('/kasir/transaksi', [
                'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 1]],
                'metode_pembayaran' => 'qris',
            ])
            ->assertStatus(502);

        $trx = Transaksi::firstOrFail();
        $this->assertSame('batal', $trx->status);
        $this->assertNull($trx->snap_token);
        $this->assertSame(10.0, (float) $bahan->fresh()->stok);
    }

    public function test_cek_status_settlement_melunasi_potong_stok_tambah_poin_dan_idempoten(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-token-xyz'], 201),
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $kasir = $this->buatPengguna('kasir');
        [$menu, $bahan] = $this->buatMenuDenganBahan(5000, 20, 2);
        $member = Member::create([
            'nama' => 'Siti Member',
            'no_hp' => '081355556666',
            'poin' => 2,
            'aktif' => true,
        ]);

        // 2 x 5000 = 10000 -> intdiv(10000, 3000) = 3 poin; butuh bahan 4
        $simpan = $this->actingAs($kasir)->postJson('/kasir/transaksi', [
            'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 2]],
            'member_id' => $member->id,
            'metode_pembayaran' => 'qris',
        ])->assertOk();

        $trxId = $simpan->json('transaksi.id');

        // Panggilan cek-status pertama -> melunasi, potong stok, tambah poin
        $this->actingAs($kasir)
            ->postJson("/kasir/transaksi/{$trxId}/cek-status")
            ->assertOk()
            ->assertJsonPath('status', 'lunas')
            ->assertJsonPath('poin_didapat', 3)
            ->assertJsonPath('transaksi.status', 'lunas')
            ->assertJsonPath('transaksi.member.poin', 5);

        $this->assertSame(16.0, (float) $bahan->fresh()->stok);
        $this->assertSame(5, $member->fresh()->poin);
        $this->assertSame(1, RiwayatStok::where('jenis', 'keluar')->count());
        $this->assertSame(1, RiwayatPoin::where('jenis', 'masuk')->count());

        // Panggilan cek-status kedua -> idempoten, tidak potong stok atau tambah poin dua kali
        $this->actingAs($kasir)
            ->postJson("/kasir/transaksi/{$trxId}/cek-status")
            ->assertOk()
            ->assertJsonPath('status', 'lunas')
            ->assertJsonPath('poin_didapat', 3);

        $this->assertSame(16.0, (float) $bahan->fresh()->stok);
        $this->assertSame(5, $member->fresh()->poin);
        $this->assertSame(1, RiwayatStok::count());
        $this->assertSame(1, RiwayatPoin::count());
    }

    public function test_cek_status_expire_mengubah_status_menjadi_batal_dan_menolak_kasir_lain(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-exp'], 201),
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'expire',
            ], 200),
        ]);

        $kasirA = $this->buatPengguna('kasir', 'kasir.a.mid');
        $kasirB = $this->buatPengguna('kasir', 'kasir.b.mid');
        [$menu, $bahan] = $this->buatMenuDenganBahan(5000, 10, 1);

        $simpan = $this->actingAs($kasirA)->postJson('/kasir/transaksi', [
            'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 1]],
            'metode_pembayaran' => 'qris',
        ])->assertOk();

        $trxId = $simpan->json('transaksi.id');

        // Kasir lain tidak boleh cek status transaksi milik kasirA
        $this->actingAs($kasirB)
            ->postJson("/kasir/transaksi/{$trxId}/cek-status")
            ->assertForbidden();

        // Kasir pemilik cek status -> berubah menjadi batal tanpa potong stok
        $this->actingAs($kasirA)
            ->postJson("/kasir/transaksi/{$trxId}/cek-status")
            ->assertOk()
            ->assertJsonPath('status', 'batal');

        $this->assertSame('batal', Transaksi::findOrFail($trxId)->status);
        $this->assertSame(10.0, (float) $bahan->fresh()->stok);
        $this->assertSame(0, RiwayatStok::count());
    }

    public function test_webhook_midtrans_memverifikasi_signature_dan_melunasi_idempoten(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-cb'], 201),
        ]);

        $kasir = $this->buatPengguna('kasir');
        [$menu, $bahan] = $this->buatMenuDenganBahan(9000, 12, 1);
        $member = Member::create([
            'nama' => 'Webhook Member',
            'no_hp' => '081499998888',
            'poin' => 0,
            'aktif' => true,
        ]);

        $this->actingAs($kasir)->postJson('/kasir/transaksi', [
            'keranjang' => [['menu_id' => $menu->id, 'jumlah' => 1]],
            'member_id' => $member->id,
            'metode_pembayaran' => 'qris',
        ])->assertOk();

        $trx = Transaksi::firstOrFail();
        $serverKey = config('services.midtrans.server_key');
        $grossAmount = '9000.00';
        $statusCode = '200';
        $signatureValid = hash('sha512', $trx->midtrans_order_id.$statusCode.$grossAmount.$serverKey);

        // Signature salah -> 403
        $this->postJson('/midtrans/callback', [
            'order_id' => $trx->midtrans_order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => 'signature-palsu',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        $this->assertSame('pending', $trx->fresh()->status);

        // Signature valid tapi nominal salah -> 422
        $signatureNominalSalah = hash('sha512', $trx->midtrans_order_id.$statusCode.'1000.00'.$serverKey);
        $this->postJson('/midtrans/callback', [
            'order_id' => $trx->midtrans_order_id,
            'status_code' => $statusCode,
            'gross_amount' => '1000.00',
            'signature_key' => $signatureNominalSalah,
            'transaction_status' => 'settlement',
        ])->assertStatus(422);

        // Webhook valid pertama (tanpa login/CSRF) -> melunasi, potong stok, tambah 3 poin
        auth()->logout();
        $this->postJson('/midtrans/callback', [
            'order_id' => $trx->midtrans_order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signatureValid,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ])->assertOk()->assertJsonPath('status', 'lunas');

        $this->assertSame('lunas', $trx->fresh()->status);
        $this->assertSame(11.0, (float) $bahan->fresh()->stok);
        $this->assertSame(3, $member->fresh()->poin);
        $this->assertDatabaseHas('riwayat_stok', [
            'bahan_id' => $bahan->id,
            'pengguna_id' => $kasir->id,
            'jenis' => 'keluar',
        ]);

        // Webhook duplikat -> tetap idempoten
        $this->postJson('/midtrans/callback', [
            'order_id' => $trx->midtrans_order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signatureValid,
            'transaction_status' => 'settlement',
        ])->assertOk()->assertJsonPath('status', 'lunas');

        $this->assertSame(11.0, (float) $bahan->fresh()->stok);
        $this->assertSame(3, $member->fresh()->poin);
        $this->assertSame(1, RiwayatStok::count());
        $this->assertSame(1, RiwayatPoin::count());
    }

    public function test_laporan_admin_dan_ringkasan_riwayat_hanya_menghitung_transaksi_lunas(): void
    {
        $kasir = $this->buatPengguna('kasir');
        $admin = $this->buatPengguna('admin');

        Transaksi::create([
            'nomor_invoice' => 'INV-261225-001',
            'pengguna_id' => $kasir->id,
            'subtotal' => 10000,
            'total_diskon' => 0,
            'total_bayar' => 10000,
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar' => 10000,
            'kembalian' => 0,
            'status' => 'lunas',
        ]);
        Transaksi::create([
            'nomor_invoice' => 'INV-261225-002',
            'midtrans_order_id' => 'INV-261225-002-111',
            'pengguna_id' => $kasir->id,
            'subtotal' => 20000,
            'total_diskon' => 0,
            'total_bayar' => 20000,
            'metode_pembayaran' => 'qris',
            'status' => 'pending',
        ]);
        Transaksi::create([
            'nomor_invoice' => 'INV-261225-003',
            'midtrans_order_id' => 'INV-261225-003-222',
            'pengguna_id' => $kasir->id,
            'subtotal' => 30000,
            'total_diskon' => 0,
            'total_bayar' => 30000,
            'metode_pembayaran' => 'qris',
            'status' => 'batal',
        ]);

        // Riwayat kasir: semua tampil di daftar, tapi ringkasan hanya hitung status lunas
        $this->actingAs($kasir)
            ->get('/kasir/riwayat')
            ->assertOk()
            ->assertSee('Menunggu')
            ->assertSee('Batal')
            ->assertSee('Lunas')
            ->assertSee('Lanjutkan Pembayaran')
            ->assertSee('Cek Status Pembayaran')
            ->assertSee('https://app.sandbox.midtrans.com/snap/snap.js', false)
            ->assertViewHas('jumlah_hari_ini', 1)
            ->assertViewHas('total_saya', 10000);

        // POS memuat script Midtrans Snap Sandbox dengan data-client-key
        $this->actingAs($kasir)
            ->get('/kasir')
            ->assertOk()
            ->assertSee('https://app.sandbox.midtrans.com/snap/snap.js', false)
            ->assertSee('data-client-key="SB-Mid-client-test"', false);

        // Laporan admin hanya menghitung transaksi lunas
        $this->actingAs($admin)
            ->get('/admin/laporan')
            ->assertOk()
            ->assertViewHas('kpi', fn ($kpi) => $kpi['omzet'] === 10000 && $kpi['jumlah'] === 1);
    }
}
