<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Pengguna;
use App\Models\Promo;
use App\Models\RiwayatStok;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KasirPeningkatanTest extends TestCase
{
    use RefreshDatabase;

    private function buatKasir(?string $username = null): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Kasir Uji',
            'username' => $username ?? ('kasir.upg.'.uniqid()),
            'peran' => 'kasir',
            'password' => Hash::make('rahasia123'),
            'aktif' => true,
        ]);
    }

    public function test_promo_gratis_item_tidak_memotong_ganda_saat_menu_gratis_belum_di_keranjang(): void
    {
        $kasir = $this->buatKasir();
        $teh = Bahan::create(['nama' => 'Teh', 'jenis' => 'bahan_baku', 'satuan' => 'gelas', 'stok' => 10, 'stok_minimum' => 2]);

        $lychee = Menu::create(['nama' => 'Lychee Tea', 'kategori' => 'TEA SERIES', 'harga' => 6000, 'tersedia' => true]);
        $ori = Menu::create(['nama' => 'Teh Original', 'kategori' => 'TEA SERIES', 'harga' => 3000, 'tersedia' => true]);
        $lychee->bahan()->attach($teh->id, ['jumlah' => 1]);
        $ori->bahan()->attach($teh->id, ['jumlah' => 1]);

        $promo = Promo::create([
            'nama' => 'Beli 2 Gratis Teh Ori',
            'jenis' => 'gratis_item',
            'nilai' => 0,
            'min_jumlah_item' => 2,
            'menu_gratis_id' => $ori->id,
            'aktif' => true,
        ]);

        // Beli 2 Lychee Tea (12.000) + gratis 1 Teh Ori (3.000) -> subtotal 15.000, diskon 3.000, total bayar tetap 12.000
        $res = $this->actingAs($kasir)->postJson('/kasir/transaksi', [
            'keranjang' => [['menu_id' => $lychee->id, 'jumlah' => 2]],
            'promo_id' => $promo->id,
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar' => 15000,
        ]);

        $res->assertOk()
            ->assertJsonPath('transaksi.subtotal', 15000)
            ->assertJsonPath('transaksi.total_diskon', 3000)
            ->assertJsonPath('transaksi.total_bayar', 12000)
            ->assertJsonPath('transaksi.kembalian', 3000);

        $this->assertCount(2, $res->json('transaksi.detail'));
        // Stok teh terpotong 2 (Lychee) + 1 (Teh Ori gratis) = 3 -> sisa 7
        $this->assertSame(7.0, (float) $teh->fresh()->stok);
    }

    public function test_promo_gratis_item_memotong_satu_unit_saat_menu_gratis_sudah_di_keranjang(): void
    {
        $kasir = $this->buatKasir();
        $ori = Menu::create(['nama' => 'Teh Original', 'kategori' => 'TEA SERIES', 'harga' => 3000, 'tersedia' => true]);

        $promo = Promo::create([
            'nama' => 'Beli 2 Gratis 1',
            'jenis' => 'gratis_item',
            'nilai' => 0,
            'min_jumlah_item' => 2,
            'menu_gratis_id' => $ori->id,
            'aktif' => true,
        ]);

        // 3 Teh Original di keranjang (9.000) - gratis 1 (3.000) = 6.000
        $this->actingAs($kasir)->postJson('/kasir/transaksi', [
            'keranjang' => [['menu_id' => $ori->id, 'jumlah' => 3]],
            'promo_id' => $promo->id,
            'metode_pembayaran' => 'tunai',
            'jumlah_dibayar' => 10000,
        ])
            ->assertOk()
            ->assertJsonPath('transaksi.subtotal', 9000)
            ->assertJsonPath('transaksi.total_diskon', 3000)
            ->assertJsonPath('transaksi.total_bayar', 6000)
            ->assertJsonPath('transaksi.kembalian', 4000);
    }

    public function test_kasir_dapat_membatalkan_qris_pending_dan_menolak_batal_lunas_atau_kasir_lain(): void
    {
        $kasirA = $this->buatKasir('kasir.a.batal');
        $kasirB = $this->buatKasir('kasir.b.batal');

        $pending = Transaksi::create([
            'nomor_invoice' => 'INV-261226-001',
            'midtrans_order_id' => 'INV-261226-001-111',
            'pengguna_id' => $kasirA->id,
            'subtotal' => 10000,
            'total_diskon' => 0,
            'total_bayar' => 10000,
            'metode_pembayaran' => 'qris',
            'status' => 'pending',
        ]);

        $lunas = Transaksi::create([
            'nomor_invoice' => 'INV-261226-002',
            'midtrans_order_id' => 'INV-261226-002-222',
            'pengguna_id' => $kasirA->id,
            'subtotal' => 10000,
            'total_diskon' => 0,
            'total_bayar' => 10000,
            'metode_pembayaran' => 'qris',
            'status' => 'lunas',
        ]);

        // Kasir lain ditolak 403
        $this->actingAs($kasirB)
            ->postJson("/kasir/transaksi/{$pending->id}/batal")
            ->assertForbidden();

        // Transaksi lunas ditolak 422
        $this->actingAs($kasirA)
            ->postJson("/kasir/transaksi/{$lunas->id}/batal")
            ->assertStatus(422);

        // Transaksi pending milik sendiri berhasil dibatalkan
        $this->actingAs($kasirA)
            ->postJson("/kasir/transaksi/{$pending->id}/batal")
            ->assertOk()
            ->assertJsonPath('status', 'batal');

        $this->assertSame('batal', $pending->fresh()->status);

        // Batal ulang pada status batal ditolak 422
        $this->actingAs($kasirA)
            ->postJson("/kasir/transaksi/{$pending->id}/batal")
            ->assertStatus(422);
    }

    public function test_stok_update_kasir_atomik_menolak_kurang_dan_mencatat_keterangan(): void
    {
        $kasir = $this->buatKasir();
        $bahan = Bahan::create([
            'nama' => 'Cup 500ml',
            'jenis' => 'kemasan',
            'satuan' => 'pcs',
            'stok' => 5,
            'stok_minimum' => 2,
        ]);

        // Kurangi melebihi stok -> 422
        $this->actingAs($kasir)
            ->postJson("/kasir/stok/{$bahan->id}", [
                'aksi' => 'kurangi',
                'jumlah' => 10,
                'alasan' => 'koreksi',
                'keterangan' => 'Salah hitung',
            ])
            ->assertStatus(422);

        $this->assertSame(5.0, (float) $bahan->fresh()->stok);
        $this->assertSame(0, RiwayatStok::count());

        // Tambah stok -> 200 & riwayat tercatat
        $this->actingAs($kasir)
            ->postJson("/kasir/stok/{$bahan->id}", [
                'aksi' => 'tambah',
                'jumlah' => 25,
                'alasan' => 'stok_masuk',
                'keterangan' => 'Belanja pagi',
            ])
            ->assertOk();

        $this->assertSame(30.0, (float) $bahan->fresh()->stok);
        $this->assertDatabaseHas('riwayat_stok', [
            'bahan_id' => $bahan->id,
            'pengguna_id' => $kasir->id,
            'jenis' => 'masuk',
            'keterangan' => 'Belanja pagi',
        ]);
    }

    public function test_ganti_password_kasir_mewajibkan_minimal_8_karakter_bahasa_indonesia(): void
    {
        $kasir = $this->buatKasir();

        $this->actingAs($kasir)
            ->from('/kasir/akun')
            ->post('/kasir/akun/password', [
                'password_lama' => 'rahasia123',
                'password_baru' => 'pendek',
                'password_baru_confirmation' => 'pendek',
            ])
            ->assertRedirect('/kasir/akun')
            ->assertSessionHasErrors('password_baru');

        $this->assertStringContainsString('minimal 8 karakter', session('errors')->first('password_baru'));

        $this->actingAs($kasir)
            ->from('/kasir/akun')
            ->post('/kasir/akun/password', [
                'password_lama' => 'rahasia123',
                'password_baru' => 'barusekali123',
                'password_baru_confirmation' => 'barusekali123',
            ])
            ->assertRedirect('/kasir/akun')
            ->assertSessionHas('pesan_sukses');
    }

    public function test_halaman_pos_riwayat_dan_stok_memuat_fitur_peningkatan_kasir(): void
    {
        $kasir = $this->buatKasir();

        $this->actingAs($kasir)
            ->get('/kasir')
            ->assertOk()
            ->assertSee('pos-cari-menu', false)
            ->assertSee('lihatPesananMobile()', false)
            ->assertSee('opsiNominalTunai()', false)
            ->assertSee('batalPendingMidtrans()', false);

        $this->actingAs($kasir)
            ->get('/kasir/riwayat')
            ->assertOk()
            ->assertSee('Cetak Struk')
            ->assertSee('Salin Struk')
            ->assertSee('batalkanTransaksi()', false);

        $bahan = Bahan::create([
            'nama' => 'Es Batu',
            'jenis' => 'bahan_baku',
            'satuan' => 'kg',
            'stok' => 10,
            'stok_minimum' => 2,
        ]);
        RiwayatStok::create([
            'bahan_id' => $bahan->id,
            'pengguna_id' => $kasir->id,
            'jenis' => 'masuk',
            'jumlah_perubahan' => 5,
            'stok_sebelum' => 5,
            'stok_sesudah' => 10,
            'keterangan' => 'Stok awal uji',
        ]);

        $this->actingAs($kasir)
            ->get('/kasir/stok')
            ->assertOk()
            ->assertSee('Stok Bahan & Kemasan', false)
            ->assertSee('Keterangan')
            ->assertSee('Oleh')
            ->assertSee('Stok awal uji');
    }
}
