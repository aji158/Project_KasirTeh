<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Promo extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'type', 'value', 'min_qty', 'min_total',
        'free_menu_id', 'valid_from', 'valid_until', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'is_active' => 'boolean',
            'valid_from' => 'date',
            'valid_until' => 'date',
        ];
    }

    public function freeMenu()
    {
        return $this->belongsTo(Menu::class, 'free_menu_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
