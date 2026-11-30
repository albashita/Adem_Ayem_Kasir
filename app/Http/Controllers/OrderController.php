<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockItem;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    private const TAX_RATE = 0;

    /**
     * Simpan pesanan baru dari kasir dengan status ditunda.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_name' => 'nullable|string|max:30',
            'service_type'  => 'required|in:dine-in,takeaway',
            'discount'      => 'nullable|integer|min:0',
            'items'         => 'required|array|min:1',
            'items.*.menu_id' => 'required|integer|exists:menu,id_menu',
            'items.*.qty'   => 'required|integer|min:1|max:99',
        ]);

        $menuIds = collect($data['items'])->pluck('menu_id');
        $menus = Menu::with(['category', 'ingredients.stockItem'])
            ->whereIn('id_menu', $menuIds)
            ->get()
            ->keyBy('id_menu');

        // Akumulasikan kebutuhan bahan baku
        $stockRequirements = [];
        foreach ($data['items'] as $item) {
            $menu = $menus->get($item['menu_id']);
            if (! $menu || $menu->ingredients->isEmpty()) {
                continue;
            }

            foreach ($menu->ingredients as $ingredient) {
                $stockItem = $ingredient->stockItem;
                if (! $stockItem || ! $stockItem->status_aktif) {
                    $itemName = $stockItem ? $stockItem->nama_barang : 'Bahan baku';
                    return response()->json([
                        'message' => "Bahan baku '{$itemName}' sedang nonaktif, menu '{$menu->nama_menu}' tidak dapat dipesan.",
                    ], 422);
                }

                $stockId = $ingredient->stok_barang_id_stok_barang;
                $needed  = (float) $ingredient->jumlah_dibutuhkan * (int) $item['qty'];

                if (! isset($stockRequirements[$stockId])) {
                    $stockRequirements[$stockId] = [
                        'name'          => $stockItem->nama_barang,
                        'unit'          => $stockItem->satuan,
                        'current_stock' => (float) $stockItem->stok_saat_ini,
                        'needed'        => 0.0,
                    ];
                }
                $stockRequirements[$stockId]['needed'] += $needed;
            }
        }

        // Validasi ketersediaan stok
        foreach ($stockRequirements as $stockId => $info) {
            if ($info['current_stock'] < $info['needed']) {
                return response()->json([
                    'message' => "Stok bahan baku '{$info['name']}' tidak mencukupi untuk pesanan ini. Tersedia: {$info['current_stock']} {$info['unit']}, dibutuhkan: {$info['needed']} {$info['unit']}.",
                ], 422);
            }
        }

        $order = DB::transaction(function () use ($data, $menus) {
            $subtotal = 0;
            $rows     = [];
            foreach ($data['items'] as $item) {
                $menu = $menus[$item['menu_id']];
                $line = $menu->harga * $item['qty'];
                $subtotal += $line;
                $rows[] = [
                    'jumlah'           => $item['qty'],
                    'harga'            => $menu->harga,
                    'subtotal'         => $line,
                    'menu_id_menu'     => $menu->id_menu,
                ];
            }

            $discount = min((int) ($data['discount'] ?? 0), $subtotal);
            $tax      = 0;
            $total    = $subtotal - $discount;

            $allDrinks = $menus->every(fn ($m) => strtolower($m->category?->nama ?? '') === 'minuman');

            $today = now()->format('Ymd');
            $seq   = Order::whereDate('tanggal_pesanan', now()->toDateString())->lockForUpdate()->count() + 1;

            $serviceType = match ($data['service_type']) {
                'takeaway' => 'bawa pulang',
                default    => 'makan di tempat',
            };

            $order = Order::create([
                'nomor_invoice'       => 'INV-' . $today . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT),
                'tanggal_pesanan'     => now(),
                'subtotal'            => $subtotal,
                'diskon'              => $discount,
                'tax'                 => $tax,
                'total'               => $total,
                'status'              => 'ditunda',
                'nama_pelanggan'      => $data['customer_name'] ?: 'Umum',
                'jenis_pesanan'       => $allDrinks ? 'minuman' : 'makanan',
                'jenis_layanan'       => $serviceType,
                'pengguna_id_pengguna' => Auth::id(),
                'token_struk'         => Str::random(16),
            ]);

            $order->items()->createMany($rows);

            return $order;
        });

        return response()->json([
            'message'        => 'Pesanan tersimpan.',
            'order_no'       => $order->nomor_invoice,
            'invoice_number' => $order->nomor_invoice,
            'id'             => $order->id_pesanan,
        ], 201);
    }

    /**
     * Riwayat transaksi.
     */
    public function history()
    {
        $orders = Order::with(['items.menu', 'payment', 'user'])
            ->orderByDesc('tanggal_pesanan')
            ->limit(200)
            ->get();

        return response()->json($orders->map(fn ($o) => [
            'id'             => $o->id_pesanan,
            'no'             => $o->nomor_invoice,
            'date'           => Carbon::parse($o->tanggal_pesanan)->toIso8601String(),
            'customer'       => $o->nama_pelanggan,
            'service_type'   => $o->jenis_layanan,
            'subtotal'       => $o->subtotal,
            'discount'       => $o->diskon,
            'tax'            => $o->tax,
            'total'          => $o->total,
            'status'         => $o->status,
            'cancelled_at'   => null,
            'cancel_reason'  => null,
            'cancel_note'    => null,
            'refund_method'  => null,
            'payment_method' => $o->payment?->metode_pembayaran,
            'amount_paid'    => $o->payment?->nominal,
            'paid_at'        => $o->payment?->tanggal_pembayaran ? Carbon::parse($o->payment->tanggal_pembayaran)->toIso8601String() : null,
            'receipt_url'    => $o->token_struk ? rtrim(config('app.url'), '/') . route('receipt.show', $o->token_struk, false) : null,
            'user'           => $o->user ? [
                'id'   => $o->user->id_pengguna,
                'name' => $o->user->nama,
                'role' => $o->user->peran,
            ] : null,
            'items'          => $o->items->map(fn ($i) => [
                'menu_id' => $i->menu_id_menu,   // dipakai fitur Edit pesanan
                'name'    => $i->menu?->nama_menu ?? '-',
                'qty'     => $i->jumlah,
                'price'   => $i->harga,
            ])->values(),
        ])->values());
    }

    /**
     * Daftar menu untuk dropdown "Tambah menu" di modal Edit pesanan.
     * Route: GET /riwayat/menu-options (riwayat.menu-options)
     */
    public function menuOptions()
    {
        $menus = Menu::orderBy('nama_menu')
            ->get(['id_menu', 'nama_menu', 'harga'])
            ->map(fn ($m) => [
                'id'    => $m->id_menu,
                'name'  => $m->nama_menu,
                'price' => (int) $m->harga,
            ])
            ->values();

        return response()->json($menus);
    }

    /**
     * Ubah daftar menu pada pesanan yang belum dibayar.
     * Route: PUT /riwayat/{id}/items (riwayat.items)
     *
     * Stok tidak diubah di sini karena stok baru dikurangi saat pembayaran (pay()).
     */
    public function updateItems(Request $request, $id)
    {
        $data = $request->validate([
            'items'           => 'required|array|min:1',
            'items.*.menu_id' => 'required|integer|exists:menu,id_menu',
            'items.*.qty'     => 'required|integer|min:1|max:99',
        ]);

        // Gabungkan menu yang sama supaya tidak terduplikasi
        $merged = [];
        foreach ($data['items'] as $row) {
            $mid = (int) $row['menu_id'];
            $merged[$mid] = ($merged[$mid] ?? 0) + (int) $row['qty'];
        }

        $menus = Menu::with(['category', 'ingredients.stockItem'])
            ->whereIn('id_menu', array_keys($merged))
            ->get()
            ->keyBy('id_menu');

        // Validasi bahan baku (aturan sama seperti saat pesanan dibuat)
        $stockRequirements = [];
        foreach ($merged as $menuId => $qty) {
            $menu = $menus->get($menuId);
            if (! $menu || $menu->ingredients->isEmpty()) {
                continue;
            }

            foreach ($menu->ingredients as $ingredient) {
                $stockItem = $ingredient->stockItem;
                if (! $stockItem || ! $stockItem->status_aktif) {
                    $itemName = $stockItem ? $stockItem->nama_barang : 'Bahan baku';
                    return response()->json([
                        'message' => "Bahan baku '{$itemName}' sedang nonaktif, menu '{$menu->nama_menu}' tidak dapat dipesan.",
                    ], 422);
                }

                $stockId = $ingredient->stok_barang_id_stok_barang;
                if (! isset($stockRequirements[$stockId])) {
                    $stockRequirements[$stockId] = [
                        'name'          => $stockItem->nama_barang,
                        'unit'          => $stockItem->satuan,
                        'current_stock' => (float) $stockItem->stok_saat_ini,
                        'needed'        => 0.0,
                    ];
                }
                $stockRequirements[$stockId]['needed'] += (float) $ingredient->jumlah_dibutuhkan * $qty;
            }
        }

        foreach ($stockRequirements as $info) {
            if ($info['current_stock'] < $info['needed']) {
                return response()->json([
                    'message' => "Stok bahan baku '{$info['name']}' tidak mencukupi. Tersedia: {$info['current_stock']} {$info['unit']}, dibutuhkan: {$info['needed']} {$info['unit']}.",
                ], 422);
            }
        }

        $result = DB::transaction(function () use ($id, $merged, $menus) {
            $order = Order::lockForUpdate()->findOrFail($id);

            if ($order->status !== 'ditunda') {
                return [
                    'ok'      => false,
                    'message' => 'Hanya pesanan yang belum dibayar yang dapat diubah.',
                ];
            }

            $subtotal = 0;
            $rows     = [];
            foreach ($merged as $menuId => $qty) {
                $menu = $menus[$menuId];
                $line = $menu->harga * $qty;
                $subtotal += $line;
                $rows[] = [
                    'jumlah'       => $qty,
                    'harga'        => $menu->harga,   // harga selalu dari database
                    'subtotal'     => $line,
                    'menu_id_menu' => $menu->id_menu,
                ];
            }

            $discount  = min((int) $order->diskon, $subtotal);
            $tax       = 0;
            $total     = $subtotal - $discount;
            $allDrinks = $menus->every(fn ($m) => strtolower($m->category?->nama ?? '') === 'minuman');

            $order->items()->delete();
            $order->items()->createMany($rows);

            $order->update([
                'subtotal'      => $subtotal,
                'diskon'        => $discount,
                'tax'           => $tax,
                'total'         => $total,
                'jenis_pesanan' => $allDrinks ? 'minuman' : 'makanan',
            ]);

            return ['ok' => true, 'message' => 'Pesanan berhasil diperbarui.'];
        });

        if (! $result['ok']) {
            return response()->json(['message' => $result['message']], 422);
        }

        return response()->json(['message' => $result['message']]);
    }

    /**
     * Konfirmasi pembayaran dan pengurangan stok.
     */
    public function pay(Request $request, $id)
    {
        $data = $request->validate([
            'payment_method'   => 'required|in:cash,transfer,qris',
            'received'         => 'nullable|integer|min:0',
            'reference_number' => 'nullable|string|max:50',
        ]);

        $result = DB::transaction(function () use ($id, $data) {
            $order = Order::with(['items.menu.ingredients.stockItem'])
                ->lockForUpdate()
                ->findOrFail($id);

            if ($order->status !== 'ditunda') {
                return [
                    'status'  => 'sudah',
                    'message' => 'Pesanan ini sudah dibayar atau dibatalkan.',
                ];
            }

            if ($data['payment_method'] === 'cash' && (int) ($data['received'] ?? 0) < $order->total) {
                return [
                    'status'  => 'kurang',
                    'message' => 'Uang diterima kurang dari total tagihan.',
                ];
            }

            // Akumulasikan kebutuhan bahan baku
            $stockRequirements = [];
            foreach ($order->items as $orderItem) {
                $menu = $orderItem->menu;
                if (! $menu || $menu->ingredients->isEmpty()) {
                    continue;
                }

                foreach ($menu->ingredients as $ingredient) {
                    $stockId = $ingredient->stok_barang_id_stok_barang;
                    $needed  = (float) $ingredient->jumlah_dibutuhkan * (int) $orderItem->jumlah;
                    $stockRequirements[$stockId] = ($stockRequirements[$stockId] ?? 0.0) + $needed;
                }
            }

            // Lock dan validasi stok
            if (! empty($stockRequirements)) {
                $stockItems = StockItem::whereIn('id_stok_barang', array_keys($stockRequirements))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_stok_barang');

                foreach ($stockRequirements as $stockId => $neededQty) {
                    $stockItem = $stockItems->get($stockId);
                    $avail     = (float) ($stockItem?->stok_saat_ini ?? 0);

                    if (! $stockItem || ! $stockItem->status_aktif || $avail < $neededQty) {
                        $itemName = $stockItem ? $stockItem->nama_barang : "Bahan #{$stockId}";
                        $unit     = $stockItem ? $stockItem->satuan : '';

                        return [
                            'status'  => 'stok_kurang',
                            'message' => $stockItem && ! $stockItem->status_aktif
                                ? "Bahan baku '{$itemName}' sudah dinonaktifkan. Transaksi tidak dapat diproses."
                                : "Stok bahan baku '{$itemName}' tidak mencukupi (tersedia: {$avail} {$unit}, dibutuhkan: {$neededQty} {$unit}).",
                        ];
                    }
                }

                // Kurangi stok dan catat pergerakan
                foreach ($stockRequirements as $stockId => $neededQty) {
                    $stockItem = $stockItems->get($stockId);
                    $deductQty = (int) ceil($neededQty);

                    $stockItem->decrement('stok_saat_ini', $deductQty);

                    StockMovement::create([
                        'jenis_pergerakan'           => 'keluar',
                        'jumlah'                     => $deductQty,
                        'sumber'                     => 'other',
                        'deskripsi'                  => "Penjualan: {$order->nomor_invoice}",
                        'pengguna_id_pengguna'       => Auth::id() ?: $order->pengguna_id_pengguna,
                        'stok_barang_id_stok_barang' => $stockId,
                    ]);
                }
            }

            // Catat pembayaran
            Payment::create([
                'metode_pembayaran'  => $data['payment_method'],
                'nominal'            => $order->total,
                'tanggal_pembayaran' => now(),
                'nomor_referensi'    => $data['reference_number'] ?? null,
                'pesanan_id_pesanan' => $order->id_pesanan,
            ]);

            // Ubah status menjadi selesai
            $orderUpdates = ['status' => 'selesai'];
            if (! $order->token_struk) {
                $orderUpdates['token_struk'] = Str::random(16);
            }
            $order->update($orderUpdates);

            return [
                'status'  => 'ok',
                'message' => 'Pembayaran berhasil.',
            ];
        });

        if ($result['status'] !== 'ok') {
            return response()->json(['message' => $result['message']], 422);
        }

        return response()->json(['message' => $result['message']]);
    }

    /**
     * Batalkan pesanan yang sudah selesai.
     */
    public function cancel(Request $request, $id)
    {
        $data = $request->validate([
            'reason'        => 'required|in:customer_cancel,wrong_input,menu_unavailable,other',
            'note'          => 'nullable|string|max:150|required_if:reason,other',
            'refund_method' => 'required|in:cash,transfer,none',
            'restore_stock' => 'required|boolean',
        ], [
            'note.required_if' => 'Keterangan wajib diisi untuk alasan "Lainnya".',
        ]);

        $result = DB::transaction(function () use ($id, $data) {
            $order = Order::lockForUpdate()->findOrFail($id);

            if ($order->status !== 'selesai') {
                return [
                    'ok'      => false,
                    'message' => 'Hanya pesanan yang sudah dibayar yang dapat dibatalkan.',
                ];
            }

            if ($data['restore_stock']) {
                $movements = StockMovement::where('jenis_pergerakan', 'keluar')
                    ->where('deskripsi', "Penjualan: {$order->nomor_invoice}")
                    ->get();

                foreach ($movements as $m) {
                    $stockItem = StockItem::whereKey($m->stok_barang_id_stok_barang)
                        ->lockForUpdate()
                        ->first();

                    if (! $stockItem) {
                        continue;
                    }

                    $stockItem->increment('stok_saat_ini', $m->jumlah);

                    StockMovement::create([
                        'jenis_pergerakan'           => 'masuk',
                        'jumlah'                     => $m->jumlah,
                        'sumber'                     => 'other',
                        'deskripsi'                  => "Pembatalan: {$order->nomor_invoice}",
                        'pengguna_id_pengguna'       => Auth::id(),
                        'stok_barang_id_stok_barang' => $stockItem->id_stok_barang,
                    ]);
                }
            }

            // Update status ke dibatalkan
            $order->status = 'dibatalkan';
            $order->save();

            return ['ok' => true, 'message' => 'Pesanan berhasil dibatalkan.'];
        });

        if (! $result['ok']) {
            return response()->json(['message' => $result['message']], 422);
        }

        return response()->json(['message' => $result['message']]);
    }
}