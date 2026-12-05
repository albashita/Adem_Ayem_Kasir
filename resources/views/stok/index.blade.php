@extends('layouts.app')

@section('title', 'Stok Bahan - Adem Ayem')
@section('page-title', 'Stok Bahan')

@section('content')

{{-- Kontainer URL endpoint (dibaca oleh stok.js) --}}
<div id="stokPage"
     data-data-url="{{ route('stok.data') }}"
     data-store-url="{{ route('stok.store') }}"
     data-update-url="{{ url('/stok') }}"
     data-status-url="{{ url('/stok') }}"
     data-destroy-url="{{ url('/stok') }}"
     data-stock-in-url="{{ url('/stok') }}"
     data-stock-out-url="{{ url('/stok') }}"
     data-movements-url="{{ route('stok.movements') }}"
     style="display:none;">
</div>

<style>
/* Status Pills & Indicators */
.status-pill {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.status-pill-active {
    background: #dcfce7;
    color: #166534;
}
.status-pill-inactive {
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #cbd5e1;
}
.stock-status-badge {
    font-weight: 600;
    font-size: 13px;
}
.stock-status-badge.badge-danger {
    color: var(--danger, #dc2626);
}
.stock-status-badge.badge-warning {
    color: var(--accent, #d97706);
}
.stock-status-badge.badge-success {
    color: #3E7A52;
}

/* Tombol teks (Ubah / Hapus) */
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

/* Kolom tengah (Status & Aksi) */
.cell-center,
.aksi-cell,
.th-center {
    text-align: center;
}
.aksi-group {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

/* Tombol icon (Tambah / Kurangi) */
.btn-icon {
    width: 34px;
    height: 34px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s;
}
.btn-icon-add {
    border: 1px solid #bbf7d0;
    background: #f0fdf4;
    color: #166534;
}
.btn-icon-add:hover {
    background: #dcfce7;
    border-color: #4ade80;
}
.btn-icon-minus {
    border: 1px solid #fed7aa;
    background: #fff7ed;
    color: #c2410c;
}
.btn-icon-minus:hover {
    background: #ffedd5;
    border-color: #fb923c;
}

/* Gaya seragam semua modal */
.modal-head {
    text-align: center;
    margin-bottom: 18px;
}
.modal-icon {
    width: 52px;
    height: 52px;
    margin: 0 auto 12px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}
.modal-icon-green  { background: #dcfce7; color: #166534; }
.modal-icon-orange { background: #ffedd5; color: #c2410c; }
.modal-icon-red    { background: #fee2e2; color: #dc2626; }
.modal-head h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 700;
    color: var(--ink, #1e293b);
}
.modal-sub {
    margin-top: 6px;
    font-size: 14px;
    font-weight: 600;
    color: #64748b;
}
.modal-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 18px;
}
.modal-actions .btn {
    width: auto;
    padding: 8px 18px;
}
/* ── Perapian tampilan ───────────────────────────────── */
.panel.sb-card { padding:0; overflow:hidden; }
.sb-head {
    display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px;
    background:#1f5c3a; padding:10px 20px;
}
.sb-head h3 { margin:0; padding:0; border:0; color:#fff; font-size:16px; }
.sb-tambah {
    min-height:38px; padding:0 16px; border:0; border-radius:10px; cursor:pointer;
    background:#fff; color:#1f5c3a; font:inherit; font-size:14px; font-weight:600;
}
.sb-body { padding:16px 20px 20px; }
.sb-card table, .sb-riwayat table { width:100%; border-collapse:collapse; }
.sb-card thead th, .sb-riwayat thead th {
    background:#e8efea; color:#17211b; font-weight:700; font-size:13px;
    padding:12px 10px; border-bottom:2px solid #c5d3c9;
}
.sb-table { table-layout:fixed; min-width:820px; }
.sb-table th:nth-child(1) { width:32%; text-align:left; }
.sb-table th:nth-child(2) { width:26%; text-align:center; }
.sb-table th:nth-child(4) { width:13%; text-align:center; }
.sb-table th:nth-child(5) { width:13%; }
.sb-table th:nth-child(6) { width:16%; }
/* Satuan dipindah ke samping nama */
.sb-table th:nth-child(3), #stokStatusBody td:nth-child(3):not(:last-child) { display:none; }
#stokStatusBody td { padding:9px 10px; vertical-align:middle; border-bottom:1px solid #d9e2db; overflow-wrap:anywhere; }
#stokStatusBody td:nth-child(2), #stokStatusBody td:nth-child(4), #stokStatusBody td:nth-child(5) { text-align:center; }
.sb-satuan {
    display:inline-block; margin-left:8px; padding:2px 8px; border-radius:10px;
    background:#f1f5f9; color:#64748b; font-size:12px; font-weight:500;
}
.sb-stok { display:inline-flex; align-items:center; gap:8px; }
.sb-angka { min-width:40px; text-align:center; }
.stock-status-badge { display:inline-block; padding:4px 12px; border-radius:99px; }
.stock-status-badge.badge-success { background:#e3f1e7; color:#1f6b42; }
.stock-status-badge.badge-warning { background:#fef3c7; color:#92400e; }
.stock-status-badge.badge-danger  { background:#fee2e2; color:#b91c1c; }
.btn-action-edit, .btn-action-delete {
    width:34px; height:34px; padding:0; font-size:0;
    display:inline-flex; align-items:center; justify-content:center;
}
.btn-action-edit::before, .btn-action-delete::before {
    content:""; width:16px; height:16px; background:currentColor;
    -webkit-mask:var(--ikon) center / contain no-repeat; mask:var(--ikon) center / contain no-repeat;
}
.btn-action-edit   { --ikon:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20viewBox%3D%270%200%2024%2024%27%20fill%3D%27none%27%20stroke%3D%27black%27%20stroke-width%3D%271.8%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%3E%3Cpath%20d%3D%27M4%2020h4L19%209l-4-4L4%2016zM13%207l4%204%27/%3E%3C/svg%3E"); color:#1f5c3a; }
.btn-action-delete { --ikon:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20viewBox%3D%270%200%2024%2024%27%20fill%3D%27none%27%20stroke%3D%27black%27%20stroke-width%3D%271.8%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%3E%3Cpath%20d%3D%27M4%207h16M9%207V4h6v3M6%207l1%2013h10l1-13M10%2011v5M14%2011v5%27/%3E%3C/svg%3E"); }

/* Tombol - dan + tanpa warna */
#stokStatusBody .btn-icon-add, #stokStatusBody .btn-icon-minus,
#stokStatusBody .btn-icon-add:hover, #stokStatusBody .btn-icon-minus:hover {
    background:#fff; border-color:#d5ded8; color:var(--ink,#1e293b);
}
#stokStatusBody .btn-icon-add:hover, #stokStatusBody .btn-icon-minus:hover { background:#f8fafc; }
/* ── Pemberitahuan: melayang di kanan atas, sama dengan halaman lain ── */
#stokMessage { position:fixed !important; top:20px; right:24px; z-index:10050; display:flex !important; align-items:center; gap:10px; box-sizing:border-box; max-width:min(380px,calc(100vw - 32px)); margin:0 !important; padding:12px 16px 12px 12px !important; border:1px solid #d9e2db; border-radius:12px; background:#fff; box-shadow:0 10px 30px rgba(15,40,28,.16); color:#17211b; font-size:13px; font-weight:600; line-height:1.4; text-align:left; opacity:0; visibility:hidden; transform:translateY(-8px); pointer-events:none; transition:opacity .2s,transform .2s,visibility .2s; }
#stokMessage[data-tampil] { opacity:1; visibility:visible; transform:none; }
#stokMessage::before { content:"✓"; display:flex; flex:none; align-items:center; justify-content:center; width:24px; height:24px; border-radius:50%; background:#2f7d50; color:#fff; font-size:13px; font-weight:800; }
#stokMessage[data-jenis="gagal"] { border-color:#f0c4bf; }
#stokMessage[data-jenis="gagal"]::before { content:"!"; background:#c62828; }
#stokMessage > * { margin:0 !important; padding:0 !important; border:0 !important; background:transparent !important; color:inherit !important; font-size:inherit !important; }

/* ── Popup: gaya sama dengan popup halaman lain ── */
#stokItemModal, #stockInModal, #stockOutModal, #deleteStokModal { background:rgba(22,40,30,.48); }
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
</style>

{{-- Daftar bahan baku --}}
<div class="panel sb-card">
    <div class="sb-head">
        <h3 id="stokListTitle">Daftar &amp; Status Stok Bahan Baku</h3>
        <button type="button" class="sb-tambah" onclick="openTambahStokModal()">+ Tambah Bahan</button>
    </div>

    <div class="sb-body">
    <div id="stokMessage" style="margin-bottom:10px;"></div>

    <div style="overflow-x:auto;">
        <table class="sb-table">
            <thead>
                <tr>
                    <th>Nama Bahan</th>
                    <th>Stok</th>
                    <th>Satuan</th>
                    <th>Min. Stok</th>
                    <th class="th-center">Status</th>
                    <th class="th-center">Aksi</th>
                </tr>
            </thead>
            <tbody id="stokStatusBody">
                <tr><td colspan="6">Memuat data stok...</td></tr>
            </tbody>
        </table>
    </div>
    </div>
</div>

{{-- Riwayat pergerakan stok --}}
<div class="panel sb-riwayat">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
        <h3 style="margin:0;">Riwayat Stok</h3>

        <select id="stokLogFilter"
                onchange="toggleStokCustomDates();loadAndRenderStok();"
                style="padding:9px 12px;border:1px solid #d5ded8;border-radius:8px;background:white;max-width:100%;">
            <option value="today">Hari ini</option>
            <option value="week">7 hari terakhir</option>
            <option value="month">Bulan ini</option>
            <option value="custom">Pilih tanggal</option>
            <option value="all">Semua riwayat</option>
        </select>
    </div>

    {{-- Rentang tanggal kustom --}}
    <div id="stokCustomDates"
         style="display:none;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
        <div class="field">
            <label for="stokDateFrom">Dari tanggal</label>
            <input id="stokDateFrom" type="date" onchange="loadAndRenderStok()">
        </div>
        <div class="field">
            <label for="stokDateTo">Sampai tanggal</label>
            <input id="stokDateTo" type="date" onchange="loadAndRenderStok()">
        </div>
    </div>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Bahan</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Satuan</th>
                    <th>Sumber</th>
                    <th>Keterangan</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody id="stokLogBody">
                <tr><td colspan="8">Memuat riwayat...</td></tr>
            </tbody>
        </table>
    </div>
</div>

{{-- Modal tambah / ubah bahan --}}
<div id="stokItemModal" class="modal-overlay" style="display:none;" onclick="if(event.target === this) closeStokItemModal()">
    <div class="sk-box">
        <button type="button" class="sk-x" onclick="closeStokItemModal()" aria-label="Tutup">&times;</button>

        <div class="modal-head">
            <h3 id="stokFormTitle">Tambah Bahan Baru</h3>
        </div>

        <div class="field">
            <label for="iName">Nama Bahan <span style="color:var(--danger)">*</span></label>
            <input id="iName" type="text" maxlength="35"
                   placeholder="Cabe / Beras / Es Batu">
        </div>

        <div class="field">
            <label for="iUnit">Satuan <span style="color:var(--danger)">*</span></label>
            <select id="iUnit">
                <option value="">-- Pilih Satuan --</option>
                <option value="gram">gram</option>
                <option value="liter">liter</option>
                <option value="pcs">pcs</option>
            </select>
        </div>

        <div class="field">
            <label for="iMinStock">Stok Minimum <span style="color:var(--danger)">*</span></label>
            <input id="iMinStock" type="number" min="0" step="1" placeholder="0">
            <small>Sistem akan menandai status "Menipis" jika stok di bawah angka ini.</small>
        </div>

        {{-- Hanya tampil saat tambah baru, disembunyikan saat edit --}}
        <div class="field" id="iInitialStockField">
            <label for="iStock">Jumlah</label>
            <input id="iStock" type="number" min="0" step="1" placeholder="0">
        </div>

        <div class="field">
            <label for="iDesc">Keterangan (opsional)</label>
            <input id="iDesc" type="text" maxlength="150"
                   placeholder="Bahan baku untuk masakan...">
        </div>

        <div id="stokItemError" class="error-msg" style="margin-bottom:10px;"></div>

        <div class="modal-actions">
            <button type="button" class="sk-btn" onclick="closeStokItemModal()">Batal</button>
            <button type="button" class="sk-btn sk-utama" id="iSaveBtn" onclick="saveInventoryItem()">Simpan</button>
        </div>
    </div>
</div>

{{-- Modal stok masuk --}}
<div id="stockInModal" class="modal-overlay" style="display:none;" onclick="if(event.target === this) closeStockIn()">
    <div class="sk-box">
        <button type="button" class="sk-x" onclick="closeStockIn()" aria-label="Tutup">&times;</button>

        <div class="modal-head">
            <h3>Tambah Stok</h3>
            <div id="stockInName" class="modal-sub"></div>
        </div>

        <div class="field">
            <label for="stockInQty">Jumlah Masuk <span style="color:var(--danger)">*</span></label>
            <input id="stockInQty" type="number" min="1" step="1" placeholder="1">
        </div>

        <div class="field">
            <label for="stockInSource">Sumber</label>
            <select id="stockInSource">
                <option value="purchase">Pembelian</option>
                <option value="harvest">Panen</option>
                <option value="gift">Pemberian</option>
                <option value="other">Lainnya</option>
            </select>
        </div>

        <div class="field">
            <label for="stockInDesc">Keterangan (opsional)</label>
            <input id="stockInDesc" type="text" maxlength="150" placeholder="Contoh: beli di pasar pagi">
        </div>

        <div class="error-msg" id="stockInError"></div>

        <div class="modal-actions">
            <button type="button" class="sk-btn" onclick="closeStockIn()">Batal</button>
            <button type="button" class="sk-btn sk-utama" id="stockInSaveBtn" onclick="confirmStockIn()">Simpan</button>
        </div>
    </div>
</div>

{{-- Modal stok keluar (kurangi stok) --}}
<div id="stockOutModal" class="modal-overlay" style="display:none;" onclick="if(event.target === this) closeStockOut()">
    <div class="sk-box">
        <button type="button" class="sk-x" onclick="closeStockOut()" aria-label="Tutup">&times;</button>

        <div class="modal-head">
            <h3>Kurangi Stok</h3>
            <div id="stockOutName" class="modal-sub"></div>
        </div>

        <div class="field">
            <label for="stockOutQty">Jumlah Dikurangi <span style="color:var(--danger)">*</span></label>
            <input id="stockOutQty" type="number" min="1" step="1" placeholder="1">
        </div>

        <div class="field">
            <label for="stockOutReason">Alasan</label>
            <select id="stockOutReason">
                <option value="used">Terpakai/terjual</option>
                <option value="spoiled">Busuk/rusak</option>
                <option value="expired">Kadaluarsa</option>
                <option value="other">Lainnya</option>
            </select>
        </div>

        <div class="field">
            <label for="stockOutDesc">Keterangan (wajib jika "Lainnya")</label>
            <input id="stockOutDesc" type="text" maxlength="150"
                   placeholder="Contoh: gurame busuk sebelum terjual">
        </div>

        <div class="error-msg" id="stockOutError"></div>

        <div class="modal-actions">
            <button type="button" class="sk-btn" onclick="closeStockOut()">Batal</button>
            <button type="button" class="sk-btn sk-utama" id="stockOutSaveBtn" onclick="confirmStockOut()">Simpan</button>
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Hapus Bahan/Barang --}}
<div id="deleteStokModal" class="modal-overlay" style="display:none;" onclick="if(event.target===this)closeDeleteStokModal()">
    <div class="sk-box sk-hapus">
        <button type="button" class="sk-x" onclick="closeDeleteStokModal()" aria-label="Tutup">&times;</button>
        <h3>Hapus Bahan</h3>
        <div class="sk-tanya">
            Yakin ingin menghapus bahan <strong id="deleteStockItemName"></strong>?
        </div>
        <div class="modal-actions">
            <button type="button" class="sk-btn" id="btnCancelDeleteStock" onclick="closeDeleteStokModal()">Batal</button>
            <button type="button" class="sk-btn sk-merah" id="btnConfirmDeleteStock" onclick="executeDeleteStock()">Ya, Hapus</button>
        </div>
    </div>
</div>

<script>
// Susun ulang baris dari stok.js: satuan ke samping nama, tombol - dan + mengapit angka stok
(function () {
    const body = document.getElementById('stokStatusBody');
    function susun() {
        body.querySelectorAll('tr').forEach(function (tr) {
            const td = tr.children;
            if (td.length < 6 || tr.dataset.rapi) return;
            tr.dataset.rapi = '1';

            const satuan = document.createElement('span');
            satuan.className = 'sb-satuan';
            satuan.textContent = td[2].textContent.trim();
            td[0].appendChild(satuan);

            const wrap = document.createElement('div');
            wrap.className = 'sb-stok';
            const angka = document.createElement('span');
            angka.className = 'sb-angka';
            while (td[1].firstChild) angka.appendChild(td[1].firstChild);
            const kurang = tr.querySelector('.btn-icon-minus');
            const tambah = tr.querySelector('.btn-icon-add');
            if (kurang) { kurang.title = 'Kurangi stok'; wrap.appendChild(kurang); }
            wrap.appendChild(angka);
            if (tambah) { tambah.title = 'Tambah stok'; wrap.appendChild(tambah); }
            td[1].appendChild(wrap);

            [['.btn-action-edit', 'Ubah'], ['.btn-action-delete', 'Hapus']].forEach(function (a) {
                const b = tr.querySelector(a[0]);
                if (b) { b.title = a[1]; b.setAttribute('aria-label', a[1]); }
            });
        });
    }
    new MutationObserver(susun).observe(body, { childList: true, subtree: true });
    susun();
})();
</script>

<script>
// Tampilkan pemberitahuan sebentar lalu sembunyikan sendiri
(function () {
    ['stokMessage'].forEach(function (id) {
        const pesan = document.getElementById(id);
        if (!pesan) return;
        pesan.setAttribute('role', 'status');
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
    });
})();
</script>

@endsection