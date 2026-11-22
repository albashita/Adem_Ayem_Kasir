<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
use App\Models\StockItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const METHOD_LABELS = [
        'cash'     => 'Tunai',
        'qris'     => 'QRIS',
        'transfer' => 'Transfer Bank',
    ];

    public function index()
    {
        $isAdmin = auth()->user()->peran === 'admin';
        $today = Carbon::today();

        $periods = [
            'today' => [$today->copy()->startOfDay(), $today->copy()->endOfDay()],
            'w'     => [$today->copy()->subDays(6)->startOfDay(), $today->copy()->endOfDay()],
            'm'     => [$today->copy()->startOfMonth(), $today->copy()->endOfDay()],
        ];

        $stats = [];
        foreach ($periods as $key => [$start, $end]) {
            $stats[$key] = $isAdmin
                ? $this->adminPeriod($start, $end)
                : $this->ownerPeriod($start, $end);
        }

        return view('dashboard.index', [
            'pageKey'    => 'dashboard',
            'isAdmin'    => $isAdmin,
            'stats'      => $stats,
            'chart'      => $this->chart7Days(),
            'lowStock'   => $this->lowStock(),
            'stockCount' => StockItem::where('status_aktif', true)->count(),
            'feed'       => $isAdmin ? $this->movements(8) : $this->activity(),
        ]);
    }

    /* ------------------------------------------------------------ OWNER */

    private function ownerPeriod(Carbon $s, Carbon $e): array
    {
        [$ps, $pe] = $this->previousRange($s, $e);

        $income  = $this->income($s, $e);
        $expense = $this->expense($s, $e);

        // Status 'ditunda' di tabel baru = pending di lama
        $pending = Order::where('status', 'ditunda')->whereBetween('tanggal_pesanan', [$s, $e]);

        return [
            'income'       => $income,
            'expense'      => $expense,
            'net'          => $income - $expense,
            'trx'          => Order::where('status', 'selesai')->whereBetween('tanggal_pesanan', [$s, $e])->count(),
            'pending'      => (clone $pending)->count(),
            'pendingTotal' => (float) (clone $pending)->sum('total'),
            'prevIncome'   => $this->income($ps, $pe),
            'prevExpense'  => $this->expense($ps, $pe),
            'methods'      => $this->paymentMethods($s, $e),
            'best'         => $this->bestSellers($s, $e),
        ];
    }

    private function paymentMethods(Carbon $s, Carbon $e): array
    {
        $rows = DB::table('pembayaran')
            ->whereBetween('tanggal_pembayaran', [$s, $e])
            ->selectRaw('LOWER(metode_pembayaran) as m, COUNT(*) as c, SUM(nominal) as t')
            ->groupBy('m')
            ->get()
            ->keyBy('m');

        $result = [];
        foreach (self::METHOD_LABELS as $key => $label) {
            $result[] = [
                'label' => $label,
                'count' => (int) ($rows[$key]->c ?? 0),
                'total' => (float) ($rows[$key]->t ?? 0),
            ];
        }

        foreach ($rows as $key => $row) {
            if (! isset(self::METHOD_LABELS[$key])) {
                $result[] = ['label' => ucfirst($key), 'count' => (int) $row->c, 'total' => (float) $row->t];
            }
        }

        return $result;
    }

    private function bestSellers(Carbon $s, Carbon $e): array
    {
        return DB::table('barang_pesanan')
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'barang_pesanan.pesanan_id_pesanan')
            ->join('menu', 'menu.id_menu', '=', 'barang_pesanan.menu_id_menu')
            ->where('pesanan.status', 'selesai')
            ->whereBetween('pesanan.tanggal_pesanan', [$s, $e])
            ->selectRaw('menu.nama_menu as name, SUM(barang_pesanan.jumlah) as qty')
            ->groupBy('menu.id_menu', 'menu.nama_menu')
            ->orderByDesc('qty')
            ->limit(5)
            ->get()
            ->map(fn ($r) => ['name' => $r->name, 'qty' => (int) $r->qty])
            ->all();
    }

    private function activity(): array
    {
        $moves = collect($this->movements(5))->map(fn ($m) => [
            'title' => ($m['type'] === 'in' ? 'Stok masuk: ' : 'Stok keluar: ') . $m['name'] . ' ' . $m['qty'] . ' ' . $m['unit'],
            'sub'   => $m['desc'],
            'time'  => $m['time'],
            'at'    => $m['at'],
        ]);

        $expenses = Expense::orderByDesc('tanggal_dibuat')->limit(3)->get()->map(fn ($x) => [
            'title' => 'Pengeluaran Rp ' . number_format($x->nominal, 0, ',', '.'),
            'sub'   => trim($x->kategori . ($x->deskripsi ? ' · ' . $x->deskripsi : '')),
            'time'  => Carbon::parse($x->tanggal_dibuat)->locale('id')->diffForHumans(),
            'at'    => Carbon::parse($x->tanggal_dibuat)->toIso8601String(),
        ]);

        return $moves->concat($expenses)->sortByDesc('at')->take(6)->values()->all();
    }

    /* ------------------------------------------------------------ ADMIN */

    private function adminPeriod(Carbon $s, Carbon $e): array
    {
        $mv = DB::table('pergerakan_stok')->whereBetween('tanggal_dibuat', [$s, $e]);
        $buy = Expense::where('kategori', 'Bahan Baku')
            ->whereBetween('tanggal_pengeluaran', [$s->toDateString(), $e->toDateString()]);

        $byCategory = Expense::whereBetween('tanggal_pengeluaran', [$s->toDateString(), $e->toDateString()])
            ->selectRaw('kategori, SUM(nominal) as t')
            ->groupBy('kategori')
            ->orderByDesc('t')
            ->get()
            ->map(fn ($r) => ['label' => $r->kategori ?: 'Lainnya', 'total' => (float) $r->t])
            ->all();

        return [
            'masuk'      => (clone $mv)->where('jenis_pergerakan', 'masuk')->count(),
            'keluar'     => (clone $mv)->where('jenis_pergerakan', 'keluar')->count(),
            'buyTotal'   => (float) (clone $buy)->sum('nominal'),
            'buyCount'   => (clone $buy)->count(),
            'spend'      => $this->expense($s, $e),
            'byCategory' => $byCategory,
        ];
    }

    private function movements(int $limit): array
    {
        return DB::table('pergerakan_stok as m')
            ->join('stok_barang as s', 's.id_stok_barang', '=', 'm.stok_barang_id_stok_barang')
            ->orderByDesc('m.tanggal_dibuat')
            ->limit($limit)
            ->get(['m.jenis_pergerakan', 'm.jumlah', 'm.sumber', 'm.deskripsi', 'm.tanggal_dibuat', 's.nama_barang', 's.satuan'])
            ->map(fn ($r) => [
                'type' => $r->jenis_pergerakan === 'masuk' ? 'in' : 'out',
                'name' => $r->nama_barang,
                'qty'  => (float) $r->jumlah,
                'unit' => $r->satuan,
                'desc' => $r->deskripsi ?: ucfirst($r->sumber),
                'time' => Carbon::parse($r->tanggal_dibuat)->locale('id')->diffForHumans(),
                'at'   => Carbon::parse($r->tanggal_dibuat)->toIso8601String(),
            ])
            ->all();
    }

    /* ----------------------------------------------------------- SHARED */

    private function lowStock(): array
    {
        return StockItem::where('status_aktif', true)
            ->whereColumn('stok_saat_ini', '<=', 'stok_minimum')
            ->orderBy('stok_saat_ini')
            ->get()
            ->map(fn ($i) => [
                'name' => $i->nama_barang,
                'unit' => $i->satuan,
                'cur'  => (float) $i->stok_saat_ini,
                'min'  => (float) $i->stok_minimum,
            ])
            ->all();
    }

    private function chart7Days(): array
    {
        $names = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $out = ['days' => [], 'income' => [], 'expense' => []];

        for ($i = 6; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i);
            $out['days'][]    = $names[(int) $d->dayOfWeek];
            $out['income'][]  = $this->income($d->copy()->startOfDay(), $d->copy()->endOfDay());
            $out['expense'][] = $this->expense($d->copy()->startOfDay(), $d->copy()->endOfDay());
        }

        return $out;
    }

    private function income(Carbon $s, Carbon $e): float
    {
        return (float) Order::where('status', 'selesai')->whereBetween('tanggal_pesanan', [$s, $e])->sum('total');
    }

    private function expense(Carbon $s, Carbon $e): float
    {
        return (float) Expense::whereBetween('tanggal_pengeluaran', [$s->toDateString(), $e->toDateString()])->sum('nominal');
    }

    private function previousRange(Carbon $s, Carbon $e): array
    {
        $len = (int) floor($s->diffInDays($e)) + 1;

        return [$s->copy()->subDays($len), $s->copy()->subDay()->endOfDay()];
    }
}
