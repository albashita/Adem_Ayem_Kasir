<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const ROLES = ['owner', 'admin', 'kasir'];

    public function index()
    {
        return view('pengguna.index', [
            'pageKey' => 'pengguna',
            'users'   => User::orderBy('id_pengguna')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:30'],
            'username' => ['required', 'string', 'max:25', 'unique:pengguna,nama_pengguna'],
            'password' => ['required', 'string', 'min:6', 'max:50'],
            'role'     => ['required', Rule::in(self::ROLES)],
        ]);

        User::create([
            'nama'          => $data['name'],
            'nama_pengguna' => $data['username'],
            'kata_sandi'    => $data['password'],
            'peran'         => $data['role'],
            'status_aktif'  => 1,
        ]);

        return redirect()->route('pengguna.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:30'],
            'username' => [
                'required', 'string', 'max:25',
                Rule::unique('pengguna', 'nama_pengguna')->ignore($user->id_pengguna, 'id_pengguna'),
            ],
            'password' => ['nullable', 'string', 'min:6', 'max:50'],
            'role'     => ['required', Rule::in(self::ROLES)],
        ]);

        $updateData = [
            'nama'          => $data['name'],
            'nama_pengguna' => $data['username'],
            'peran'         => $data['role'],
        ];

        if (!empty($data['password'])) {
            $updateData['kata_sandi'] = $data['password']; // hashed by cast
        }

        $user->update($updateData);

        return redirect()->route('pengguna.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id_pengguna === $request->user()->id_pengguna) {
            return back()->withErrors(['hapus' => 'Tidak bisa menghapus akun sendiri.']);
        }

        try {
            $user->delete();
        } catch (QueryException $e) {
            return back()->withErrors(['hapus' => 'Pengguna ini sudah punya riwayat data, jadi tidak bisa dihapus.']);
        }

        return redirect()->route('pengguna.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}
