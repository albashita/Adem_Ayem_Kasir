@extends('layouts.app')

@section('title', 'Stok Gudang - Adem Ayem')
@section('page-title', 'Stok Gudang')

@section('content')

{{-- URL Endpoint Meta (dibaca oleh stok-gudang.js) --}}
<div id="stokGudangPage"
     data-data-url="{{ route('stok-gudang.data') }}"
     data-store-url="{{ route('stok-gudang.store') }}"
     data-base-url="{{ url('/stok-gudang') }}"
     data-simpan-url="{{ route('stok-gudang.simpan-harian') }}"
     data-riwayat-url="{{ route('stok-gudang.riwayat') }}"
     data-riwayat-data-url="{{ route('stok-gudang.riwayat.data') }}"
     style="display:none;"></div>

<style>
/* ── Tombol Aksi ─────────────────────────────────────── */
.btn-action-edit {
    padding: 5px 11px;
    border: 1px solid #d5ded8;
    background: white;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12.5px;
    font-weight: 500;
    color: var(--ink, #1e293b);
    transition: all 0.2s;
}
.btn-action-edit:hover { background: #f8fafc; border-color: #cbd5e1; }
.btn-action-delete {
    padding: 5px 11px;
    border: 1px solid #fca5a5;
    background: #fff5f5;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12.5px;
    font-weight: 500;
    color: #dc2626;
    transition: all 0.2s;
}
.btn-action-delete:hover { background: #fee2e2; border-color: #ef4444; }
.aksi-group { display:flex; align-items:center; justify-content:center; gap:6px; }

/* ── Input Tabel Inline ──────────────────────────────── */
.sg-input-cell {
    width: 90px;
    padding: 5px 7px;
    border: 1px solid #d5ded8;
    border-radius: 6px;
    font-size: 13px;
    text-align: right;
    background: white;
    color: var(--ink, #1e293b);
    transition: border-color 0.15s;
}
.sg-input-cell:focus { outline: none; border-color: var(--brand, #3E7A52); box-shadow: 0 0 0 2px rgba(62,122,82,.12); }
.sg-sisa-cell {
    width: 90px;
    padding: 5px 7px;
    border: 1px solid #bfdbca;
    border-radius: 6px;
    font-size: 13px;
    text-align: right;
    background: #f0faf3;
    color: var(--brand, #3E7A52);
    font-weight: 600;
    transition: border-color 0.15s;
}
.sg-sisa-cell:focus { outline: none; border-color: var(--brand, #3E7A52); box-shadow: 0 0 0 2px rgba(62,122,82,.12); }
.sg-readonly-cell {
    display: inline-block;
    min-width: 70px;
    padding: 5px 8px;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    font-size: 13px;
    text-align: right;
    color: #64748b;
    font-weight: 500;
}

/* ── Tombol Simpan Harian ────────────────────────────── */
.btn-simpan-harian {
    padding: 9px 20px;
    background: var(--brand, #3E7A52);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s;
}
.btn-simpan-harian:hover { background: #2d5c3d; }
.btn-simpan-harian:disabled { opacity: 0.55; cursor: not-allowed; }

/* ── Modal ───────────────────────────────────────────── */
.modal-head { text-align:center; margin-bottom:18px; }
.modal-icon {
    width:52px; height:52px; margin:0 auto 12px;
    border-radius:50%; display:flex; align-items:center; justify-content:center;
}
.modal-icon-green { background:#dcfce7; color:#166534; }
.modal-icon-red   { background:#fee2e2; color:#dc2626; }
.modal-head h3 { margin:0; font-size:18px; font-weight:700; color:var(--ink,#1e293b); }
.modal-sub { margin-top:6px; font-size:14px; color:#64748b; }
.modal-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:18px; }
.modal-actions .btn { width:auto; padding:8px 18px; }

/* ── Pagination ──────────────────────────────────────── */
.sg-pagination {
    display:flex; align-items:center; justify-content:space-between;
    flex-wrap:wrap; gap:10px; margin-top:16px; font-size:13px; color:#64748b;
}
.sg-pagination-pages { display:flex; gap:4px; flex-wrap:wrap; }
.sg-page-btn {
    min-width:32px; height:32px; padding:0 8px;
    border:1px solid #d5ded8; background:white; border-radius:6px;
    cursor:pointer; font-size:13px; font-weight:500; color:#374151; transition:all .15s;
}
.sg-page-btn:hover { background:#f8fafc; border-color:#9ca3af; }
.sg-page-btn.active { background:var(--brand,#3E7A52); border-color:var(--brand,#3E7A52); color:white; }
.sg-page-btn:disabled { opacity:.4; cursor:not-allowed; }

/* ── Toolbar ─────────────────────────────────────────── */
.sg-toolbar {
    display:flex; align-items:center; justify-content:space-between;
    gap:12px; flex-wrap:wrap; margin-bottom:14px;
}
.sg-search-wrap {
    display:flex; align-items:center; border:1px solid #d5ded8; border-radius:8px;
    background:white; padding:0 10px; gap:6px; flex:1; min-width:180px; max-width:300px;
}
.sg-search-wrap input {
    border:none; outline:none; font-size:13.5px; padding:8px 0;
    width:100%; background:transparent; color:var(--ink,#1e293b);
}
.sg-per-page-wrap {
    display:flex; align-items:center; gap:6px; font-size:13px;
    color:#64748b; white-space:nowrap;
}
.sg-per-page-wrap select {
    padding:7px 10px; border:1px solid #d5ded8; border-radius:8px;
    background:white; font-size:13px; color:var(--ink,#1e293b);
}

/* ── Tab Navigasi Riwayat ────────────────────────────── */
.sg-tab-bar {
    display:flex; gap:4px; margin-bottom:18px;
    border-bottom: 2px solid #e5ebe7;
}
.sg-tab-btn {
    padding: 9px 20px;
    border: none;
    background: none;
    font-size: 14px;
    font-weight: 500;
    color: #64748b;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    transition: all 0.15s;
    border-radius: 4px 4px 0 0;
}
.sg-tab-btn:hover { color: var(--brand, #3E7A52); background: #f0faf3; }
.sg-tab-btn.active { color: var(--brand, #3E7A52); border-bottom-color: var(--brand, #3E7A52); font-weight: 600; }

/* ── Badge Satuan ────────────────────────────────────── */
.sg-satuan-badge {
    display:inline-block;
    padding:2px 8px;
    background:#f1f5f9;
    border-radius:10px;
    font-size:12px;
    color:#64748b;
}

/* ── Tanggal pencatatan ──────────────────────────────── */
.sg-tanggal-wrap {
    display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:4px;
}
.sg-tanggal-label { font-size:13.5px; color:#64748b; font-weight:500; }
.sg-tanggal-input {
    padding:7px 11px; border:1px solid #d5ded8; border-radius:8px;
    font-size:13.5px; background:white; color:var(--ink,#1e293b);
}
.sg-tanggal-input:focus { outline:none; border-color:var(--brand,#3E7A52); }
/* ── Perapian tampilan ───────────────────────────────── */
.sg-tanggal-wrap { margin:0; }
.sg-table-stok { width:100%; min-width:860px; table-layout:fixed; border-collapse:collapse; }
#sgPanelStok thead th, #sgPanelRiwayat thead th {
    background:#e8efea; color:#17211b; font-weight:700; font-size:13px;
    padding:12px 10px; border-bottom:2px solid #c5d3c9;
}
#sgPanelStok thead th:nth-child(2) { text-align:left; }
.sg-table-stok th:first-child { border-radius:10px 0 0 0; }
.sg-table-stok th:last-child  { border-radius:0 10px 0 0; }
#sgTableBody td { padding:9px 10px; vertical-align:middle; border-bottom:1px solid #d9e2db; }
#sgTableBody td:first-child, #sgTableBody td:nth-child(n+3) { text-align:center; }
#sgTableBody td:nth-child(2) { overflow-wrap:anywhere; }
#sgTableBody td:nth-child(2) br { display:none; }
#sgTableBody td:nth-child(2) > * { display:inline-block; margin-right:8px; }
.sg-input-cell, .sg-sisa-cell {
    width:100%; max-width:96px; height:40px; box-sizing:border-box;
    border-radius:10px; text-align:center; appearance:textfield; -moz-appearance:textfield;
}
.sg-input-cell::-webkit-inner-spin-button, .sg-input-cell::-webkit-outer-spin-button,
.sg-sisa-cell::-webkit-inner-spin-button, .sg-sisa-cell::-webkit-outer-spin-button { -webkit-appearance:none; margin:0; }
.sg-readonly-cell { text-align:center; border-radius:10px; }

/* Tombol aksi jadi simbol (teks aslinya disembunyikan) */
.btn-action-edit, .btn-action-delete {
    width:40px; height:40px; padding:0; border-radius:10px; font-size:0;
    display:inline-flex; align-items:center; justify-content:center;
}
.btn-action-edit::before, .btn-action-delete::before {
    content:""; width:18px; height:18px; background:currentColor;
    -webkit-mask:var(--ikon) center / contain no-repeat; mask:var(--ikon) center / contain no-repeat;
}
.btn-action-edit   { --ikon:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20viewBox%3D%270%200%2024%2024%27%20fill%3D%27none%27%20stroke%3D%27black%27%20stroke-width%3D%271.8%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%3E%3Cpath%20d%3D%27M4%2020h4L19%209l-4-4L4%2016zM13%207l4%204%27/%3E%3C/svg%3E"); color:#1f5c3a; }
.btn-action-delete { --ikon:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20viewBox%3D%270%200%2024%2024%27%20fill%3D%27none%27%20stroke%3D%27black%27%20stroke-width%3D%271.8%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%3E%3Cpath%20d%3D%27M4%207h16M9%207V4h6v3M6%207l1%2013h10l1-13M10%2011v5M14%2011v5%27/%3E%3C/svg%3E"); }

.sg-footer { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; margin-top:16px; }
.sg-footer .sg-pagination { margin:0; justify-content:flex-start; }
.sg-simpan-wrap { display:flex; align-items:center; gap:10px; margin-left:auto; }
.btn-simpan-harian { min-height:40px; border-radius:10px; }

/* ── Header hijau ────────────────────────────────────── */
.panel.sg-card { padding:0; overflow:hidden; }
.sg-head {
    display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px;
    background:#1f5c3a; padding:14px 20px;
}
.sg-head .sg-tab-bar { margin:0; border:0; padding:4px; background:#17462c; border-radius:12px; }
.sg-head .sg-tab-btn { margin:0; border:0; border-radius:10px; color:#fff; font-weight:600; min-height:40px; }
.sg-head .sg-tab-btn:hover { background:#2f7d50; color:#fff; }
.sg-head .sg-tab-btn.active { background:#fff; color:#1f5c3a; }
.sg-tambah {
    min-height:40px; padding:0 18px; border:0; border-radius:10px; cursor:pointer;
    background:#fff; color:#1f5c3a; font:inherit; font-size:14px; font-weight:600;
}
.sg-card:has(#tabBtnRiwayat.active) .sg-tambah { display:none; }
#sgPanelStok, #sgPanelRiwayat { padding:16px 20px 20px; }

/* Tanggal tepat di samping pencarian, "Tampilkan" di kanan */
#sgPanelStok .sg-toolbar { justify-content:flex-start; }
#sgPanelStok .sg-search-wrap { flex:0 1 340px; max-width:340px; }
#sgPanelStok .sg-per-page-wrap { margin-left:auto; }
/* Kotak isian lebih ramping */
#sgTableBody .sg-input-cell, #sgTableBody .sg-sisa-cell { width:80px; height:34px; border-radius:8px; }
#sgTableBody .sg-readonly-cell { box-sizing:border-box; min-width:0; width:80px; }
/* Garis fokus hijau, bukan emas */
.sg-card button:focus-visible, .sg-card input:focus-visible, .sg-card select:focus-visible {
    outline:2px solid #2f7d50; outline-offset:1px;
}
.sg-card .sg-head button:focus-visible { outline-color:#fff; }

/* Kartu penuh selebar halaman */
.sg-table-stok { min-width:900px; }
#sgPanelStok thead th:nth-child(n+3), #sgTableBody td:nth-child(n+3) { padding-left:6px; padding-right:6px; }

/* Jarak dari tepi kanan */
#sgPanelStok thead th:last-child, #sgTableBody td:last-child:not(:first-child) { padding-right:48px; }
</style>

{{-- Panel Stok Gudang --}}
<div class="panel sg-card">

    {{-- Tab: Stok Gudang | Riwayat --}}
    <div class="sg-head">
        <div class="sg-tab-bar">
            <button type="button" class="sg-tab-btn active" id="tabBtnStok" onclick="sgSwitchTab('stok')">Stok Gudang</button>
            <button type="button" class="sg-tab-btn" id="tabBtnRiwayat" onclick="sgSwitchTab('riwayat')">Riwayat</button>
        </div>
        <button type="button" class="sg-tambah" onclick="sgOpenTambahBahan()">+ Tambah Bahan</button>
    </div>

    {{-- ── PANEL STOK GUDANG ─────────────────────────────────── --}}
    <div id="sgPanelStok">

        {{-- Toolbar: Pencarian + Per-halaman --}}
        <div class="sg-toolbar">
            <div class="sg-search-wrap">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input id="sgSearch" type="text" placeholder="Cari nama bahan..."
                       oninput="sgSearchDebounce()">
            </div>
            {{-- Tanggal Pencatatan --}}
            <div class="sg-tanggal-wrap">
                <span class="sg-tanggal-label">Tanggal Pencatatan:</span>
                <input type="date" id="sgTanggalHarian" class="sg-tanggal-input">
            </div>
            <div class="sg-per-page-wrap">
                <label for="sgPerPage">Tampilkan:</label>
                <select id="sgPerPage" onchange="sgPerPageChange()">
                    <option value="5">5</option>
                    <option value="10" selected>10</option>
                    <option value="15">15</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
                <span>data</span>
            </div>
        </div>

        <div id="sgMessage" style="margin-bottom:10px;"></div>

        {{-- Tabel Master Bahan --}}
        <div style="overflow-x:auto;">
            <table class="sg-table-stok">
                <colgroup>
                    <col style="width:5%"><col style="width:35%"><col style="width:10%"><col style="width:10%">
                    <col style="width:10%"><col style="width:13%"><col style="width:17%">
                </colgroup>
                <thead>
                    <tr>
                        <th style="width:40px;text-align:center;">No.</th>
                        <th>Nama Bahan</th>
                        <th style="text-align:center;min-width:100px;">Masuk</th>
                        <th style="text-align:center;min-width:100px;">Keluar</th>
                        <th style="text-align:center;min-width:100px;">Sisa</th>
                        <th style="text-align:center;min-width:95px;">Sisa Sebelumnya</th>
                        <th style="text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="sgTableBody">
                    <tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:24px 0;">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>

        <div class="sg-footer">
        {{-- Pagination --}}
        <div class="sg-pagination" id="sgPaginationWrap">
            <div id="sgPaginationInfo" style="color:#64748b;font-size:13px;"></div>
            <div class="sg-pagination-pages" id="sgPaginationPages"></div>
        </div>

        {{-- Tombol Simpan Harian --}}
        <div class="sg-simpan-wrap">
            <span id="sgSimpanInfo" style="font-size:13px;color:#64748b;"></span>
            <button type="button" class="btn-simpan-harian" id="sgSimpanBtn" onclick="sgSimpanHarian()">
                Simpan Pencatatan
            </button>
        </div>
        </div>
    </div>

    {{-- ── PANEL RIWAYAT ─────────────────────────────────────── --}}
    <div id="sgPanelRiwayat" style="display:none;">

        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
            <h3 style="margin:0;">Riwayat Stok Gudang</h3>
        </div>

        {{-- Toolbar Riwayat --}}
        <div class="sg-toolbar" style="flex-wrap:wrap;gap:10px;">
            <div class="sg-search-wrap">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input id="sgRwSearch" type="text" placeholder="Cari nama bahan..."
                       oninput="sgRwSearchDebounce()">
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <input type="date" id="sgRwDari" class="sg-tanggal-input" placeholder="Dari"
                       onchange="sgRwLoad(1)" title="Dari tanggal">
                <span style="color:#94a3b8;font-size:13px;">s/d</span>
                <input type="date" id="sgRwSampai" class="sg-tanggal-input" placeholder="Sampai"
                       onchange="sgRwLoad(1)" title="Sampai tanggal">
            </div>
            <div class="sg-per-page-wrap">
                <label for="sgRwPerPage">Tampilkan:</label>
                <select id="sgRwPerPage" onchange="sgRwPerPageChange()">
                    <option value="5">5</option>
                    <option value="10" selected>10</option>
                    <option value="15">15</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
                <span>data</span>
            </div>
        </div>

        <div id="sgRwMessage" style="margin-bottom:10px;"></div>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th style="width:40px;text-align:center;">No.</th>
                        <th>Tanggal</th>
                        <th>Nama Bahan</th>
                        <th style="text-align:center;">Masuk</th>
                        <th style="text-align:center;">Keluar</th>
                        <th style="text-align:center;">Sisa</th>
                        <th style="text-align:center;">Sisa Sebelumnya</th>
                        <th>Satuan</th>
                    </tr>
                </thead>
                <tbody id="sgRwTableBody">
                    <tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:24px 0;">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>

        <div class="sg-pagination" id="sgRwPaginationWrap">
            <div id="sgRwPaginationInfo" style="color:#64748b;font-size:13px;"></div>
            <div class="sg-pagination-pages" id="sgRwPaginationPages"></div>
        </div>
    </div>

</div>{{-- /panel --}}

{{-- Modal Tambah Bahan --}}
<div id="sgModalTambahBahan" class="modal-overlay" style="display:none;" onclick="if(event.target===this)sgCloseTambahBahan()">
    <div class="modal-box" style="max-width:420px;">
        <div class="modal-close" onclick="sgCloseTambahBahan()">✕</div>

        <div class="modal-head">
            <div class="modal-icon modal-icon-green">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 7h14l-2-7"/>
                </svg>
            </div>
            <h3>Tambah Bahan</h3>
        </div>

        <div class="field">
            <label for="sgNamaBarangBaru">Nama Bahan <span style="color:var(--danger)">*</span></label>
            <input id="sgNamaBarangBaru" type="text" maxlength="100" placeholder="Contoh: Beras, Minyak Goreng">
        </div>

        <div class="field">
            <label for="sgSatuanBaru">Satuan <span style="color:var(--danger)">*</span></label>
            <input id="sgSatuanBaru" type="text" maxlength="30" placeholder="Contoh: kg, liter, karung">
        </div>

        <div class="field">
            <label for="sgStokAwal">Stok Awal <span style="color:var(--danger)">*</span></label>
            <input id="sgStokAwal" type="number" min="0" step="0.01" placeholder="0">
            <small style="color:#64748b;font-size:12px;">Nilai ini menjadi saldo awal bahan.</small>
        </div>

        <div id="sgTambahError" class="error-msg" style="margin-bottom:10px;"></div>

        <div class="modal-actions">
            <button type="button" class="btn btn-outline" onclick="sgCloseTambahBahan()">Batal</button>
            <button type="button" class="btn btn-primary" id="sgTambahSaveBtn" onclick="sgSaveTambahBahan()">Simpan</button>
        </div>
    </div>
</div>

{{-- Modal Edit Bahan --}}
<div id="sgModalEditBahan" class="modal-overlay" style="display:none;" onclick="if(event.target===this)sgCloseEditBahan()">
    <div class="modal-box" style="max-width:420px;">
        <div class="modal-close" onclick="sgCloseEditBahan()">✕</div>

        <div class="modal-head">
            <div class="modal-icon modal-icon-green">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
            </div>
            <h3>Edit Bahan</h3>
        </div>

        <input type="hidden" id="sgEditBahanId">

        <div class="field">
            <label for="sgEditNamaBahan">Nama Bahan <span style="color:var(--danger)">*</span></label>
            <input id="sgEditNamaBahan" type="text" maxlength="100" placeholder="Nama bahan">
        </div>

        <div class="field">
            <label for="sgEditSatuan">Satuan <span style="color:var(--danger)">*</span></label>
            <input id="sgEditSatuan" type="text" maxlength="30" placeholder="Satuan">
        </div>

        <div id="sgEditError" class="error-msg" style="margin-bottom:10px;"></div>

        <div class="modal-actions">
            <button type="button" class="btn btn-outline" onclick="sgCloseEditBahan()">Batal</button>
            <button type="button" class="btn btn-primary" id="sgEditSaveBtn" onclick="sgSaveEditBahan()">Simpan</button>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Hapus --}}
<div id="sgModalHapus" class="modal-overlay" style="display:none;" onclick="if(event.target===this)sgCloseHapus()">
    <div class="modal-box" style="max-width:420px;text-align:center;">
        <div class="modal-close" onclick="sgCloseHapus()">✕</div>

        <div class="modal-icon modal-icon-red" style="margin:0 auto 14px;">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="3 6 5 6 21 6"/>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                <line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>
            </svg>
        </div>

        <h3 style="margin:0 0 10px;font-size:18px;font-weight:700;color:var(--ink,#1e293b);">Hapus Bahan?</h3>
        <p style="color:#64748b;font-size:14px;line-height:1.5;margin:0 0 6px;">
            Apakah Anda yakin ingin menghapus bahan <strong id="sgHapusNama"></strong>?
        </p>
        <p style="color:#94a3b8;font-size:12.5px;margin:0 0 20px;">Riwayat pencatatan bahan ini akan tetap tersimpan.</p>

        <div class="modal-actions" style="justify-content:center;margin-top:0;">
            <button type="button" class="btn btn-outline" onclick="sgCloseHapus()">Batal</button>
            <button type="button" class="btn btn-primary" id="sgHapusConfirmBtn"
                    style="background:#dc2626;border-color:#dc2626;"
                    onclick="sgKonfirmasiHapus()">Ya, Hapus</button>
        </div>
    </div>
</div>

<script>
// Beri keterangan pada tombol simbol saat baris tabel dimuat
(function () {
    const body = document.getElementById('sgTableBody');
    function label() {
        [['.btn-action-edit', 'Ubah'], ['.btn-action-delete', 'Hapus']].forEach(function (a) {
            body.querySelectorAll(a[0]).forEach(function (b) { b.title = a[1]; b.setAttribute('aria-label', a[1]); });
        });
    }
    new MutationObserver(label).observe(body, { childList: true, subtree: true });
    label();
})();
</script>

@endsection