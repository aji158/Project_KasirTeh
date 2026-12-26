<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\RiwayatStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StokAdminController extends Controller
{
    public function index()
    {
        return view('admin.stok', [
            'bahan'   => Bahan::orderBy('jenis')->orderBy('nama')->get()->groupBy('jenis'),
            'riwayat' => RiwayatStok::with('bahan')->latest('dibuat_pada')->take(50)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama'          => 'required|string|max:100',
            'jenis'         => 'required|in:bahan_baku,kemasan',
            'satuan'        => 'required|string|max:20',
            'stok'          => 'required|numeric|min:0',
            'stok_minimum'  => 'required|numeric|min:0',
        ]);
        Bahan::create($data);
        return back()->with('pesan_sukses', 'Bahan berhasil ditambahkan.');
    }

    public function update(Request $request, Bahan $bahan)
    {
        $data = $request->validate([
            'nama'         => 'required|string|max:100',
            'satuan'       => 'required|string|max:20',
            'stok_minimum' => 'required|numeric|min:0',
        ]);
        $bahan->update($data);
        return back()->with('pesan_sukses', 'Bahan berhasil diperbarui.');
    }
}
