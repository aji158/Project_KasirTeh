<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HadiahPoin extends Model
{
    use HasFactory;

    protected $table = 'hadiah_poin';

    protected $fillable = [
        'menu_id',
        'poin_dibutuhkan',
        'aktif',
    ];

    protected $attributes = [
        'aktif' => true,
    ];

    protected function casts(): array
    {
        return [
            'poin_dibutuhkan' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'hadiah_poin_id');
    }
}
