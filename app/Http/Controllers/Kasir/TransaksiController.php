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
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    public function simpan(Request $request, MidtransService $midtrans)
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
                // Jika menu gratis belum ada di keranjang, tambahkan ke subtotal agar tidak terjadi diskon ganda
                if (! collect($data['keranjang'])->contains('menu_id', $itemGratis->id)) {
                    $subtotal += $itemGratis->harga;
                }
            }
        }

        $totalBayar = max(0, $subtotal - $totalDiskon);

        // Validasi nominal sesuai metode pembayaran
        if ($data['metode_pembayaran'] === 'tunai') {
            $request->validate(['jumlah_dibayar' => "required|integer|min:{$totalBayar}"]);
        } elseif ($totalBayar < 1) {
            return response()->json(['message' => 'Total pembayaran QRIS minimal Rp1.'], 422);
        }

        $adalahQris = $data['metode_pembayaran'] === 'qris';
        $poinDidapat = 0;

        try {
            DB::transaction(function () use (
                $data, $menuMap, $subtotal, $totalDiskon, $totalBayar, $promo, $itemGratis, $adalahQris, &$transaksi, &$poinDidapat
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

                // Cek stok bahan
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

                $kembalian = $adalahQris
                    ? null
                    : ($data['jumlah_dibayar'] - $totalBayar);

                $transaksi = Transaksi::create([
                    'nomor_invoice'      => $invoice,
                    'midtrans_order_id'  => $adalahQris ? ($invoice . '-' . time()) : null,
                    'pengguna_id'        => auth()->id(),
                    'promo_id'           => $promo?->id,
                    'member_id'          => $member?->id,
                    'subtotal'           => $subtotal,
                    'total_diskon'       => $totalDiskon,
                    'total_bayar'        => $totalBayar,
                    'metode_pembayaran'  => $data['metode_pembayaran'],
                    'jumlah_dibayar'     => $adalahQris ? null : ($data['jumlah_dibayar'] ?? null),
                    'kembalian'          => $kembalian,
                    'status'             => $adalahQris ? 'pending' : 'lunas',
                ]);

                foreach ($keranjang as $item) {
                    $menu = $menuMap[$item['menu_id']];
                    DetailTransaksi::create([
                        'transaksi_id' => $transaksi->id,
                        'menu_id'      => $menu->id,
                        'nama_menu'    => $menu->nama,
                        'harga_satuan' => $menu->harga,
                        'jumlah'       => $item['jumlah'],
                        'subtotal'     => $menu->harga * $item['jumlah'],
                    ]);
                }

                // QRIS: stok & poin baru diproses saat pembayaran terkonfirmasi lunas
                if ($adalahQris) {
                    return;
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

        if ($adalahQris) {
            try {
                // Panggil API Midtrans di luar DB::transaction agar tidak menahan lock baris
                $snapToken = $midtrans->buatSnapToken($transaksi);
                $transaksi->update(['snap_token' => $snapToken]);
            } catch (\Throwable $e) {
                $transaksi->update(['status' => 'batal']);

                return response()->json([
                    'message' => 'Gagal memulai pembayaran Midtrans: ' . $e->getMessage(),
                ], 502);
            }

            return response()->json([
                'transaksi' => $transaksi->fresh()->load('detail', 'promo', 'member'),
                'snap_token' => $snapToken,
                'poin_didapat' => 0,
            ]);
        }

        return response()->json([
            'transaksi' => $transaksi->load('detail', 'promo', 'member'),
            'poin_didapat' => $poinDidapat,
        ]);
    }

    public function cekStatus(Transaksi $transaksi, MidtransService $midtrans)
    {
        if ($transaksi->pengguna_id !== auth()->id()) {
            abort(403);
        }

        if ($transaksi->metode_pembayaran !== 'qris' || empty($transaksi->midtrans_order_id)) {
            return response()->json(['message' => 'Transaksi ini bukan pembayaran Midtrans.'], 422);
        }

        if ($transaksi->status !== 'pending') {
            $poinDidapat = (int) RiwayatPoin::where('transaksi_id', $transaksi->id)
                ->where('jenis', 'masuk')
                ->sum('jumlah_poin');

            return response()->json([
                'status' => $transaksi->status,
                'midtrans_status' => $transaksi->status === 'lunas' ? 'settlement' : 'cancel',
                'transaksi' => $transaksi->load('detail', 'promo', 'member'),
                'poin_didapat' => $poinDidapat,
            ]);
        }

        try {
            $statusData = $midtrans->cekStatus($transaksi->midtrans_order_id);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        $transactionStatus = (string) ($statusData['transaction_status'] ?? 'pending');
        $fraudStatus = isset($statusData['fraud_status']) ? (string) $statusData['fraud_status'] : null;

        if ($transactionStatus === 'not_found') {
            return response()->json([
                'status' => 'pending',
                'midtrans_status' => 'not_found',
                'message' => 'Pelanggan belum memilih metode pembayaran di Midtrans.',
                'transaksi' => $transaksi->load('detail', 'promo', 'member'),
                'poin_didapat' => 0,
            ]);
        }

        $hasil = $this->prosesStatusMidtrans($transaksi, $transactionStatus, $fraudStatus);

        return response()->json([
            'status' => $hasil['transaksi']->status,
            'midtrans_status' => $transactionStatus,
            'transaksi' => $hasil['transaksi'],
            'poin_didapat' => $hasil['poin_didapat'],
        ]);
    }

    public function batal(Transaksi $transaksi)
    {
        if ($transaksi->pengguna_id !== auth()->id()) {
            abort(403);
        }

        try {
            $terbaru = DB::transaction(function () use ($transaksi) {
                $trx = Transaksi::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();

                if ($trx->metode_pembayaran !== 'qris' || $trx->status !== 'pending') {
                    throw new \RuntimeException('Hanya transaksi QRIS berstatus menunggu yang dapat dibatalkan.');
                }

                $trx->status = 'batal';
                $trx->save();

                return $trx;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'batal',
            'message' => 'Transaksi QRIS berhasil dibatalkan.',
            'transaksi' => $terbaru->fresh()->load('detail', 'promo', 'member'),
        ]);
    }

    public function callback(Request $request, MidtransService $midtrans)
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = $request->filled('fraud_status') ? (string) $request->input('fraud_status') : null;

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '' || $transactionStatus === '') {
            return response()->json(['message' => 'Payload callback tidak lengkap.'], 422);
        }

        if (! $midtrans->verifikasiSignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $transaksi = Transaksi::where('midtrans_order_id', $orderId)->first();
        if (! $transaksi) {
            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }

        if ((int) round((float) $grossAmount) !== (int) $transaksi->total_bayar) {
            return response()->json(['message' => 'Nominal pembayaran tidak sesuai.'], 422);
        }

        $hasil = $this->prosesStatusMidtrans($transaksi, $transactionStatus, $fraudStatus);

        return response()->json([
            'message' => 'OK',
            'status' => $hasil['transaksi']->status,
        ]);
    }

    private function prosesStatusMidtrans(Transaksi $transaksi, string $transactionStatus, ?string $fraudStatus = null): array
    {
        $poinDidapat = 0;

        $terbaru = DB::transaction(function () use ($transaksi, $transactionStatus, $fraudStatus, &$poinDidapat) {
            $trx = Transaksi::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();

            if ($trx->status !== 'pending') {
                $poinDidapat = (int) RiwayatPoin::where('transaksi_id', $trx->id)
                    ->where('jenis', 'masuk')
                    ->sum('jumlah_poin');

                return $trx;
            }

            $lunas = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus !== 'challenge');
            $batal = in_array($transactionStatus, ['expire', 'cancel', 'deny'], true);

            if ($lunas) {
                $trx->load('detail.menu.bahan');

                $kebutuhan = [];
                foreach ($trx->detail as $detail) {
                    if (! $detail->menu) {
                        continue;
                    }
                    foreach ($detail->menu->bahan as $bahan) {
                        $kebutuhan[$bahan->id] = ($kebutuhan[$bahan->id] ?? 0)
                            + ($bahan->pivot->jumlah * $detail->jumlah);
                    }
                }

                ksort($kebutuhan);
                foreach ($kebutuhan as $bahanId => $jumlah) {
                    $bahan = Bahan::lockForUpdate()->find($bahanId);
                    if (! $bahan) {
                        continue;
                    }
                    $sebelum = $bahan->stok;
                    $bahan->decrement('stok', $jumlah);
                    RiwayatStok::create([
                        'bahan_id'         => $bahanId,
                        'pengguna_id'      => $trx->pengguna_id,
                        'jenis'            => 'keluar',
                        'jumlah_perubahan' => -$jumlah,
                        'stok_sebelum'     => $sebelum,
                        'stok_sesudah'     => $sebelum - $jumlah,
                        'keterangan'       => "Transaksi {$trx->nomor_invoice}",
                    ]);
                }

                if ($trx->member_id) {
                    $member = Member::lockForUpdate()->find($trx->member_id);
                    if ($member && $member->aktif) {
                        $poinDidapat = Member::hitungPoin((int) $trx->total_bayar);
                        if ($poinDidapat > 0) {
                            $poinSebelum = $member->poin;
                            $poinSesudah = $poinSebelum + $poinDidapat;
                            $member->increment('poin', $poinDidapat);
                            RiwayatPoin::create([
                                'member_id'    => $member->id,
                                'transaksi_id' => $trx->id,
                                'jenis'        => 'masuk',
                                'jumlah_poin'  => $poinDidapat,
                                'poin_sebelum' => $poinSebelum,
                                'poin_sesudah' => $poinSesudah,
                                'keterangan'   => "Transaksi {$trx->nomor_invoice}",
                            ]);
                        }
                    }
                }

                $trx->status = 'lunas';
                $trx->save();
            } elseif ($batal) {
                $trx->status = 'batal';
                $trx->save();
            }

            return $trx;
        });

        return [
            'transaksi' => $terbaru->fresh()->load('detail', 'promo', 'member'),
            'poin_didapat' => $poinDidapat,
        ];
    }
}
