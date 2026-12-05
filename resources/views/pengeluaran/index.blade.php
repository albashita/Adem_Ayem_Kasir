@extends('layouts.app')

@section('title', 'Pengeluaran - Adem Ayem')
@section('page-title', 'Pengeluaran')

@section('content')

{{-- URL Endpoint Meta (digunakan oleh pengeluaran.js) --}}
<div id="pengeluaranPage"
     data-data-url="{{ route('pengeluaran.data') }}"
     data-store-url="{{ route('pengeluaran.store') }}"
     data-base-url="{{ url('/pengeluaran') }}"
     style="display:none;">
</div>

<style>
    /* Styling Kategori & Status */
    .cat-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.2px;
    }
    .cat-bahan-baku   { background: #e0f2fe; color: #0369a1; }
    .cat-operasional  { background: #fef3c7; color: #92400e; }
    .cat-gaji         { background: #dcfce7; color: #15803d; }
    .cat-transportasi { background: #f3e8ff; color: #7e22ce; }
    .cat-perawatan    { background: #ffedd5; color: #c2410c; }
    .cat-lain-lain    { background: #f1f5f9; color: #475569; }

    /* Summary Card Widget */
    .exp-summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 14px;
        margin-bottom: 16px;
    }
    .exp-summary-card {
        background: #ffffff;
        border-radius: 12px;
        padding: 16px 20px;
        box-shadow: 0 2px 8px rgba(20, 60, 40, .06);
        border: 1px solid #eef2ef;
    }
    .exp-summary-card .exp-lbl {
        font-size: 12.5px;
        color: #5f6b64;
        font-weight: 500;
    }
    .exp-summary-card .exp-val {
        font-size: 22px;
        font-weight: 700;
        color: #1f5e3a;
        margin-top: 4px;
        line-height: 1.2;
    }
    .exp-summary-card .exp-note {
        font-size: 11.5px;
        color: #88968e;
        margin-top: 3px;
    }

    /* Filter Toolbar */
    .exp-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: flex-end;
        margin-bottom: 16px;
    }
    .exp-toolbar .field {
        margin-bottom: 0;
    }

    .btn-action-edit {
        padding: 6px 12px;
        border: 1px solid #d5ded8;
        background: white;
        border-radius: 6px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 500;
        color: var(--ink, #1e293b);
        transition: all 0.2s;
    }
    .btn-action-edit:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .btn-action-delete {
        padding: 6px 12px;
        border: 1px solid #fca5a5;
        background: #fff5f5;
        border-radius: 6px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 500;
        color: #dc2626;
        transition: all 0.2s;
    }
    .btn-action-delete:hover {
        background: #fee2e2;
        border-color: #ef4444;
    }
    .tr {
        text-align: right;
    }
    /* ── Ringkasan ── */
    .exp-summary-card { border-radius:14px; border:1px solid #d9e2db; box-shadow:none; }

    /* ── Kartu & header hijau (sama dengan halaman Stok) ── */
    .panel.pl-card { padding:0; overflow:hidden; }
    .pl-head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; padding:10px 20px; background:#1f5c3a; }
    .pl-card .pl-head h3 { margin:0; padding:0; border:0; color:#fff; font-size:16px; font-weight:700; }
    .pl-tambah { min-height:38px; padding:0 16px; border:0; border-radius:10px; background:#fff; color:#1f5c3a; font:inherit; font-size:14px; font-weight:600; cursor:pointer; }
    .pl-body { padding:16px 20px 20px; }

    /* ── Filter satu baris ── */
    .pl-card .exp-toolbar { margin-bottom:14px; }
    .pl-card .exp-toolbar label { display:block; margin:0 0 5px; font-size:13px; font-weight:600; }
    .pl-card .exp-toolbar input, .pl-card .exp-toolbar select, .pl-reset { box-sizing:border-box; width:100%; height:38px; margin:0; padding-top:0; padding-bottom:0; border-radius:8px; font-size:13px; }
    .pl-reset { padding:0 18px; border:1px solid #d5ded8; background:#fff; color:#17211b; font-family:inherit; font-weight:600; cursor:pointer; }
    .pl-card input:focus, .pl-card select:focus { outline:2px solid #8fbfa0; box-shadow:none; }

    /* ── Tabel ── */
    .pl-card table { width:100%; min-width:820px; table-layout:fixed; border-collapse:collapse; }
    .pl-card table th, .pl-card table td { padding:10px 8px; vertical-align:middle; text-align:center !important; font-size:13.5px; overflow-wrap:anywhere; }
    .pl-card table thead th { background:#e8efea; color:#17211b; font-size:13px; font-weight:700; text-transform:none; letter-spacing:0; border-bottom:2px solid #c5d3c9; }
    .pl-card table tbody td { height:42px; border-bottom:1px solid #d9e2db; }
    .pl-card table th:nth-child(4), .pl-card table tbody td:nth-child(4):not([colspan]) { text-align:left !important; }
    .pl-card table td.empty { padding:28px 8px; color:#64748b; }
    #footTotalAmount { font-size:15px; }
    #expenseTableFoot td[colspan] { text-align:right !important; }
    #expenseTableBody td:last-child:not([colspan]) > div { display:flex; justify-content:center; gap:8px; }
    #expenseTableBody td:last-child:not([colspan]) button { margin:0 2px; }

    /* Tombol aksi jadi simbol */
    #expenseTableBody .btn-action-edit, #expenseTableBody .btn-action-delete { display:inline-flex; align-items:center; justify-content:center; width:34px; height:34px; padding:0; border-radius:8px; font-size:0; vertical-align:middle; }
    #expenseTableBody .btn-action-edit::before, #expenseTableBody .btn-action-delete::before { content:""; width:16px; height:16px; background:currentColor; -webkit-mask:var(--ikon) center / contain no-repeat; mask:var(--ikon) center / contain no-repeat; }
    #expenseTableBody .btn-action-edit { --ikon:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20viewBox%3D%270%200%2024%2024%27%20fill%3D%27none%27%20stroke%3D%27black%27%20stroke-width%3D%271.8%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%3E%3Cpath%20d%3D%27M4%2020h4L19%209l-4-4L4%2016zM13%207l4%204%27/%3E%3C/svg%3E"); color:#1f5c3a; }
    #expenseTableBody .btn-action-delete { --ikon:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20viewBox%3D%270%200%2024%2024%27%20fill%3D%27none%27%20stroke%3D%27black%27%20stroke-width%3D%271.8%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%3E%3Cpath%20d%3D%27M4%207h16M9%207V4h6v3M6%207l1%2013h10l1-13M10%2011v5M14%2011v5%27/%3E%3C/svg%3E"); }

    /* ── Form popup ── */
    .pl-dua { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
    .sk-box form { margin:0; }
    .sk-box .field textarea { display:block; width:100%; height:76px; padding:12px 14px; border:1px solid #e0e6e2; border-radius:10px; font-family:inherit; font-size:14px; resize:none; }
    .sk-box .field textarea:focus { outline:0; border-color:#2f7d50; box-shadow:0 0 0 3px rgba(47,125,80,.18); }
    .pl-rp { display:flex; align-items:center; height:44px; padding:0 14px; border:1px solid #e0e6e2; border-radius:10px; }
    .pl-rp:focus-within { border-color:#2f7d50; box-shadow:0 0 0 3px rgba(47,125,80,.18); }
    .pl-rp > span { margin-right:12px; padding-right:11px; border-right:1px solid #e0e6e2; color:#56625a; font-size:13px; font-weight:700; }
    .sk-box .field .pl-rp input, .sk-box .field .pl-rp input:focus { flex:1; min-width:0; height:100%; padding:0; border:0; outline:0; box-shadow:none; background:transparent; }
    @media (max-width:520px) { .pl-dua { grid-template-columns:1fr; gap:0; } }

/* ── Pemberitahuan: melayang di kanan atas, sama dengan halaman lain ── */
#expenseAlert { position:fixed !important; top:20px; right:24px; z-index:10050; display:flex !important; align-items:center; gap:10px; box-sizing:border-box; max-width:min(380px,calc(100vw - 32px)); margin:0 !important; padding:12px 16px 12px 12px !important; border:1px solid #d9e2db; border-radius:12px; background:#fff; box-shadow:0 10px 30px rgba(15,40,28,.16); color:#17211b; font-size:13px; font-weight:600; line-height:1.4; text-align:left; opacity:0; visibility:hidden; transform:translateY(-8px); pointer-events:none; transition:opacity .2s,transform .2s,visibility .2s; }
#expenseAlert[data-tampil] { opacity:1; visibility:visible; transform:none; }
#expenseAlert::before { content:"✓"; display:flex; flex:none; align-items:center; justify-content:center; width:24px; height:24px; border-radius:50%; background:#2f7d50; color:#fff; font-size:13px; font-weight:800; }
#expenseAlert[data-jenis="gagal"] { border-color:#f0c4bf; }
#expenseAlert[data-jenis="gagal"]::before { content:"!"; background:#c62828; }
#expenseAlert > * { margin:0 !important; padding:0 !important; border:0 !important; background:transparent !important; color:inherit !important; font-size:inherit !important; }

/* ── Popup: gaya sama dengan popup halaman lain ── */
#expenseModal, #deleteExpenseModal { background:rgba(22,40,30,.48); }
.sk-box { box-sizing:border-box; position:relative; width:100%; max-width:480px; max-height:94vh; overflow-y:auto; padding:24px 28px 22px; border-radius:18px; background:#fff; box-shadow:0 24px 60px rgba(10,30,20,.28); color:#17211b; font-family:'Plus Jakarta Sans',sans-serif; text-align:left; }
.sk-box * { box-sizing:border-box; }
.sk-x { position:absolute; top:22px; right:22px; width:30px; height:30px; padding:0; border:0; background:transparent; color:#4b5750; font-size:22px; line-height:1; cursor:pointer; }
.sk-box .modal-head { margin:0 0 18px; padding:0 32px 16px; border-bottom:1px solid #edf1ee; text-align:center; }
.sk-box h3 { margin:0; padding:0; border:0; color:#1f5c3a; font-size:22px; font-weight:800; line-height:1.3; text-align:center; }
.sk-box .modal-sub { margin-top:2px; color:#6b756f; font-size:13px; font-weight:400; }
.sk-box .modal-sub:empty { display:none; }
.sk-box .field { margin:0 0 16px; }
.sk-box .field label { display:block; margin:0 0 5px; color:#17211b; font-size:13px; font-weight:700; text-transform:none; letter-spacing:0; }
.sk-box .field input, .sk-box .field select { width:100%; height:44px; margin:0; padding:0 14px; border:1px solid #e0e6e2; border-radius:10px; background-color:#fff; color:#17211b; font-family:inherit; font-size:14px; }
.sk-box .field select { padding-right:36px; -webkit-appearance:none; appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none' stroke='%2317211b' stroke-width='1.6'%3E%3Cpath d='M1 1l5 5 5-5'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 14px center; cursor:pointer; }
.sk-box .field input:focus, .sk-box .field select:focus { outline:0; border-color:#2f7d50; box-shadow:0 0 0 3px rgba(47,125,80,.18); }
.sk-box .field small { display:block; margin-top:4px; color:#6b756f; font-size:12px; }
.sk-box .error-msg:empty { display:none; }
.sk-box .modal-actions { display:flex; justify-content:flex-end; gap:10px; margin:4px 0 0; padding-top:16px; border-top:1px solid #edf1ee; }
.sk-btn { height:42px; margin:0; padding:0 22px; border:1px solid #dce3de; border-radius:10px; background:#fff; color:#17211b; font-family:inherit; font-size:14px; font-weight:700; white-space:nowrap; cursor:pointer; }
.sk-utama { border-color:#1f5c3a; background:#1f5c3a; color:#fff; }
.sk-merah { border-color:#c62828; background:#c62828; color:#fff; }
.sk-btn:disabled { opacity:.6; cursor:not-allowed; }
.sk-box.sk-hapus { max-width:440px; padding-bottom:28px; text-align:center; }
.sk-hapus h3 { padding:0 32px; }
.sk-tanya { margin:24px 0 28px; color:#56625a; font-size:14px; line-height:1.6; }
.sk-tanya strong { color:#17211b; }
.sk-box.sk-hapus .modal-actions { display:grid; grid-template-columns:1fr 1fr; gap:12px; padding:0; border:0; }
.sk-hapus .sk-btn { height:52px; }
@media (max-width:520px) { .sk-box { padding:20px 16px; } }

/* Pemberitahuan selalu putih, walaupun JavaScript memberi warna latar sendiri */
#expenseAlert { background:#fff !important; color:#17211b !important; border:1px solid #d9e2db !important; border-radius:12px !important; }
#expenseAlert[data-jenis="gagal"] { border-color:#f0c4bf !important; }
#expenseAlert * { background:transparent !important; border:0 !important; box-shadow:none !important; color:inherit !important; }
</style>

{{-- Ringkasan Pengeluaran Sesuai Periode --}}
<div class="exp-summary-grid">
    <div class="exp-summary-card">
        <div class="exp-lbl">Total Pengeluaran</div>
        <div class="exp-val" id="summaryTotalAmount">Rp 0</div>
        <div class="exp-note" id="summaryPeriodText">Periode terpilih</div>
    </div>
    <div class="exp-summary-card">
        <div class="exp-lbl">Jumlah Transaksi Pengeluaran</div>
        <div class="exp-val" id="summaryTotalCount" style="color:#2f7d4f;">0</div>
        <div class="exp-note">Total transaksi tercatat</div>
    </div>
</div>

{{-- Panel Utama Pengeluaran --}}
<div class="panel pl-card">
    <div class="pl-head">
        <h3>Daftar Pengeluaran Usaha</h3>
        <button type="button" class="pl-tambah" onclick="openExpenseModal()">+ Tambah Pengeluaran</button>
    </div>

    <div class="pl-body">
    {{-- Notifikasi: melayang di kanan atas --}}
    <div id="expenseAlert" role="status" style="display:none;"></div>

    {{-- Filter & Pencarian --}}
    <div class="exp-toolbar">
        <div class="field" style="flex:1 1 200px;">
            <label for="expSearch">Pencarian</label>
            <input type="search" id="expSearch" placeholder="Cari keterangan atau kategori…" oninput="onExpenseSearchChange()">
        </div>

        <div class="field" style="flex:0 0 160px;">
            <label for="expCategoryFilter">Kategori</label>
            <select id="expCategoryFilter" onchange="loadExpenses()">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
        </div>

        <div class="field" style="flex:0 0 150px;">
            <label for="expDatePreset">Periode</label>
            <select id="expDatePreset" onchange="onExpensePresetChange()">
                <option value="today">Hari ini</option>
                <option value="week">7 hari terakhir</option>
                <option value="month">Bulan ini</option>
                <option value="custom">Rentang tanggal</option>
                <option value="all">Semua</option>
            </select>
        </div>

        <div class="field" id="expCustomFromGroup" style="display:none;flex:0 0 140px;">
            <label for="expFromDate">Dari Tanggal</label>
            <input type="date" id="expFromDate" onchange="loadExpenses()">
        </div>

        <div class="field" id="expCustomToGroup" style="display:none;flex:0 0 140px;">
            <label for="expToDate">Sampai Tanggal</label>
            <input type="date" id="expToDate" onchange="loadExpenses()">
        </div>

        <div class="field" style="flex:0 0 auto;">
            <label>&nbsp;</label>
            <button type="button" class="pl-reset" onclick="resetExpenseFilters()">
                Reset
            </button>
        </div>
    </div>

    {{-- Tabel Pengeluaran --}}
    <div style="overflow-x:auto;">
        <table class="rpt">
            <thead>
                <tr>
                    <th style="width:56px;">No.</th>
                    <th style="width:14%;">Tanggal</th>
                    <th style="width:18%;">Kategori Pengeluaran</th>
                    <th>Keterangan</th>
                    <th class="tr" style="width:18%;">Jumlah Pengeluaran</th>
                    <th style="width:14%;">Aksi</th>
                </tr>
            </thead>
            <tbody id="expenseTableBody">
                <tr><td colspan="6" class="empty">Memuat data pengeluaran…</td></tr>
            </tbody>
            <tfoot id="expenseTableFoot" style="display:none;">
                <tr>
                    <td colspan="4" style="font-weight:700;text-align:right;">Total Pengeluaran:</td>
                    <td class="tr" id="footTotalAmount" style="font-weight:700;color:#1f5e3a;">Rp 0</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    </div>
</div>

{{-- Modal Tambah / Edit Pengeluaran --}}
<div id="expenseModal" class="modal-overlay" style="display:none;">
    <div class="sk-box" style="max-width:520px;">
        <button type="button" class="sk-x" onclick="closeExpenseModal()" aria-label="Tutup">&times;</button>
        <div class="modal-head">
            <h3 id="expenseModalTitle">Tambah Pengeluaran</h3>
        </div>

        <form id="expenseForm" onsubmit="saveExpense(event)">
            <input type="hidden" id="expEditId" value="">

            <div class="pl-dua">
                <div class="field">
                    <label for="expInputDate">Tanggal <span style="color:var(--danger)">*</span></label>
                    <input type="date" id="expInputDate" required>
                </div>

                <div class="field">
                    <label for="expInputCategory">Kategori <span style="color:var(--danger)">*</span></label>
                    <select id="expInputCategory" required>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="expInputAmount">Jumlah Pengeluaran <span style="color:var(--danger)">*</span></label>
                <div class="pl-rp">
                    <span aria-hidden="true">Rp</span>
                    <input type="text" id="expInputAmount" inputmode="numeric" placeholder="Contoh: 150.000" required oninput="formatExpenseAmount(this)">
                </div>
                <small>Nominal wajib lebih dari 0.</small>
            </div>

            <div class="field">
                <label for="expInputDescription">Keterangan</label>
                <textarea id="expInputDescription" rows="3" maxlength="500" placeholder="Keterangan pengeluaran (opsional)..."></textarea>
            </div>

            <div id="expenseModalError" class="error-msg" style="margin-bottom:12px;display:none;"></div>

            <div class="modal-actions">
                <button type="button" class="sk-btn" onclick="closeExpenseModal()">Batal</button>
                <button type="submit" class="sk-btn sk-utama" id="btnSaveExpense">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Konfirmasi Hapus --}}
<div id="deleteExpenseModal" class="modal-overlay" style="display:none;">
    <div class="sk-box sk-hapus">
        <button type="button" class="sk-x" onclick="closeDeleteExpenseModal()" aria-label="Tutup">&times;</button>
        <h3>Hapus Pengeluaran</h3>
        <p class="sk-tanya" id="deleteExpenseDesc">Data pengeluaran yang dihapus tidak dapat dikembalikan.</p>
        <div class="modal-actions">
            <button type="button" class="sk-btn" onclick="closeDeleteExpenseModal()">Batal</button>
            <button type="button" class="sk-btn sk-merah" id="btnConfirmDeleteExpense" onclick="confirmDeleteExpense()">Ya, Hapus</button>
        </div>
    </div>
</div>

<script>
// Tampilkan pemberitahuan sebentar lalu sembunyikan sendiri
(function () {
    const pesan = document.getElementById('expenseAlert');
    let waktu;
    new MutationObserver(function () {
        clearTimeout(waktu);
        const teks = pesan.textContent.trim();
        if (!teks) { pesan.removeAttribute('data-tampil'); return; }
        const berhasil = /berhasil|sukses|disimpan|tersimpan|ditambahkan|diperbarui|dihapus/i.test(teks)
            && !/gagal|tidak|belum/i.test(teks);
        pesan.dataset.jenis = berhasil ? 'berhasil' : 'gagal';
        pesan.setAttribute('data-tampil', '');
        waktu = setTimeout(function () { pesan.removeAttribute('data-tampil'); }, berhasil ? 3000 : 6000);
    }).observe(pesan, { childList: true, characterData: true, subtree: true });
})();

// Keterangan pada tombol simbol saat baris tabel dimuat
(function () {
    const body = document.getElementById('expenseTableBody');
    new MutationObserver(function () {
        [['.btn-action-edit', 'Ubah'], ['.btn-action-delete', 'Hapus']].forEach(function (a) {
            body.querySelectorAll(a[0]).forEach(function (b) { b.title = a[1]; b.setAttribute('aria-label', a[1]); });
        });
    }).observe(body, { childList: true, subtree: true });
})();
</script>

@endsection