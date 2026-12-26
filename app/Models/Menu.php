<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Menu extends Model
{
    use HasFactory;

    protected $table = 'menu';

    public const KATEGORI = [
        'TEA SERIES'   => 'Tea Series',
        'SIGNATURE'    => 'Signature',
        'MACCHIATO'    => 'Macchiato',
        'FRUIT SERIES' => 'Fruit Series',
        'KLETIKAN'     => 'Kletikan',
        'SNACK'        => 'Snack',
    ];

    /**
     * Kelompokkan koleksi menu mengikuti urutan resmi Menu::KATEGORI.
     * Kategori di luar daftar tetap ditambahkan di akhir agar tidak ada menu tersembunyi.
     */
    public static function kelompokkan(Collection $menu): Collection
    {
        $perKategori = $menu->groupBy('kategori');
        $hasil = collect();

        foreach (self::KATEGORI as $kode => $label) {
            if ($perKategori->has($kode)) {
                $hasil->push([
                    'kode'  => $kode,
                    'label' => $label,
                    'items' => $perKategori->get($kode),
                ]);
                $perKategori->forget($kode);
            }
        }

        foreach ($perKategori as $kode => $items) {
            $hasil->push([
                'kode'  => $kode,
                'label' => $kode,
                'items' => $items,
            ]);
        }

        return $hasil;
    }

    protected $fillable = ['nama', 'kategori', 'harga', 'gambar', 'terlaris', 'tersedia'];

    protected function casts(): array
    {
        return [
            'terlaris' => 'boolean',
            'tersedia' => 'boolean',
        ];
    }

    public function bahan()
    {
        return $this->belongsToMany(Bahan::class, 'komposisi_menu', 'menu_id', 'bahan_id')
            ->withPivot('jumlah');
    }

    public function komposisi()
    {
        return $this->hasMany(KomposisiMenu::class, 'menu_id');
    }

    public function detailTransaksi()
    {
        return $this->hasMany(DetailTransaksi::class, 'menu_id');
    }
}
