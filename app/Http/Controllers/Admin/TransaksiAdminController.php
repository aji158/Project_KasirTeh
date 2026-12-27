<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TransaksiAdminController extends Controller
{
    public function index(Request $request)
    {
        $dari = $this->parseTanggal($request->query('tanggal_dari'));
        $sampai = $this->parseTanggal($request->query('tanggal_sampai'));
        $kasirId = $request->filled('kasir_id') && ctype_digit((string) $request->query('kasir_id'))
            ? (int) $request->query('kasir_id')
            : null;

        if ($dari && $sampai && $dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $query = Transaksi::with(['pengguna', 'detail', 'promo', 'member', 'hadiahPoin.menu']);

        if ($dari) {
            $query->where('created_at', '>=', $dari->copy()->startOfDay());
        }
        if ($sampai) {
            $query->where('created_at', '<=', $sampai->copy()->endOfDay());
        }
        if ($kasirId !== null) {
            $query->where('pengguna_id', $kasirId);
        }

        $ringkasan = [
            'jumlah' => (clone $query)->count(),
            'lunas' => (clone $query)->where('status', 'lunas')->count(),
            'omzet' => (int) (clone $query)->where('status', 'lunas')->sum('total_bayar'),
        ];

        $transaksi = $query->latest()->paginate(50)->withQueryString();
        $daftarKasir = Pengguna::orderBy('nama')->get(['id', 'nama', 'peran']);

        return view('admin.transaksi', [
            'transaksi' => $transaksi,
            'tanggalDari' => $dari?->format('Y-m-d') ?? '',
            'tanggalSampai' => $sampai?->format('Y-m-d') ?? '',
            'kasirId' => $kasirId,
            'daftarKasir' => $daftarKasir,
            'ringkasan' => $ringkasan,
        ]);
    }

    private function parseTanggal(mixed $nilai): ?Carbon
    {
        if (! is_string($nilai) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
