<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MenuAdminController extends Controller
{
    public function index()
    {
        return view('admin.menu', [
            'menu'  => Menu::with('bahan')->orderBy('kategori')->orderBy('nama')->get(),
            'bahan' => Bahan::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama'           => 'required|string|max:100',
            'kategori'       => ['required', Rule::in(array_keys(Menu::KATEGORI))],
            'harga'          => 'required|integer|min:0',
            'terlaris'       => 'boolean',
            'tersedia'       => 'boolean',
            'gambar'         => 'nullable|image|max:2048',
            'bahan'          => 'nullable|array',
            'bahan.*.id'     => 'required|exists:bahan,id',
            'bahan.*.jumlah' => 'required|numeric|min:0.01',
        ]);

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('menu', 'public');
        }
        $data['terlaris'] = $request->boolean('terlaris');
        $data['tersedia'] = $request->boolean('tersedia', true);

        $menu = Menu::create($data);
        $this->syncKomposisi($menu, $request->input('bahan', []));

        return back()->with('pesan_sukses', 'Menu berhasil ditambahkan.');
    }

    public function update(Request $request, Menu $menu)
    {
        $data = $request->validate([
            'nama'           => 'required|string|max:100',
            'kategori'       => ['required', Rule::in(array_keys(Menu::KATEGORI))],
            'harga'          => 'required|integer|min:0',
            'terlaris'       => 'boolean',
            'tersedia'       => 'boolean',
            'gambar'         => 'nullable|image|max:2048',
            'bahan'          => 'nullable|array',
            'bahan.*.id'     => 'required|exists:bahan,id',
            'bahan.*.jumlah' => 'required|numeric|min:0.01',
        ]);

        if ($request->hasFile('gambar')) {
            if ($menu->gambar) Storage::disk('public')->delete($menu->gambar);
            $data['gambar'] = $request->file('gambar')->store('menu', 'public');
        }
        $data['terlaris'] = $request->boolean('terlaris');
        $data['tersedia'] = $request->boolean('tersedia', true);

        $menu->update($data);
        $this->syncKomposisi($menu, $request->input('bahan', []));

        return back()->with('pesan_sukses', 'Menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu)
    {
        if ($menu->gambar) Storage::disk('public')->delete($menu->gambar);
        $menu->komposisi()->delete();
        $menu->delete();
        return back()->with('pesan_sukses', 'Menu berhasil dihapus.');
    }

    private function syncKomposisi(Menu $menu, array $bahan): void
    {
        $sync = [];
        foreach ($bahan as $b) {
            if (!empty($b['id']) && !empty($b['jumlah'])) {
                $sync[$b['id']] = ['jumlah' => $b['jumlah']];
            }
        }
        $menu->bahan()->sync($sync);
    }
}

