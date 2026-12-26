<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Menu;

class MenuKasirController extends Controller
{
    public function index()
    {
        $menu = Menu::orderBy('kategori')->orderBy('nama')->get();
        return view('kasir.menu', compact('menu'));
    }
}
