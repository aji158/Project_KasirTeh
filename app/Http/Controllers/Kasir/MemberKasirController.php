<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;

class MemberKasirController extends Controller
{
    public function cari(Request $request)
    {
        $kataKunci = trim((string) ($request->query('q') ?? $request->query('no_hp') ?? ''));

        if ($kataKunci === '') {
            return response()->json([
                'status' => 'kosong',
                'message' => 'Masukkan nama atau nomor HP member.',
            ], 422);
        }

        $formatMember = fn (Member $m) => [
            'id' => $m->id,
            'nama' => $m->nama,
            'no_hp' => $m->no_hp,
            'poin' => $m->poin,
        ];

        $adaHuruf = (bool) preg_match('/[a-zA-Z]/', $kataKunci);

        if (! $adaHuruf) {
            $noHpNormal = Member::normalisasiNoHp($kataKunci);

            if ($noHpNormal === '') {
                return response()->json([
                    'status' => 'kosong',
                    'message' => 'Masukkan nama atau nomor HP member.',
                ], 422);
            }

            $member = Member::where('no_hp', $noHpNormal)->first();

            if ($member) {
                if (! $member->aktif) {
                    return response()->json([
                        'status' => 'nonaktif',
                        'message' => 'Member dengan nomor ini sedang nonaktif.',
                    ], 422);
                }

                return response()->json([
                    'status' => 'ditemukan',
                    'member' => $formatMember($member),
                ]);
            }

            $cocokSebagian = Member::where('aktif', true)
                ->where('no_hp', 'like', '%'.$noHpNormal.'%')
                ->orderBy('nama')
                ->limit(8)
                ->get();

            if ($cocokSebagian->isNotEmpty()) {
                return response()->json([
                    'status' => 'daftar',
                    'members' => $cocokSebagian->map($formatMember)->values(),
                ]);
            }

            return response()->json([
                'status' => 'tidak_ditemukan',
                'no_hp' => $noHpNormal,
                'message' => 'Nomor HP belum terdaftar.',
            ], 404);
        }

        $cocokNama = Member::where('aktif', true)
            ->where('nama', 'like', '%'.$kataKunci.'%')
            ->orderBy('nama')
            ->limit(8)
            ->get();

        if ($cocokNama->isNotEmpty()) {
            if ($cocokNama->count() === 1) {
                $satu = $cocokNama->first();

                return response()->json([
                    'status' => 'ditemukan',
                    'member' => $formatMember($satu),
                    'members' => [$formatMember($satu)],
                ]);
            }

            return response()->json([
                'status' => 'daftar',
                'members' => $cocokNama->map($formatMember)->values(),
            ]);
        }

        $adaNonaktif = Member::where('aktif', false)
            ->where('nama', 'like', '%'.$kataKunci.'%')
            ->exists();

        if ($adaNonaktif) {
            return response()->json([
                'status' => 'nonaktif',
                'message' => 'Member dengan nama tersebut sedang nonaktif.',
            ], 422);
        }

        return response()->json([
            'status' => 'tidak_ditemukan',
            'kata_kunci' => $kataKunci,
            'message' => 'Member tidak ditemukan. Gunakan nomor HP jika ingin daftar kilat.',
        ], 404);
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
