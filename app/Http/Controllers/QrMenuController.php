<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class QrMenuController extends Controller
{
    public function index(): View
    {
         return view('menu.qr-menu');
    }

    public function data(): JsonResponse
    {
        $menus = Menu::with('category')
            ->where('status_aktif', 1)
            ->orderBy('nama_menu')
            ->get()
            ->map(function ($menu) {
                return [
                    'id_menu' => $menu->id_menu,
                    'name' => $menu->nama_menu ?? $menu->name,
                    'description' => $menu->deskripsi,
                    'price' => $menu->harga,
                    'image_url' => $menu->gambar
                        ? asset('storage/' . $menu->gambar)
                        : null,
                    'category' => $menu->category
                        ? [
                            'name' => $menu->category->nama ?? $menu->category->name,
                        ]
                        : null,
                ];
            });

        return response()->json($menus);
    }
}
