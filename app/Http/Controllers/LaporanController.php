<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
use App\Models\RiwayatStokGudang;
use App\Models\StockItem;
use App\Models\StokGudang;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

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
            // Tanggal pengeluaran + jam saat dicatat (kalau ada), sama seperti Stok
            $waktu = Carbon::parse($exp->tanggal_pengeluaran);
            if ($exp->tanggal_dibuat) {
                $waktu = $waktu->setTimeFrom(Carbon::parse($exp->tanggal_dibuat));
            }

            return [
                'id'             => $exp->id_pengeluaran,
                'expense_date'   => Carbon::parse($exp->tanggal_pengeluaran)->format('Y-m-d'),
                'date'           => $waktu->toIso8601String(),
                'formatted_date' => $waktu->translatedFormat($exp->tanggal_dibuat ? 'd/m/Y H:i' : 'd/m/Y'),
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

        $bahanRows = $stockQuery->get();

        $stockMovements = $bahanRows->map(function ($m) {
            return [
                'id'        => $m->id_pergerakan_stok,
                'date'      => $m->tanggal_dibuat?->toIso8601String(),
                'item_name' => $m->stockItem?->nama_barang ?? $m->nama_barang_snapshot ?? '-',
                // Stok Bahan (ikan, ayam, dll.) selalu masuk kategori Makanan
                'category'  => 'makanan',
                'kategori'  => 'makanan',
                'modul'     => 'bahan',
                'date_only' => false,
                'type'      => $m->jenis_pergerakan === 'masuk' ? 'in' : 'out',
                'qty'       => (int) $m->jumlah,
                'unit'      => $m->stockItem?->satuan ?? '-',
                'source'    => $m->sumber,
                'note'      => $m->deskripsi ?? '-',
                'user_name' => $m->user?->nama ?? '-',
            ];
        });

        // 5. Pergerakan Stok Gudang (kategori: makanan / minuman / gudang)
        $kategoriGudang = Schema::hasColumn('stok_gudang', 'kategori')
            ? StokGudang::pluck('kategori', 'id_stok_gudang')
            : collect();

        $gudangQuery = RiwayatStokGudang::query()
            ->orderByDesc('tanggal')
            ->orderByDesc('tanggal_dibuat');

        if (! empty($from)) {
            $gudangQuery->whereDate('tanggal', '>=', $from);
        }
        if (! empty($to)) {
            $gudangQuery->whereDate('tanggal', '<=', $to);
        }

        $gudangMovements = collect();
        $gudangRows = $gudangQuery->get();

        foreach ($gudangRows as $r) {
            // Barang yang sudah dihapus tidak punya kategori -> dianggap gudang
            $kat = $kategoriGudang[$r->stok_gudang_id] ?? 'gudang';

            // Satu baris riwayat bisa berisi masuk dan keluar sekaligus -> dipecah dua
            foreach (['masuk' => 'in', 'keluar' => 'out'] as $kolom => $tipe) {
                $jumlah = (float) $r->{$kolom};
                if ($jumlah == 0) {
                    continue;
                }
                $gudangMovements->push([
                    'id'        => 'g' . $r->getKey() . '-' . $tipe,
                    // Tanggal pencatatan + jam saat disimpan, supaya sama dengan Stok Bahan
                    'date'      => $r->tanggal_dibuat
                        ? Carbon::parse($r->tanggal)->setTimeFrom(Carbon::parse($r->tanggal_dibuat))->toIso8601String()
                        : Carbon::parse($r->tanggal)->toIso8601String(),
                    'item_name' => $r->nama_barang_snapshot ?? '-',
                    'category'  => $kat,
                    'kategori'  => $kat,
                    'modul'     => 'gudang',
                    'date_only' => false,
                    'type'      => $tipe,
                    'qty'       => $jumlah,
                    'unit'      => $r->satuan ?? '-',
                    'source'    => 'Stok Gudang',
                    'note'      => 'Pencatatan harian',
                    'user_name' => 'Admin',   // Stok Gudang hanya dikelola Admin
                ]);
            }
        }

        $stockMovements = $stockMovements
            ->concat($gudangMovements)
            ->sortByDesc('date')
            ->values();

        // 6. Ringkasan per barang (Stok Awal, Masuk, Keluar, Sisa pada periode)
        $stockSummary = $this->ringkasanStok($to, $bahanRows, $gudangRows);

        return response()->json([
            'total_pendapatan'  => $totalPendapatan,
            'total_pengeluaran' => $totalPengeluaran,
            'pendapatan_bersih' => $pendapatanBersih,
            'orders'            => $formattedOrders,
            'expenses'          => $formattedExpenses,
            'stock_movements'   => $stockMovements,
            'stock_summary'     => $stockSummary,
            'role'              => $request->user()?->role,
        ]);
    }

    /**
     * Ringkasan stok per barang pada periode laporan.
     * Sisa dihitung mundur dari stok saat ini (dikurangi pergerakan setelah tanggal "sampai"),
     * lalu Stok Awal = Sisa - Masuk + Keluar.
     */
    private function ringkasanStok(?string $to, $bahanRows, $gudangRows): array
    {
        $r2  = fn ($v) => round((float) $v, 2);
        $out = [];

        // ---------- Stok Bahan (selalu kategori makanan) ----------
        $items    = StockItem::orderBy('nama_barang')->get();
        $itemIds  = $items->pluck('id_stok_barang')->map(fn ($v) => (int) $v)->all();
        $periode  = $bahanRows->groupBy('stok_barang_id_stok_barang');
        $setelah  = empty($to)
            ? collect()
            : StockMovement::whereDate('tanggal_dibuat', '>', $to)->get()->groupBy('stok_barang_id_stok_barang');

        foreach ($items as $it) {
            $id     = (int) $it->id_stok_barang;
            $rows   = $periode->get($id, collect());
            $masuk  = (float) $rows->where('jenis_pergerakan', 'masuk')->sum('jumlah');
            $keluar = (float) $rows->where('jenis_pergerakan', 'keluar')->sum('jumlah');
            $after  = $setelah->get($id, collect());
            $netAfter = (float) $after->where('jenis_pergerakan', 'masuk')->sum('jumlah')
                      - (float) $after->where('jenis_pergerakan', 'keluar')->sum('jumlah');
            $sisa   = (float) $it->stok_saat_ini - $netAfter;

            $out[] = [
                'name' => $it->nama_barang, 'unit' => $it->satuan ?? '-',
                'kategori' => 'makanan', 'modul' => 'bahan',
                'dibuat' => $it->tanggal_dibuat ? Carbon::parse($it->tanggal_dibuat)->toIso8601String() : null,
                'stok_awal' => $r2($sisa - $masuk + $keluar),
                'masuk' => $r2($masuk), 'keluar' => $r2($keluar), 'sisa' => $r2($sisa),
            ];
        }

        // Bahan yang sudah dihapus tetapi punya pergerakan pada periode
        $yatim = $bahanRows->filter(fn ($m) => ! in_array((int) $m->stok_barang_id_stok_barang, $itemIds, true))
            ->groupBy(fn ($m) => $m->nama_barang_snapshot ?: 'Barang tidak dikenal');
        foreach ($yatim as $nama => $rows) {
            $out[] = [
                'name' => $nama, 'unit' => '-', 'kategori' => 'makanan', 'modul' => 'bahan',
                'stok_awal' => null,
                'masuk'  => $r2($rows->where('jenis_pergerakan', 'masuk')->sum('jumlah')),
                'keluar' => $r2($rows->where('jenis_pergerakan', 'keluar')->sum('jumlah')),
                'sisa' => null,
            ];
        }

        // ---------- Stok Gudang ----------
        $hasKategori = Schema::hasColumn('stok_gudang', 'kategori');
        $urut = fn ($r) => Carbon::parse($r->tanggal)->format('Y-m-d') . ' '
            . ($r->tanggal_dibuat ? Carbon::parse($r->tanggal_dibuat)->format('H:i:s') : '00:00:00') . ' '
            . str_pad((string) $r->getKey(), 12, '0', STR_PAD_LEFT);

        $periodG = $gudangRows->sortBy($urut)->values()->groupBy('stok_gudang_id');
        $afterG  = empty($to)
            ? collect()
            : RiwayatStokGudang::whereDate('tanggal', '>', $to)->get()->sortBy($urut)->values()->groupBy('stok_gudang_id');

        $masters   = StokGudang::orderBy('nama_barang')->get();
        $masterIds = $masters->pluck('id_stok_gudang')->map(fn ($v) => (int) $v)->all();

        foreach ($masters as $g) {
            $id   = (int) $g->id_stok_gudang;
            $recs = $periodG->get($id, collect());
            if ($recs->isNotEmpty()) {
                $awal = (float) $recs->first()->sisa_sebelumnya;
                $sisa = (float) $recs->last()->sisa;
            } else {
                $next = $afterG->get($id, collect())->first();
                $sisa = $next ? (float) $next->sisa_sebelumnya : (float) $g->stok_saat_ini;
                $awal = $sisa;
            }
            $out[] = [
                'name' => $g->nama_barang, 'unit' => $g->satuan ?? '-',
                'kategori' => $hasKategori ? ($g->kategori ?: 'gudang') : 'gudang',
                'modul' => 'gudang',
                'dibuat' => $g->tanggal_dibuat ? Carbon::parse($g->tanggal_dibuat)->toIso8601String() : null,
                'stok_awal' => $r2($awal),
                'masuk' => $r2($recs->sum('masuk')), 'keluar' => $r2($recs->sum('keluar')),
                'sisa' => $r2($sisa),
            ];
        }

        $yatimG = $gudangRows->filter(fn ($r) => ! in_array((int) $r->stok_gudang_id, $masterIds, true))
            ->sortBy($urut)->values()
            ->groupBy(fn ($r) => $r->nama_barang_snapshot ?: 'Barang tidak dikenal');
        foreach ($yatimG as $nama => $recs) {
            $out[] = [
                'name' => $nama, 'unit' => $recs->last()->satuan ?? '-',
                'kategori' => 'gudang', 'modul' => 'gudang',
                'stok_awal' => $r2($recs->first()->sisa_sebelumnya),
                'masuk' => $r2($recs->sum('masuk')), 'keluar' => $r2($recs->sum('keluar')),
                'sisa' => $r2($recs->last()->sisa),
            ];
        }

        return $out;
    }
}