/**
 * Adem Ayem - Modul Laporan
 * Tiga tab: Stock, Pemasukan, Pengeluaran.
 * Integrasi Keuangan:
 * Pendapatan Bersih = Total Pendapatan - Total Pengeluaran
 * Data diambil langsung dari backend Laravel /laporan/data
 *
 * URUTAN TANGGAL:
 * - Web      : bawaan terlama di atas. Pengguna bisa mengganti lewat ikon panah
 *              di judul kolom Tanggal (terlama <-> terbaru).
 * - PDF/Excel: SELALU terlama di atas, apa pun urutan yang sedang dipilih di web.
 */

// ===================== HELPER UMUM =====================

function localDateStr(d = new Date()) {
  const p = n => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}

function fmtDay(iso) {
  if (!iso) return '';
  const parts = iso.split('-');
  if (parts.length !== 3) return iso;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

// "2026-11-29 05:28" / "2026-11-29T05:28:00" -> "29/11/2026 05:28"
function fmtDateTime(v) {
  if (!v) return '-';
  const m = String(v).match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/);
  return m ? `${m[3]}/${m[2]}/${m[1]} ${m[4]}:${m[5]}` : String(v);
}

function periodText(from, to) {
  return `Periode ${from ? fmtDay(from) : 'awal'} – ${to ? fmtDay(to) : 'sekarang'}`;
}

// Teks periode singkat untuk di layar (PDF/Excel tetap memakai teks lengkap)
function shortPeriod(from, to) {
  if (from && to && from === to) return fmtDay(from);
  return `${from ? fmtDay(from) : 'awal'} – ${to ? fmtDay(to) : 'sekarang'}`;
}

function normalizePaymentName(value) {
  const p = String(value || '').toLowerCase().trim();
  if (['cash', 'tunai', 'uang tunai'].includes(p)) return 'cash';
  if (['qris', 'qr'].includes(p)) return 'qris';
  if (['transfer', 'transfer bank'].includes(p)) return 'transfer';
  return p;
}

function payLabel(m) {
  const norm = normalizePaymentName(m);
  const labels = { cash: 'Tunai', qris: 'QRIS', transfer: 'Transfer Bank' };
  return labels[norm] || m || '-';
}

function catLabel(c) {
  if (typeof CAT_LABEL !== 'undefined' && CAT_LABEL[c]) return CAT_LABEL[c];
  const s = String(c || '');
  return s ? s.charAt(0).toUpperCase() + s.slice(1) : '-';
}

function searchQuery(id) {
  return (document.getElementById(id)?.value || '').trim().toLowerCase();
}

function searchNote(q) {
  return q ? ` · Cari "${q}"` : '';
}

function setText(id, value) {
  const el = document.getElementById(id);
  if (el) el.textContent = value;
}

// ===================== URUTAN TANGGAL =====================

// 'asc'  = terlama di atas (BAWAAN)
// 'desc' = terbaru di atas
const dateSort = { stok: 'asc', pemasukan: 'asc', pengeluaran: 'asc' };

function dateValue(v) {
  const t = Date.parse(v);
  return Number.isNaN(t) ? 0 : t;
}

// Urutkan salinan daftar berdasarkan tanggal; bila tanggal sama, urutkan berdasarkan id
// supaya urutannya selalu stabil (banyak catatan punya menit yang sama).
function sortListByDate(list, getDate, dir) {
  const sign = dir === 'asc' ? 1 : -1;
  return list.slice().sort((a, b) => {
    const diff = dateValue(getDate(a)) - dateValue(getDate(b));
    if (diff !== 0) return sign * diff;
    return sign * String(a.id ?? '').localeCompare(String(b.id ?? ''), undefined, { numeric: true });
  });
}

// Tampilan web: ikut pilihan pengguna (bawaan: terlama di atas)
function sortForWeb(list, tab, getDate) {
  return sortListByDate(list, getDate, dateSort[tab] || 'asc');
}

// PDF & Excel: selalu terlama di atas
function sortForExport(list, getDate) {
  return sortListByDate(list, getDate, 'asc');
}

// Kolom untuk PDF/Excel tidak perlu properti sortKey
function plainCols(cols) {
  return cols.map(({ sortKey, ...c }) => c);
}

// Ikon panah ganda: panah yang aktif lebih terang
function sortIcon(dir) {
  const on = 'currentColor';
  const off = 'rgba(255,255,255,.45)';
  return `<svg width="12" height="14" viewBox="0 0 12 14" aria-hidden="true" focusable="false">` +
    `<path d="M6 1L10.5 6H1.5z" fill="${dir === 'asc' ? on : off}"/>` +
    `<path d="M6 13L1.5 8h9z" fill="${dir === 'desc' ? on : off}"/></svg>`;
}

// Klik ikon di judul kolom Tanggal: bergantian terlama di atas <-> terbaru di atas
function toggleDateSort(tab) {
  if (!(tab in dateSort)) return;
  dateSort[tab] = dateSort[tab] === 'asc' ? 'desc' : 'asc';
  if (tab === 'stok') filterStockReport();
  else if (tab === 'pemasukan') filterIncomeReport();
  else if (tab === 'pengeluaran') filterExpenseReport();
}

// Gaya tombol urutan (disisipkan dari sini supaya tidak perlu mengubah file Blade)
function ensureSortStyle() {
  if (document.getElementById('rptSortStyle')) return;
  const s = document.createElement('style');
  s.id = 'rptSortStyle';
  s.textContent =
    '.sort-btn{background:none;border:0;padding:0;margin:0;font:inherit;color:inherit;' +
    'cursor:pointer;display:inline-flex;align-items:center;gap:8px;text-align:inherit}' +
    '.sort-btn:focus-visible{outline:2px solid #fff;outline-offset:3px;border-radius:3px}' +
    '.rpt-views{display:flex;gap:22px;margin-top:-4px;border-bottom:1px solid #c5d0c8}' +
    '.rpt-views[hidden]{display:none}' +
    '.rpt-view{background:none;border:0;border-bottom:2px solid transparent;margin:0 0 -1px;padding:6px 2px 10px;' +
    'font:inherit;font-size:14px;font-weight:600;color:#5d6b63;cursor:pointer}' +
    '.rpt-view:hover{color:#1d5c3a}' +
    '.rpt-view.active{color:#1d5c3a;border-bottom-color:#1d5c3a}' +
    '#reportTabs #stSumTable th:nth-child(1){width:32%}#reportTabs #stSumTable th:nth-child(2){width:12%}' +
    '#reportTabs #stSumTable th:nth-child(n+3){width:14%}';
  document.head.appendChild(s);
}

