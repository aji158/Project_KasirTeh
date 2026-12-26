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
        $data = $this->validasiMenu($request);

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
        $data = $this->validasiMenu($request);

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

    private function validasiMenu(Request $request): array
    {
        return $request->validate([
            'nama'           => 'required|string|max:100',
            'kategori'       => ['required', Rule::in(array_keys(Menu::KATEGORI))],
            'harga'          => 'required|integer|min:0',
            'terlaris'       => 'boolean',
            'tersedia'       => 'boolean',
            'gambar'         => 'nullable|image|max:2048',
            'bahan'          => 'nullable|array',
            'bahan.*.id'     => 'required|exists:bahan,id',
            'bahan.*.jumlah' => 'required|numeric|min:0.01',
        ], [
            'required'        => ':attribute wajib diisi.',
            'integer'         => ':attribute harus berupa angka bulat.',
            'numeric'         => ':attribute harus berupa angka.',
            'min'             => ':attribute minimal :min.',
            'in'              => 'Pilihan :attribute tidak valid.',
            'exists'          => ':attribute tidak ditemukan.',
            'nama.max'        => 'Nama menu maksimal 100 karakter.',
            'gambar.uploaded' => 'Gambar gagal diupload. Pastikan ukuran file tidak melebihi 2 MB.',
            'gambar.image'    => 'File gambar harus berformat JPG, JPEG, PNG, atau WEBP.',
            'gambar.max'      => 'Ukuran gambar maksimal 2 MB.',
        ], [
            'nama'           => 'Nama menu',
            'kategori'       => 'Kategori',
            'harga'          => 'Harga',
            'gambar'         => 'Gambar menu',
            'bahan.*.id'     => 'Bahan',
            'bahan.*.jumlah' => 'Jumlah bahan',
        ]);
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

