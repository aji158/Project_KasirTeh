<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HadiahPoin;
use App\Models\Member;
use App\Models\Menu;
use App\Models\RiwayatPoin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberAdminController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'hadiah' ? 'hadiah' : 'daftar';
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

        $daftarHadiah = HadiahPoin::with('menu:id,nama,kategori,harga,tersedia')
            ->orderByDesc('aktif')
            ->orderBy('poin_dibutuhkan')
            ->orderBy('id')
            ->get();

        $menuSudahHadiah = $daftarHadiah->pluck('menu_id')->all();
        $daftarMenuBaruHadiah = Menu::whereNotIn('id', $menuSudahHadiah)
            ->orderBy('kategori')
            ->orderBy('nama')
            ->get(['id', 'nama', 'kategori', 'harga', 'tersedia']);

        $totalMember = Member::count();
        $totalAktif = Member::where('aktif', true)->count();
        $totalPoin = (int) Member::sum('poin');
        $totalHadiahAktif = $daftarHadiah->where('aktif', true)->count();

        return view('admin.member', [
            'tab' => $tab,
            'daftarMember' => $daftarMember,
            'daftarHadiah' => $daftarHadiah,
            'daftarMenuBaruHadiah' => $daftarMenuBaruHadiah,
            'cari' => $cari,
            'totalMember' => $totalMember,
            'totalAktif' => $totalAktif,
            'totalPoin' => $totalPoin,
            'totalHadiahAktif' => $totalHadiahAktif,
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

    public function koreksiPoin(Request $request, Member $member)
    {
        $data = $request->validate([
            'arah' => ['required', 'in:tambah,kurangi'],
            'jumlah_poin' => ['required', 'integer', 'min:1', 'max:100000'],
            'alasan' => ['required', 'string', 'min:3', 'max:180'],
        ], [
            'arah.required' => 'Pilih jenis koreksi poin.',
            'arah.in' => 'Jenis koreksi tidak valid.',
            'jumlah_poin.required' => 'Jumlah poin wajib diisi.',
            'jumlah_poin.integer' => 'Jumlah poin harus berupa angka bulat.',
            'jumlah_poin.min' => 'Jumlah poin minimal 1.',
            'alasan.required' => 'Alasan koreksi poin wajib diisi.',
            'alasan.min' => 'Alasan koreksi minimal 3 karakter.',
            'alasan.max' => 'Alasan koreksi maksimal 180 karakter.',
        ]);

        $alasan = trim($data['alasan']);
        $jumlah = (int) $data['jumlah_poin'];
        $delta = $data['arah'] === 'tambah' ? $jumlah : -$jumlah;
        $namaAdmin = auth()->user()?->nama ?? 'Admin';

        try {
            DB::transaction(function () use ($member, $delta, $namaAdmin, $alasan) {
                $terkunci = Member::lockForUpdate()->findOrFail($member->id);
                $poinSebelum = (int) $terkunci->poin;
                $poinSesudah = $poinSebelum + $delta;

                if ($poinSesudah < 0) {
                    throw new \RuntimeException(
                        "Saldo poin {$terkunci->nama} hanya {$poinSebelum} poin, tidak bisa dikurangi " . abs($delta) . ' poin.'
                    );
                }

                $terkunci->poin = $poinSesudah;
                $terkunci->save();

                RiwayatPoin::create([
                    'member_id'    => $terkunci->id,
                    'transaksi_id' => null,
                    'jenis'        => 'koreksi',
                    'jumlah_poin'  => $delta,
                    'poin_sebelum' => $poinSebelum,
                    'poin_sesudah' => $poinSesudah,
                    'keterangan'   => "Koreksi admin ({$namaAdmin}): {$alasan}",
                ]);
            });
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('admin.member')
                ->with('pesan_error', $e->getMessage());
        }

        $tanda = $delta > 0 ? '+' : '-';

        return redirect()
            ->route('admin.member')
            ->with('pesan_sukses', "Koreksi poin {$member->nama} ({$tanda}{$jumlah} poin) berhasil dicatat.");
    }

    public function simpanHadiah(Request $request)
    {
        $data = $request->validate([
            'menu_id' => ['required', 'integer', 'exists:menu,id', 'unique:hadiah_poin,menu_id'],
            'poin_dibutuhkan' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'menu_id.required' => 'Pilih menu untuk katalog hadiah.',
            'menu_id.exists' => 'Menu tidak ditemukan.',
            'menu_id.unique' => 'Menu tersebut sudah terdaftar di katalog hadiah poin.',
            'poin_dibutuhkan.required' => 'Jumlah poin dibutuhkan wajib diisi.',
            'poin_dibutuhkan.integer' => 'Jumlah poin harus berupa angka bulat.',
            'poin_dibutuhkan.min' => 'Jumlah poin minimal 1.',
        ]);

        $hadiah = HadiahPoin::create([
            'menu_id' => (int) $data['menu_id'],
            'poin_dibutuhkan' => (int) $data['poin_dibutuhkan'],
            'aktif' => true,
        ])->load('menu');

        return redirect()
            ->route('admin.member', ['tab' => 'hadiah'])
            ->with('pesan_sukses', "Hadiah poin {$hadiah->menu->nama} ({$hadiah->poin_dibutuhkan} poin) ditambahkan.");
    }

    public function ubahHadiah(Request $request, HadiahPoin $hadiahPoin)
    {
        $data = $request->validate([
            'poin_dibutuhkan' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'poin_dibutuhkan.required' => 'Jumlah poin dibutuhkan wajib diisi.',
            'poin_dibutuhkan.integer' => 'Jumlah poin harus berupa angka bulat.',
            'poin_dibutuhkan.min' => 'Jumlah poin minimal 1.',
        ]);

        $hadiahPoin->update([
            'poin_dibutuhkan' => (int) $data['poin_dibutuhkan'],
        ]);
        $hadiahPoin->load('menu');

        return redirect()
            ->route('admin.member', ['tab' => 'hadiah'])
            ->with('pesan_sukses', "Poin hadiah {$hadiahPoin->menu?->nama} diperbarui menjadi {$hadiahPoin->poin_dibutuhkan} poin.");
    }

    public function toggleHadiah(HadiahPoin $hadiahPoin)
    {
        $hadiahPoin->update(['aktif' => ! $hadiahPoin->aktif]);
        $hadiahPoin->load('menu');
        $status = $hadiahPoin->aktif ? 'Aktif' : 'Nonaktif';

        return redirect()
            ->route('admin.member', ['tab' => 'hadiah'])
            ->with('pesan_sukses', "Status hadiah {$hadiahPoin->menu?->nama} diubah menjadi {$status}.");
    }

    public function hapusHadiah(HadiahPoin $hadiahPoin)
    {
        $nama = $hadiahPoin->menu?->nama ?? 'Hadiah';
        $hadiahPoin->delete();

        return redirect()
            ->route('admin.member', ['tab' => 'hadiah'])
            ->with('pesan_sukses', "Hadiah poin {$nama} dihapus dari katalog.");
    }
}