// ===================== RINGKASAN STOK PER BARANG (khusus Owner) =====================
// Data ringkasan hanya dikirim server untuk Owner (kunci stock_summary). Role lain tidak
// menerimanya, jadi tampilan mereka tetap tabel rincian seperti biasa.

let stockView = 'ringkasan';   // 'ringkasan' | 'rincian'

function hasStockSummary() {
  return Array.isArray(reportBackendData.stock_summary);
}

// Ringkasan sedang tampil? (dipakai untuk memilih isi PDF/Excel)
function stockSummaryActive() {
  return stockView === 'ringkasan' && hasStockSummary() && !!reportExport.stokRingkasan;
}

// Bangun tombol pilihan tampilan dan tabel ringkasan (sekali saja, hanya bila datanya ada)
function ensureStockSummaryUI() {
  if (document.getElementById('stViews')) return;
  const detail = document.getElementById('stTable')?.closest('.rpt-wrap');
  if (!detail) return;
  detail.insertAdjacentHTML('beforebegin',
    '<div class="rpt-views" id="stViews" role="tablist" aria-label="Tampilan laporan stok">' +
      '<button type="button" class="rpt-view" role="tab" data-v="ringkasan" onclick="setStockView(\'ringkasan\')">Ringkasan per barang</button>' +
      '<button type="button" class="rpt-view" role="tab" data-v="rincian" onclick="setStockView(\'rincian\')">Rincian pergerakan</button>' +
    '</div>' +
    '<div class="rpt-wrap" id="stSumWrap"><table class="rpt" id="stSumTable"></table></div>' +
    '<div class="rpt-period" id="stSumNote">Sisa = Stok Awal + Masuk - Keluar.</div>');
}

function setStockView(v) {
  stockView = v === 'rincian' ? 'rincian' : 'ringkasan';
  renderStockSummary();
}

function renderStockSummary() {
  const detailWrap = document.getElementById('stTable')?.closest('.rpt-wrap');

  // Bukan Owner (atau data belum ada): tampilkan tabel rincian saja
  if (!hasStockSummary()) {
    const bar = document.getElementById('stViews');
    if (bar) {
      bar.hidden = true;
      document.getElementById('stSumWrap').hidden = true;
      document.getElementById('stSumNote').hidden = true;
    }
    if (detailWrap) detailWrap.hidden = false;
    delete reportExport.stokRingkasan;
    return;
  }

  ensureStockSummaryUI();

  const from = document.getElementById('stFrom')?.value || '';
  const to   = document.getElementById('stTo')?.value || '';
  const q    = searchQuery('stSearch');

  const items = reportBackendData.stock_summary.filter(r =>
    !q || String(r.name || '').toLowerCase().includes(q)
  );

  const cols = [
    { h: 'Nama Barang' },
    { h: 'Satuan' },
    { h: 'Stok Awal', right: true },
    { h: 'Masuk', right: true },
    { h: 'Keluar', right: true },
    { h: 'Sisa', right: true }
  ];

  const dash = v => (v === null || v === undefined ? '-' : v);
  const rows = items.map(r => [
    r.deleted ? `${r.name} (barang dihapus)` : r.name,
    dash(r.unit),
    dash(r.opening),
    r.in > 0 ? '+' + r.in : '0',
    r.out > 0 ? '-' + r.out : '0',
    dash(r.closing)
  ]);

  const empty = 'Tidak ada barang pada periode ini.';
  renderGenericTable('stSumTable', cols, rows, empty, null);

  reportExport.stokRingkasan = {
    title: 'Laporan Stok per Barang',
    subtitle: `${periodText(from, to)} · Ringkasan per barang · ${items.length} barang${searchNote(q)}`,
    summary: [{ label: 'Jumlah Barang', value: items.length }],
    tables: [{
      title: 'Ringkasan Stok per Barang',
      cols,
      rows,
      empty,
      foot: ['Sisa = Stok Awal + Masuk - Keluar']
    }]
  };

  // Tampilkan sesuai pilihan
  const ringkasan = stockView === 'ringkasan';
  document.getElementById('stViews').hidden = false;
  document.querySelectorAll('#stViews .rpt-view').forEach(b => {
    const aktif = b.dataset.v === stockView;
    b.classList.toggle('active', aktif);
    b.setAttribute('aria-selected', aktif ? 'true' : 'false');
  });
  document.getElementById('stSumWrap').hidden = !ringkasan;
  document.getElementById('stSumNote').hidden = !ringkasan;
  if (detailWrap) detailWrap.hidden = ringkasan;

  if (ringkasan) setText('stPeriod', `${shortPeriod(from, to)} · ${items.length} barang`);
}

// PDF/Excel stok mengikuti tampilan yang sedang dibuka (ringkasan atau rincian)
function exportKey(tab) {
  return tab === 'stok' && stockSummaryActive() ? 'stokRingkasan' : tab;
}

// ===================== STATE DATA LAPORAN =====================

let reportBackendData = {
  total_pendapatan: 0,
  total_pengeluaran: 0,
  pendapatan_bersih: 0,
  orders: [],
  expenses: [],
  stock_movements: []
};

const REPORT_TABS = ['stok', 'pemasukan', 'pengeluaran'];
const reportExport = {};
let activeReportTab = 'stok';

const ROLE_TABS = {
  superadmin:    ['stok', 'pemasukan', 'pengeluaran'],
  administrator: ['stok'],
  kasir:         ['pemasukan']
};

function reportRole() {
  let r = '';
  try { r = (typeof currentUser === 'function' && currentUser() && currentUser().role) || ''; } catch (e) {}
  r = String(r).toLowerCase();
  if (r === 'owner') return 'superadmin';
  if (r === 'admin') return 'administrator';
  return ROLE_TABS[r] ? r : 'superadmin';
}

function allowedTabs() {
  return ROLE_TABS[reportRole()] || ['pemasukan'];
}

function switchReportTab(name) {
  if (!allowedTabs().includes(name)) name = allowedTabs()[0];

  const prevTab = activeReportTab;
  activeReportTab = name;

  REPORT_TABS.forEach(t => {
    const panel = document.getElementById('tab-' + t);
    if (panel) panel.style.display = t === name ? '' : 'none';
  });
  document.querySelectorAll('.report-tab').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.tab === name);
  });

  // Tab Stock punya rentang tanggal sendiri, jadi ambil ulang data saat berpindah ke/dari Stock
  if (prevTab !== name && (name === 'stok' || prevTab === 'stok')) fetchReportData();
}

