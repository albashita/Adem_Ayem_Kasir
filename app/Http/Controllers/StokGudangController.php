<?php

namespace App\Http\Controllers;

use App\Models\RiwayatStokGudang;
use App\Models\StokGudang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Controller Stok Gudang.
 *
 * Modul independen — tidak terhubung ke Stok Bahan, kasir, menu, maupun modul lain.
 * Seluruh pencatatan dilakukan secara manual oleh Admin.
 */
class StokGudangController extends Controller
{
    // ── Middleware Admin ──────────────────────────────────────────────────────

    private function checkAdminAccess(): void
    {
        $role = Auth::user()?->peran ?? Auth::user()?->role;
        if ($role !== 'admin') {
            abort(403, 'Akses ditolak. Fitur Stok Gudang hanya dapat diakses oleh Admin.');
        }
    }

    // ── Halaman Utama ─────────────────────────────────────────────────────────

    /**
     * Tampilkan halaman Stok Gudang (master bahan + pencatatan harian).
     */
    public function index(): \Illuminate\View\View
    {
        $this->checkAdminAccess();

        return view('stok.gudang', [
            'pageKey' => 'stok_gudang',
        ]);
    }

    // ── API: Master Bahan ─────────────────────────────────────────────────────

    /**
     * JSON: Daftar master bahan gudang.
     *
     * Query params:
     *   search   (string) — cari berdasarkan nama_barang
     *   per_page (int)    — 5, 10, 15, 25, 50 (default 10)
     *   page     (int)    — nomor halaman
     */
    public function data(Request $request): JsonResponse
    {
        $this->checkAdminAccess();

        $search  = trim((string) $request->input('search', ''));
        $perPage = (int) $request->input('per_page', 10);
        $perPage = in_array($perPage, [5, 10, 15, 25, 50]) ? $perPage : 10;

        $query = StokGudang::orderBy('nama_barang');

        if ($search !== '') {
            $query->where('nama_barang', 'like', '%' . $search . '%');
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data'         => $paginator->items(),
            'current_page' => $paginator->currentPage(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'from'         => $paginator->firstItem(),
            'to'           => $paginator->lastItem(),
        ]);
    }

    /**
     * Tambah bahan baru ke master stok gudang.
     */
    public function store(Request $request): JsonResponse
    {
        $this->checkAdminAccess();

        $validated = $request->validate([
            'nama_barang' => 'required|string|max:100',
            'satuan'      => 'required|string|max:30',
            'stok_awal'   => 'required|numeric|min:0',
            'kategori'    => 'required|in:makanan,minuman,gudang',
        ], [
            'nama_barang.required' => 'Nama bahan wajib diisi.',
            'nama_barang.max'      => 'Nama bahan maksimal 100 karakter.',
            'satuan.required'      => 'Satuan wajib diisi.',
            'satuan.max'           => 'Satuan maksimal 30 karakter.',
            'stok_awal.required'   => 'Stok awal wajib diisi.',
            'stok_awal.min'        => 'Stok awal tidak boleh negatif.',
            'kategori.required'    => 'Kategori wajib dipilih.',
            'kategori.in'          => 'Kategori tidak valid.',
        ]);

        $bahan = DB::transaction(function () use ($validated) {
            $baru = StokGudang::create([
                'nama_barang'   => $validated['nama_barang'],
                'satuan'        => $validated['satuan'],
                'stok_saat_ini' => $validated['stok_awal'],
                'kategori'      => $validated['kategori'],
            ]);

            // Stok awal ikut tercatat di Riwayat & Laporan sebagai barang masuk
            if ((float) $validated['stok_awal'] > 0) {
                RiwayatStokGudang::create([
                    'stok_gudang_id'       => $baru->id_stok_gudang,
                    'nama_barang_snapshot' => $baru->nama_barang,
                    'tanggal'              => now()->toDateString(),
                    'masuk'                => $validated['stok_awal'],
                    'keluar'               => 0,
                    'sisa_sebelumnya'      => 0,
                    'sisa'                 => $validated['stok_awal'],
                    'satuan'               => $baru->satuan,
                ]);
            }

            return $baru;
        });

        return response()->json([
            'message' => 'Bahan berhasil ditambahkan.',
            'data'    => $bahan,
        ], 201);
    }

