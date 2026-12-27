<?php

namespace App\Http\Controllers;

use App\Models\HadiahPoin;
use App\Models\Member;
use Illuminate\Http\Request;

class MemberPortalController extends Controller
{
    public function index(Request $request)
    {
        $noHpInput = (string) $request->query('no_hp', '');
        $sudahCari = $request->query->has('no_hp');
        $noHpNormal = Member::normalisasiNoHp($noHpInput);

        $statusPencarian = 'belum_cari';
        $member = null;
        $riwayatPoin = collect();

        if ($sudahCari) {
            if ($noHpNormal === '') {
                $statusPencarian = 'kosong';
            } else {
                $kandidat = Member::where('no_hp', $noHpNormal)->first();

                if (! $kandidat) {
                    $statusPencarian = 'tidak_ditemukan';
                } elseif (! $kandidat->aktif) {
                    $statusPencarian = 'nonaktif';
                } else {
                    $statusPencarian = 'ditemukan';
                    $member = $kandidat;
                    $riwayatPoin = $kandidat->riwayatPoin()
                        ->with('transaksi:id,nomor_invoice')
                        ->latest('created_at')
                        ->latest('id')
                        ->limit(20)
                        ->get();
                }
            }
        }

        $daftarHadiah = HadiahPoin::with('menu:id,nama,kategori,harga,tersedia')
            ->where('aktif', true)
            ->whereHas('menu', fn ($q) => $q->where('tersedia', true))
            ->orderBy('poin_dibutuhkan')
            ->orderBy('id')
            ->get();

        return view('member.index', [
            'noHpInput' => $noHpInput,
            'noHpNormal' => $noHpNormal,
            'statusPencarian' => $statusPencarian,
            'member' => $member,
            'riwayatPoin' => $riwayatPoin,
            'rupiahPerPoin' => Member::RUPIAH_PER_POIN,
            'nilaiTukarPoin' => Member::NILAI_TUKAR_POIN,
            'kelipatanTukarPoin' => Member::KELIPATAN_TUKAR_POIN,
            'daftarHadiah' => $daftarHadiah,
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

        return redirect()
            ->route('member.index', ['no_hp' => $member->no_hp])
            ->with('pesan_sukses', "Pendaftaran berhasil. Selamat datang, {$member->nama}!");
    }
}