function applyRoleTabs() {
  const allowed = allowedTabs();
  document.querySelectorAll('.report-tab').forEach(btn => {
    btn.style.display = allowed.includes(btn.dataset.tab) ? '' : 'none';
  });
  // Baris tab tidak pernah disembunyikan: tombol Cetak PDF / Unduh Excel ada di dalamnya
  // dan harus tampil untuk semua role (superadmin, administrator, kasir).
  REPORT_TABS.forEach(t => {
    if (!allowed.includes(t)) {
      const panel = document.getElementById('tab-' + t);
      if (panel) panel.remove();
    }
  });
}

// Sinkronisasi tanggal dari tab pemasukan ke pengeluaran dan sebaliknya
function syncDateToPengeluaran() {
  const f = document.getElementById('repFrom')?.value;
  const t = document.getElementById('repTo')?.value;
  const sf = document.getElementById('repSpendFrom');
  const st = document.getElementById('repSpendTo');
  if (sf && f) sf.value = f;
  if (st && t) st.value = t;
  fetchReportData();
}

function syncDateToPemasukan() {
  const sf = document.getElementById('repSpendFrom')?.value;
  const st = document.getElementById('repSpendTo')?.value;
  const f = document.getElementById('repFrom');
  const t = document.getElementById('repTo');
  if (f && sf) f.value = sf;
  if (t && st) t.value = st;
  fetchReportData();
}

// ===================== FETCH DATA BACKEND =====================

async function fetchReportData() {
  const page = document.getElementById('laporanPage');
  const urlBase = page?.dataset.dataUrl || '/laporan/data';

  // Ambil tanggal filter sesuai tab yang sedang aktif
  let from, to;
  if (activeReportTab === 'stok') {
    from = document.getElementById('stFrom')?.value || '';
    to   = document.getElementById('stTo')?.value || '';
  } else {
    from = document.getElementById('repFrom')?.value || document.getElementById('repSpendFrom')?.value || '';
    to   = document.getElementById('repTo')?.value || document.getElementById('repSpendTo')?.value || '';
  }

  const url = new URL(urlBase, window.location.origin);
  if (from) url.searchParams.set('from', from);
  if (to)   url.searchParams.set('to', to);

  try {
    const res = await fetch(url.toString(), {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    });

    if (!res.ok) throw new Error('Gagal memuat data laporan.');
    reportBackendData = await res.json();

    updateFinancialSummary();
    filterIncomeReport();
    filterExpenseReport();
    filterStockReport();

  } catch (err) {
    console.error('Error fetchReportData:', err);
  }
}

function updateFinancialSummary() {
  const inc = Number(reportBackendData.total_pendapatan || 0);
  const exp = Number(reportBackendData.total_pengeluaran || 0);
  const net = inc - exp;

  setText('finSummaryIncome', rupiah(inc));
  setText('finSummaryExpense', rupiah(exp));

  const netEl = document.getElementById('finSummaryNet');
  if (netEl) {
    netEl.textContent = rupiah(net);
    // hijau saat laba, merah saat rugi
    netEl.style.color = net >= 0 ? '#1d5c3a' : '#dc2626';
  }
  // Kartu tab Pengeluaran diisi di filterExpenseReport() agar mengikuti filter
}

// ===================== TAB PEMASUKAN =====================

function filterIncomeReport() {
  const from = document.getElementById('repFrom')?.value || '';
  const to   = document.getElementById('repTo')?.value || '';
  const method = (document.getElementById('repPaymentMethod')?.value || '').toLowerCase();
  const q    = searchQuery('repSearch');

  const orders = (reportBackendData.orders || []).filter(o => {
    if (method && normalizePaymentName(o.payment) !== method) return false;
    if (q) {
      const itemsStr = (o.items || []).map(i => i.name).join(' ').toLowerCase();
      const invoice = String(o.invoice_number || '').toLowerCase();
      const customer = String(o.customer_name || '').toLowerCase();
      if (!itemsStr.includes(q) && !invoice.includes(q) && !customer.includes(q)) return false;
    }
    return true;
  });

  const totalFiltered = orders.reduce((sum, o) => sum + Number(o.total || 0), 0);
  const cols = [
    { h: 'No.', width: '50px' },
    { h: 'Tanggal', sortKey: 'pemasukan' },
    { h: 'No. Nota' },
    { h: 'Pelanggan' },
    { h: 'Item Pesanan' },
    { h: 'Metode', type: 'metode' },
    { h: 'Total', type: 'money', right: true }
  ];

  const toRow = (o, idx) => [
    idx + 1,
    o.formatted_date || (o.date ? o.date.slice(0, 16) : '-'),
    o.invoice_number || '-',
    o.customer_name || '-',
    (o.items || []).map(i => `${i.name} x${i.qty}`).join(', ') || '-',
    payLabel(o.payment),
    Number(o.total || 0)
  ];

  const getDate = o => o.date;
  const rows = sortForWeb(orders, 'pemasukan', getDate).map(toRow);      // layar
  const exportRows = sortForExport(orders, getDate).map(toRow);          // PDF/Excel: terlama di atas

  const methodName = method ? payLabel(method) : 'Semua metode';
  const sub = `${periodText(from, to)} · ${methodName} · ${orders.length} transaksi pesanan lunas${searchNote(q)}`;
  const footLabel = `Total Pemasukan (${orders.length} transaksi)`;
  const empty = 'Tidak ada transaksi lunas pada periode ini.';

  setText('repPeriod', `${shortPeriod(from, to)} · ${orders.length} transaksi`);
  renderGenericTable('repTable', cols, rows, empty, {
    label: footLabel, labelSpan: 6, value: rupiah(totalFiltered), valueSpan: 1, valueRight: true
  });

  reportExport.pemasukan = {
    title: 'Laporan Pemasukan (Pesanan Lunas)',
    subtitle: sub,
    summary: [
      { label: 'Total Pendapatan', value: reportBackendData.total_pendapatan, money: true },
      { label: 'Total Pengeluaran', value: reportBackendData.total_pengeluaran, money: true },
      { label: 'Pendapatan Bersih', value: reportBackendData.pendapatan_bersih, money: true },
      { label: 'Jumlah Transaksi Terfilter', value: orders.length }
    ],
    tables: [{
      title: 'Daftar Transaksi Lunas',
      cols: plainCols(cols),
      rows: exportRows,
      empty,
      foot: [footLabel, '', '', '', '', '', totalFiltered]
    }]
  };
}

