<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class KasirAdminController extends Controller
{
    public function index(Request $request)
    {
        $adaErrorPassword = session('errors')?->hasAny(['password_lama', 'password_baru']) ?? false;
        $tab = ($request->query('tab') === 'profil' || $adaErrorPassword) ? 'profil' : 'kasir';

        return view('admin.akun', [
            'pengguna' => Auth::user(),
            'kasir'    => Pengguna::where('peran', 'kasir')->orderBy('nama')->get(),
            'tab'      => $tab,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama'     => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:pengguna,username',
            'password' => 'required|string|min:8',
        ], $this->pesan(), [
            'nama'     => 'Nama kasir',
            'username' => 'Username',
            'password' => 'Password',
        ]);

        Pengguna::create([
            ...$data,
            'peran' => 'kasir',
            'aktif' => true,
        ]);

        return back()->with('pesan_sukses', 'Kasir berhasil ditambahkan.');
    }

    public function update(Request $request, Pengguna $pengguna)
    {
        $this->pastikanKasir($pengguna);

        $pengguna->update($request->validate([
            'nama' => 'required|string|max:100',
        ], $this->pesan(), ['nama' => 'Nama kasir']));

        return back()->with('pesan_sukses', 'Nama kasir berhasil diperbarui.');
    }

    public function reset(Request $request, Pengguna $pengguna)
    {
        $this->pastikanKasir($pengguna);

        $data = $request->validate([
            'password' => 'required|string|min:8',
        ], $this->pesan(), ['password' => 'Password']);

        $pengguna->update(['password' => Hash::make($data['password'])]);

        return back()->with('pesan_sukses', 'Password kasir berhasil direset.');
    }

    public function toggle(Pengguna $pengguna)
    {
        $this->pastikanKasir($pengguna);

        $pengguna->update(['aktif' => ! $pengguna->aktif]);

        return back()->with('pesan_sukses', $pengguna->aktif ? 'Akun kasir diaktifkan.' : 'Akun kasir dinonaktifkan.');
    }

    private function pastikanKasir(Pengguna $pengguna): void
    {
        abort_unless($pengguna->peran === 'kasir', 404);
    }

    private function pesan(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string'   => ':attribute harus berupa teks.',
            'max'      => ':attribute maksimal :max karakter.',
            'min'      => ':attribute minimal :min karakter.',
            'unique'   => 'Username sudah dipakai.',
        ];
    }
}
