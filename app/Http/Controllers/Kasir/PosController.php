<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\HadiahPoin;
use App\Models\Menu;
use App\Models\Promo;
use Illuminate\Support\Carbon;

class PosController extends Controller
{
    public function index()
    {
        $menu = Menu::orderByDesc('terlaris')->orderBy('harga')->orderBy('nama')->get();
        return view('kasir.pos', compact('menu'));
    }

    public function promos()
    {
        $today = Carbon::today();
        $promos = Promo::where('aktif', true)
            ->where(fn ($q) => $q->whereNull('berlaku_dari')->orWhere('berlaku_dari', '<=', $today))
            ->where(fn ($q) => $q->whereNull('berlaku_hingga')->orWhere('berlaku_hingga', '>=', $today))
            ->with('menuGratis:id,nama,harga')
            ->get();

        return response()->json($promos);
    }

    public function hadiahPoin()
    {
        $hadiah = HadiahPoin::with('menu:id,nama,kategori,harga,tersedia')
            ->where('aktif', true)
            ->whereHas('menu')
            ->orderBy('poin_dibutuhkan')
            ->orderBy('id')
            ->get();

        return response()->json($hadiah);
    }
}
