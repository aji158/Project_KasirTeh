<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Menu extends Model
{
    use HasFactory;

    protected $table = 'menu';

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
