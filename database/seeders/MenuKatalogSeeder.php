<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuKatalogSeeder extends Seeder
{
    public function run(): void
    {
        $katalog = [
            // Desa Teh Racik (digabung ke Tea Series)
            ['nama' => 'Teh Original',          'kategori' => 'TEA SERIES',   'harga' => 3000,  'terlaris' => true],
            ['nama' => 'Teh Kampul',            'kategori' => 'TEA SERIES',   'harga' => 5000,  'terlaris' => false],

            // Desa Tea Series
            ['nama' => 'Passion Fruit Tea',     'kategori' => 'TEA SERIES',   'harga' => 6000,  'terlaris' => false],
            ['nama' => 'Lychee Tea',            'kategori' => 'TEA SERIES',   'harga' => 6000,  'terlaris' => true],
            ['nama' => 'Jasmine Tea',           'kategori' => 'TEA SERIES',   'harga' => 6000,  'terlaris' => false],
            ['nama' => 'Blueberry Tea',         'kategori' => 'TEA SERIES',   'harga' => 6000,  'terlaris' => false],
            ['nama' => 'Thai Tea',              'kategori' => 'TEA SERIES',   'harga' => 7000,  'terlaris' => false],
            ['nama' => 'Teh Tarik',             'kategori' => 'TEA SERIES',   'harga' => 7000,  'terlaris' => false],
            ['nama' => 'Green Tea',             'kategori' => 'TEA SERIES',   'harga' => 8000,  'terlaris' => false],

            // Desa Signature New
            ['nama' => 'Signature Matcha',      'kategori' => 'SIGNATURE',    'harga' => 11000, 'terlaris' => true],
            ['nama' => 'Signature Choco',       'kategori' => 'SIGNATURE',    'harga' => 11000, 'terlaris' => false],
            ['nama' => 'Signature Coffee',      'kategori' => 'SIGNATURE',    'harga' => 11000, 'terlaris' => false],

            // Desa Macchiato Series
            ['nama' => 'Choco Macchiato',       'kategori' => 'MACCHIATO',    'harga' => 12000, 'terlaris' => true],
            ['nama' => 'Cappuccino Macchiato',  'kategori' => 'MACCHIATO',    'harga' => 12000, 'terlaris' => false],
            ['nama' => 'Red Velvet Macchiato',  'kategori' => 'MACCHIATO',    'harga' => 12000, 'terlaris' => false],
            ['nama' => 'Taro Macchiato',        'kategori' => 'MACCHIATO',    'harga' => 12000, 'terlaris' => false],

            // Desa Fruit Series
            ['nama' => 'Lychee Fruit',          'kategori' => 'FRUIT SERIES', 'harga' => 8000,  'terlaris' => false],
            ['nama' => 'Mango Fruit',           'kategori' => 'FRUIT SERIES', 'harga' => 8000,  'terlaris' => false],
            ['nama' => 'Grape Fruit',           'kategori' => 'FRUIT SERIES', 'harga' => 8000,  'terlaris' => false],
            ['nama' => 'Strawberry Fruit',      'kategori' => 'FRUIT SERIES', 'harga' => 8000,  'terlaris' => false],

            // Kletikan (camilan kering/kriuk)
            ['nama' => 'Keripik Pedas',         'kategori' => 'KLETIKAN',     'harga' => 2000,  'terlaris' => true],
            ['nama' => 'Makaroni Pedas',        'kategori' => 'KLETIKAN',     'harga' => 2000,  'terlaris' => false],
            ['nama' => 'Basreng Pedas',         'kategori' => 'KLETIKAN',     'harga' => 2000,  'terlaris' => false],
            ['nama' => 'Mie Lidi',              'kategori' => 'KLETIKAN',     'harga' => 2000,  'terlaris' => false],
            ['nama' => 'Kerupuk Seblak',        'kategori' => 'KLETIKAN',     'harga' => 2000,  'terlaris' => false],
            ['nama' => 'Keripik Kaca',          'kategori' => 'KLETIKAN',     'harga' => 3000,  'terlaris' => false],

            // Snack (gorengan & camilan hangat)
            ['nama' => 'Cireng Isi',            'kategori' => 'SNACK',        'harga' => 3000,  'terlaris' => false],
            ['nama' => 'Gorengan Bakwan',       'kategori' => 'SNACK',        'harga' => 2000,  'terlaris' => false],
            ['nama' => 'Gorengan Tempe',        'kategori' => 'SNACK',        'harga' => 2000,  'terlaris' => false],
            ['nama' => 'Tahu Isi',              'kategori' => 'SNACK',        'harga' => 2000,  'terlaris' => false],
            ['nama' => 'Pisang Goreng',         'kategori' => 'SNACK',        'harga' => 2000,  'terlaris' => false],
            ['nama' => 'Risol Mayo',            'kategori' => 'SNACK',        'harga' => 4000,  'terlaris' => false],
            ['nama' => 'Tahu Crispy',           'kategori' => 'SNACK',        'harga' => 5000,  'terlaris' => false],
            ['nama' => 'Sosis Goreng',          'kategori' => 'SNACK',        'harga' => 5000,  'terlaris' => false],
            ['nama' => 'Kentang Goreng',        'kategori' => 'SNACK',        'harga' => 8000,  'terlaris' => true],
        ];

        $disk = Storage::disk('public');

        foreach ($katalog as $item) {
            $slug = Str::slug($item['nama']);
            $gambar = null;
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $kandidat = "menu/{$slug}.{$ext}";
                if ($disk->exists($kandidat)) {
                    $gambar = $kandidat;
                    break;
                }
            }

            $atribut = [
                'kategori' => $item['kategori'],
                'harga'    => $item['harga'],
                'terlaris' => $item['terlaris'],
                'tersedia' => true,
            ];
            if ($gambar !== null) {
                $atribut['gambar'] = $gambar;
            }

            Menu::updateOrCreate(['nama' => $item['nama']], $atribut);
        }
    }
}
