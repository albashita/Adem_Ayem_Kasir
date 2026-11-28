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
    --rp-green-dark: #1d5c3a;
    --rp-line: #e4e9e5;
    --rp-ink: #17261e;
    --rp-muted: #5d6b63;
    font-size: 13px;
    line-height: 1.45;
  }

  /* ---------- Tab: garis bawah, tanpa kotak ---------- */
  #reportTabs .report-tabs {
    display: flex; gap: 26px; margin-bottom: 14px; border-bottom: 1px solid #d9e1db; flex-wrap: wrap;
  }
  #reportTabs .report-tab {
    border: none; background: transparent; border-radius: 0; color: var(--rp-muted);
    font: inherit; font-size: 14px; font-weight: 600; cursor: pointer;
    padding: 8px 2px 10px; margin-bottom: -1px; border-bottom: 2px solid transparent;
    transition: color .15s, border-color .15s;
  }
  #reportTabs .report-tab:hover { color: var(--rp-green); }
  #reportTabs .report-tab.active { color: var(--rp-green); border-bottom-color: var(--rp-green); }
  #reportTabs .report-tab:focus { outline: none; }
  #reportTabs .report-tab:focus-visible { outline: 2px solid rgba(47, 125, 80, .45); outline-offset: 2px; }

  /* ---------- Satu panel putih saja ---------- */
  #reportTabs .rpt-stack {
    display: flex; flex-direction: column; gap: 18px; box-sizing: border-box;
    background: #fff; border: 1px solid var(--rp-line); border-radius: 12px; padding: 18px 20px 20px;
  }
  #reportTabs .rpt-card { background: none; border: none; border-radius: 0; padding: 0; box-sizing: border-box; }

  /* ---------- Filter: hanya kolom isian yang berbingkai ---------- */
  #reportTabs .rpt-filter { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
  #reportTabs .rf { flex: 1 1 150px; min-width: 0; }
  #reportTabs .rf.grow { flex: 2 1 220px; }
  #reportTabs .rf label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px; color: var(--rp-ink); }
  #reportTabs .rf input,
  #reportTabs .rf select {
    width: 100%; height: 36px; box-sizing: border-box;
    border: 1px solid #d5ddd7; border-radius: 8px; background: #fff;
    padding: 0 10px; font: inherit; font-size: 13px; color: var(--rp-ink);
  }
  #reportTabs .rf input:focus,
  #reportTabs .rf select:focus {
    outline: none; border-color: var(--rp-green); box-shadow: 0 0 0 3px rgba(47, 125, 80, .15);
  }
  #reportTabs .btn-compact { height: 36px; padding: 0 16px; white-space: nowrap; border-radius: 8px; font-size: 13px; font-weight: 600; }

  /* ---------- Ringkasan: teks sejajar, dipisah garis tipis ---------- */
  #reportTabs .fin-kpi-grid {
    display: flex; flex-wrap: wrap; padding: 14px 0;
    border-top: 1px solid #edf1ee; border-bottom: 1px solid #edf1ee;
  }
  #reportTabs .fin-kpi-card {
    flex: 1 1 180px; box-sizing: border-box; background: none; border: none; border-radius: 0;
    border-left: 1px solid var(--rp-line); padding: 0 20px;
  }
  #reportTabs .fin-kpi-card:first-child { border-left: none; padding-left: 0; }
  #reportTabs .fin-kpi-grid.one .fin-kpi-card { flex: 0 1 auto; }
  #reportTabs .fin-kpi-lbl { font-size: 13px; color: var(--rp-muted); font-weight: 500; }
  #reportTabs .fin-kpi-val {
    font-size: 22px; font-weight: 700; margin-top: 2px; line-height: 1.2; font-variant-numeric: tabular-nums;
  }

  /* ---------- Judul periode + tombol ---------- */
  #reportTabs .report-head {
    display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 8px;
  }
  #reportTabs .report-sub { font-size: 13px; color: var(--rp-muted); font-weight: 500; }
  #reportTabs .report-actions { display: flex; gap: 8px; flex-wrap: wrap; }

  /* ---------- Tabel: hanya garis mendatar ---------- */
  #reportTabs .rpt-wrap { overflow-x: auto; }
  #reportTabs table.rpt { width: 100%; border-collapse: collapse; font-size: 13px; }
  #reportTabs table.rpt th,
  #reportTabs table.rpt td { padding: 10px 12px; text-align: left; vertical-align: middle; }
  #reportTabs table.rpt th:first-child,
  #reportTabs table.rpt td:first-child { padding-left: 0; }
  #reportTabs table.rpt th:last-child,
  #reportTabs table.rpt td:last-child { padding-right: 0; }
  #reportTabs table.rpt thead th {
    background: none; color: var(--rp-muted); font-size: 12px; font-weight: 600;
    white-space: nowrap; border-bottom: 1px solid #cfd8d1;
  }
  #reportTabs table.rpt tbody td { border-bottom: 1px solid #edf1ee; }
  #reportTabs table.rpt tbody tr:hover td { background: #fafcfb; }
  #reportTabs table.rpt .tr { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
  #reportTabs table.rpt td.empty { text-align: center; padding: 32px 12px; color: var(--rp-muted); }
  #reportTabs table.rpt tfoot td { font-weight: 700; background: none; border-top: 1px solid #cfd8d1; }

  /* ---------- Pill ---------- */
  .pill, .cat-badge {
    display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap;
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

  @media (max-width: 700px) {
    #reportTabs .fin-kpi-card { flex: 1 1 100%; border-left: none; padding: 6px 0; }
    #reportTabs .report-actions { width: 100%; }
    #reportTabs .report-actions .btn { flex: 1; }
  }
</style>

<div id="reportTabs">

  <div class="report-tabs" id="reportTabBar" role="tablist" aria-label="Jenis laporan">
    <button type="button" class="report-tab" data-tab="stok" onclick="switchReportTab('stok')">Stock</button>
    <button type="button" class="report-tab active" data-tab="pemasukan" onclick="switchReportTab('pemasukan')">Pemasukan</button>
    <button type="button" class="report-tab" data-tab="pengeluaran" onclick="switchReportTab('pengeluaran')">Pengeluaran</button>
  </div>

  {{-- ===================== TAB STOCK ===================== --}}
  <div id="tab-stok" style="display:none;">
    <div class="rpt-stack">

      <section class="rpt-card rpt-filter" aria-label="Filter">
        <div class="rf grow">
          <label for="stSearch">Cari</label>
          <input type="search" id="stSearch" placeholder="Nama barang…" oninput="filterStockReport()">
        </div>
        <div class="rf">
          <label for="stType">Jenis</label>
          <select id="stType" onchange="filterStockReport()">
            <option value="">Semua</option>
            <option value="in">Masuk</option>
            <option value="out">Keluar</option>
          </select>
        </div>
        <div class="rf">
          <label for="stFrom">Dari</label>
          <input type="date" id="stFrom" onchange="fetchReportData()">
        </div>
        <div class="rf">
          <label for="stTo">Sampai</label>
          <input type="date" id="stTo" onchange="fetchReportData()">
        </div>
        <button class="btn btn-outline btn-compact" onclick="resetReportFilters('stok')">Reset</button>
      </section>

      <section class="fin-kpi-grid" aria-label="Ringkasan">
        <div class="fin-kpi-card">
          <div class="fin-kpi-lbl">Barang Masuk</div>
          <div class="fin-kpi-val" id="stKpiIn" style="color:#1d5c3a;">0</div>
        </div>
        <div class="fin-kpi-card">
          <div class="fin-kpi-lbl">Barang Keluar</div>
          <div class="fin-kpi-val" id="stKpiOut" style="color:#8a4b08;">0</div>
        </div>
      </section>

      <section class="rpt-card rpt-report" aria-label="Laporan stock">
        <div class="report-head">
          <div class="report-sub" id="stPeriod"></div>
          <div class="report-actions">
            <button class="btn btn-primary btn-compact" onclick="exportReportPdf('stok')">Cetak PDF</button>
            <button class="btn btn-outline btn-compact" onclick="exportReportExcel('stok')">Unduh Excel</button>
          </div>
        </div>
        <div class="rpt-wrap"><table class="rpt" id="stTable"></table></div>
      </section>

    </div>
  </div>

  {{-- ===================== TAB PEMASUKAN ===================== --}}
  <div id="tab-pemasukan">
    <div class="rpt-stack">

      <section class="rpt-card rpt-filter" aria-label="Filter">
        <div class="rf grow">
          <label for="repSearch">Cari</label>
          <input type="search" id="repSearch" placeholder="Menu, no. nota, pelanggan…" oninput="filterIncomeReport()">
        </div>
        <div class="rf">
          <label for="repPaymentMethod">Pembayaran</label>
          <select id="repPaymentMethod" onchange="filterIncomeReport()">
            <option value="">Semua</option>
            <option value="cash">Tunai</option>
            <option value="qris">QRIS</option>
            <option value="transfer">Transfer</option>
          </select>
        </div>
        <div class="rf">
          <label for="repFrom">Dari</label>
          <input type="date" id="repFrom" onchange="syncDateToPengeluaran('income')">
        </div>
        <div class="rf">
          <label for="repTo">Sampai</label>
          <input type="date" id="repTo" onchange="syncDateToPengeluaran('income')">
        </div>
        <button class="btn btn-outline btn-compact" onclick="resetReportFilters('pemasukan')">Reset</button>
      </section>

      <section class="fin-kpi-grid" aria-label="Ringkasan">
        <div class="fin-kpi-card">
          <div class="fin-kpi-lbl">Pemasukan</div>
          <div class="fin-kpi-val" id="finSummaryIncome" style="color:#1d5c3a;">Rp 0</div>
        </div>
        <div class="fin-kpi-card">
          <div class="fin-kpi-lbl">Pengeluaran</div>
          <div class="fin-kpi-val" id="finSummaryExpense" style="color:#8a4b08;">Rp 0</div>
        </div>
        <div class="fin-kpi-card">
          <div class="fin-kpi-lbl">Sisa (Bersih)</div>
          <div class="fin-kpi-val" id="finSummaryNet" style="color:#1d5c3a;">Rp 0</div>
        </div>
      </section>

      <section class="rpt-card rpt-report" aria-label="Daftar transaksi">
        <div class="report-head">
          <div class="report-sub" id="repPeriod"></div>
          <div class="report-actions">
            <button class="btn btn-primary btn-compact" onclick="exportReportPdf('pemasukan')">Cetak PDF</button>
            <button class="btn btn-outline btn-compact" onclick="exportReportExcel('pemasukan')">Unduh Excel</button>
          </div>
        </div>
        <div class="rpt-wrap"><table class="rpt" id="repTable"></table></div>
      </section>

    </div>
  </div>

  {{-- ===================== TAB PENGELUARAN ===================== --}}
  <div id="tab-pengeluaran" style="display:none;">
    <div class="rpt-stack">

      <section class="rpt-card rpt-filter" aria-label="Filter">
        <div class="rf grow">
          <label for="spSearch">Cari</label>
          <input type="search" id="spSearch" placeholder="Keterangan…" oninput="filterExpenseReport()">
        </div>
        <div class="rf">
          <label for="spCategory">Kategori</label>
          <select id="spCategory" onchange="filterExpenseReport()">
            <option value="">Semua</option>
            <option value="Bahan Baku">Bahan Baku</option>
            <option value="Operasional">Operasional</option>
            <option value="Gaji">Gaji</option>
            <option value="Transportasi">Transportasi</option>
            <option value="Perawatan">Perawatan</option>
            <option value="Lain-lain">Lain-lain</option>
          </select>
        </div>
        <div class="rf">
          <label for="repSpendFrom">Dari</label>
          <input type="date" id="repSpendFrom" onchange="syncDateToPemasukan('spend')">
        </div>
        <div class="rf">
          <label for="repSpendTo">Sampai</label>
          <input type="date" id="repSpendTo" onchange="syncDateToPemasukan('spend')">
        </div>
        <button class="btn btn-outline btn-compact" onclick="resetReportFilters('pengeluaran')">Reset</button>
      </section>

      <section class="fin-kpi-grid one" aria-label="Ringkasan">
        <div class="fin-kpi-card">
          <div class="fin-kpi-lbl">Total Pengeluaran</div>
          <div class="fin-kpi-val" id="spTabTotalAmount" style="color:#1d5c3a;">Rp 0</div>
        </div>
      </section>

      <section class="rpt-card rpt-report" aria-label="Catatan pengeluaran">
        <div class="report-head">
          <div class="report-sub" id="spPeriod"></div>
          <div class="report-actions">
            <button class="btn btn-primary btn-compact" onclick="exportReportPdf('pengeluaran')">Cetak PDF</button>
            <button class="btn btn-outline btn-compact" onclick="exportReportExcel('pengeluaran')">Unduh Excel</button>
          </div>
        </div>
        <div class="rpt-wrap"><table class="rpt" id="spTable"></table></div>
      </section>

    </div>
  </div>

</div>

{{-- Library Excel (SheetJS) --}}
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

@endsection