// ===================== TAB PENGELUARAN =====================

function filterExpenseReport() {
  const from = document.getElementById('repSpendFrom')?.value || '';
  const to   = document.getElementById('repSpendTo')?.value || '';
  const cat  = document.getElementById('spCategory')?.value || '';
  const q    = searchQuery('spSearch');

  const expenses = (reportBackendData.expenses || []).filter(e => {
    if (cat && e.category !== cat) return false;
    if (q) {
      const desc = String(e.description || '').toLowerCase();
      const c = String(e.category || '').toLowerCase();
      if (!desc.includes(q) && !c.includes(q)) return false;
    }
    return true;
  });

  const totalFiltered = expenses.reduce((sum, e) => sum + Number(e.amount || 0), 0);

  // Kartu ringkasan tab Pengeluaran (mengikuti filter)
  setText('spTabTotalAmount', rupiah(totalFiltered));

  const cols = [
    { h: 'No.', width: '50px' },
    { h: 'Tanggal', sortKey: 'pengeluaran' },
    { h: 'Kategori', type: 'kategori' },
    { h: 'Keterangan' },
    { h: 'Jumlah Pengeluaran', type: 'money', right: true }
  ];

  const toRow = (e, idx) => [
    idx + 1,
    e.formatted_date || e.expense_date,
    e.category,
    e.description || '-',
    Number(e.amount || 0)
  ];

  const getDate = e => e.expense_date;
  const rows = sortForWeb(expenses, 'pengeluaran', getDate).map(toRow);   // layar
  const exportRows = sortForExport(expenses, getDate).map(toRow);         // PDF/Excel: terlama di atas

  const catName = cat || 'Semua kategori';
  const sub = `${periodText(from, to)} · ${catName} · ${expenses.length} pengeluaran${searchNote(q)}`;
  const footLabel = `Total Pengeluaran (${expenses.length} catatan)`;
  const empty = 'Belum ada data pengeluaran pada rentang ini.';

  setText('spPeriod', `${shortPeriod(from, to)} · ${expenses.length} pengeluaran`);
  renderGenericTable('spTable', cols, rows, empty, {
    label: footLabel, labelSpan: 4, value: rupiah(totalFiltered), valueSpan: 1, valueRight: true
  });

  reportExport.pengeluaran = {
    title: 'Laporan Pengeluaran Usaha',
    subtitle: sub,
    summary: [
      { label: 'Total Pengeluaran', value: totalFiltered, money: true },
      { label: 'Jumlah Pengeluaran', value: expenses.length }
    ],
    tables: [{
      title: 'Catatan Pengeluaran',
      cols: plainCols(cols),
      rows: exportRows,
      empty,
      foot: [footLabel, '', '', '', totalFiltered]
    }]
  };
}

// ===================== TAB STOCK =====================

function filterStockReport() {
  const from = document.getElementById('stFrom')?.value || '';
  const to   = document.getElementById('stTo')?.value || '';
  const type = document.getElementById('stType')?.value || '';
  const q    = searchQuery('stSearch');

  const moves = (reportBackendData.stock_movements || []).filter(m => {
    if (type && m.type !== type) return false;
    if (q) {
      const name = String(m.item_name || '').toLowerCase();
      const note = String(m.note || '').toLowerCase();
      if (!name.includes(q) && !note.includes(q)) return false;
    }
    return true;
  });

  const masuk = moves.filter(m => m.type === 'in').length;
  const keluar = moves.filter(m => m.type === 'out').length;

  // Kartu ringkasan tab Stock
  setText('stKpiIn', masuk);
  setText('stKpiOut', keluar);

  const cols = [
    { h: 'Tanggal', sortKey: 'stok' },
    { h: 'Nama Barang' },
    { h: 'Satuan' },
    { h: 'Jenis', type: 'jenis' },
    { h: 'Jumlah' },
    { h: 'Keterangan' },
    { h: 'Petugas' }
  ];

  const toRow = m => [
    fmtDateTime(m.date),
    m.item_name || '-',
    m.unit || '-',
    m.type === 'in' ? 'Masuk' : 'Keluar',
    m.qty,
    m.note || '-',
    m.user_name || '-'
  ];

  const getDate = m => m.date;
  const rows = sortForWeb(moves, 'stok', getDate).map(toRow);      // layar
  const exportRows = sortForExport(moves, getDate).map(toRow);     // PDF/Excel: terlama di atas

  const typeName = type ? (type === 'in' ? 'Masuk' : 'Keluar') : 'Masuk & keluar';
  const sub = `${periodText(from, to)} · ${typeName} · ${moves.length} catatan${searchNote(q)}`;
  const footValue = `${masuk} pergerakan masuk · ${keluar} pergerakan keluar`;
  const empty = 'Tidak ada pergerakan stok pada periode ini.';

  setText('stPeriod', `${shortPeriod(from, to)} · ${moves.length} catatan`);
  renderGenericTable('stTable', cols, rows, empty, {
    label: 'Total', labelSpan: 4, value: footValue, valueSpan: 3, valueRight: true
  });

  reportExport.stok = {
    title: 'Laporan Stok & Pergerakan Barang',
    subtitle: sub,
    summary: [
      { label: 'Barang Masuk (kali)', value: masuk },
      { label: 'Barang Keluar (kali)', value: keluar }
    ],
    tables: [{
      title: 'Pergerakan Stok',
      cols: plainCols(cols),
      rows: exportRows,
      empty,
      foot: ['Total', '', '', '', footValue, '', '']
    }]
  };

  // Owner: tampilkan juga ringkasan per barang (bila datanya dikirim server)
  renderStockSummary();
}

// ===================== TABLE RENDERER GENERIK =====================

function fmtCellValue(col, v) {
  if (v === null || v === undefined || v === '') return '-';
  if (col.type === 'money') return rupiah(v);
  return v;
}

function cellContentHTML(col, v) {
  return escapeMenuHTML(String(fmtCellValue(col, v)));
}

// Judul kolom; kolom bertanda sortKey (Tanggal) diberi tombol ikon urutan
function headerCellHTML(c) {
  const cls = c.right ? ' class="tr"' : '';
  const width = c.width ? ` style="width:${c.width};"` : '';

  if (!c.sortKey) return `<th${cls}${width}>${escapeMenuHTML(c.h)}</th>`;

  const dir = dateSort[c.sortKey];
  const aria = dir === 'asc' ? 'ascending' : dir === 'desc' ? 'descending' : 'none';
  const next = dir === 'asc' ? 'terbaru di atas' : 'terlama di atas';
  return `<th${cls}${width} aria-sort="${aria}">` +
    `<button type="button" class="sort-btn" onclick="toggleDateSort('${c.sortKey}')" ` +
    `title="Urutkan: ${next}" aria-label="Urutkan ${escapeMenuHTML(c.h)}: ${next}">` +
    `${escapeMenuHTML(c.h)}${sortIcon(dir)}</button></th>`;
}

