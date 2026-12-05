<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Pengguna;
use App\Models\RiwayatStok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatStokTimestampTest extends TestCase
{
    use RefreshDatabase;

    public function test_dibuat_pada_terisi_otomatis(): void
    {
        $user = Pengguna::create([
            'nama' => 'Test User',
            'username' => 'testuser',
            'peran' => 'kasir',
            'password' => bcrypt('password'),
        ]);

        $bahan = Bahan::create([
            'nama' => 'Teh Hijau',
            'jenis' => 'bahan_baku',
            'satuan' => 'gr',
            'stok' => 100,
            'stok_minimum' => 10,
        ]);

        $riwayat = RiwayatStok::create([
            'bahan_id' => $bahan->id,
            'pengguna_id' => $user->id,
            'jenis' => 'masuk',
            'jumlah_perubahan' => 50,
            'stok_sebelum' => 100,
            'stok_sesudah' => 150,
            'keterangan' => 'Test stok masuk',
        ]);

        $this->assertNotNull($riwayat->dibuat_pada);
    }
}
