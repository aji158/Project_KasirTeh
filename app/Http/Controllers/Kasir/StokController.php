<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\RiwayatStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StokController extends Controller
{
    public function index()
    {
        $bahan   = Bahan::orderBy('nama')->get()->groupBy('jenis');
        $riwayat = RiwayatStok::with('bahan', 'pengguna')
            ->orderByDesc('dibuat_pada')
            ->limit(50)
            ->get();

        return view('kasir.stok', compact('bahan', 'riwayat'));
    }

    public function update(Request $request, Bahan $bahan)
    {
        $data = $request->validate([
            'aksi'      => 'required|in:tambah,kurangi',
            'jumlah'    => 'required|numeric|min:0.01',
            'alasan'    => 'required|in:stok_masuk,koreksi',
            'keterangan'=> 'nullable|string|max:255',
        ]);

        $jumlah  = (float) $data['jumlah'];
        $tambah  = $data['aksi'] === 'tambah';
        $jenis   = $data['alasan'] === 'stok_masuk' ? 'masuk' : 'koreksi';
        $delta   = $tambah ? $jumlah : -$jumlah;

        try {
            DB::transaction(function () use ($bahan, $tambah, $jumlah, $delta, $jenis, $data) {
                $bahanTerkunci = Bahan::lockForUpdate()->findOrFail($bahan->id);

                if (! $tambah && $bahanTerkunci->stok < $jumlah) {
                    throw new \RuntimeException("Stok {$bahanTerkunci->nama} tidak mencukupi untuk dikurangi sejumlah {$jumlah}.");
                }

                $sebelum = $bahanTerkunci->stok;
                $bahanTerkunci->increment('stok', $delta);

                RiwayatStok::create([
                    'bahan_id'         => $bahanTerkunci->id,
                    'pengguna_id'      => auth()->id(),
                    'jenis'            => $jenis,
                    'jumlah_perubahan' => $delta,
                    'stok_sebelum'     => $sebelum,
                    'stok_sesudah'     => $sebelum + $delta,
                    'keterangan'       => $data['keterangan'] ?? null,
                ]);
            });
        } catch (\RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('pesan_error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => "Stok {$bahan->nama} berhasil diperbarui."]);
        }

        return back()->with('pesan_sukses', "Stok {$bahan->nama} berhasil diperbarui.");
    }
}
