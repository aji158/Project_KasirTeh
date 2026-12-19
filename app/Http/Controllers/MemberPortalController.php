<?php

namespace App\Http\Controllers;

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

        return view('member.index', [
            'noHpInput' => $noHpInput,
            'noHpNormal' => $noHpNormal,
            'statusPencarian' => $statusPencarian,
            'member' => $member,
            'riwayatPoin' => $riwayatPoin,
            'rupiahPerPoin' => Member::RUPIAH_PER_POIN,
        ]);
    }
}
