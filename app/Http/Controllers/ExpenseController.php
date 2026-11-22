<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    /**
     * Memeriksa hak akses bahwa hanya Admin yang dapat mengakses controller ini.
     */
    private function checkAdminAccess(): void
    {
        if (Auth::user()?->peran !== 'admin') {
            abort(403, 'Akses ditolak. Fitur Pengeluaran hanya dapat diakses oleh Admin.');
        }
    }

    /**
     * Tampilkan halaman pengelolaan pengeluaran.
     */
    public function index()
    {
        $this->checkAdminAccess();

        return view('pengeluaran.index', [
            'pageKey'    => 'pengeluaran',
            'categories' => Expense::CATEGORIES,
        ]);
    }

    /**
     * Ambil data pengeluaran berupa JSON dengan filter pencarian dan rentang tanggal.
     */
    public function data(Request $request): JsonResponse
    {
        $this->checkAdminAccess();

        $query = Expense::query()->orderByDesc('tanggal_pengeluaran')->orderByDesc('id_pengeluaran');

        if ($request->filled('from')) {
            $query->whereDate('tanggal_pengeluaran', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('tanggal_pengeluaran', '<=', $request->input('to'));
        }

        if ($request->filled('category')) {
            $query->where('kategori', $request->input('category'));
        }

        if ($request->filled('q')) {
            $search = '%' . trim((string) $request->input('q')) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('kategori', 'like', $search)
                  ->orWhere('deskripsi', 'like', $search);
            });
        }

        $expenses = $query->get();

        $totalAmount = (float) $expenses->sum('nominal');
        $totalCount  = $expenses->count();

        $data = $expenses->map(function ($item) {
            return [
                'id'             => $item->id_pengeluaran,
                'expense_date'   => Carbon::parse($item->tanggal_pengeluaran)->format('Y-m-d'),
                'formatted_date' => Carbon::parse($item->tanggal_pengeluaran)->translatedFormat('d/m/Y'),
                'category'       => $item->kategori,
                'description'    => $item->deskripsi ?? '-',
                'amount'         => (float) $item->nominal,
                'created_at'     => $item->tanggal_dibuat?->toIso8601String(),
            ];
        });

        return response()->json([
            'expenses'     => $data,
            'total_amount' => $totalAmount,
            'total_count'  => $totalCount,
        ]);
    }

    /**
     * Simpan pengeluaran baru.
     */
    public function store(Request $request): JsonResponse
    {
        $this->checkAdminAccess();

        $this->cleanAmountInput($request);

        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'category'     => ['required', 'string', Rule::in(Expense::CATEGORIES)],
            'description'  => ['nullable', 'string', 'max:500'],
            'amount'       => ['required', 'numeric', 'gt:0'],
        ], [
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'expense_date.date'     => 'Format tanggal tidak valid.',
            'category.required'     => 'Kategori pengeluaran wajib dipilih.',
            'category.in'           => 'Kategori pengeluaran tidak valid.',
            'description.max'       => 'Keterangan tidak boleh lebih dari 500 karakter.',
            'amount.required'       => 'Jumlah pengeluaran wajib diisi.',
            'amount.numeric'        => 'Jumlah pengeluaran harus berupa angka numerik.',
            'amount.gt'             => 'Jumlah pengeluaran wajib lebih dari 0.',
        ]);

        $expense = Expense::create([
            'tanggal_pengeluaran' => $validated['expense_date'],
            'kategori'            => $validated['category'],
            'deskripsi'           => $validated['description'] ?? null,
            'nominal'             => (int) $validated['amount'],
            'pengguna_id_pengguna' => Auth::id(),
        ]);

        return response()->json([
            'message' => 'Pengeluaran berhasil dicatat.',
            'data'    => [
                'id'           => $expense->id_pengeluaran,
                'expense_date' => Carbon::parse($expense->tanggal_pengeluaran)->format('Y-m-d'),
                'category'     => $expense->kategori,
                'description'  => $expense->deskripsi ?? '-',
                'amount'       => (float) $expense->nominal,
            ],
        ], 201);
    }

    /**
     * Perbarui data pengeluaran.
     */
    public function update(Request $request, Expense $expense): JsonResponse
    {
        $this->checkAdminAccess();

        $this->cleanAmountInput($request);

        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'category'     => ['required', 'string', Rule::in(Expense::CATEGORIES)],
            'description'  => ['nullable', 'string', 'max:500'],
            'amount'       => ['required', 'numeric', 'gt:0'],
        ], [
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'expense_date.date'     => 'Format tanggal tidak valid.',
            'category.required'     => 'Kategori pengeluaran wajib dipilih.',
            'category.in'           => 'Kategori pengeluaran tidak valid.',
            'description.max'       => 'Keterangan tidak boleh lebih dari 500 karakter.',
            'amount.required'       => 'Jumlah pengeluaran wajib diisi.',
            'amount.numeric'        => 'Jumlah pengeluaran harus berupa angka numerik.',
            'amount.gt'             => 'Jumlah pengeluaran wajib lebih dari 0.',
        ]);

        $expense->update([
            'tanggal_pengeluaran' => $validated['expense_date'],
            'kategori'            => $validated['category'],
            'deskripsi'           => $validated['description'] ?? null,
            'nominal'             => (int) $validated['amount'],
        ]);

        return response()->json([
            'message' => 'Pengeluaran berhasil diperbarui.',
            'data'    => [
                'id'           => $expense->id_pengeluaran,
                'expense_date' => Carbon::parse($expense->tanggal_pengeluaran)->format('Y-m-d'),
                'category'     => $expense->kategori,
                'description'  => $expense->deskripsi ?? '-',
                'amount'       => (float) $expense->nominal,
            ],
        ]);
    }

    /**
     * Hapus data pengeluaran.
     */
    public function destroy(Expense $expense): JsonResponse
    {
        $this->checkAdminAccess();

        $expense->delete();

        return response()->json([
            'message' => 'Pengeluaran berhasil dihapus.',
        ]);
    }

    /**
     * Bersihkan input amount bila dikirim dalam format mata uang atau teks dengan pemisah titik/koma.
     */
    private function cleanAmountInput(Request $request): void
    {
        if ($request->has('amount')) {
            $raw = $request->input('amount');
            if (is_string($raw)) {
                // Hapus string "Rp", spasi, dan titik ribuan
                $cleaned = preg_replace('/[^\d,.-]/', '', $raw);
                $cleaned = str_replace('.', '', $cleaned);
                $cleaned = str_replace(',', '.', $cleaned);
                $request->merge(['amount' => $cleaned]);
            }
        }
    }
}
