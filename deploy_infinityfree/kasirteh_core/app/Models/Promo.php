<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Promo extends Model
{
    use HasFactory;

    protected $table = 'promo';

    protected $fillable = [
        'nama', 'jenis', 'nilai', 'min_jumlah_item', 'min_total_belanja',
        'menu_gratis_id', 'berlaku_dari', 'berlaku_hingga', 'aktif',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
            'aktif' => 'boolean',
            'berlaku_dari' => 'date:Y-m-d',
            'berlaku_hingga' => 'date:Y-m-d',
        ];
    }

    public function menuGratis()
    {
        return $this->belongsTo(Menu::class, 'menu_gratis_id');
    }

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'promo_id');
    }
}
