<?php

namespace App\Http\Controllers;

use App\Models\StockItem;
use App\Models\StockMovement;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockItemController extends Controller
{
    public function index()
    {
        return view('stok.index', [
            'pageKey' => 'stok',
        ]);
    }

    /**
     * JSON: daftar seluruh bahan baku untuk tabel utama.
     */
    public function data()
    {
        $items = StockItem::where('status_aktif', true)
            ->orderBy('nama_barang')
            ->get();

        return response()->json($items);
    }

    /**
     * JSON: riwayat pergerakan stok.
     */
    public function movements(Request $request)
    {
        $query = StockMovement::with(['stockItem', 'user'])
            ->orderByDesc('tanggal_dibuat')
            ->limit(500);

        if ($request->filled('from')) {
            $query->whereDate('tanggal_dibuat', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('tanggal_dibuat', '<=', $request->input('to'));
        }

        $movements = $query->get()->map(fn ($m) => [
            'id'          => $m->id_pergerakan_stok,
            'date'        => $m->tanggal_dibuat?->toIso8601String(),
            // Gunakan snapshot nama jika bahan sudah dihapus (stockItem null)
            'item_name'   => $m->stockItem?->nama_barang ?? $m->nama_barang_snapshot ?? '-',
            'unit'        => $m->stockItem?->satuan ?? '-',
            'type'        => $m->jenis_pergerakan === 'masuk' ? 'in' : 'out',
            'quantity'    => $m->jumlah,
            'source_type' => $m->sumber,
            'description' => $m->deskripsi ?? '',
            'user_name'   => $m->user?->nama ?? '-',
        ]);

        return response()->json($movements);
    }

    /**
     * Tambah bahan baku baru beserta stok awal (opsional).
     */
    public function store(Request $request)
    {
        // Normalisasi input agar mendukung nama kolom database dan alias compatibility
        $namaBarang   = trim((string) ($request->input('nama_barang') ?: $request->input('name')));
        $satuan       = $request->input('satuan') ?: $request->input('unit');
        $stokMinimum  = $request->input('stok_minimum') !== null ? $request->input('stok_minimum') : $request->input('minimum_stock');
        $stokAwal     = $request->input('stok_saat_ini') !== null ? $request->input('stok_saat_ini') : ($request->input('initial_stock') !== null ? $request->input('initial_stock') : 0);
        $description  = $request->input('description') ?: $request->input('deskripsi');

        $request->merge([
            'nama_barang'   => $namaBarang,
            'name'          => $namaBarang,
            'satuan'        => $satuan,
            'unit'          => $satuan,
            'stok_minimum'  => $stokMinimum,
            'minimum_stock' => $stokMinimum,
            'stok_saat_ini' => $stokAwal,
            'initial_stock' => $stokAwal,
            'description'   => $description,
        ]);

        $validated = $request->validate([
            'nama_barang'   => [
                'required', 'string', 'max:35',
                // Unique check hanya terhadap bahan yang masih ada di DB
                // (UNIQUE index DB sudah dihapus; validasi dipindah ke sini)
                Rule::unique('stok_barang', 'nama_barang'),
            ],
            'satuan'        => 'required|in:gram,liter,pcs',
            'stok_minimum'  => 'required|integer|min:0',
            'stok_saat_ini' => 'required|integer|min:0',
            'description'   => 'nullable|string|max:150',
        ], [
            'nama_barang.unique'    => 'Nama bahan sudah terdaftar. Silakan gunakan nama bahan lain.',
            'nama_barang.required'  => 'Nama bahan wajib diisi.',
            'nama_barang.max'       => 'Nama bahan maksimal 35 karakter.',
            'satuan.required'       => 'Satuan wajib dipilih.',
            'satuan.in'             => 'Satuan harus berupa gram, liter, atau pcs.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'stok_minimum.integer'  => 'Stok minimum harus berupa angka bulat.',
            'stok_minimum.min'      => 'Stok minimum tidak boleh negatif.',
            'stok_saat_ini.integer' => 'Stok awal harus berupa angka bulat.',
            'stok_saat_ini.min'     => 'Stok awal tidak boleh negatif.',
        ]);

        try {
            $item = DB::transaction(function () use ($validated) {
                $item = StockItem::create([
                    'nama_barang'   => $validated['nama_barang'],
                    'satuan'        => $validated['satuan'],
                    'stok_saat_ini' => (int) $validated['stok_saat_ini'],
                    'stok_minimum'  => (int) $validated['stok_minimum'],
                    'description'   => $validated['description'] ?? null,
                    'status_aktif'  => true,
                ]);

                if ((int) $validated['stok_saat_ini'] > 0) {
                    StockMovement::create([
                        'jenis_pergerakan'          => 'masuk',
                        'jumlah'                    => (int) $validated['stok_saat_ini'],
                        'sumber'                    => 'purchase',
                        'deskripsi'                 => 'Stok awal',
                        'pengguna_id_pengguna'       => Auth::id(),
                        'stok_barang_id_stok_barang' => $item->id_stok_barang,
                    ]);
                }

                return $item;
            });

            return response()->json([
                'message' => 'Bahan baku berhasil ditambahkan.',
                'item'    => $item,
            ], 201);
        } catch (QueryException $e) {
            if ($e->errorInfo[1] == 1062) {
                return response()->json([
                    'message' => 'Nama bahan sudah terdaftar. Silakan gunakan nama bahan lain.',
                    'errors'  => [
                        'nama_barang' => ['Nama bahan sudah terdaftar. Silakan gunakan nama bahan lain.'],
                        'name'        => ['Nama bahan sudah terdaftar. Silakan gunakan nama bahan lain.'],
                    ],
                ], 422);
            }
            throw $e;
        }
    }

    /**
     * Perbarui data bahan baku.
     */
    public function update(Request $request, StockItem $stockItem)
    {
        $namaBarang  = trim((string) ($request->input('nama_barang') ?: $request->input('name')));
        $satuan      = $request->input('satuan') ?: $request->input('unit');
        $stokMinimum = $request->input('stok_minimum') !== null ? $request->input('stok_minimum') : $request->input('minimum_stock');
        $description = $request->input('description') ?: $request->input('deskripsi');

        $request->merge([
            'nama_barang'   => $namaBarang,
            'name'          => $namaBarang,
            'satuan'        => $satuan,
            'unit'          => $satuan,
            'stok_minimum'  => $stokMinimum,
            'minimum_stock' => $stokMinimum,
            'description'   => $description,
        ]);

        $validated = $request->validate([
            'nama_barang'  => [
                'required', 'string', 'max:35',
                Rule::unique('stok_barang', 'nama_barang')->ignore($stockItem->id_stok_barang, 'id_stok_barang'),
            ],
            'satuan'       => 'required|in:gram,liter,pcs',
            'stok_minimum' => 'required|integer|min:0',
            'description'  => 'nullable|string|max:150',
        ], [
            'nama_barang.unique'    => 'Nama bahan sudah terdaftar. Silakan gunakan nama bahan lain.',
            'nama_barang.required'  => 'Nama bahan wajib diisi.',
            'nama_barang.max'       => 'Nama bahan maksimal 35 karakter.',
            'satuan.required'       => 'Satuan wajib dipilih.',
            'satuan.in'             => 'Satuan harus berupa gram, liter, atau pcs.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'stok_minimum.integer'  => 'Stok minimum harus berupa angka bulat.',
            'stok_minimum.min'      => 'Stok minimum tidak boleh negatif.',
        ]);

        try {
            $stockItem->update([
                'nama_barang'  => $validated['nama_barang'],
                'satuan'       => $validated['satuan'],
                'stok_minimum' => (int) $validated['stok_minimum'],
                'description'  => $validated['description'] ?? null,
            ]);

            return response()->json([
                'message' => 'Bahan baku berhasil diperbarui.',
                'item'    => $stockItem->fresh(),
            ]);
        } catch (QueryException $e) {
            if ($e->errorInfo[1] == 1062) {
                return response()->json([
                    'message' => 'Nama bahan sudah terdaftar. Silakan gunakan nama bahan lain.',
                    'errors'  => [
                        'nama_barang' => ['Nama bahan sudah terdaftar. Silakan gunakan nama bahan lain.'],
                        'name'        => ['Nama bahan sudah terdaftar. Silakan gunakan nama bahan lain.'],
                    ],
                ], 422);
            }
            throw $e;
        }
    }

    /**
     * Ubah status aktif/nonaktif bahan baku.
     */
    public function toggleStatus(Request $request, StockItem $stockItem)
    {
        $validated = $request->validate([
            'is_active' => 'nullable|boolean',
        ]);

        $newStatus = array_key_exists('is_active', $validated)
            ? (bool) $validated['is_active']
            : ! $stockItem->status_aktif;

        $stockItem->update(['status_aktif' => $newStatus]);

        return response()->json([
            'message'   => $newStatus ? 'Bahan baku berhasil diaktifkan.' : 'Bahan baku berhasil dinonaktifkan.',
            'is_active' => (bool) $stockItem->status_aktif,
            'item'      => $stockItem->fresh(),
        ]);
    }

    /**
     * Hapus bahan baku secara permanen.
     *
     * Strategi:
     * - Snapshot nama bahan disimpan ke kolom `nama_barang_snapshot` di
     *   semua baris pergerakan_stok sebelum bahan dihapus.
     * - FK di pergerakan_stok sudah diset ON DELETE SET NULL → histori
     *   mutasi tetap ada, hanya FK-nya menjadi NULL.
     * - Baris menu_bahan (resep) yang merujuk bahan ini dihapus dulu
     *   (resep tidak valid tanpa bahan).
     * - Bahan dihapus permanen. Nama bahan bebas dipakai lagi.
     */
    public function destroy(StockItem $stockItem): JsonResponse
    {
        $namaBarang = $stockItem->nama_barang;

        DB::transaction(function () use ($stockItem, $namaBarang) {
            // 1. Simpan snapshot nama bahan ke seluruh riwayat mutasi
            //    yang belum punya snapshot (atau update semua untuk konsistensi).
            DB::table('pergerakan_stok')
                ->where('stok_barang_id_stok_barang', $stockItem->id_stok_barang)
                ->whereNull('nama_barang_snapshot')
                ->update(['nama_barang_snapshot' => $namaBarang]);

            // 2. Hapus semua entri resep (menu_bahan) yang mereferensikan
            //    bahan ini. Resep tanpa bahan tidak lagi valid.
            DB::table('menu_bahan')
                ->where('stok_barang_id_stok_barang', $stockItem->id_stok_barang)
                ->delete();

            // 3. Hapus bahan secara permanen.
            //    FK pergerakan_stok → stok_barang sudah ON DELETE SET NULL,
            //    sehingga histori mutasi tetap ada (FK-nya NULL, nama terbaca
            //    dari nama_barang_snapshot).
            $stockItem->delete();
        });

        return response()->json([
            'status'  => 'deleted',
            'message' => "Bahan \"{$namaBarang}\" berhasil dihapus secara permanen. Riwayat mutasi tetap tersimpan.",
        ]);
    }

    /**
     * Tambah stok masuk.
     */
    public function stockIn(Request $request, StockItem $stockItem)
    {
        $validated = $request->validate([
            'quantity'    => 'required|integer|min:1',
            'source_type' => 'required|in:purchase,harvest,gift,other',
            'description' => 'nullable|string|max:150',
        ]);

        DB::transaction(function () use ($validated, $stockItem) {
            $stockItem->increment('stok_saat_ini', $validated['quantity']);

            StockMovement::create([
                'jenis_pergerakan'          => 'masuk',
                'jumlah'                    => $validated['quantity'],
                'sumber'                    => $validated['source_type'],
                'deskripsi'                 => $validated['description'] ?? null,
                'pengguna_id_pengguna'       => Auth::id(),
                'stok_barang_id_stok_barang' => $stockItem->id_stok_barang,
            ]);
        });

        $fresh = $stockItem->fresh();
        return response()->json([
            'message'       => 'Stok berhasil ditambahkan.',
            'current_stock' => $fresh->stok_saat_ini,
            'stok_saat_ini' => $fresh->stok_saat_ini,
        ]);
    }

    /**
     * Kurangi stok (pengeluaran manual).
     */
    public function stockOut(Request $request, StockItem $stockItem)
    {
        $validated = $request->validate([
            'quantity'    => 'required|integer|min:1',
            'source_type' => 'required|in:used,spoiled,expired,lost,other,purchase,harvest,gift',
            'description' => 'nullable|string|max:150|required_if:source_type,other',
        ], [
            'description.required_if' => 'Keterangan wajib diisi untuk alasan "Lainnya".',
        ]);

        try {
            DB::transaction(function () use ($validated, $stockItem) {
                $item = StockItem::whereKey($stockItem->id_stok_barang)->lockForUpdate()->first();

                if ($item->stok_saat_ini < $validated['quantity']) {
                    throw new \RuntimeException(
                        'Stok tidak mencukupi. Stok saat ini: ' . $item->stok_saat_ini . ' ' . $item->satuan . '.'
                    );
                }

                $item->decrement('stok_saat_ini', $validated['quantity']);

                // Sesuai schema tabel pergerakan_stok: sumber ENUM('purchase', 'harvest', 'gift', 'other')
                $sourceType = in_array($validated['source_type'], ['purchase', 'harvest', 'gift', 'other'])
                    ? $validated['source_type']
                    : 'other';

                $reasonLabels = [
                    'used'    => 'Terpakai/terjual',
                    'spoiled' => 'Busuk/rusak',
                    'expired' => 'Kadaluarsa',
                    'lost'    => 'Hilang',
                ];

                $reasonText = $reasonLabels[$validated['source_type']] ?? null;
                $deskripsi  = $validated['description'] ?? null;
                if ($reasonText) {
                    $deskripsi = $deskripsi ? "{$reasonText}: {$deskripsi}" : $reasonText;
                }

                StockMovement::create([
                    'jenis_pergerakan'          => 'keluar',
                    'jumlah'                    => $validated['quantity'],
                    'sumber'                    => $sourceType,
                    'deskripsi'                 => $deskripsi,
                    'pengguna_id_pengguna'       => Auth::id(),
                    'stok_barang_id_stok_barang' => $item->id_stok_barang,
                ]);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $fresh = $stockItem->fresh();
        return response()->json([
            'message'       => 'Stok berhasil dikurangi.',
            'current_stock' => $fresh->stok_saat_ini,
            'stok_saat_ini' => $fresh->stok_saat_ini,
        ]);
    }
}
