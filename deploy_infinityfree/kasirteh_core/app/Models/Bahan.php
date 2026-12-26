<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Bahan extends Model
{
    use HasFactory;

    protected $table = 'bahan';

    protected $fillable = ['nama', 'jenis', 'satuan', 'stok', 'stok_minimum'];

    protected function casts(): array
    {
        return [
            'stok' => 'decimal:2',
            'stok_minimum' => 'decimal:2',
        ];
    }

    public function menu()
    {
        return $this->belongsToMany(Menu::class, 'komposisi_menu', 'bahan_id', 'menu_id')
            ->withPivot('jumlah');
    }

    public function komposisi()
    {
        return $this->hasMany(KomposisiMenu::class, 'bahan_id');
    }

    public function riwayatStok()
    {
        return $this->hasMany(RiwayatStok::class, 'bahan_id');
    }
}