function renderGenericTable(tableId, cols, rows, emptyMsg, foot) {
  const el = document.getElementById(tableId);
  if (!el) return;

  const thead = `<thead><tr>${cols.map(headerCellHTML).join('')}</tr></thead>`;

  const tbody = rows.length
    ? rows.map(r => `<tr>${cols.map((c, i) => `<td${c.right ? ' class="tr"' : ''}>${cellContentHTML(c, r[i])}</td>`).join('')}</tr>`).join('')
    : `<tr><td colspan="${cols.length}" class="empty">${escapeMenuHTML(emptyMsg)}</td></tr>`;

  const tfoot = foot
    ? `<tfoot><tr><td colspan="${foot.labelSpan}">${escapeMenuHTML(foot.label)}</td><td colspan="${foot.valueSpan}"${foot.valueRight ? ' class="tr"' : ''}>${escapeMenuHTML(foot.value)}</td></tr></tfoot>`
    : '';

  el.innerHTML = thead + `<tbody>${tbody}</tbody>` + tfoot;
}

// ===================== RESET FILTER =====================

function resetReportFilters(tab) {
  const today = localDateStr();
  const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };

  if (tab === 'stok') {
    setVal('stSearch', ''); setVal('stType', ''); setVal('stFrom', today); setVal('stTo', today);
  } else if (tab === 'pemasukan') {
    setVal('repSearch', ''); setVal('repFrom', today); setVal('repTo', today); setVal('repPaymentMethod', '');
    setVal('repSpendFrom', today); setVal('repSpendTo', today);
  } else if (tab === 'pengeluaran') {
    setVal('spSearch', ''); setVal('spCategory', ''); setVal('repSpendFrom', today); setVal('repSpendTo', today);
    setVal('repFrom', today); setVal('repTo', today);
  }

  // Reset juga mengembalikan urutan tanggal ke bawaan (terlama di atas)
  if (tab in dateSort) dateSort[tab] = 'asc';

  fetchReportData();
}

// Unduh PDF langsung sebagai file (jsPDF + autoTable). Mengembalikan false bila library belum termuat.
const PDF_TITLES = {
  stok: 'Laporan Stok & Pergerakan Barang',
  pemasukan: 'Laporan Pemasukan',
  pengeluaran: 'Laporan Pengeluaran',
  stokRingkasan: 'Laporan Stok per Barang'
};

