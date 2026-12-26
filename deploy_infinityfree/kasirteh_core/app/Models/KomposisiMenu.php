<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KomposisiMenu extends Model
{
    protected $table = 'komposisi_menu';

    public $timestamps = false;

    protected $fillable = ['menu_id', 'bahan_id', 'jumlah'];

    protected function casts(): array
    {
        return ['jumlah' => 'decimal:2'];
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    public function bahan()
    {
        return $this->belongsTo(Bahan::class, 'bahan_id');
    }
}
