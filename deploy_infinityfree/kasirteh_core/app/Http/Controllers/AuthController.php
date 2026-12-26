<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function tampilLogin()
    {
        if (Auth::check()) {
            return $this->redirectSesuaiPeran();
        }

        return view('auth.login');
    }

    public function prosesLogin(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if (! Auth::attempt(['username' => $request->username, 'password' => $request->password], $request->boolean('ingat'))) {
            throw ValidationException::withMessages([
                'username' => 'Username atau password salah.',
            ]);
        }

        if (! Auth::user()->aktif) {
            Auth::logout();

            throw ValidationException::withMessages([
                'username' => 'Akun ini dinonaktifkan. Hubungi admin.',
            ]);
        }

        $request->session()->regenerate();

        return $this->redirectSesuaiPeran();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectSesuaiPeran()
    {
        return Auth::user()->peran === 'admin'
            ? redirect()->route('admin.laporan')
            : redirect()->route('kasir.pos');
    }
}
