<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\DetailTransaksi;
use App\Models\HadiahPoin;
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
            'mode_tukar_poin'       => 'nullable|in:tidak,potongan,hadiah',
            'poin_dipakai'          => 'nullable|integer|min:0',
            'hadiah_poin_id'        => 'nullable|integer|exists:hadiah_poin,id',
            'metode_pembayaran'     => 'required|in:tunai,qris',
            'jumlah_dibayar'        => 'nullable|integer',
        ]);

        $modeTukar = $data['mode_tukar_poin'] ?? 'tidak';
        if ($modeTukar !== 'tidak' && empty($data['member_id'])) {
            return response()->json(['message' => 'Pilih member terlebih dahulu untuk menukar poin.'], 422);
        }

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

        // Validasi hadiah poin jika mode tukar hadiah
        $hadiahPoin = null;
        $menuHadiah = null;
        $poinDipakai = 0;
        $diskonPoin = 0;
        $tambahanHadiah = false;

        if ($modeTukar === 'hadiah') {
            if (empty($data['hadiah_poin_id'])) {
                return response()->json(['message' => 'Pilih hadiah poin yang ingin ditukar.'], 422);
            }
            $hadiahPoin = HadiahPoin::with('menu.bahan')->find($data['hadiah_poin_id']);
            if (! $hadiahPoin || ! $hadiahPoin->aktif || ! $hadiahPoin->menu || ! $hadiahPoin->menu->tersedia) {
                return response()->json(['message' => 'Hadiah poin tidak aktif atau menu sedang tidak tersedia.'], 422);
            }
            $menuHadiah = $hadiahPoin->menu;
            $poinDipakai = (int) $hadiahPoin->poin_dibutuhkan;
            $diskonPoin = (int) $menuHadiah->harga;
        }

        // Hitung subtotal keranjang & subtotal berbayar (tanpa 1 pcs hadiah poin)
        $subtotalKeranjang = 0;
        foreach ($data['keranjang'] as $item) {
            $subtotalKeranjang += $menuMap[$item['menu_id']]->harga * $item['jumlah'];
        }
        $totalItem = collect($data['keranjang'])->sum('jumlah');

        $subtotal = $subtotalKeranjang;
        $subtotalBerbayar = $subtotalKeranjang;
        if ($menuHadiah) {
            $adaDiKeranjang = collect($data['keranjang'])->contains('menu_id', $menuHadiah->id);
            if ($adaDiKeranjang) {
                $subtotalBerbayar = max(0, $subtotalKeranjang - (int) $menuHadiah->harga);
            } else {
                $tambahanHadiah = true;
                $subtotal += (int) $menuHadiah->harga;
            }
        }

        // Validasi & hitung diskon promo (basis subtotal berbayar agar tidak diskon ganda atas item hadiah)
        $diskonPromo = 0;
        $promo = null;
        $itemGratis = null;
        $tambahanPromoGratis = false;

        if (! empty($data['promo_id'])) {
            $today = Carbon::today();
            $promo = Promo::with('menuGratis.bahan')->find($data['promo_id']);

            if (
                ! $promo || ! $promo->aktif
                || ($promo->berlaku_dari  && $promo->berlaku_dari->gt($today))
                || ($promo->berlaku_hingga && $promo->berlaku_hingga->lt($today))
            ) {
                return response()->json(['message' => 'Promo tidak valid.'], 422);
            }

            if ($promo->jenis === 'persentase') {
                $diskonPromo = (int) round($subtotalBerbayar * $promo->nilai / 100);
            } elseif ($promo->jenis === 'nominal') {
                if ($promo->min_total_belanja && $subtotalBerbayar < $promo->min_total_belanja) {
                    return response()->json(['message' => 'Subtotal belum memenuhi syarat promo.'], 422);
                }
                $diskonPromo = min((int) $promo->nilai, $subtotalBerbayar);
            } elseif ($promo->jenis === 'gratis_item') {
                if ($promo->min_jumlah_item && $totalItem < $promo->min_jumlah_item) {
                    return response()->json(['message' => 'Jumlah item belum memenuhi syarat promo.'], 422);
                }
                $itemGratis = $promo->menuGratis;
                $diskonPromo = (int) $itemGratis->harga;
                $qtyItemGratis = (int) collect($data['keranjang'])
                    ->where('menu_id', $itemGratis->id)
                    ->sum('jumlah');
                $butuhQty = ($menuHadiah && $menuHadiah->id === $itemGratis->id) ? 2 : 1;
                if ($qtyItemGratis < $butuhQty) {
                    $tambahanPromoGratis = true;
                    $subtotal += (int) $itemGratis->harga;
                }
            }
        }

        // Validasi penukaran potongan harga (kelipatan 10 poin = Rp3.000)
        if ($modeTukar === 'potongan') {
            $tagihanSetelahPromo = max(0, $subtotal - $diskonPromo);
            $poinDipakai = (int) ($data['poin_dipakai'] ?? 0);

            if (
                $poinDipakai < Member::KELIPATAN_TUKAR_POIN
                || ($poinDipakai % Member::KELIPATAN_TUKAR_POIN) !== 0
            ) {
                return response()->json([
                    'message' => 'Penukaran potongan harga harus kelipatan ' . Member::KELIPATAN_TUKAR_POIN . ' poin.',
                ], 422);
            }

            $diskonPoin = Member::hitungPotonganPoin($poinDipakai);
            if ($diskonPoin > $tagihanSetelahPromo) {
                return response()->json(['message' => 'Potongan poin melebihi total tagihan setelah promo.'], 422);
            }
        }

        $totalDiskon = min($subtotal, $diskonPromo + $diskonPoin);
        $totalBayar = max(0, $subtotal - $totalDiskon);

        // Validasi nominal sesuai metode pembayaran
        if ($data['metode_pembayaran'] === 'tunai') {
            $request->validate(['jumlah_dibayar' => "required|integer|min:{$totalBayar}"]);
        } elseif ($totalBayar < 1) {
            return response()->json(['message' => 'Total pembayaran QRIS minimal Rp1. Gunakan metode Tunai untuk transaksi Rp0.'], 422);
        }

        $adalahQris = $data['metode_pembayaran'] === 'qris';
        $poinDidapat = 0;

        try {
            DB::transaction(function () use (
                $data, $menuMap, $subtotal, $totalDiskon, $diskonPoin, $totalBayar,
                $promo, $itemGratis, $tambahanPromoGratis, $hadiahPoin, $menuHadiah,
                $tambahanHadiah, $poinDipakai, $adalahQris, &$transaksi, &$poinDidapat
            ) {
                $member = null;
                if (! empty($data['member_id'])) {
                    $member = Member::lockForUpdate()->find($data['member_id']);
                    if (! $member || ! $member->aktif) {
                        throw new \Exception('Member tidak aktif atau tidak ditemukan.');
                    }
                    if ($poinDipakai > 0 && $member->poin < $poinDipakai) {
                        throw new \Exception('Saldo poin member tidak mencukupi.');
                    }
                }

                // Susun keranjang lengkap (gabungkan qty per menu_id termasuk item hadiah & promo gratis)
                $qtyPerMenu = [];
                foreach ($data['keranjang'] as $item) {
                    $mid = (int) $item['menu_id'];
                    $qtyPerMenu[$mid] = ($qtyPerMenu[$mid] ?? 0) + (int) $item['jumlah'];
                }
                if ($tambahanHadiah && $menuHadiah) {
                    $qtyPerMenu[$menuHadiah->id] = ($qtyPerMenu[$menuHadiah->id] ?? 0) + 1;
                    $menuMap[$menuHadiah->id] = $menuHadiah->loadMissing('bahan');
                }
                if ($tambahanPromoGratis && $itemGratis) {
                    $qtyPerMenu[$itemGratis->id] = ($qtyPerMenu[$itemGratis->id] ?? 0) + 1;
                    $menuMap[$itemGratis->id] = $itemGratis->loadMissing('bahan');
                }

                // Cek stok bahan
                $kebutuhan = [];
                foreach ($qtyPerMenu as $menuId => $qty) {
                    $menu = $menuMap[$menuId];
                    foreach ($menu->bahan as $bahan) {
                        $kebutuhan[$bahan->id] = ($kebutuhan[$bahan->id] ?? 0)
                            + ($bahan->pivot->jumlah * $qty);
                    }
                }

                // Kunci, cek, dan simpan instance terkunci untuk dipakai saat decrement
                ksort($kebutuhan);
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
                    'hadiah_poin_id'     => $hadiahPoin?->id,
                    'poin_dipakai'       => $poinDipakai,
                    'subtotal'           => $subtotal,
                    'total_diskon'       => $totalDiskon,
                    'diskon_poin'        => $diskonPoin,
                    'total_bayar'        => $totalBayar,
                    'metode_pembayaran'  => $data['metode_pembayaran'],
                    'jumlah_dibayar'     => $adalahQris ? null : ($data['jumlah_dibayar'] ?? null),
                    'kembalian'          => $kembalian,
                    'status'             => $adalahQris ? 'pending' : 'lunas',
                ]);

                foreach ($qtyPerMenu as $menuId => $qty) {
                    $menu = $menuMap[$menuId];
                    DetailTransaksi::create([
                        'transaksi_id' => $transaksi->id,
                        'menu_id'      => $menu->id,
                        'nama_menu'    => $menu->nama,
                        'harga_satuan' => $menu->harga,
                        'jumlah'       => $qty,
                        'subtotal'     => $menu->harga * $qty,
                    ]);
                }

                // Potong poin yang ditukar (Tunai maupun QRIS, agar tidak terjadi double-spend pada QRIS pending)
                if ($member && $poinDipakai > 0) {
                    $poinSebelum = $member->poin;
                    $poinSesudah = $poinSebelum - $poinDipakai;
                    $member->decrement('poin', $poinDipakai);
                    $member->poin = $poinSesudah;

                    $keteranganTukar = $menuHadiah
                        ? "Tukar hadiah {$menuHadiah->nama} ({$invoice})"
                        : "Tukar potongan harga ({$invoice})";

                    RiwayatPoin::create([
                        'member_id'    => $member->id,
                        'transaksi_id' => $transaksi->id,
                        'jenis'        => 'keluar',
                        'jumlah_poin'  => -$poinDipakai,
                        'poin_sebelum' => $poinSebelum,
                        'poin_sesudah' => $poinSesudah,
                        'keterangan'   => $keteranganTukar,
                    ]);
                }

                // QRIS: stok & poin baru didapat baru diproses saat pembayaran terkonfirmasi lunas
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

                // Tambah poin baru member dari total_bayar akhir di dalam transaksi DB yang sama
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
                DB::transaction(function () use ($transaksi) {
                    $trx = Transaksi::whereKey($transaksi->id)->lockForUpdate()->first();
                    if ($trx && $trx->status === 'pending') {
                        $trx->status = 'batal';
                        $trx->save();
                        $this->kembalikanPoinTransaksi($trx, 'QRIS gagal dibuat');
                    }
                });

                return response()->json([
                    'message' => 'Gagal memulai pembayaran Midtrans: ' . $e->getMessage(),
                ], 502);
            }

            return response()->json([
                'transaksi' => $transaksi->fresh()->load('detail', 'promo', 'member', 'hadiahPoin.menu'),
                'snap_token' => $snapToken,
                'poin_dipakai' => $poinDipakai,
                'diskon_poin' => $diskonPoin,
                'poin_didapat' => 0,
            ]);
        }

        return response()->json([
            'transaksi' => $transaksi->fresh()->load('detail', 'promo', 'member', 'hadiahPoin.menu'),
            'poin_dipakai' => $poinDipakai,
            'diskon_poin' => $diskonPoin,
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
                'transaksi' => $transaksi->load('detail', 'promo', 'member', 'hadiahPoin.menu'),
                'poin_dipakai' => (int) $transaksi->poin_dipakai,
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
                'transaksi' => $transaksi->load('detail', 'promo', 'member', 'hadiahPoin.menu'),
                'poin_dipakai' => (int) $transaksi->poin_dipakai,
                'poin_didapat' => 0,
            ]);
        }

        $hasil = $this->prosesStatusMidtrans($transaksi, $transactionStatus, $fraudStatus);

        return response()->json([
            'status' => $hasil['transaksi']->status,
            'midtrans_status' => $transactionStatus,
            'transaksi' => $hasil['transaksi'],
            'poin_dipakai' => (int) $hasil['transaksi']->poin_dipakai,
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
                $this->kembalikanPoinTransaksi($trx, 'QRIS dibatalkan kasir');

                return $trx;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'batal',
            'message' => 'Transaksi QRIS berhasil dibatalkan.',
            'transaksi' => $terbaru->fresh()->load('detail', 'promo', 'member', 'hadiahPoin.menu'),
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
                $this->kembalikanPoinTransaksi($trx, 'QRIS ' . $transactionStatus);
            }

            return $trx;
        });

        return [
            'transaksi' => $terbaru->fresh()->load('detail', 'promo', 'member', 'hadiahPoin.menu'),
            'poin_didapat' => $poinDidapat,
        ];
    }

    /** Kembalikan poin member secara idempoten saat transaksi QRIS batal/kedaluwarsa. */
    private function kembalikanPoinTransaksi(Transaksi $trx, string $alasan): void
    {
        $poinKembali = (int) $trx->poin_dipakai;
        if (! $trx->member_id || $poinKembali <= 0) {
            return;
        }

        $adaPotongan = RiwayatPoin::where('transaksi_id', $trx->id)
            ->where('jenis', 'keluar')
            ->exists();
        $sudahKembali = RiwayatPoin::where('transaksi_id', $trx->id)
            ->where('jenis', 'koreksi')
            ->where('jumlah_poin', '>', 0)
            ->exists();

        if (! $adaPotongan || $sudahKembali) {
            return;
        }

        $member = Member::lockForUpdate()->find($trx->member_id);
        if (! $member) {
            return;
        }

        $poinSebelum = $member->poin;
        $poinSesudah = $poinSebelum + $poinKembali;
        $member->increment('poin', $poinKembali);

        RiwayatPoin::create([
            'member_id'    => $member->id,
            'transaksi_id' => $trx->id,
            'jenis'        => 'koreksi',
            'jumlah_poin'  => $poinKembali,
            'poin_sebelum' => $poinSebelum,
            'poin_sesudah' => $poinSesudah,
            'keterangan'   => "Pengembalian poin ({$alasan}) {$trx->nomor_invoice}",
        ]);
    }
}
