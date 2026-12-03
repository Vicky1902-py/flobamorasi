<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Fungsi pembantu untuk menentukan arah dashboard berdasarkan Role
    private function redirectBasedOnRole()
    {
        // Jika peran user adalah Siswa, arahkan ke dashboard khusus siswa
        if (Auth::user()->hasRole('Siswa')) {
            return redirect()->intended('/siswa/dashboard');
        }
        
        // Selain siswa (Superadmin/Admin/Guru), arahkan ke dashboard utama
        return redirect()->intended('/dashboard');
    }

    // Menampilkan Halaman Login
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole();
        }
        return view('auth.login');
    }

    // Memproses Data Login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $loggedIn = false;

        // Coba login menggunakan Email
        if (Auth::attempt(['email' => $credentials['login'], 'password' => $credentials['password'], 'status' => 'active'])) {
            $loggedIn = true;
        }
        // Jika gagal, coba menggunakan Username
        elseif (Auth::attempt(['username' => $credentials['login'], 'password' => $credentials['password'], 'status' => 'active'])) {
            $loggedIn = true;
        }

        if ($loggedIn) {
            $request->session()->regenerate();
            return $this->redirectBasedOnRole();
        }

        // Jika keduanya gagal
        return back()->withErrors([
            'login' => 'Kredensial tidak ditemukan atau akun sedang dinonaktifkan.',
        ])->onlyInput('login');
    }

    // Memproses Logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}