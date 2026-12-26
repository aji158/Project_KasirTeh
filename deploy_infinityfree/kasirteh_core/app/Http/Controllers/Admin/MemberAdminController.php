<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;

class MemberAdminController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('q', ''));
        $cariNoHp = Member::normalisasiNoHp($cari);

        $daftarMember = Member::query()
            ->withCount('transaksi')
            ->when($cari !== '', function ($q) use ($cari, $cariNoHp) {
                $q->where(function ($sub) use ($cari, $cariNoHp) {
                    $sub->where('nama', 'like', "%{$cari}%")
                        ->orWhere('no_hp', 'like', "%{$cariNoHp}%");
                });
            })
            ->orderByDesc('aktif')
            ->orderByDesc('poin')
            ->orderBy('nama')
            ->get();

        $totalMember = Member::count();
        $totalAktif = Member::where('aktif', true)->count();
        $totalPoin = (int) Member::sum('poin');

        return view('admin.member', [
            'daftarMember' => $daftarMember,
            'cari' => $cari,
            'totalMember' => $totalMember,
            'totalAktif' => $totalAktif,
            'totalPoin' => $totalPoin,
        ]);
    }

    public function toggle(Member $member)
    {
        $member->update(['aktif' => ! $member->aktif]);
        $status = $member->aktif ? 'Aktif' : 'Nonaktif';

        return redirect()
            ->route('admin.member')
            ->with('pesan_sukses', "Status member {$member->nama} diubah menjadi {$status}.");
    }
}
