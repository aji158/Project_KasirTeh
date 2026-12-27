<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use App\Models\Menu;
use App\Models\Bahan;
use App\Models\HadiahPoin;
use App\Models\KomposisiMenu;
use App\Models\Member;
use App\Models\Promo;
use App\Models\RiwayatPoin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Pengguna
        Pengguna::create([
            'nama'     => 'Sari Admin',
            'username' => 'Sari.Admin',
            'peran'    => 'admin',
            'password' => Hash::make('admin123'),
        ]);

        Pengguna::create([
            'nama'     => 'Budi Kasir',
            'username' => 'budi.kasir',
            'peran'    => 'kasir',
            'password' => Hash::make('kasir123'),
        ]);

        // Bahan baku
        $serbukTeh    = Bahan::create(['nama' => 'Serbuk Teh',       'jenis' => 'bahan_baku', 'satuan' => 'gr',  'stok' => 1000, 'stok_minimum' => 100]);
        $gulaPasir    = Bahan::create(['nama' => 'Gula Pasir',       'jenis' => 'bahan_baku', 'satuan' => 'gr',  'stok' => 2000, 'stok_minimum' => 200]);
        $susuKental   = Bahan::create(['nama' => 'Susu Kental Manis','jenis' => 'bahan_baku', 'satuan' => 'ml',  'stok' => 1500, 'stok_minimum' => 150]);
        $serbukMangga = Bahan::create(['nama' => 'Serbuk Mangga',    'jenis' => 'bahan_baku', 'satuan' => 'gr',  'stok' => 800,  'stok_minimum' => 80]);
        $serbukMatcha = Bahan::create(['nama' => 'Serbuk Matcha',    'jenis' => 'bahan_baku', 'satuan' => 'gr',  'stok' => 500,  'stok_minimum' => 50]);
        $kerupuk      = Bahan::create(['nama' => 'Kerupuk Udang',    'jenis' => 'bahan_baku', 'satuan' => 'pcs', 'stok' => 200,  'stok_minimum' => 20]);
        $serbukMelon     = Bahan::create(['nama' => 'Serbuk Melon',     'jenis' => 'bahan_baku', 'satuan' => 'gr',  'stok' => 600,  'stok_minimum' => 60]);
        $keripikPisangB  = Bahan::create(['nama' => 'Keripik Pisang',   'jenis' => 'bahan_baku', 'satuan' => 'pcs', 'stok' => 150,  'stok_minimum' => 15]);

        // Kemasan
        $cupPlastik = Bahan::create(['nama' => 'Cup Plastik 500ml', 'jenis' => 'kemasan', 'satuan' => 'pcs', 'stok' => 500, 'stok_minimum' => 50]);
        $sedotan    = Bahan::create(['nama' => 'Sedotan',           'jenis' => 'kemasan', 'satuan' => 'pcs', 'stok' => 500, 'stok_minimum' => 50]);
        $kantong    = Bahan::create(['nama' => 'Kantong Plastik',   'jenis' => 'kemasan', 'satuan' => 'pcs', 'stok' => 300, 'stok_minimum' => 30]);

        // Menu
        $esTehOriginal   = Menu::create(['nama' => 'Es Teh Original',  'kategori' => 'ES TEH',   'harga' => 5000,  'terlaris' => true]);
        $esTehMangga     = Menu::create(['nama' => 'Es Teh Mangga',    'kategori' => 'ES TEH',   'harga' => 7000]);
        $esTehMatcha     = Menu::create(['nama' => 'Es Teh Matcha',    'kategori' => 'ES TEH',   'harga' => 8000]);
        $esTehMelon      = Menu::create(['nama' => 'Es Teh Melon',     'kategori' => 'ES TEH',   'harga' => 7000]);
        $susuCoklat      = Menu::create(['nama' => 'Susu Coklat',      'kategori' => 'SUSU',     'harga' => 8000,  'tersedia' => false]);
        $susuVanila      = Menu::create(['nama' => 'Susu Vanila',      'kategori' => 'SUSU',     'harga' => 8000]);
        $kletikanOriginal= Menu::create(['nama' => 'Kletikan Original','kategori' => 'KLETIKAN', 'harga' => 10000, 'terlaris' => true]);
        $snackKerupuk    = Menu::create(['nama' => 'Snack Kerupuk',    'kategori' => 'SNACK',    'harga' => 3000]);
        $keripikPisang   = Menu::create(['nama' => 'Keripik Pisang',   'kategori' => 'SNACK',    'harga' => 4000]);

        // Komposisi menu (resep)
        KomposisiMenu::insert([
            ['menu_id' => $esTehOriginal->id,    'bahan_id' => $serbukTeh->id,    'jumlah' => 15],
            ['menu_id' => $esTehOriginal->id,    'bahan_id' => $gulaPasir->id,    'jumlah' => 20],
            ['menu_id' => $esTehOriginal->id,    'bahan_id' => $cupPlastik->id,   'jumlah' => 1],
            ['menu_id' => $esTehOriginal->id,    'bahan_id' => $sedotan->id,      'jumlah' => 1],

            ['menu_id' => $esTehMangga->id,      'bahan_id' => $serbukTeh->id,    'jumlah' => 15],
            ['menu_id' => $esTehMangga->id,      'bahan_id' => $serbukMangga->id, 'jumlah' => 10],
            ['menu_id' => $esTehMangga->id,      'bahan_id' => $gulaPasir->id,    'jumlah' => 15],
            ['menu_id' => $esTehMangga->id,      'bahan_id' => $cupPlastik->id,   'jumlah' => 1],
            ['menu_id' => $esTehMangga->id,      'bahan_id' => $sedotan->id,      'jumlah' => 1],

            ['menu_id' => $esTehMatcha->id,      'bahan_id' => $serbukTeh->id,    'jumlah' => 10],
            ['menu_id' => $esTehMatcha->id,      'bahan_id' => $serbukMatcha->id, 'jumlah' => 10],
            ['menu_id' => $esTehMatcha->id,      'bahan_id' => $gulaPasir->id,    'jumlah' => 15],
            ['menu_id' => $esTehMatcha->id,      'bahan_id' => $cupPlastik->id,   'jumlah' => 1],
            ['menu_id' => $esTehMatcha->id,      'bahan_id' => $sedotan->id,      'jumlah' => 1],

            ['menu_id' => $susuCoklat->id,       'bahan_id' => $susuKental->id,   'jumlah' => 50],
            ['menu_id' => $susuCoklat->id,       'bahan_id' => $gulaPasir->id,    'jumlah' => 10],
            ['menu_id' => $susuCoklat->id,       'bahan_id' => $cupPlastik->id,   'jumlah' => 1],
            ['menu_id' => $susuCoklat->id,       'bahan_id' => $sedotan->id,      'jumlah' => 1],

            ['menu_id' => $susuVanila->id,       'bahan_id' => $susuKental->id,   'jumlah' => 50],
            ['menu_id' => $susuVanila->id,       'bahan_id' => $gulaPasir->id,    'jumlah' => 10],
            ['menu_id' => $susuVanila->id,       'bahan_id' => $cupPlastik->id,   'jumlah' => 1],
            ['menu_id' => $susuVanila->id,       'bahan_id' => $sedotan->id,      'jumlah' => 1],

            ['menu_id' => $kletikanOriginal->id, 'bahan_id' => $serbukTeh->id,    'jumlah' => 20],
            ['menu_id' => $kletikanOriginal->id, 'bahan_id' => $gulaPasir->id,    'jumlah' => 25],
            ['menu_id' => $kletikanOriginal->id, 'bahan_id' => $cupPlastik->id,   'jumlah' => 1],
            ['menu_id' => $kletikanOriginal->id, 'bahan_id' => $sedotan->id,      'jumlah' => 1],
            ['menu_id' => $kletikanOriginal->id, 'bahan_id' => $kantong->id,      'jumlah' => 1],

            ['menu_id' => $snackKerupuk->id,     'bahan_id' => $kerupuk->id,      'jumlah' => 5],
            ['menu_id' => $snackKerupuk->id,     'bahan_id' => $kantong->id,      'jumlah' => 1],

            ['menu_id' => $esTehMelon->id,       'bahan_id' => $serbukTeh->id,    'jumlah' => 15],
            ['menu_id' => $esTehMelon->id,       'bahan_id' => $serbukMelon->id,  'jumlah' => 10],
            ['menu_id' => $esTehMelon->id,       'bahan_id' => $gulaPasir->id,    'jumlah' => 15],
            ['menu_id' => $esTehMelon->id,       'bahan_id' => $cupPlastik->id,   'jumlah' => 1],
            ['menu_id' => $esTehMelon->id,       'bahan_id' => $sedotan->id,      'jumlah' => 1],

            ['menu_id' => $keripikPisang->id,    'bahan_id' => $keripikPisangB->id,'jumlah' => 5],
            ['menu_id' => $keripikPisang->id,    'bahan_id' => $kantong->id,      'jumlah' => 1],
        ]);

        // Promo aktif
        Promo::create([
            'nama'          => 'Diskon 10%',
            'jenis'         => 'persentase',
            'nilai'         => 10,
            'aktif'         => true,
            'berlaku_dari'  => null,
            'berlaku_hingga'=> null,
        ]);

        // Member demo aktif (idempoten)
        $memberDemo = [
            ['no_hp' => '081234567890', 'nama' => 'Rina Pelanggan', 'poin' => 15],
            ['no_hp' => '081298765432', 'nama' => 'Dimas Setia', 'poin' => 8],
        ];

        foreach ($memberDemo as $data) {
            $member = Member::firstOrCreate(
                ['no_hp' => $data['no_hp']],
                ['nama' => $data['nama'], 'poin' => $data['poin'], 'aktif' => true]
            );

            RiwayatPoin::firstOrCreate(
                ['member_id' => $member->id, 'keterangan' => 'Poin awal demo member'],
                [
                    'transaksi_id' => null,
                    'jenis'        => 'masuk',
                    'jumlah_poin'  => $data['poin'],
                    'poin_sebelum' => 0,
                    'poin_sesudah' => $data['poin'],
                ]
            );
        }

        // Katalog hadiah poin demo (idempoten)
        $hadiahDemo = [
            ['menu_id' => $snackKerupuk->id, 'poin_dibutuhkan' => 10],
            ['menu_id' => $esTehOriginal->id, 'poin_dibutuhkan' => 15],
            ['menu_id' => $esTehMangga->id, 'poin_dibutuhkan' => 20],
        ];

        foreach ($hadiahDemo as $hadiah) {
            HadiahPoin::firstOrCreate(
                ['menu_id' => $hadiah['menu_id']],
                ['poin_dibutuhkan' => $hadiah['poin_dibutuhkan'], 'aktif' => true]
            );
        }
    }
}

