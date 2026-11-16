<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    // Menampilkan halaman form login web
    public function showLoginForm()
    {
        return view('auth.login');
    }

    // Memproses data login web
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        // Autentikasi menggunakan kolom phone dan password
        if (Auth::attempt(['phone' => $credentials['phone'], 'password' => $credentials['password']])) {
            $request->session()->regenerate();

            $user = Auth::user();

            // Arahkan ke dasbor masing-masing berdasarkan peran
            if ($user->role === 'manajer') {
                return redirect()->route('manager.index');
            } elseif ($user->role === 'kasir') {
                return redirect()->route('cashier.index');
            }

            // Jika peran selain manajer/kasir (misal: pelanggan), tolak akses web
            Auth::logout();
            return back()->withErrors(['phone' => 'Akses ditolak. Akun pelanggan hanya dapat digunakan di aplikasi APK.']);
        }

        return back()->withErrors([
            'phone' => 'Nomor HP atau password salah.',
        ])->onlyInput('phone');
    }
}