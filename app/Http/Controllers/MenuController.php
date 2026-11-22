<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuIngredient;
use App\Models\StockItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::with('category')
            ->orderBy('id_menu')
            ->get();

        $categories = Category::where('status_aktif', 1)
            ->orderBy('nama')
            ->get();

        return view('menu.index', [
            'pageKey'    => 'menu',
            'menus'      => $menus,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        if (! $request->has('kode_menu') && $request->has('code')) {
            $request->merge(['kode_menu' => $request->input('code')]);
        }

        $validated = $request->validate([
            'kode_menu'           => 'required|string|max:30|unique:menu,kode_menu',
            'name'                => 'required|string|max:20',
            'description'         => 'nullable|string|max:200',
            'price'               => 'required|integer|min:1',
            'categories_id_categorie' => 'required|integer|exists:kategori,id_kategori',
            'image'               => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'kode_menu.required'         => 'Kode menu wajib diisi.',
            'kode_menu.unique'           => 'Kode menu sudah digunakan.',
            'name.required'              => 'Nama menu wajib diisi.',
            'price.required'             => 'Harga wajib diisi.',
        ]);

        if ($request->hasFile('image')) {
            $validated['gambar'] = $request->file('image')->store('menus', 'public');
        }

        $menu = Menu::create([
            'kode_menu'           => $validated['kode_menu'],
            'nama_menu'           => $validated['name'],
            'deskripsi'           => $validated['description'] ?? null,
            'harga'               => $validated['price'],
            'gambar'              => $validated['gambar'] ?? null,
            'status_aktif'        => 1,
            'kategori_id_kategori' => $validated['categories_id_categorie'],
        ]);

        return response()->json([
            'message'   => 'Menu berhasil ditambahkan.',
            'menu'      => $menu->load('category'),
            'code'      => $menu->code,
            'kode_menu' => $menu->kode_menu,
        ], 201);
    }

    public function update(Request $request, Menu $menu)
    {
        if (! $request->has('kode_menu') && $request->has('code')) {
            $request->merge(['kode_menu' => $request->input('code')]);
        }

        $validated = $request->validate([
            'kode_menu'           => 'sometimes|required|string|max:30|unique:menu,kode_menu,' . $menu->id_menu . ',id_menu',
            'name'                => 'required|string|max:20',
            'description'         => 'nullable|string|max:200',
            'price'               => 'required|integer|min:1',
            'categories_id_categorie' => 'required|integer|exists:kategori,id_kategori',
            'image'               => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'kode_menu.required' => 'Kode menu wajib diisi.',
            'kode_menu.unique'   => 'Kode menu sudah digunakan.',
            'name.required'      => 'Nama menu wajib diisi.',
            'price.required'     => 'Harga wajib diisi.',
        ]);

        if ($request->hasFile('image')) {
            if ($menu->gambar) {
                Storage::disk('public')->delete($menu->gambar);
            }
            $validated['gambar'] = $request->file('image')->store('menus', 'public');
        }

        $updateData = [
            'nama_menu'           => $validated['name'],
            'deskripsi'           => $validated['description'] ?? null,
            'harga'               => $validated['price'],
            'kategori_id_kategori' => $validated['categories_id_categorie'],
        ];
        if (isset($validated['kode_menu'])) {
            $updateData['kode_menu'] = $validated['kode_menu'];
        }
        if (isset($validated['gambar'])) {
            $updateData['gambar'] = $validated['gambar'];
        }

        $menu->update($updateData);

        return response()->json([
            'message'   => 'Menu berhasil diperbarui.',
            'menu'      => $menu->fresh()->load('category'),
            'code'      => $menu->code,
            'kode_menu' => $menu->kode_menu,
        ]);
    }

    public function destroy(Menu $menu)
    {
        return DB::transaction(function () use ($menu) {
            // Cek apakah menu sudah pernah dipakai di pesanan
            $hasOrderItems = DB::table('barang_pesanan')
                ->where('menu_id_menu', $menu->id_menu)
                ->exists();

            if ($hasOrderItems) {
                $menu->update(['status_aktif' => false]);

                return response()->json([
                    'action'  => 'deactivated',
                    'message' => "Menu '{$menu->nama_menu}' telah memiliki riwayat transaksi, sehingga statusnya otomatis dinonaktifkan agar tidak merusak data historis.",
                ]);
            }

            // Hapus seluruh relasi resep menu dari menu_bahan
            MenuIngredient::where('menu_id_menu', $menu->id_menu)->delete();

            $imagePath = $menu->gambar;
            $menu->delete();

            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }

            return response()->json([
                'action'  => 'deleted',
                'message' => 'Menu beserta resepnya berhasil dihapus.',
            ]);
        });
    }

    public function data()
    {
        $menus = Menu::with('category')
            ->orderBy('id_menu')
            ->get()
            ->map(function ($menu) {
                $menu->image_url = (
                    $menu->gambar &&
                    str_starts_with($menu->gambar, 'menus/') &&
                    Storage::disk('public')->exists($menu->gambar)
                )
                    ? Storage::disk('public')->url($menu->gambar)
                    : null;

                return $menu;
            });

        return response()->json($menus);
    }

    // Data menu untuk halaman Kasir (hanya menu aktif) beserta estimasi porsi
    public function kasirData()
    {
        $menus = Menu::with(['category', 'ingredients.stockItem'])
            ->where('status_aktif', 1)
            ->orderBy('nama_menu')
            ->get()
            ->map(function ($menu) {
                $hasRecipe    = $menu->ingredients->isNotEmpty();
                $stockEstimate = null;

                if ($hasRecipe) {
                    $minPortions = PHP_INT_MAX;
                    foreach ($menu->ingredients as $ingredient) {
                        $stockItem = $ingredient->stockItem;
                        if (! $stockItem || ! $stockItem->status_aktif) {
                            $minPortions = 0;
                            break;
                        }

                        $qtyRequired = (float) $ingredient->jumlah_dibutuhkan;
                        if ($qtyRequired <= 0) {
                            continue;
                        }

                        $currentStock = (float) $stockItem->stok_saat_ini;
                        $portions     = (int) floor(max(0, $currentStock) / $qtyRequired);
                        $minPortions  = min($minPortions, $portions);
                    }
                    $stockEstimate = ($minPortions === PHP_INT_MAX) ? null : $minPortions;
                }

                return [
                    'id'             => $menu->id_menu,
                    'code'           => $menu->code,
                    'kode_menu'      => $menu->kode_menu,
                    'name'           => $menu->nama_menu,
                    'price'          => $menu->harga,
                    'category_id'    => $menu->kategori_id_kategori,
                    'category'       => $menu->category?->nama,
                    'has_recipe'     => $hasRecipe,
                    'stock_estimate' => $stockEstimate,
                    'image_url'      => (
                        $menu->gambar &&
                        Storage::disk('public')->exists($menu->gambar)
                    )
                        ? Storage::disk('public')->url($menu->gambar)
                        : null,
                ];
            });

        return response()->json($menus);
    }

    /**
     * Endpoint ringan untuk memperbarui estimasi porsi seluruh menu aktif
     */
    public function stockEstimates()
    {
        $menus = Menu::with(['ingredients.stockItem'])
            ->where('status_aktif', 1)
            ->get()
            ->map(function ($menu) {
                $hasRecipe    = $menu->ingredients->isNotEmpty();
                $stockEstimate = null;

                if ($hasRecipe) {
                    $minPortions = PHP_INT_MAX;
                    foreach ($menu->ingredients as $ingredient) {
                        $stockItem = $ingredient->stockItem;
                        if (! $stockItem || ! $stockItem->status_aktif) {
                            $minPortions = 0;
                            break;
                        }

                        $qtyRequired = (float) $ingredient->jumlah_dibutuhkan;
                        if ($qtyRequired <= 0) {
                            continue;
                        }

                        $currentStock = (float) $stockItem->stok_saat_ini;
                        $portions     = (int) floor(max(0, $currentStock) / $qtyRequired);
                        $minPortions  = min($minPortions, $portions);
                    }
                    $stockEstimate = ($minPortions === PHP_INT_MAX) ? null : $minPortions;
                }

                return [
                    'id'             => $menu->id_menu,
                    'has_recipe'     => $hasRecipe,
                    'stock_estimate' => $stockEstimate,
                ];
            });

        return response()->json($menus);
    }

    /**
     * Dapatkan data resep untuk menu tertentu beserta daftar bahan baku yang tersedia.
     */
    public function getRecipe(Request $request, Menu $menu)
    {
        if ($request->user()->peran !== 'owner') {
            abort(403, 'Hanya Owner yang dapat mengakses pengaturan resep.');
        }

        $ingredients = $menu->ingredients()
            ->with('stockItem')
            ->get()
            ->map(function ($ing) {
                return [
                    'id_menu_ingredient'  => $ing->id_menu_bahan,
                    'id_stock_item'       => $ing->stok_barang_id_stok_barang,
                    'name'                => $ing->stockItem?->nama_barang ?? 'Bahan tidak ditemukan',
                    'unit'                => $ing->stockItem?->satuan ?? '-',
                    'quantity_required'   => (float) $ing->jumlah_dibutuhkan,
                    'current_stock'       => $ing->stockItem?->stok_saat_ini ?? 0,
                ];
            });

        $availableStockItems = StockItem::where('status_aktif', true)
            ->orderBy('nama_barang')
            ->get(['id_stok_barang', 'nama_barang', 'satuan', 'stok_saat_ini'])
            ->map(function ($item) {
                return [
                    'id_stock_item' => $item->id_stok_barang,
                    'name'          => $item->nama_barang,
                    'unit'          => $item->satuan,
                    'current_stock' => $item->stok_saat_ini,
                ];
            });

        return response()->json([
            'menu' => [
                'id_menu'   => $menu->id_menu,
                'name'      => $menu->nama_menu,
                'code'      => $menu->code,
                'kode_menu' => $menu->kode_menu,
                'price'     => $menu->harga,
            ],
            'ingredients'          => $ingredients,
            'available_stock_items' => $availableStockItems,
        ]);
    }

    /**
     * Simpan pengaturan resep menu.
     */
    public function saveRecipe(Request $request, Menu $menu)
    {
        if ($request->user()->peran !== 'owner') {
            abort(403, 'Hanya Owner yang dapat mengatur resep menu.');
        }

        $validated = $request->validate([
            'ingredients'                        => 'nullable|array',
            'ingredients.*.id_stock_item'        => 'required|integer|exists:stok_barang,id_stok_barang',
            'ingredients.*.quantity_required'    => 'required|numeric|gt:0',
        ], [
            'ingredients.*.id_stock_item.required' => 'Bahan baku wajib dipilih.',
            'ingredients.*.id_stock_item.exists'   => 'Bahan baku tidak valid.',
            'ingredients.*.quantity_required.required' => 'Jumlah bahan baku wajib diisi.',
            'ingredients.*.quantity_required.numeric'  => 'Jumlah bahan baku harus berupa angka.',
            'ingredients.*.quantity_required.gt'       => 'Jumlah bahan baku harus lebih besar dari 0.',
        ]);

        $ingredientsData = $validated['ingredients'] ?? [];

        // Validasi duplikasi bahan baku dalam resep
        $stockIds = array_column($ingredientsData, 'id_stock_item');
        if (count($stockIds) !== count(array_unique($stockIds))) {
            return response()->json([
                'message' => 'Bahan baku yang sama tidak boleh dimasukkan lebih dari satu kali dalam resep ini.',
            ], 422);
        }

        // Bahan baku yang dinonaktifkan tidak dapat dipilih untuk resep baru
        $existingStockIds = MenuIngredient::where('menu_id_menu', $menu->id_menu)
            ->pluck('stok_barang_id_stok_barang')
            ->toArray();

        foreach ($ingredientsData as $item) {
            if (! in_array($item['id_stock_item'], $existingStockIds)) {
                $stockItem = StockItem::find($item['id_stock_item']);
                if (! $stockItem || ! $stockItem->status_aktif) {
                    $name = $stockItem ? $stockItem->nama_barang : 'Bahan baku';
                    return response()->json([
                        'message' => "Bahan baku '{$name}' sudah nonaktif dan tidak dapat dipilih untuk resep baru.",
                    ], 422);
                }
            }
        }

        DB::transaction(function () use ($menu, $ingredientsData) {
            MenuIngredient::where('menu_id_menu', $menu->id_menu)->delete();

            foreach ($ingredientsData as $item) {
                MenuIngredient::create([
                    'menu_id_menu'              => $menu->id_menu,
                    'stok_barang_id_stok_barang' => $item['id_stock_item'],
                    'jumlah_dibutuhkan'          => $item['quantity_required'],
                ]);
            }
        });

        $updatedIngredients = $menu->ingredients()
            ->with('stockItem')
            ->get()
            ->map(function ($ing) {
                return [
                    'id_menu_ingredient' => $ing->id_menu_bahan,
                    'id_stock_item'      => $ing->stok_barang_id_stok_barang,
                    'name'               => $ing->stockItem?->nama_barang ?? 'Bahan tidak ditemukan',
                    'unit'               => $ing->stockItem?->satuan ?? '-',
                    'quantity_required'  => (float) $ing->jumlah_dibutuhkan,
                    'current_stock'      => $ing->stockItem?->stok_saat_ini ?? 0,
                ];
            });

        return response()->json([
            'message'     => 'Resep menu berhasil disimpan.',
            'ingredients' => $updatedIngredients,
        ]);
    }

    /**
     * Hapus satu bahan dari resep menu.
     */
    public function destroyRecipeIngredient(Request $request, Menu $menu, MenuIngredient $ingredient)
    {
        if ($request->user()->peran !== 'owner') {
            abort(403, 'Hanya Owner yang dapat mengatur resep menu.');
        }

        if ($ingredient->menu_id_menu !== $menu->id_menu) {
            return response()->json([
                'message' => 'Bahan tidak terkait dengan menu ini.',
            ], 422);
        }

        $ingredient->delete();

        return response()->json([
            'message' => 'Bahan berhasil dihapus dari resep.',
        ]);
    }
}
