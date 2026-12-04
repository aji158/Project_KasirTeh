<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuIngredient extends Model
{
    public $timestamps = false;

    protected $fillable = ['menu_id', 'ingredient_id', 'qty'];

    protected function casts(): array
    {
        return ['qty' => 'decimal:2'];
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }
}
