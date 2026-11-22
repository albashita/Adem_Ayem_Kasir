<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Auth menggunakan kolom aktual: nama_pengguna, kata_sandi, status_aktif
        $credentials = [
            'nama_pengguna' => $request->input('username'),
            'password'      => $request->input('password'),
            'status_aktif'  => 1,
        ];

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            return redirect($this->homeByRole(Auth::user()->peran));
        }

        return back()
            ->withErrors(['username' => 'Username atau password salah.'])
            ->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function homeByRole(string $role): string
    {
        return match ($role) {
            'kasir' => route('kasir.index'),
            default => route('dashboard'), // owner dan admin
        };
    }
}
