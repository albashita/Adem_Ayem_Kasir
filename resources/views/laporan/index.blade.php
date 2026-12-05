@extends('layouts.app')

@section('title', 'Laporan - Adem Ayem')
@section('page-title', 'Laporan')

@section('content')

{{-- URL Endpoint Meta (digunakan oleh laporan.js) --}}
<div id="laporanPage"
     data-data-url="{{ route('laporan.data') }}"
     style="display:none;">
</div>

<style>
  #reportTabs {
    --rp-green: #2F7D50;
    --rp-ink: #17261e;
    --rp-muted: #5d6b63;
    --rp-line: #c5d0c8;
    --rp-line-strong: #a9b9ae;
    --rp-head: #e3eee6;
    font-size: 14px;
    line-height: 1.5;
  }

  /* ---------- Baris tab + tombol ekspor ---------- */
  #reportTabs .report-tabs {
    display: flex; align-items: center; flex-wrap: wrap; gap: 4px 28px;
    margin-bottom: 14px; border-bottom: 1px solid #b3c2b8;
  }
  #reportTabs .report-tab {
    border: none; background: transparent; border-radius: 0; color: var(--rp-muted);
    font: inherit; font-size: 15px; font-weight: 600; cursor: pointer;
    padding: 8px 4px 11px; margin-bottom: -1px; border-bottom: 2px solid transparent;
    transition: color .15s, border-color .15s;
  }
  #reportTabs .report-tab:hover { color: var(--rp-green); }
  #reportTabs .report-tab.active { color: var(--rp-green); border-bottom-color: var(--rp-green); }
  #reportTabs .report-tab:focus { outline: none; }
  #reportTabs .report-tab:focus-visible { outline: 2px solid rgba(47, 125, 80, .45); outline-offset: 2px; }
  #reportTabs .report-tab-actions { display: flex; gap: 10px; margin-left: auto; margin-bottom: 8px; }
  #reportTabs .report-tab-actions .btn { height: 36px; padding: 0 16px; border-radius: 10px; font-size: 14px; font-weight: 600; white-space: nowrap; }

  /* ---------- Satu panel putih ---------- */
  #reportTabs .rpt-stack {
    display: flex; flex-direction: column; gap: 18px; box-sizing: border-box;
    background: #fff; border: 1px solid var(--rp-line); border-radius: 12px; padding: 20px 22px 24px;
  }

  /* ---------- Filter ---------- */
  #reportTabs .rpt-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
  #reportTabs .rpt-toolbar .t-search { flex: 1 1 220px; min-width: 180px; }
  #reportTabs .rpt-toolbar .t-select { flex: 0 0 auto; width: 190px; }
  #reportTabs .rpt-toolbar .t-date { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--rp-ink); }
  #reportTabs .rpt-toolbar .t-date input { width: 150px; }
  #reportTabs .rpt-toolbar input,
  #reportTabs .rpt-toolbar select {
    width: 100%; height: 40px; box-sizing: border-box;
    border: 1px solid var(--rp-line-strong); border-radius: 10px; background: #fff;
    padding: 0 12px; font: inherit; font-size: 14px; color: var(--rp-ink);
  }
  #reportTabs .rpt-toolbar input:focus,
  #reportTabs .rpt-toolbar select:focus {
    outline: none; border-color: var(--rp-green); box-shadow: 0 0 0 3px rgba(47, 125, 80, .15);
  }
  #reportTabs .rpt-toolbar .btn { height: 40px; padding: 0 18px; border-radius: 10px; font-size: 14px; font-weight: 600; white-space: nowrap; }

  #reportTabs .rpt-period { font-size: 13px; color: var(--rp-muted); margin-top: -4px; }

  /* ---------- Tabel laporan: satu huruf, satu aturan perataan ---------- */
  #reportTabs .rpt-wrap { overflow-x: auto; }
  #reportTabs table.rpt {
    width: 100%; min-width: 1000px; table-layout: fixed; border-collapse: collapse;
    font-family: inherit; font-size: 13.5px; font-weight: 400; line-height: 1.4;
    font-variant-numeric: normal; border: 1px solid #7f9486;
  }
  #reportTabs table.rpt th,
  #reportTabs table.rpt td {
    padding: 10px 14px; text-align: left; vertical-align: middle;
    font: inherit; font-variant-numeric: normal; border: 1px solid #c5d0c8;
    white-space: normal; overflow-wrap: anywhere; word-break: break-word; overflow: hidden;
  }
  #reportTabs table.rpt thead th {
    background: #1d5c3a; color: #fff; font-weight: 700; border-color: #4a8363;
  }
  #reportTabs table.rpt tbody tr:hover td { background: #f1f7f3; }
  #reportTabs table.rpt tfoot td { background: #e6efe9; font-weight: 700; border-top: 2px solid #7f9486; }
  #reportTabs table.rpt td.empty { text-align: center; padding: 36px 16px; color: var(--rp-muted); }

  /* aturan perataan: teks kiri, angka (Jumlah, Total) kanan; judul ikut isi kolomnya */
  #reportTabs table.rpt th.tr,
  #reportTabs table.rpt td.tr { text-align: right; }
  #reportTabs table.rpt td.tr { white-space: nowrap; }

  /* tanggal tidak boleh patah baris */
  #reportTabs #repTable td:nth-child(2),
  #reportTabs #spTable td:nth-child(2),
  #reportTabs #stTable td:nth-child(1) { white-space: nowrap; }

  /* lebar kolom tetap, dalam persen, supaya jarak antar kolom rata */
  #reportTabs #repTable th:nth-child(1) { width: 5%; }
  #reportTabs #repTable th:nth-child(2) { width: 14%; }
  #reportTabs #repTable th:nth-child(3) { width: 15%; }
  #reportTabs #repTable th:nth-child(4) { width: 12%; }
  #reportTabs #repTable th:nth-child(5) { width: 30%; }
  #reportTabs #repTable th:nth-child(6) { width: 10%; }
  #reportTabs #repTable th:nth-child(7) { width: 14%; }

  #reportTabs #spTable th:nth-child(1) { width: 6%; }
  #reportTabs #spTable th:nth-child(2) { width: 14%; }
  #reportTabs #spTable th:nth-child(3) { width: 16%; }
  #reportTabs #spTable th:nth-child(4) { width: 46%; }
  #reportTabs #spTable th:nth-child(5) { width: 18%; }

  /* Rincian pergerakan (8 kolom) */
  #reportTabs #stTable th:nth-child(1) { width: 14%; }
  #reportTabs #stTable th:nth-child(2) { width: 18%; }
  #reportTabs #stTable th:nth-child(3) { width: 8%; }
  #reportTabs #stTable th:nth-child(4) { width: 10%; }
  #reportTabs #stTable th:nth-child(5) { width: 9%; }
  #reportTabs #stTable th:nth-child(6) { width: 9%; }
  #reportTabs #stTable th:nth-child(7) { width: 22%; }
  #reportTabs #stTable th:nth-child(8) { width: 10%; }

  /* Ringkasan per barang (8 kolom) */
  #reportTabs #stSumTable { min-width: 760px; }
  #reportTabs #stSumTable th:nth-child(1) { width: 6%; }
  #reportTabs #stSumTable th:nth-child(2) { width: 28%; }
  #reportTabs #stSumTable th:nth-child(3) { width: 10%; }
  #reportTabs #stSumTable th:nth-child(4) { width: 12%; }
  #reportTabs #stSumTable th:nth-child(5),
  #reportTabs #stSumTable th:nth-child(6),
  #reportTabs #stSumTable th:nth-child(7),
  #reportTabs #stSumTable th:nth-child(8) { width: 11%; }
  #reportTabs #stSumTable td:nth-child(8) { font-weight: 700; }

  /* Tab kecil Ringkasan / Rincian */
  #reportTabs .st-views { display: flex; flex-wrap: wrap; gap: 24px; border-bottom: 1px solid var(--rp-line); margin-top: -2px; }
  #reportTabs .st-view-btn {
    border: 0; background: transparent; font: inherit; font-size: 14px; font-weight: 600; color: var(--rp-muted);
    padding: 6px 2px 10px; margin-bottom: -1px; border-bottom: 2px solid transparent; cursor: pointer;
  }
  #reportTabs .st-view-btn:hover { color: var(--rp-green); }
  #reportTabs .st-view-btn.active { color: var(--rp-green); border-bottom-color: var(--rp-green); }
  #reportTabs .rpt-note { font-size: 12.5px; color: var(--rp-muted); margin-top: -6px; }

  /* ---------- Label warna ---------- */
  .pill, .cat-badge {
    display: inline-block; padding: 3px 12px; border-radius: 999px; font-size: 13px; font-weight: 600; white-space: nowrap;
  }
  .pill-in { background: #E3F1E8; color: #1F6B3F; }
  .pill-out { background: #FBEBD3; color: #8A4B08; }
  .pill-cash { background: #E3F1E8; color: #1F6B3F; }
  .pill-qris { background: #e0f2fe; color: #0369a1; }
  .pill-transfer { background: #f3e8ff; color: #7e22ce; }

  .cat-bahan-baku   { background: #e0f2fe; color: #0369a1; }
  .cat-operasional  { background: #fef3c7; color: #92400e; }
  .cat-gaji         { background: #dcfce7; color: #15803d; }
  .cat-transportasi { background: #f3e8ff; color: #7e22ce; }
  .cat-perawatan    { background: #ffedd5; color: #c2410c; }
  .cat-lain-lain    { background: #f1f5f9; color: #475569; }

  .rpt-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

  @media (max-width: 700px) {
    #reportTabs .report-tab-actions { width: 100%; margin-left: 0; }
    #reportTabs .report-tab-actions .btn { flex: 1; }
    #reportTabs .rpt-toolbar .t-select,
    #reportTabs .rpt-toolbar .t-date { flex: 1 1 140px; width: auto; }
  }
</style>

<div id="reportTabs">

  {{-- Tab + tombol ekspor (berlaku untuk tab yang sedang dibuka) --}}
  <div class="report-tabs" id="reportTabBar" role="tablist" aria-label="Jenis laporan">
    <button type="button" class="report-tab active" data-tab="pemasukan" onclick="switchReportTab('pemasukan')">Pemasukan</button>
    <button type="button" class="report-tab" data-tab="pengeluaran" onclick="switchReportTab('pengeluaran')">Pengeluaran</button>
    <button type="button" class="report-tab" data-tab="stok" data-solo="1" onclick="switchReportTab('stok')">Stock</button>
    <button type="button" class="report-tab" data-tab="stok" data-kat="makanan" style="display:none;" onclick="setStockKategori('makanan')">Makanan</button>
    <button type="button" class="report-tab" data-tab="stok" data-kat="minuman" style="display:none;" onclick="setStockKategori('minuman')">Minuman</button>
    <button type="button" class="report-tab" data-tab="stok" data-kat="gudang" style="display:none;" onclick="setStockKategori('gudang')">Gudang</button>
    <div class="report-tab-actions">
      <button type="button" class="btn btn-primary btn-compact" onclick="exportActiveReportPdf()">Unduh PDF</button>
      <button type="button" class="btn btn-outline btn-compact" onclick="exportActiveReportExcel()">Unduh Excel</button>
    </div>
  </div>

  {{-- ===================== TAB STOCK ===================== --}}
  <div id="tab-stok" style="display:none;">
    <div class="rpt-stack">

      <div class="rpt-toolbar">
        <div class="t-search">
          <label class="rpt-sr" for="stSearch">Cari</label>
          <input type="search" id="stSearch" placeholder="Cari nama barang…" oninput="filterStockReport()">
        </div>
        <div class="t-select" id="stTypeWrap">
          <label class="rpt-sr" for="stType">Jenis</label>
          <select id="stType" onchange="filterStockReport()">
            <option value="">Semua jenis</option>
            <option value="in">Masuk</option>
            <option value="out">Keluar</option>
          </select>
        </div>
        <div class="t-date"><label for="stFrom">Dari</label><input type="date" id="stFrom" onchange="fetchReportData()"></div>
        <div class="t-date"><label for="stTo">Sampai</label><input type="date" id="stTo" onchange="fetchReportData()"></div>
        <button type="button" class="btn btn-outline btn-compact" onclick="resetReportFilters('stok')">Reset</button>
      </div>

      <div class="st-views" role="tablist" aria-label="Tampilan stok">
        <button type="button" class="st-view-btn active" data-view="ringkasan" onclick="setStockView('ringkasan')">Ringkasan per barang</button>
        <button type="button" class="st-view-btn" data-view="rincian" onclick="setStockView('rincian')">Rincian pergerakan</button>
      </div>

      <div class="rpt-period" id="stPeriod"></div>

      <div class="rpt-wrap" id="stWrapSum"><table class="rpt" id="stSumTable"></table></div>
      <div class="rpt-wrap" id="stWrapDet" style="display:none;"><table class="rpt" id="stTable"></table></div>
      <div class="rpt-note" id="stNote">Sisa = Stok Awal + Masuk &minus; Keluar.</div>

    </div>
  </div>

  {{-- ===================== TAB PEMASUKAN ===================== --}}
  <div id="tab-pemasukan">
    <div class="rpt-stack">

      <div class="rpt-toolbar">
        <div class="t-search">
          <label class="rpt-sr" for="repSearch">Cari</label>
          <input type="search" id="repSearch" placeholder="Cari menu, no. nota, pelanggan…" oninput="filterIncomeReport()">
        </div>
        <div class="t-select">
          <label class="rpt-sr" for="repPaymentMethod">Pembayaran</label>
          <select id="repPaymentMethod" onchange="filterIncomeReport()">
            <option value="">Semua pembayaran</option>
            <option value="cash">Tunai</option>
            <option value="qris">QRIS</option>
            <option value="transfer">Transfer</option>
          </select>
        </div>
        <div class="t-date"><label for="repFrom">Dari</label><input type="date" id="repFrom" onchange="syncDateToPengeluaran('income')"></div>
        <div class="t-date"><label for="repTo">Sampai</label><input type="date" id="repTo" onchange="syncDateToPengeluaran('income')"></div>
        <button type="button" class="btn btn-outline btn-compact" onclick="resetReportFilters('pemasukan')">Reset</button>
      </div>

      <div class="rpt-period" id="repPeriod"></div>

      <div class="rpt-wrap"><table class="rpt" id="repTable"></table></div>

    </div>
  </div>

  {{-- ===================== TAB PENGELUARAN ===================== --}}
  <div id="tab-pengeluaran" style="display:none;">
    <div class="rpt-stack">

      <div class="rpt-toolbar">
        <div class="t-search">
          <label class="rpt-sr" for="spSearch">Cari</label>
          <input type="search" id="spSearch" placeholder="Cari keterangan…" oninput="filterExpenseReport()">
        </div>
        <div class="t-select">
          <label class="rpt-sr" for="spCategory">Kategori</label>
          <select id="spCategory" onchange="filterExpenseReport()">
            <option value="">Semua kategori</option>
            <option value="Bahan Baku">Bahan Baku</option>
            <option value="Operasional">Operasional</option>
            <option value="Gaji">Gaji</option>
            <option value="Transportasi">Transportasi</option>
            <option value="Perawatan">Perawatan</option>
            <option value="Lain-lain">Lain-lain</option>
          </select>
        </div>
        <div class="t-date"><label for="repSpendFrom">Dari</label><input type="date" id="repSpendFrom" onchange="syncDateToPemasukan('spend')"></div>
        <div class="t-date"><label for="repSpendTo">Sampai</label><input type="date" id="repSpendTo" onchange="syncDateToPemasukan('spend')"></div>
        <button type="button" class="btn btn-outline btn-compact" onclick="resetReportFilters('pengeluaran')">Reset</button>
      </div>

      <div class="rpt-period" id="spPeriod"></div>

      <div class="rpt-wrap"><table class="rpt" id="spTable"></table></div>

    </div>
  </div>

</div>

{{-- Library Excel (SheetJS) --}}
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
{{-- Library PDF (jsPDF + tabel) --}}
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>

@endsection