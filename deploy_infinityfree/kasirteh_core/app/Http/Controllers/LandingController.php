<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Promo;
use Illuminate\Support\Carbon;

class LandingController extends Controller
{
    public function index()
    {
        $menu = Menu::where('tersedia', true)
            ->orderByDesc('terlaris')
            ->orderBy('kategori')
            ->orderBy('nama')
            ->get();

        $today = Carbon::today();
        $promoAktif = Promo::where('aktif', true)
            ->where(fn ($q) => $q->whereNull('berlaku_dari')->orWhere('berlaku_dari', '<=', $today))
            ->where(fn ($q) => $q->whereNull('berlaku_hingga')->orWhere('berlaku_hingga', '>=', $today))
            ->with('menuGratis:id,nama,harga')
            ->orderByDesc('id')
            ->get();

        return view('landing', compact('menu', 'promoAktif'));
    }
}
