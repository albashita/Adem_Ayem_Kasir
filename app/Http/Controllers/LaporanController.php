<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
use App\Models\StockItem;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    /**
     * Tampilkan halaman laporan.
     */
    public function index()
    {
        return view('laporan.index', [
            'pageKey' => 'laporan',
        ]);
    }

    /**
     * Ambil data laporan terpadu:
     * - Pendapatan dari pesanan berstatus selesai
     * - Pengeluaran dari tabel pengeluaran
     * - Pendapatan Bersih = Total Pendapatan - Total Pengeluaran
     * - Pergerakan stok dari tabel pergerakan_stok
     * - Ringkasan stok per barang (stok awal, masuk, keluar, sisa) KHUSUS Owner
     */
    public function data(Request $request): JsonResponse
    {
        $from = $request->input('from');
        $to   = $request->input('to');

        // 1. Ambil data pesanan yang SUDAH DIBAYAR/LUNAS (status = 'selesai')
        $orderQuery = Order::with(['items.menu', 'payment'])
            ->where('status', 'selesai')
            ->orderByDesc('tanggal_pesanan');

        if (! empty($from)) {
            $orderQuery->whereDate('tanggal_pesanan', '>=', $from);
        }
        if (! empty($to)) {
            $orderQuery->whereDate('tanggal_pesanan', '<=', $to);
        }

        $orders          = $orderQuery->get();
        $totalPendapatan = (float) $orders->sum('total');

        $formattedOrders = $orders->map(function ($order) {
            return [
                'id'             => $order->id_pesanan,
                'invoice_number' => $order->nomor_invoice,
                'date'           => Carbon::parse($order->tanggal_pesanan)->toIso8601String(),
                'formatted_date' => Carbon::parse($order->tanggal_pesanan)->translatedFormat('d/m/Y H:i'),
                'payment'        => $order->payment?->metode_pembayaran ?? 'tunai',
                'total'          => (float) $order->total,
                'customer_name'  => $order->nama_pelanggan ?? '-',
                'items'          => $order->items->map(fn ($i) => [
                    'name'  => $i->menu?->nama_menu ?? '-',
                    'qty'   => (int) $i->jumlah,
                    'price' => (float) $i->harga,
                ])->values(),
            ];
        });

        // 2. Ambil data PENGELUARAN dari tabel pengeluaran
        $expenseQuery = Expense::query()->orderByDesc('tanggal_pengeluaran');

        if (! empty($from)) {
            $expenseQuery->whereDate('tanggal_pengeluaran', '>=', $from);
        }
        if (! empty($to)) {
            $expenseQuery->whereDate('tanggal_pengeluaran', '<=', $to);
        }

        $expenses         = $expenseQuery->get();
        $totalPengeluaran = (float) $expenses->sum('nominal');

        $formattedExpenses = $expenses->map(function ($exp) {
            return [
                'id'             => $exp->id_pengeluaran,
                'expense_date'   => Carbon::parse($exp->tanggal_pengeluaran)->format('Y-m-d'),
                'formatted_date' => Carbon::parse($exp->tanggal_pengeluaran)->translatedFormat('d/m/Y'),
                'category'       => $exp->kategori,
                'description'    => $exp->deskripsi ?? '-',
                'amount'         => (float) $exp->nominal,
            ];
        });

        // 3. Hitung Pendapatan Bersih = Total Pendapatan - Total Pengeluaran
        $pendapatanBersih = $totalPendapatan - $totalPengeluaran;

        // 4. Ambil data pergerakan stok untuk tab Stock
        $stockQuery = StockMovement::with(['stockItem', 'user'])
            ->orderByDesc('tanggal_dibuat');

        if (! empty($from)) {
            $stockQuery->whereDate('tanggal_dibuat', '>=', $from);
        }
        if (! empty($to)) {
            $stockQuery->whereDate('tanggal_dibuat', '<=', $to);
        }

        $stockMovements = $stockQuery->get()->map(function ($m) {
            return [
                'id'        => $m->id_pergerakan_stok,
                'date'      => $m->tanggal_dibuat?->toIso8601String(),
                'item_name' => $m->stockItem?->nama_barang ?? $m->nama_barang_snapshot ?? '-',
                'category'  => 'gudang',
                'type'      => $m->jenis_pergerakan === 'masuk' ? 'in' : 'out',
                'qty'       => (int) $m->jumlah,
                'unit'      => $m->stockItem?->satuan ?? '-',
                'source'    => $m->sumber,
                'note'      => $m->deskripsi ?? '-',
                'user_name' => $m->user?->nama ?? '-',
            ];
        });

        $payload = [
            'total_pendapatan'  => $totalPendapatan,
            'total_pengeluaran' => $totalPengeluaran,
            'pendapatan_bersih' => $pendapatanBersih,
            'orders'            => $formattedOrders,
            'expenses'          => $formattedExpenses,
            'stock_movements'   => $stockMovements,
        ];

        // 5. Ringkasan stok per barang: hanya dihitung dan dikirim untuk Owner.
        //    Untuk role lain kunci ini tidak ada di respons, jadi tidak bisa dilihat
        //    lewat alamat data di browser.
        if ($this->isOwner($request)) {
            $payload['stock_summary'] = $this->stockSummary($from, $to);
        }

        return response()->json($payload);
    }

    /**
     * Owner = role "owner" atau "superadmin" (sesuaikan bila nama role di database berbeda).
     */
    private function isOwner(Request $request): bool
    {
        $role = strtolower((string) ($request->user()?->role ?? ''));

        return in_array($role, ['owner', 'superadmin'], true);
    }

    /**
     * Ringkasan stok per barang untuk rentang tanggal [from, to].
     *
     * Stok awal dan sisa dihitung mundur dari stok saat ini:
     *   stok awal = stok saat ini - (masuk - keluar) sejak tanggal "from"
     *   sisa      = stok saat ini - (masuk - keluar) setelah tanggal "to"
     * Dengan begitu: sisa = stok awal + masuk - keluar, dan untuk rentang yang
     * berakhir hari ini, sisa sama dengan stok saat ini di halaman Stok.
     *
     * Barang yang sudah dihapus tidak punya stok saat ini, jadi hanya masuk dan
     * keluarnya yang ditampilkan (dikelompokkan per nama snapshot).
     */
    private function stockSummary(?string $from, ?string $to): array
    {
        $fromStart = $from ? Carbon::parse($from)->startOfDay() : null;
        $toEnd     = $to ? Carbon::parse($to)->endOfDay() : null;

        // Jumlah per bahan dan jenis pergerakan, dengan batas waktu opsional
        $aggregate = function (?Carbon $gte, ?Carbon $lte, ?Carbon $gt = null) {
            return StockMovement::query()
                ->selectRaw('stok_barang_id_stok_barang as item_id, nama_barang_snapshot as snap, jenis_pergerakan as jenis, SUM(jumlah) as total')
                ->when($gte, fn ($q) => $q->where('tanggal_dibuat', '>=', $gte))
                ->when($lte, fn ($q) => $q->where('tanggal_dibuat', '<=', $lte))
                ->when($gt, fn ($q) => $q->where('tanggal_dibuat', '>', $gt))
                ->groupBy('stok_barang_id_stok_barang', 'nama_barang_snapshot', 'jenis_pergerakan')
                ->get();
        };

        // Selisih bersih (masuk - keluar) per bahan
        $net = function ($rows): array {
            $out = [];
            foreach ($rows as $r) {
                if ($r->item_id === null) {
                    continue;
                }
                $sign = $r->jenis === 'masuk' ? 1 : -1;
                $out[$r->item_id] = ($out[$r->item_id] ?? 0) + $sign * (int) $r->total;
            }

            return $out;
        };

        $period    = $aggregate($fromStart, $toEnd);                       // masuk & keluar di periode
        $netSince  = $net($aggregate($fromStart, null));                   // untuk stok awal
        $netAfter  = $toEnd ? $net($aggregate(null, null, $toEnd)) : [];   // untuk sisa

        // Kelompokkan pergerakan periode per bahan (atau per nama snapshot bila bahan sudah dihapus)
        $moves = [];
        foreach ($period as $r) {
            $key = $r->item_id !== null
                ? 'i' . $r->item_id
                : 'd:' . ($r->snap ?: 'Barang tidak dikenal');

            $moves[$key] ??= ['snap' => $r->snap, 'in' => 0, 'out' => 0];
            $moves[$key][$r->jenis === 'masuk' ? 'in' : 'out'] += (int) $r->total;
        }

        $rows = [];

        foreach (StockItem::orderBy('nama_barang')->get() as $item) {
            $key    = 'i' . $item->id_stok_barang;
            $active = (bool) $item->status_aktif;

            // Bahan nonaktif hanya ditampilkan bila ada pergerakan pada periode ini
            if (! $active && ! isset($moves[$key])) {
                continue;
            }

            $current = (int) $item->stok_saat_ini;
            $m       = $moves[$key] ?? ['in' => 0, 'out' => 0];

            $rows[] = [
                'name'    => $item->nama_barang,
                'unit'    => $item->satuan,
                'opening' => $current - ($netSince[$item->id_stok_barang] ?? 0),
                'in'      => $m['in'],
                'out'     => $m['out'],
                'closing' => $current - ($netAfter[$item->id_stok_barang] ?? 0),
                'deleted' => false,
            ];
        }

        // Bahan yang sudah dihapus: hanya masuk & keluar
        foreach ($moves as $key => $m) {
            if (! str_starts_with($key, 'd:')) {
                continue;
            }

            $rows[] = [
                'name'    => $m['snap'] ?: 'Barang tidak dikenal',
                'unit'    => null,
                'opening' => null,
                'in'      => $m['in'],
                'out'     => $m['out'],
                'closing' => null,
                'deleted' => true,
            ];
        }

        return $rows;
    }
}