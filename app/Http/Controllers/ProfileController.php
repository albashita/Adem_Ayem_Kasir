<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            // batas max disamakan dengan kolom di database (nama 30, nama_pengguna 25)
            'name'             => 'required|string|max:30',
            'username'         => 'required|string|max:25|unique:pengguna,nama_pengguna,' . $user->id_pengguna . ',id_pengguna',
            'password'         => 'nullable|string|min:6|confirmed',
            'current_password' => 'nullable|string',
        ], [
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min'       => 'Password baru minimal 6 karakter.',
            'username.unique'    => 'Username sudah dipakai.',
        ]);

        // Ganti password: password lama wajib benar
        if (!empty($data['password'])) {
            if (!Hash::check($data['current_password'] ?? '', $user->kata_sandi)) {
                return response()->json([
                    'errors' => ['current_password' => ['Password lama salah.']],
                ], 422);
            }
            $user->kata_sandi = Hash::make($data['password']);
        }

        $user->nama          = $data['name'];
        $user->nama_pengguna = $data['username'];
        $user->save();

        return response()->json([
            'name'     => $user->nama,
            'username' => $user->nama_pengguna,
        ]);
    }
}