    /**
     * Edit nama bahan atau satuan.
     */
    public function update(Request $request, StokGudang $stokGudang): JsonResponse
    {
        $this->checkAdminAccess();

        $validated = $request->validate([
            'nama_barang' => 'required|string|max:100',
            'satuan'      => 'required|string|max:30',
            'kategori'    => 'required|in:makanan,minuman,gudang',
        ], [
            'nama_barang.required' => 'Nama bahan wajib diisi.',
            'nama_barang.max'      => 'Nama bahan maksimal 100 karakter.',
            'satuan.required'      => 'Satuan wajib diisi.',
            'satuan.max'           => 'Satuan maksimal 30 karakter.',
            'kategori.required'    => 'Kategori wajib dipilih.',
            'kategori.in'          => 'Kategori tidak valid.',
        ]);

        DB::transaction(function () use ($stokGudang, $validated) {
            $stokGudang->update($validated);
        });

        return response()->json([
            'message' => 'Bahan berhasil diperbarui.',
            'data'    => $stokGudang->fresh(),
        ]);
    }

    /**
     * Hapus bahan dari master (riwayat tetap tersimpan via ON DELETE SET NULL).
     */
    public function destroy(StokGudang $stokGudang): JsonResponse
    {
        $this->checkAdminAccess();

        $stokGudang->delete();

        return response()->json([
            'message' => 'Bahan berhasil dihapus. Riwayat pencatatan tetap tersimpan.',
        ]);
    }

    // ── API: Pencatatan Harian ────────────────────────────────────────────────

    /**
     * Simpan pencatatan harian stok (batch — satu request untuk semua bahan yang berubah).
     *
     * Request body (JSON):
     * {
     *   "tanggal": "2026-11-22",
     *   "bahan": [
     *     {
     *       "id_stok_gudang": 1,
     *       "masuk": 5,
     *       "keluar": 2,
     *       "sisa": 23,         // bisa diisi manual atau hasil kalkulasi
     *       "sisa_diubah_manual": true  // true jika Admin mengubah nilai sisa secara eksplisit
     *     },
     *     ...
     *   ]
     * }
     *
     * Hanya baris yang benar-benar berubah yang disimpan ke riwayat.
     */
    public function simpanHarian(Request $request): JsonResponse
    {
        $this->checkAdminAccess();

        $validated = $request->validate([
            'tanggal'                      => 'required|date_format:Y-m-d',
            'bahan'                        => 'required|array|min:1',
            'bahan.*.id_stok_gudang'       => 'required|integer|exists:stok_gudang,id_stok_gudang',
            'bahan.*.masuk'                => 'nullable|numeric|min:0',
            'bahan.*.keluar'               => 'nullable|numeric|min:0',
            'bahan.*.sisa'                 => 'nullable|numeric|min:0',
            'bahan.*.sisa_diubah_manual'   => 'nullable|boolean',
        ], [
            'tanggal.required'               => 'Tanggal wajib diisi.',
            'tanggal.date_format'            => 'Format tanggal tidak valid.',
            'bahan.required'                 => 'Data bahan wajib diisi.',
            'bahan.*.id_stok_gudang.exists'  => 'Bahan tidak ditemukan.',
            'bahan.*.masuk.min'              => 'Jumlah masuk tidak boleh negatif.',
            'bahan.*.keluar.min'             => 'Jumlah keluar tidak boleh negatif.',
            'bahan.*.sisa.min'               => 'Saldo akhir tidak boleh negatif.',
        ]);

        $tanggal     = $validated['tanggal'];
        $bahanList   = $validated['bahan'];
        $disimpan    = 0;
        $errors      = [];

        DB::transaction(function () use ($tanggal, $bahanList, &$disimpan, &$errors) {
            foreach ($bahanList as $item) {
                $bahan = StokGudang::find($item['id_stok_gudang']);
                if (!$bahan) {
                    continue;
                }

                $masuk            = (float) ($item['masuk']  ?? 0);
                $keluar           = (float) ($item['keluar'] ?? 0);
                $sisaSebelumnya   = (float) $bahan->stok_saat_ini;
                $sisaDiubahManual = !empty($item['sisa_diubah_manual']);

                // Hitung sisa akhir
                if ($sisaDiubahManual && isset($item['sisa']) && $item['sisa'] !== null && $item['sisa'] !== '') {
                    $sisaAkhir = (float) $item['sisa'];
                } else {
                    $sisaAkhir = $sisaSebelumnya + $masuk - $keluar;
                }

                // Validasi: saldo tidak boleh negatif
                if ($sisaAkhir < 0) {
                    $errors[] = "Saldo akhir untuk bahan \"{$bahan->nama_barang}\" tidak boleh negatif.";
                    continue;
                }

                // Hanya simpan jika ada perubahan
                $adaPerubahan = ($masuk != 0) || ($keluar != 0) || $sisaDiubahManual;

                if (!$adaPerubahan) {
                    continue;
                }

                // Simpan ke riwayat
                RiwayatStokGudang::create([
                    'stok_gudang_id'       => $bahan->id_stok_gudang,
                    'nama_barang_snapshot' => $bahan->nama_barang,
                    'tanggal'              => $tanggal,
                    'masuk'                => $masuk,
                    'keluar'               => $keluar,
                    'sisa_sebelumnya'      => $sisaSebelumnya,
                    'sisa'                 => $sisaAkhir,
                    'satuan'               => $bahan->satuan,
                ]);

                // Perbarui stok_saat_ini di master
                $bahan->stok_saat_ini = $sisaAkhir;
                $bahan->save();

                $disimpan++;
            }
        });

        if (!empty($errors)) {
            return response()->json([
                'message' => 'Beberapa bahan gagal disimpan karena saldo negatif.',
                'errors'  => $errors,
                'disimpan' => $disimpan,
            ], 422);
        }

        if ($disimpan === 0) {
            return response()->json([
                'message' => 'Tidak ada perubahan yang perlu disimpan.',
                'disimpan' => 0,
            ]);
        }

        return response()->json([
            'message'  => 'Pencatatan berhasil disimpan untuk ' . $disimpan . ' bahan.',
            'disimpan' => $disimpan,
        ]);
    }

