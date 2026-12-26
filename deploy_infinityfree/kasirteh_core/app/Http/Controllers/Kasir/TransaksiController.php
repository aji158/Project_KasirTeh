<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\DetailTransaksi;
use App\Models\Member;
use App\Models\Menu;
use App\Models\Promo;
use App\Models\RiwayatPoin;
use App\Models\RiwayatStok;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    public function simpan(Request $request)
    {
        $data = $request->validate([
            'keranjang'              => 'required|array|min:1',
            'keranjang.*.menu_id'   => 'required|integer|exists:menu,id',
            'keranjang.*.jumlah'    => 'required|integer|min:1',
            'promo_id'              => 'nullable|integer|exists:promo,id',
            'member_id'             => 'nullable|integer|exists:member,id',
            'metode_pembayaran'     => 'required|in:tunai,qris',
            'jumlah_dibayar'        => 'nullable|integer',
        ]);

        // Muat semua menu yang dibutuhkan sekaligus
        $menuIds  = collect($data['keranjang'])->pluck('menu_id');
        $menuMap  = Menu::with('bahan')->whereIn('id', $menuIds)->get()->keyBy('id');

        // Validasi semua menu tersedia
        foreach ($data['keranjang'] as $item) {
            $menu = $menuMap[$item['menu_id']] ?? null;
            if (! $menu || ! $menu->tersedia) {
                return response()->json(['message' => "Menu {$menu?->nama} tidak tersedia."], 422);
            }
        }

        // Hitung subtotal
        $subtotal = 0;
        foreach ($data['keranjang'] as $item) {
            $subtotal += $menuMap[$item['menu_id']]->harga * $item['jumlah'];
        }
        $totalItem = collect($data['keranjang'])->sum('jumlah');

        // Validasi & hitung diskon
        $totalDiskon  = 0;
        $promo        = null;
        $itemGratis   = null;

        if (! empty($data['promo_id'])) {
            $today = Carbon::today();
            $promo = Promo::with('menuGratis')->find($data['promo_id']);

            if (
                ! $promo || ! $promo->aktif
                || ($promo->berlaku_dari  && $promo->berlaku_dari->gt($today))
                || ($promo->berlaku_hingga && $promo->berlaku_hingga->lt($today))
            ) {
                return response()->json(['message' => 'Promo tidak valid.'], 422);
            }

            if ($promo->jenis === 'persentase') {
                $totalDiskon = (int) round($subtotal * $promo->nilai / 100);
            } elseif ($promo->jenis === 'nominal') {
                if ($promo->min_total_belanja && $subtotal < $promo->min_total_belanja) {
                    return response()->json(['message' => 'Subtotal belum memenuhi syarat promo.'], 422);
                }
                $totalDiskon = (int) $promo->nilai;
            } elseif ($promo->jenis === 'gratis_item') {
                if ($promo->min_jumlah_item && $totalItem < $promo->min_jumlah_item) {
                    return response()->json(['message' => 'Jumlah item belum memenuhi syarat promo.'], 422);
                }
                $itemGratis  = $promo->menuGratis;
                $totalDiskon = $itemGratis->harga;
            }
        }

        $totalBayar = max(0, $subtotal - $totalDiskon);

        // Validasi nominal tunai
        if ($data['metode_pembayaran'] === 'tunai') {
            $request->validate(['jumlah_dibayar' => "required|integer|min:{$totalBayar}"]);
        }

        $poinDidapat = 0;

        try {
            DB::transaction(function () use (
                $data, $menuMap, $subtotal, $totalDiskon, $totalBayar, $promo, $itemGratis, &$transaksi, &$poinDidapat
            ) {
                $member = null;
                if (! empty($data['member_id'])) {
                    $member = Member::lockForUpdate()->find($data['member_id']);
                    if (! $member || ! $member->aktif) {
                        throw new \Exception('Member tidak aktif atau tidak ditemukan.');
                    }
                }

                // Susun keranjang lengkap (termasuk item gratis jika ada)
                $keranjang = collect($data['keranjang']);
                if ($itemGratis) {
                    $existing = $keranjang->firstWhere('menu_id', $itemGratis->id);
                    if ($existing) {
                        // item gratis sudah ada di keranjang — diskon = harga × 1 (tidak kalikan qty)
                    } else {
                        $keranjang->push(['menu_id' => $itemGratis->id, 'jumlah' => 1]);
                        $menuMap[$itemGratis->id] = $itemGratis->loadMissing('bahan');
                    }
                }

                // Cek & kurangi stok bahan
                $kebutuhan = [];
                foreach ($keranjang as $item) {
                    $menu = $menuMap[$item['menu_id']];
                    foreach ($menu->bahan as $bahan) {
                        $kebutuhan[$bahan->id] = ($kebutuhan[$bahan->id] ?? 0)
                            + ($bahan->pivot->jumlah * $item['jumlah']);
                    }
                }

                // Kunci, cek, dan simpan instance terkunci untuk dipakai saat decrement
                $bahanTerkunci = [];
                foreach ($kebutuhan as $bahanId => $jumlah) {
                    $bahan = Bahan::lockForUpdate()->find($bahanId);
                    if ($bahan->stok < $jumlah) {
                        throw new \Exception("Stok {$bahan->nama} tidak mencukupi.");
                    }
                    $bahanTerkunci[$bahanId] = $bahan;
                }

                // Generate nomor invoice INV-YYMMDD-NNN
                $prefix = 'INV-' . now()->format('ymd') . '-';
                // Ambil nomor urut tertinggi (bukan count) agar aman jika ada invoice yang dihapus
                $lastInvoice = Transaksi::where('nomor_invoice', 'like', $prefix . '%')
                    ->lockForUpdate()
                    ->orderByDesc('nomor_invoice')
                    ->value('nomor_invoice');
                $seq     = $lastInvoice ? ((int) substr($lastInvoice, -3)) + 1 : 1;
                $invoice = $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);

                $kembalian = $data['metode_pembayaran'] === 'tunai'
                    ? ($data['jumlah_dibayar'] - $totalBayar)
                    : null;

                $transaksi = Transaksi::create([
                    'nomor_invoice'      => $invoice,
                    'pengguna_id'        => auth()->id(),
                    'promo_id'           => $promo?->id,
                    'member_id'          => $member?->id,
                    'subtotal'           => $subtotal,
                    'total_diskon'       => $totalDiskon,
                    'total_bayar'        => $totalBayar,
                    'metode_pembayaran'  => $data['metode_pembayaran'],
                    'jumlah_dibayar'     => $data['jumlah_dibayar'] ?? null,
                    'kembalian'          => $kembalian,
                    'status'             => 'lunas',
                ]);

                foreach ($keranjang as $item) {
                    $menu = $menuMap[$item['menu_id']];
                    // Item gratis: subtotalnya = 0 jika menu ini adalah item gratis promo
                    $isGratis = $itemGratis && $menu->id === $itemGratis->id;
                    DetailTransaksi::create([
                        'transaksi_id' => $transaksi->id,
                        'menu_id'      => $menu->id,
                        'nama_menu'    => $menu->nama,
                        'harga_satuan' => $isGratis ? 0 : $menu->harga,
                        'jumlah'       => $item['jumlah'],
                        'subtotal'     => $isGratis ? 0 : $menu->harga * $item['jumlah'],
                    ]);
                }

                // Kurangi stok bahan & catat riwayat
                foreach ($kebutuhan as $bahanId => $jumlah) {
                    $bahan = $bahanTerkunci[$bahanId];
                    $sebelum = $bahan->stok;
                    $bahan->decrement('stok', $jumlah);
                    RiwayatStok::create([
                        'bahan_id'         => $bahanId,
                        'pengguna_id'      => auth()->id(),
                        'jenis'            => 'keluar',
                        'jumlah_perubahan' => -$jumlah,
                        'stok_sebelum'     => $sebelum,
                        'stok_sesudah'     => $sebelum - $jumlah,
                        'keterangan'       => "Transaksi {$invoice}",
                    ]);
                }

                // Tambah poin member & catat riwayat di dalam transaksi DB yang sama
                if ($member) {
                    $poinDidapat = Member::hitungPoin($totalBayar);
                    if ($poinDidapat > 0) {
                        $poinSebelum = $member->poin;
                        $poinSesudah = $poinSebelum + $poinDidapat;
                        $member->increment('poin', $poinDidapat);
                        RiwayatPoin::create([
                            'member_id'    => $member->id,
                            'transaksi_id' => $transaksi->id,
                            'jenis'        => 'masuk',
                            'jumlah_poin'  => $poinDidapat,
                            'poin_sebelum' => $poinSebelum,
                            'poin_sesudah' => $poinSesudah,
                            'keterangan'   => "Transaksi {$invoice}",
                        ]);
                    }
                }
            });
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'transaksi' => $transaksi->load('detail', 'promo', 'member'),
            'poin_didapat' => $poinDidapat,
        ]);
    }
}
