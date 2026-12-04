<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Menu;
use App\Models\Ingredient;
use App\Models\MenuIngredient;
use App\Models\Promo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Users
        User::create([
            'name' => 'Sari Admin',
            'username' => 'Sari.Admin',
            'role' => 'admin',
            'password' => Hash::make('admin123'),
        ]);

        User::create([
            'name' => 'Budi Kasir',
            'username' => 'budi.kasir',
            'role' => 'kasir',
            'password' => Hash::make('kasir123'),
        ]);

        // Ingredients
        $serbukTeh = Ingredient::create(['name' => 'Serbuk Teh', 'type' => 'bahan_baku', 'unit' => 'gr', 'stock' => 1000, 'min_stock' => 100]);
        $gula = Ingredient::create(['name' => 'Gula Pasir', 'type' => 'bahan_baku', 'unit' => 'gr', 'stock' => 2000, 'min_stock' => 200]);
        $susuKental = Ingredient::create(['name' => 'Susu Kental Manis', 'type' => 'bahan_baku', 'unit' => 'ml', 'stock' => 1500, 'min_stock' => 150]);
        $serbukMangga = Ingredient::create(['name' => 'Serbuk Mangga', 'type' => 'bahan_baku', 'unit' => 'gr', 'stock' => 800, 'min_stock' => 80]);
        $serbukMatcha = Ingredient::create(['name' => 'Serbuk Matcha', 'type' => 'bahan_baku', 'unit' => 'gr', 'stock' => 500, 'min_stock' => 50]);
        $kerupuk = Ingredient::create(['name' => 'Kerupuk Udang', 'type' => 'bahan_baku', 'unit' => 'pcs', 'stock' => 200, 'min_stock' => 20]);
        $cupPlastik = Ingredient::create(['name' => 'Cup Plastik 500ml', 'type' => 'kemasan', 'unit' => 'pcs', 'stock' => 500, 'min_stock' => 50]);
        $sedotan = Ingredient::create(['name' => 'Sedotan', 'type' => 'kemasan', 'unit' => 'pcs', 'stock' => 500, 'min_stock' => 50]);
        $kantong = Ingredient::create(['name' => 'Kantong Plastik', 'type' => 'kemasan', 'unit' => 'pcs', 'stock' => 300, 'min_stock' => 30]);

        // Menus
        $esTehOriginal = Menu::create(['name' => 'Es Teh Original', 'category' => 'ES TEH', 'price' => 5000, 'is_featured' => true]);
        $esTehMangga = Menu::create(['name' => 'Es Teh Mangga', 'category' => 'ES TEH', 'price' => 7000]);
        $esTehMatcha = Menu::create(['name' => 'Es Teh Matcha', 'category' => 'ES TEH', 'price' => 8000]);
        $susuCoklat = Menu::create(['name' => 'Susu Coklat', 'category' => 'SUSU', 'price' => 8000]);
        $susuVanila = Menu::create(['name' => 'Susu Vanila', 'category' => 'SUSU', 'price' => 8000]);
        $kletikanOriginal = Menu::create(['name' => 'Kletikan Original', 'category' => 'KLETIKAN', 'price' => 10000, 'is_featured' => true]);
        $snackKerupuk = Menu::create(['name' => 'Snack Kerupuk', 'category' => 'SNACK', 'price' => 3000]);

        // Resep (menu_ingredients)
        MenuIngredient::insert([
            ['menu_id' => $esTehOriginal->id, 'ingredient_id' => $serbukTeh->id, 'qty' => 15],
            ['menu_id' => $esTehOriginal->id, 'ingredient_id' => $gula->id, 'qty' => 20],
            ['menu_id' => $esTehOriginal->id, 'ingredient_id' => $cupPlastik->id, 'qty' => 1],
            ['menu_id' => $esTehOriginal->id, 'ingredient_id' => $sedotan->id, 'qty' => 1],

            ['menu_id' => $esTehMangga->id, 'ingredient_id' => $serbukTeh->id, 'qty' => 15],
            ['menu_id' => $esTehMangga->id, 'ingredient_id' => $serbukMangga->id, 'qty' => 10],
            ['menu_id' => $esTehMangga->id, 'ingredient_id' => $gula->id, 'qty' => 15],
            ['menu_id' => $esTehMangga->id, 'ingredient_id' => $cupPlastik->id, 'qty' => 1],
            ['menu_id' => $esTehMangga->id, 'ingredient_id' => $sedotan->id, 'qty' => 1],

            ['menu_id' => $esTehMatcha->id, 'ingredient_id' => $serbukTeh->id, 'qty' => 10],
            ['menu_id' => $esTehMatcha->id, 'ingredient_id' => $serbukMatcha->id, 'qty' => 10],
            ['menu_id' => $esTehMatcha->id, 'ingredient_id' => $gula->id, 'qty' => 15],
            ['menu_id' => $esTehMatcha->id, 'ingredient_id' => $cupPlastik->id, 'qty' => 1],
            ['menu_id' => $esTehMatcha->id, 'ingredient_id' => $sedotan->id, 'qty' => 1],

            ['menu_id' => $susuCoklat->id, 'ingredient_id' => $susuKental->id, 'qty' => 50],
            ['menu_id' => $susuCoklat->id, 'ingredient_id' => $gula->id, 'qty' => 10],
            ['menu_id' => $susuCoklat->id, 'ingredient_id' => $cupPlastik->id, 'qty' => 1],
            ['menu_id' => $susuCoklat->id, 'ingredient_id' => $sedotan->id, 'qty' => 1],

            ['menu_id' => $susuVanila->id, 'ingredient_id' => $susuKental->id, 'qty' => 50],
            ['menu_id' => $susuVanila->id, 'ingredient_id' => $gula->id, 'qty' => 10],
            ['menu_id' => $susuVanila->id, 'ingredient_id' => $cupPlastik->id, 'qty' => 1],
            ['menu_id' => $susuVanila->id, 'ingredient_id' => $sedotan->id, 'qty' => 1],

            ['menu_id' => $kletikanOriginal->id, 'ingredient_id' => $serbukTeh->id, 'qty' => 20],
            ['menu_id' => $kletikanOriginal->id, 'ingredient_id' => $gula->id, 'qty' => 25],
            ['menu_id' => $kletikanOriginal->id, 'ingredient_id' => $cupPlastik->id, 'qty' => 1],
            ['menu_id' => $kletikanOriginal->id, 'ingredient_id' => $sedotan->id, 'qty' => 1],
            ['menu_id' => $kletikanOriginal->id, 'ingredient_id' => $kantong->id, 'qty' => 1],

            ['menu_id' => $snackKerupuk->id, 'ingredient_id' => $kerupuk->id, 'qty' => 5],
            ['menu_id' => $snackKerupuk->id, 'ingredient_id' => $kantong->id, 'qty' => 1],
        ]);

        // Promo aktif
        Promo::create([
            'name' => 'Diskon 10%',
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
            'valid_from' => null,
            'valid_until' => null,
        ]);
    }
}