    // ── API: Riwayat ──────────────────────────────────────────────────────────

    /**
     * Halaman riwayat stok gudang (tab Riwayat terintegrasi di stok.gudang).
     */
    public function riwayatIndex(): \Illuminate\View\View
    {
        $this->checkAdminAccess();

        return view('stok.gudang', [
            'pageKey' => 'stok_gudang',
        ]);
    }

    /**
     * JSON: Daftar riwayat perubahan stok gudang.
     *
     * Query params:
     *   search      (string) — cari berdasarkan nama_barang_snapshot
     *   tanggal_dari (string) — filter dari tanggal (Y-m-d)
     *   tanggal_sampai (string) — filter sampai tanggal (Y-m-d)
     *   per_page    (int)    — 5, 10, 15, 25, 50 (default 10)
     *   page        (int)    — nomor halaman
     */
    public function riwayatData(Request $request): JsonResponse
    {
        $this->checkAdminAccess();

        $search        = trim((string) $request->input('search', ''));
        $tanggalDari   = $request->input('tanggal_dari');
        $tanggalSampai = $request->input('tanggal_sampai');
        $perPage       = (int) $request->input('per_page', 10);
        $perPage       = in_array($perPage, [5, 10, 15, 25, 50]) ? $perPage : 10;

        $query = RiwayatStokGudang::orderByDesc('tanggal')
                                  ->orderByDesc('tanggal_dibuat');

        if ($request->filled('search')) {
            $query->where('nama_barang_snapshot', 'like', '%' . $search . '%');
        }
        if ($request->filled('tanggal_dari')) {
            $query->where('tanggal', '>=', $tanggalDari);
        }
        if ($request->filled('tanggal_sampai')) {
            $query->where('tanggal', '<=', $tanggalSampai);
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data'         => $paginator->items(),
            'current_page' => $paginator->currentPage(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'from'         => $paginator->firstItem(),
            'to'           => $paginator->lastItem(),
        ]);
    }
}