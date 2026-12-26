<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;

class MemberKasirController extends Controller
{
    public function cari(Request $request)
    {
        $noHpNormal = Member::normalisasiNoHp((string) $request->query('no_hp', ''));

        if ($noHpNormal === '') {
            return response()->json([
                'status' => 'kosong',
                'message' => 'Masukkan nomor HP member.',
            ], 422);
        }

        $member = Member::where('no_hp', $noHpNormal)->first();

        if (! $member) {
            return response()->json([
                'status' => 'tidak_ditemukan',
                'no_hp' => $noHpNormal,
                'message' => 'Nomor HP belum terdaftar.',
            ], 404);
        }

        if (! $member->aktif) {
            return response()->json([
                'status' => 'nonaktif',
                'message' => 'Member dengan nomor ini sedang nonaktif.',
            ], 422);
        }

        return response()->json([
            'status' => 'ditemukan',
            'member' => [
                'id' => $member->id,
                'nama' => $member->nama,
                'no_hp' => $member->no_hp,
                'poin' => $member->poin,
            ],
        ]);
    }

    public function daftar(Request $request)
    {
        $request->merge([
            'nama' => trim((string) $request->input('nama', '')),
            'no_hp' => Member::normalisasiNoHp((string) $request->input('no_hp', '')),
        ]);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'regex:/^0[0-9]{8,14}$/', 'unique:member,no_hp'],
        ], [
            'nama.required' => 'Nama member wajib diisi.',
            'nama.max' => 'Nama member maksimal 100 karakter.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Format nomor HP tidak valid. Gunakan angka 08xxxxxxxxxx atau +628xxxxxxxxxx.',
            'no_hp.unique' => 'Nomor HP sudah terdaftar sebagai member.',
        ]);

        $member = Member::create([
            'nama' => $data['nama'],
            'no_hp' => $data['no_hp'],
            'poin' => 0,
            'aktif' => true,
        ]);

        return response()->json([
            'message' => 'Member baru berhasil didaftarkan.',
            'member' => [
                'id' => $member->id,
                'nama' => $member->nama,
                'no_hp' => $member->no_hp,
                'poin' => $member->poin,
            ],
        ], 201);
    }
}
