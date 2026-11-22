<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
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
                'item_name' => $m->stockItem?->nama_barang ?? '-',
                'category'  => 'gudang',
                'type'      => $m->jenis_pergerakan === 'masuk' ? 'in' : 'out',
                'qty'       => (int) $m->jumlah,
                'unit'      => $m->stockItem?->satuan ?? '-',
                'source'    => $m->sumber,
                'note'      => $m->deskripsi ?? '-',
                'user_name' => $m->user?->nama ?? '-',
            ];
        });

        return response()->json([
            'total_pendapatan'  => $totalPendapatan,
            'total_pengeluaran' => $totalPengeluaran,
            'pendapatan_bersih' => $pendapatanBersih,
            'orders'            => $formattedOrders,
            'expenses'          => $formattedExpenses,
            'stock_movements'   => $stockMovements,
        ]);
    }
}
