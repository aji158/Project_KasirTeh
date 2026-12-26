<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PastikanPeran
{
    public function handle(Request $request, Closure $next, string $peran): Response
    {
        if (! $request->user()) {
            return redirect()->route('login')->with('pesan_error', 'Silakan login terlebih dahulu.');
        }

        if (! $request->user()->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('pesan_error', 'Akun Anda dinonaktifkan. Hubungi admin.');
        }

        if ($request->user()->peran !== $peran) {
            $tujuan = $request->user()->peran === 'admin' ? 'admin.laporan' : 'kasir.pos';
            return redirect()->route($tujuan)->with('pesan_error', 'Akses ditolak.');
        }

        return $next($request);
    }
}