// "&amp;" -> "&" (data yang tersimpan dalam bentuk kode HTML)
function pdfPlain(s) {
  const map = { amp: '&', lt: '<', gt: '>', quot: '"', '#39': "'", '#039': "'" };
  return String(s)
    .replace(/&(amp|lt|gt|quot|#0?39);/g, (m, k) => map[k])
    .replace(/[–—]/g, '-');
}

// Nama & role yang sedang login, untuk keterangan "Oleh"
function pdfUserText() {
  let name = '';
  try {
    const u = typeof currentUser === 'function' ? currentUser() : null;
    name = (u && (u.name || u.username)) || '';
  } catch (e) {}
  if (name) return `${name} (${reportRole()})`;
  const m = (document.body?.textContent || '').match(/Masuk sebagai\s+([^()\n]+?\s*\([a-z]+\))/i);
  return m ? m[1].trim() : '-';
}

function pdfCell(col, v) {
  if (col.type === 'kategori' && v) return pdfPlain(catLabel(v));
  if (col.h === 'Tanggal' && /^\d{4}-\d{2}-\d{2}/.test(String(v))) {
    return /[T ]\d{2}:\d{2}/.test(String(v)) ? fmtDateTime(v) : fmtDay(String(v).slice(0, 10));
  }
  return pdfPlain(fmtCellValue(col, v));
}

function downloadReportPdf(d, tab) {
  const Ctor = window.jspdf && window.jspdf.jsPDF;
  if (!Ctor) return false;
  try {
    const doc = new Ctor({ orientation: 'landscape', unit: 'pt', format: 'a4' });
    if (typeof doc.autoTable !== 'function') return false;

    const GREEN = [28, 92, 58];
    const DARK = [27, 42, 34];
    const GREY = [95, 111, 101];
    const SOFT = [231, 241, 234];
    const LINE = [222, 231, 225];
    const pageW = doc.internal.pageSize.getWidth();
    const pageH = doc.internal.pageSize.getHeight();
    const left = 36;
    const right = pageW - 36;
    const title = PDF_TITLES[tab] || d.title;
    const table = d.tables[0];
    const n = table.cols.length;

    const write = (text, x, y, size, color, bold, opt) => {
      doc.setFont('helvetica', bold ? 'bold' : 'normal');
      doc.setFontSize(size);
      doc.setTextColor(...color);
      doc.text(text, x, y, opt);
    };
    const line = (x1, x2, y, w) => {
      doc.setDrawColor(...GREEN);
      doc.setLineWidth(w);
      doc.line(x1, y, x2, y);
    };

    // ---------- Kepala halaman ----------
    if (doc.setCharSpace) doc.setCharSpace(1.8);
    write('ADEM AYEM  ·  DEPOT YU SRI', left, 34, 8, GREEN, true);
    if (doc.setCharSpace) doc.setCharSpace(0);
    write(title, left, 66, 23, DARK, true);
    write(pdfPlain(d.subtitle.split(' · ')[0]), left, 89, 9, GREY, false);

    const now = new Date();
    const p = v => String(v).padStart(2, '0');
    const stamp = `${fmtDay(localDateStr(now))} ${p(now.getHours())}.${p(now.getMinutes())}`;
    [['Diunduh', stamp, 73], ['Oleh', pdfUserText(), 88]].forEach(([label, value, y]) => {
      write(value, right, y, 8, DARK, true, { align: 'right' });
      const w = doc.getTextWidth(value);
      write(label, right - w - 6, y, 8, GREY, false, { align: 'right' });
    });
    line(0, pageW, 110, 2);

    // ---------- Baris total ----------
    const cell = (content, colSpan, halign, styles = {}) => ({ content, colSpan, styles: { halign, ...styles } });
    const strong = { fillColor: GREEN, textColor: 255 };
    const totalRow = (label, value, styles) => [
      cell(label, n - 1, 'right', styles),
      cell(value, 1, 'right', { ...styles, fontSize: 9.5 })
    ];
    let foot;
    if (tab === 'stok') {
      const [masuk, keluar] = d.summary.map(s => s.value);
      foot = [[cell(`Total: ${masuk} pergerakan masuk  |  ${keluar} pergerakan keluar`, n, 'left', strong)]];
    } else if (tab === 'stokRingkasan') {
      foot = [[cell('Sisa = Stok Awal + Masuk - Keluar', n, 'left', { fillColor: SOFT, textColor: DARK })]];
    } else if (tab === 'pengeluaran') {
      foot = [totalRow(table.foot[0], rupiah(table.foot[n - 1]), strong)];
    } else {
      // Pengeluaran & pendapatan bersih hanya ditampilkan bila daftar tidak sedang disaring,
      // supaya angkanya tidak bercampur dengan total hasil saringan
      const filtered = !d.subtitle.includes('· Semua metode ·') || d.subtitle.includes('· Cari "');
      const income = rupiah(table.foot[n - 1]);
      if (filtered) {
        foot = [totalRow(table.foot[0], income, strong)];
      } else {
        const spend = Number(reportBackendData.total_pengeluaran || 0);
        foot = [
          totalRow(table.foot[0], income, {}),
          totalRow('Total Pengeluaran', rupiah(spend), {}),
          totalRow('Pendapatan Bersih', rupiah(table.foot[n - 1] - spend), strong)
        ];
      }
    }

    // ---------- Tabel ----------
    // lebar kolom dalam pt; kolom yang tidak disebut mengisi sisa ruang
    const sizes = {
      stok:        { 0: 98, 1: 142, 2: 60, 3: 68, 4: 60, 6: 82 },
      pemasukan:   { 0: 30, 1: 88, 2: 98, 3: 76, 5: 66, 6: 82 },
      pengeluaran: { 0: 30, 1: 98, 2: 120, 4: 90 },
      stokRingkasan: { 1: 80, 2: 90, 3: 90, 4: 90, 5: 90 }
    }[tab] || {};
    const columnStyles = {};
    table.cols.forEach((c, i) => {
      columnStyles[i] = {};
      if (sizes[i]) columnStyles[i].cellWidth = sizes[i];
      if (c.right) columnStyles[i].halign = 'right';
    });

    const head = [table.cols.map(c => (tab === 'pengeluaran' && c.type === 'money' ? 'Jumlah' : c.h).toUpperCase())];
    const body = table.rows.length
      ? table.rows.map(r => table.cols.map((c, i) => pdfCell(c, r[i])))
      : [[cell(table.empty, n, 'center', { textColor: GREY })]];

    doc.autoTable({
      head, body, foot,
      startY: 129,
      theme: 'grid',
      showFoot: 'lastPage',
      rowPageBreak: 'avoid',
      margin: { left, right: 36, top: 36, bottom: 62 },
      styles: {
        font: 'helvetica', fontSize: 8.8, textColor: DARK, lineColor: LINE, lineWidth: 0.6,
        cellPadding: { top: 8, bottom: 8, left: 8.5, right: 8.5 }, overflow: 'linebreak', valign: 'top'
      },
      headStyles: { fillColor: GREEN, textColor: 255, fontStyle: 'bold', fontSize: 8, valign: 'middle' },
      alternateRowStyles: { fillColor: [243, 248, 245] },
      footStyles: { fillColor: SOFT, textColor: DARK, fontStyle: 'bold', valign: 'middle' },
      columnStyles,
      didParseCell: h => {
        if (h.section === 'head' && table.cols[h.column.index]?.right) h.cell.styles.halign = 'right';
      }
    });

    // ---------- Kaki halaman ----------
    const pages = doc.internal.getNumberOfPages();
    for (let i = 1; i <= pages; i++) {
      doc.setPage(i);
      line(left, right, pageH - 35, 1.4);
      write('Adem Ayem', left, pageH - 19, 7.5, GREEN, true);
      const w = doc.getTextWidth('Adem Ayem');
      write(`  ·  ${title}`, left + w, pageH - 19, 7.5, GREY, false);
      write(`Halaman ${i} dari ${pages}`, right, pageH - 19, 7.5, GREY, false, { align: 'right' });
    }

    doc.save(`laporan-${tab === 'stokRingkasan' ? 'stok-ringkasan' : tab}-${localDateStr()}.pdf`);
    return true;
  } catch (err) {
    console.error('Unduh PDF gagal, memakai jendela cetak:', err);
    return false;
  }
}

// ===================== EXPORT PDF =====================

function exportReportPdf(tab) {
  tab = exportKey(tab);
  const d = reportExport[tab];
  if (!d) return;
  if (downloadReportPdf(d, tab)) return;   // utama: unduh file PDF
  // cadangan: bila library PDF gagal dimuat, buka jendela cetak
  const esc = s => escapeMenuHTML(String(s));

  const summary = d.summary.map(s =>
    `<div class="s"><b>${esc(s.money ? rupiah(s.value) : s.value)}</b><span>${esc(s.label)}</span></div>`
  ).join('');

  const tables = d.tables.map(t => {
    const foot = t.foot
      ? `<tfoot><tr>${t.cols.map((c, i) => {
          const v = t.foot[i];
          const txt = v === '' || v === null || v === undefined ? '' : (c.type === 'money' && typeof v === 'number' ? rupiah(v) : v);
          return `<td${c.right ? ' class="r"' : ''}>${esc(txt)}</td>`;
        }).join('')}</tr></tfoot>`
      : '';
    return `
    <table>
      <thead><tr>${t.cols.map(c => `<th${c.right ? ' class="r"' : ''}>${esc(c.h)}</th>`).join('')}</tr></thead>
      <tbody>${t.rows.length
        ? t.rows.map(r => `<tr>${t.cols.map((c, i) => `<td${c.right ? ' class="r"' : ''}>${esc(fmtCellValue(c, r[i]))}</td>`).join('')}</tr>`).join('')
        : `<tr><td colspan="${t.cols.length}" class="empty">${esc(t.empty)}</td></tr>`}</tbody>
      ${foot}
    </table>`;
  }).join('');

  const w = window.open('', '_blank');
  if (!w) {
    alert('Popup diblokir browser. Izinkan popup untuk situs ini lalu coba lagi.');
    return;
  }

  w.document.write(`<!doctype html>
<html lang="id"><head><meta charset="utf-8">
<title>${esc(d.title)} - Adem Ayem</title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; color: #222; margin: 24px; font-size: 12px; }
  h1 { margin: 0 0 2px; font-size: 20px; color: #1f5e3a; }
  .sub { color: #666; margin-bottom: 4px; }
  .printed { color: #999; font-size: 11px; margin-bottom: 16px; }
  .sums { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
  .s { border: 1px solid #ccc; border-radius: 6px; padding: 8px 14px; min-width: 130px; }
  .s b { display: block; font-size: 16px; color: #1f5e3a; }
  .s span { color: #666; font-size: 11px; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #ccc; padding: 5px 8px; text-align: left; }
  th { background: #f0f0f0; }
  tfoot td { font-weight: bold; background: #f7f7f7; }
  .r { text-align: right; }
  .empty { text-align: center; color: #888; }
  tr { page-break-inside: avoid; }
</style></head><body>
<h1>Adem Ayem - ${esc(d.title)}</h1>
<div class="sub">${esc(d.subtitle)}</div>
<div class="printed">Dicetak: ${esc(new Date().toLocaleString('id-ID'))}</div>
<div class="sums">${summary}</div>
${tables}
</body></html>`);
  w.document.close();
  w.focus();
  setTimeout(() => w.print(), 300);
}

// ===================== EXPORT EXCEL =====================

// Library yang bisa memberi warna & garis di Excel (dimuat sekali saat tombol pertama ditekan)
const XLSX_STYLE_URL = 'https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js';
let xlsxStyleLoading = null;

function loadXlsxStyle() {
  if (!xlsxStyleLoading) {
    xlsxStyleLoading = new Promise(resolve => {
      const s = document.createElement('script');
      s.src = XLSX_STYLE_URL;
      s.onload = () => resolve();
      s.onerror = () => { xlsxStyleLoading = null; s.remove(); resolve(); }; // gagal: pakai library lama (tanpa warna)
      document.head.appendChild(s);
    });
  }
  return xlsxStyleLoading;
}

// Baris total di bawah tabel Excel
function excelTotals(d, tab) {
  const table = d.tables[0];
  const last = table.cols.length - 1;
  if (tab === 'stokRingkasan') {
    return [{ label: 'Sisa = Stok Awal + Masuk - Keluar', value: null, strong: false }];
  }
  if (tab === 'stok') {
    const [masuk, keluar] = d.summary.map(s => s.value);
    return [{ label: `Total: ${masuk} pergerakan masuk  |  ${keluar} pergerakan keluar`, value: null, strong: true }];
  }
  const total = Number(table.foot[last] || 0);
  if (tab === 'pengeluaran') return [{ label: table.foot[0], value: total, strong: true }];

  // Sama seperti PDF: pengeluaran & pendapatan bersih hanya saat daftar tidak disaring
  const filtered = !d.subtitle.includes('· Semua metode ·') || d.subtitle.includes('· Cari "');
  if (filtered) return [{ label: table.foot[0], value: total, strong: true }];
  const spend = Number(reportBackendData.total_pengeluaran || 0);
  return [
    { label: table.foot[0], value: total },
    { label: 'Total Pengeluaran', value: spend },
    { label: 'Pendapatan Bersih', value: total - spend, strong: true }
  ];
}

// Potong teks panjang menjadi beberapa baris
function excelWrap(text, max) {
  const lines = [''];
  String(text).split(/\s+/).forEach(word => {
    const i = lines.length - 1;
    if (!lines[i]) lines[i] = word;
    else if (lines[i].length + 1 + word.length <= max) lines[i] += ' ' + word;
    else lines.push(word);
  });
  return lines;
}

// Susun satu sheet: kepala laporan, tabel, lalu total (tampilan disamakan dengan PDF)
function buildReportSheet(d, tab) {
  const table = d.tables[0];
  const n = table.cols.length;
  const GREEN = '1C5C3A';
  const RUPIAH = '"Rp" #,##0  ';

  const widths = ({
    stok:        [20, 22, 11, 12, 11, 40, 14],
    pemasukan:   [7, 20, 22, 18, 48, 16, 18],
    pengeluaran: [7, 18, 22, 52, 20],
    stokRingkasan: [34, 12, 14, 14, 14, 14]
  }[tab] || table.cols.map(() => 18)).slice();

  const aoa = [];
  const merges = [];
  const heights = [];
  const styles = {};                       // "baris,kolom" -> style

  const thin = { style: 'thin', color: { rgb: 'D5E2DA' } };
  const border = { top: thin, bottom: thin, left: thin, right: thin };
  const style = ({ size = 11, bold = false, color = '1B2A22', h = 'left', fill, box, wrap = false } = {}) => {
    const s = {
      font: { name: 'Calibri', sz: size, bold, color: { rgb: color } },
      alignment: { horizontal: h, vertical: 'center', wrapText: wrap }
    };
    if (fill) s.fill = { patternType: 'solid', fgColor: { rgb: fill } };
    if (box) s.border = border;
    return s;
  };
  const newRow = height => {
    aoa.push(Array(n).fill(''));
    if (height) heights[aoa.length - 1] = { hpt: height };
    return aoa.length - 1;
  };
  const put = (r, c, value, s) => { aoa[r][c] = value; styles[`${r},${c}`] = s; };
  const merge = (r, c1, c2) => { if (c2 > c1) merges.push({ s: { r, c: c1 }, e: { r, c: c2 } }); };

  // ---------- Kepala laporan ----------
  const now = new Date();
  const p = v => String(v).padStart(2, '0');
  const stamp = `${fmtDay(localDateStr(now))} ${p(now.getHours())}.${p(now.getMinutes())}`;
  const side = style({ size: 10, color: '5F6F65', h: 'right' });

  let r = newRow(20);
  put(r, 0, '   ADEM AYEM  ·  DEPOT YU SRI', style({ size: 10, bold: true, color: GREEN }));
  merge(r, 0, n - 1);
  r = newRow(32);
  put(r, 0, ' ' + (PDF_TITLES[tab] || d.title), style({ size: 20, bold: true }));
  merge(r, 0, n - 3);
  put(r, n - 2, `Diunduh: ${stamp}`, side);
  merge(r, n - 2, n - 1);
  r = newRow(20);
  put(r, 0, '   ' + d.subtitle.split(' · ')[0], style({ color: '5F6F65' }));
  merge(r, 0, n - 3);
  put(r, n - 2, `Oleh: ${pdfUserText()}`, side);
  merge(r, n - 2, n - 1);

  r = newRow(8);                           // garis hijau
  for (let c = 0; c < n; c++) {
    put(r, c, '', { border: { bottom: { style: 'medium', color: { rgb: GREEN } } } });
  }
  newRow(14);

  // ---------- Tabel ----------
  const centered = ['No.', 'Tanggal', 'No. Nota', 'Satuan', 'Jenis', 'Metode', 'Petugas'];
  if (tab === 'stok') centered.push('Jumlah');
  if (tab === 'stokRingkasan') centered.push('Stok Awal', 'Masuk', 'Keluar', 'Sisa');
  const alignOf = c => (c.type === 'money' ? 'right' : centered.includes(c.h) ? 'center' : 'left');

  // lebarkan kolom bila isinya lebih panjang (kecuali kolom teks panjang yang dipotong baris)
  table.cols.forEach((c, i) => {
    if (c.h === 'Item Pesanan' || c.h === 'Keterangan') return;
    table.rows.forEach(row => {
      if (c.type !== 'money') widths[i] = Math.max(widths[i], Math.min(String(pdfCell(c, row[i])).length + 6, 34));
    });
  });

  r = newRow(28);
  table.cols.forEach((c, i) => {
    const h = alignOf(c);
    const text = (tab === 'pengeluaran' && c.type === 'money' ? 'Jumlah' : c.h).toUpperCase();
    put(r, i, h === 'left' ? '   ' + text : h === 'right' ? text + '   ' : text,
      style({ size: 10, bold: true, color: 'FFFFFF', h, fill: GREEN, box: true }));
  });

  table.rows.forEach((row, ri) => {
    r = newRow();
    let lineCount = 1;
    table.cols.forEach((c, i) => {
      const h = alignOf(c);
      let value;
      if (c.type === 'money') value = Number(row[i] || 0);
      else if (typeof row[i] === 'number') value = row[i];
      else {
        value = pdfCell(c, row[i]);
        if (h === 'left') {
          const lines = excelWrap(value, Math.floor(widths[i] * 0.88));
          lineCount = Math.max(lineCount, lines.length);
          value = lines.map(t => '   ' + t).join('\n');
        }
      }
      put(r, i, value, style({ h, box: true, wrap: true, fill: ri % 2 ? 'F3F8F5' : undefined }));
    });
    heights[r] = { hpt: lineCount < 2 ? 24 : 17 * lineCount + 6 };
  });

  if (!table.rows.length) {
    r = newRow(28);
    for (let c = 0; c < n; c++) put(r, c, '', style({ box: true }));
    put(r, 0, table.empty, style({ color: '5F6F65', h: 'center', box: true }));
    merge(r, 0, n - 1);
  }

  // ---------- Total ----------
  excelTotals(d, tab).forEach(t => {
    r = newRow(28);
    const look = { bold: true, color: t.strong ? 'FFFFFF' : '1B2A22', fill: t.strong ? GREEN : 'E7F1EA', box: true };
    for (let c = 0; c < n; c++) put(r, c, '', style(look));
    if (t.value === null) {
      put(r, 0, '   ' + t.label, style(look));
      merge(r, 0, n - 1);
    } else {
      put(r, 0, t.label + '   ', style({ ...look, h: 'right' }));
      merge(r, 0, n - 2);
      put(r, n - 1, t.value, style({ ...look, size: 12, h: 'right' }));
    }
  });

  const ws = XLSX.utils.aoa_to_sheet(aoa);
  Object.entries(styles).forEach(([key, s]) => {
    const [row, col] = key.split(',').map(Number);
    const ref = XLSX.utils.encode_cell({ r: row, c: col });
    if (!ws[ref]) ws[ref] = { t: 's', v: '' };
    ws[ref].s = s;
    // angka di kolom uang & baris total memakai format Rupiah
    const money = ws[ref].t === 'n' && s.alignment.horizontal === 'right';
    if (money) { ws[ref].z = RUPIAH; ws[ref].s = { ...s, numFmt: RUPIAH }; }
  });
  ws['!cols'] = widths.map(wch => ({ wch }));
  ws['!rows'] = heights;
  ws['!merges'] = merges;
  ws['!margins'] = { left: 0.35, right: 0.35, top: 0.35, bottom: 0.35, header: 0.2, footer: 0.2 };
  return ws;
}

async function exportReportExcel(tab) {
  tab = exportKey(tab);
  const d = reportExport[tab];
  if (!d) return;
  await loadXlsxStyle();
  if (typeof XLSX === 'undefined') {
    alert('Library Excel belum termuat. Cek koneksi internet lalu coba lagi.');
    return;
  }

  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, buildReportSheet(d, tab), 'Laporan');
  XLSX.writeFile(wb, `laporan-${tab === 'stokRingkasan' ? 'stok-ringkasan' : tab}-${localDateStr()}.xlsx`);
}

// ===================== INISIALISASI =====================

function initReportPage() {
  if (!document.getElementById('reportTabs')) return;

  ensureSortStyle();

  const today = localDateStr();
  ['repFrom', 'repTo', 'repSpendFrom', 'repSpendTo', 'stFrom', 'stTo'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = today;
  });
  ['repPaymentMethod', 'stType', 'stSearch', 'repSearch', 'spSearch', 'spCategory'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.value = '';
  });

  const first = allowedTabs()[0];   // urutan tab: Stock, Pemasukan, Pengeluaran
  applyRoleTabs();
  activeReportTab = first;
  switchReportTab(first);
  fetchReportData();
}

// Expose fungsi ke window
window.switchReportTab = switchReportTab;
window.fetchReportData = fetchReportData;
window.filterIncomeReport = filterIncomeReport;
window.filterExpenseReport = filterExpenseReport;
window.filterStockReport = filterStockReport;
window.resetReportFilters = resetReportFilters;
window.toggleDateSort = toggleDateSort;
window.setStockView = setStockView;
window.exportReportPdf = exportReportPdf;
window.exportReportExcel = exportReportExcel;

// Tombol ekspor di baris tab: selalu mengikuti tab yang sedang dibuka
function exportActiveReportPdf()   { exportReportPdf(activeReportTab); }
function exportActiveReportExcel() { exportReportExcel(activeReportTab); }
window.exportActiveReportPdf = exportActiveReportPdf;
window.exportActiveReportExcel = exportActiveReportExcel;
window.syncDateToPengeluaran = syncDateToPengeluaran;
window.syncDateToPemasukan = syncDateToPemasukan;
window.initReportPage = initReportPage;