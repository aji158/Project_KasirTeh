<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Promo;
use Illuminate\Http\Request;

class PromoAdminController extends Controller
{
    public function index()
    {
        return view('admin.promo', [
            'promo' => Promo::with('menuGratis')->orderByDesc('aktif')->orderByDesc('berlaku_dari')->get(),
            'menu'  => Menu::orderBy('kategori')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Promo::create($this->data($request));

        return back()->with('pesan_sukses', 'Promo berhasil ditambahkan.');
    }

    public function update(Request $request, Promo $promo)
    {
        $promo->update($this->data($request));

        return back()->with('pesan_sukses', 'Promo berhasil diperbarui.');
    }

    public function nonaktifkan(Promo $promo)
    {
        $promo->update(['aktif' => ! $promo->aktif]);

        return back()->with('pesan_sukses', $promo->aktif ? 'Promo diaktifkan.' : 'Promo dinonaktifkan.');
    }

    private function data(Request $request): array
    {
        $rules = [
            'nama'              => 'required|string|max:100',
            'jenis'             => 'required|in:persentase,nominal,gratis_item',
            'nilai'             => 'nullable|numeric',
            'min_total_belanja' => 'nullable|numeric|min:0',
            'min_jumlah_item'   => 'nullable|integer|min:1',
            'menu_gratis_id'    => 'nullable|exists:menu,id',
            'berlaku_dari'      => 'nullable|date',
            'berlaku_hingga'    => 'nullable|date',
            'aktif'             => 'boolean',
        ];

        if ($request->filled('berlaku_dari') && $request->filled('berlaku_hingga')) {
            $rules['berlaku_hingga'] = 'nullable|date|after_or_equal:berlaku_dari';
        }

        $jenis = $request->input('jenis');
        if ($jenis === 'persentase') {
            $rules['nilai'] = 'required|numeric|min:1|max:100';
        } elseif ($jenis === 'nominal') {
            $rules['nilai'] = 'required|numeric|gt:0';
        } elseif ($jenis === 'gratis_item') {
            $rules['menu_gratis_id']  = 'required|exists:menu,id';
            $rules['min_jumlah_item'] = 'required|integer|min:1';
        }

        $data = $request->validate($rules, [
            'required'       => ':attribute wajib diisi.',
            'numeric'        => ':attribute harus berupa angka.',
            'integer'        => ':attribute harus berupa bilangan bulat.',
            'min'            => ':attribute minimal :min.',
            'max'            => ':attribute maksimal :max.',
            'gt'             => ':attribute harus lebih dari :value.',
            'in'             => 'Pilihan :attribute tidak valid.',
            'exists'         => ':attribute tidak ditemukan.',
            'date'           => ':attribute harus berupa tanggal yang valid.',
            'after_or_equal' => ':attribute tidak boleh lebih awal dari :date.',
            'boolean'        => ':attribute tidak valid.',
        ], [
            'nama'              => 'Nama promo',
            'jenis'             => 'Jenis promo',
            'nilai'             => 'Nilai promo',
            'min_total_belanja' => 'Minimal total belanja',
            'min_jumlah_item'   => 'Minimal jumlah item',
            'menu_gratis_id'    => 'Menu gratis',
            'berlaku_dari'      => 'Berlaku dari',
            'berlaku_hingga'    => 'Berlaku hingga',
            'aktif'             => 'Status aktif',
        ]);

        $data['aktif']            = $request->boolean('aktif');
        $data['min_total_belanja'] = $data['min_total_belanja'] ?? null;
        $data['min_jumlah_item']   = $data['min_jumlah_item'] ?? null;
        $data['berlaku_dari']      = $data['berlaku_dari'] ?? null;
        $data['berlaku_hingga']    = $data['berlaku_hingga'] ?? null;

        if ($jenis === 'gratis_item') {
            $data['nilai'] = 0;
        } else {
            $data['menu_gratis_id'] = null;
        }

        return $data;
    }
}
