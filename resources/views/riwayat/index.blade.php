@extends('layouts.app')

@section('title', 'Transaksi Pembayaran - Adem Ayem')
@section('page-title', 'Transaksi Pembayaran')

@section('content')
<style>
#riwayatPage { padding:18px 20px 20px; }
#riwayatPage .cat-tabs { display:flex; flex-wrap:wrap; gap:6px; margin:0 0 16px; padding:0; border:0; }
#riwayatPage .cat-tab { min-height:38px; padding:0 16px; border:0; border-radius:10px; background:#f1f5f2; color:#4b5750; font-weight:600; }
#riwayatPage .cat-tab:hover { background:#e4ede7; color:#1f5c3a; }
#riwayatPage .cat-tab.active { background:#1f5c3a; color:#fff; }
#riwayatPage button:focus, #riwayatPage input:focus, #riwayatPage select:focus { outline:none; box-shadow:none; }
#riwayatPage button:focus-visible, #riwayatPage input:focus, #riwayatPage select:focus { outline:2px solid #8fbfa0; }
#riwayatPage button { transform:none !important; }
#riwayatPage .hist-filter-card { margin:0; padding:0; border:0; background:transparent; box-shadow:none; }
#riwayatPage .filter-grid { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; }
#riwayatPage .filter-item { flex:1 1 140px; min-width:0; }
#riwayatPage .filter-search { flex:2.4 1 220px; }
#riwayatPage .filter-action { flex:0 0 auto; }
#riwayatPage .filter-item input, #riwayatPage .filter-item select, #riwayatPage .btn-reset { height:38px; width:100%; box-sizing:border-box; border-radius:8px; }
#riwayatPage .tx-date[hidden], .tx-semua[hidden] { display:none; }
.tx-semua { text-align:center; margin-top:14px; }

/* Tabel: semua judul dan isi rata tengah, lebar kolom tetap */
#riwayatPage .hist-table { width:100%; min-width:900px; table-layout:fixed; border-collapse:collapse; }
#riwayatPage .hist-table th, #riwayatPage .hist-table td { text-align:center !important; vertical-align:middle; padding:0 6px; overflow-wrap:anywhere; }
#riwayatPage .hist-table th { height:44px; background:#e8efea; color:#17211b; font-size:13px; font-weight:700; border:0; }
#riwayatPage .hist-table td { height:60px; border-bottom:1px solid #e2e8e3; }
.hist-table th:nth-child(1) { width:10%; } .hist-table th:nth-child(2) { width:15%; }
.hist-table th:nth-child(3) { width:10%; } .hist-table th:nth-child(4) { width:12%; }
.hist-table th:nth-child(5) { width:11%; } .hist-table th:nth-child(6) { width:10%; }
.hist-table th:nth-child(7) { width:17%; } .hist-table th:nth-child(8) { width:15%; }
/* Satu jenis huruf; warna status tetap mengikuti aslinya */
#histBody td, #histBody td *:not(button) { font-family:inherit !important; font-size:13.5px !important; letter-spacing:0 !important; }
#histBody td:not(:nth-child(7)), #histBody td:not(:nth-child(7)) *:not(button) { color:#17211b !important; font-weight:400 !important; }
#histBody td:nth-child(4) *, #histBody td:nth-child(6) * { background:none !important; border:0 !important; padding:0 !important; }
#histBody td:nth-child(7) *:not(button) { font-size:12px !important; white-space:nowrap; }
/* Tanggal dan jam rata kiri satu sama lain */
.tx-waktu { display:inline-block; text-align:left; white-space:nowrap; }
#histBody td:first-child .tx-jam { display:block; color:#64748b !important; font-size:12px !important; }
#histBody td.empty { padding:28px 6px; color:#64748b !important; }
#histBody td:last-child button { margin:2px 3px; vertical-align:middle; }
#histBody td:last-child button.tx-icon {
    width:34px !important; min-width:34px !important; height:34px !important; padding:0 !important; font-size:0;
    display:inline-flex; align-items:center; justify-content:center;
    border:1px solid #d5ded8; border-radius:8px; background:#fff; color:#4b5750;
}
#histBody td:last-child button.tx-batal { color:#dc2626; }
#histBody td:last-child button.tx-icon:hover { background:#f1f5f2; }
#histBody button.tx-icon::before {
    content:""; width:16px; height:16px; background:currentColor;
    -webkit-mask:var(--ikon) center / contain no-repeat; mask:var(--ikon) center / contain no-repeat;
}
#histBody button.tx-struk { --ikon:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20viewBox%3D%270%200%2024%2024%27%20fill%3D%27none%27%20stroke%3D%27black%27%20stroke-width%3D%271.8%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%3E%3Cpath%20d%3D%27M6%203h12v18l-3-2-3%202-3-2-3%202zM9%208h6M9%2012h6%27/%3E%3C/svg%3E"); }
#histBody button.tx-batal { --ikon:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20viewBox%3D%270%200%2024%2024%27%20fill%3D%27none%27%20stroke%3D%27black%27%20stroke-width%3D%271.8%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%3E%3Cpath%20d%3D%27M6%206l12%2012M18%206L6%2018%27/%3E%3C/svg%3E"); }
#histBody button.tx-edit { --ikon:url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20viewBox%3D%270%200%2024%2024%27%20fill%3D%27none%27%20stroke%3D%27black%27%20stroke-width%3D%271.8%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%3E%3Cpath%20d%3D%27M4%2020h4L19%209l-4-4L4%2016zM13%207l4%204%27/%3E%3C/svg%3E"); }
#histBody td:last-child button.tx-bayar {
    width:auto !important; min-width:64px; height:34px; padding:0 14px !important;
    border:1px solid #1f5c3a; border-radius:8px; background:#1f5c3a; color:#fff;
    font:600 13px/1 inherit; font-family:inherit;
}
/* Tombol selalu berada di dalam kolom Aksi, di tengah */
#histBody td:last-child:not(.empty) > div { display:flex; flex-wrap:wrap; justify-content:center; align-items:center; gap:6px; margin:0; }
#histBody td:last-child:not(.empty) > div button { margin:0; }

/* ===== POPUP BARU: Ubah Menu Pesanan & Struk Pembayaran ===== */
.modal-box.pop { width:100%; max-width:540px; padding:28px; border:0; border-radius:20px; box-shadow:0 24px 60px rgba(0,0,0,.28); display:flex; flex-direction:column; gap:18px; }
.modal-box.pop-struk { max-width:460px; }
.pop-head { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; }
.modal-box .pop-title { margin:0; font-size:22px; font-weight:800; letter-spacing:-.01em; color:var(--ink); text-align:left; }
.pop-x { width:36px; height:36px; flex:none; display:flex; align-items:center; justify-content:center; border:1px solid var(--line); border-radius:10px; background:#fff; color:#5b665f; cursor:pointer; }
.pop-x:hover { background:#f4f7f5; }
.pop-lbl { font-size:12px; font-weight:700; color:#3a463f; text-transform:uppercase; letter-spacing:.04em; }
.pop-meta { display:flex; align-items:center; gap:10px; margin-top:8px; font-size:13px; color:var(--muted); }
.pop-inv { font-family:'Courier New',monospace; font-size:12px; font-weight:700; color:#17512f; background:#e3f1e8; padding:3px 10px; border-radius:999px; }
.pop-ok { display:inline-block; margin-top:8px; font-size:12px; font-weight:700; color:#17512f; background:#e3f1e8; padding:4px 10px; border-radius:999px; }
.pop-select { display:block; width:100%; min-height:46px; margin-top:8px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:#fff; color:var(--ink); font-family:inherit; font-size:14px; }

/* daftar menu di popup ubah pesanan */
.edit-rows { margin-top:8px; padding:0 14px; border:1px solid #e3e9e5; border-radius:14px; max-height:260px; overflow-y:auto; }
.edit-rows .empty { padding:18px 0; }
.edit-row { display:grid; grid-template-columns:minmax(0,1fr) auto 84px 32px; gap:12px; align-items:center; padding:12px 0; border-bottom:1px solid #e3e9e5; }
.edit-row:last-child { border-bottom:0; }
.edit-row .n { font-size:14px; font-weight:800; }
.edit-row .u { margin-top:2px; font-size:12px; color:var(--muted); }
.edit-stp { display:flex; align-items:center; border:1px solid var(--line); border-radius:10px; overflow:hidden; }
.edit-stp button { width:32px; height:34px; border:0; background:#f6f8f6; color:var(--brand); font-size:16px; font-weight:800; cursor:pointer; }
.edit-stp b { min-width:34px; text-align:center; font-size:14px; }
.edit-lt { text-align:right; font-size:14px; font-weight:800; font-variant-numeric:tabular-nums; }
.edit-rm { width:32px; height:32px; display:flex; align-items:center; justify-content:center; border:0; border-radius:9px; background:none; color:var(--danger); cursor:pointer; }
.edit-rm:hover { background:#f8e9e6; }

/* ringkasan total */
.pop-sum { display:flex; flex-direction:column; gap:10px; padding:14px 18px; background:#f4f8f5; border:1px solid #e3ebe6; border-radius:14px; }
.pop-sum .r { display:flex; justify-content:space-between; font-size:13px; color:#5b665f; }
.pop-sum .t { display:flex; justify-content:space-between; align-items:baseline; padding-top:10px; border-top:1px solid #dce6df; font-size:15px; font-weight:700; }
.pop-sum .t b { font-size:24px; font-weight:800; color:var(--brand); font-variant-numeric:tabular-nums; }

/* tombol bawah popup */
.pop-foot { display:flex; gap:12px; }
.pop-btn { min-height:46px; padding:0 24px; border:1.5px solid var(--line); border-radius:12px; background:#fff; color:var(--ink); font-family:inherit; font-size:14px; font-weight:700; cursor:pointer; }
.pop-btn:hover { background:#f4f7f5; }
.pop-btn.pop-primary { flex:1; display:flex; align-items:center; justify-content:center; gap:8px; border:0; background:var(--brand); color:#fff; font-weight:800; }
.pop-btn.pop-primary:hover { background:var(--brand-dark); }
.pop-btn:disabled { opacity:.6; cursor:not-allowed; }

/* struk: kertas putih di atas alas abu-abu */
.pop-tray { padding:18px; background:#f1f4f2; border-radius:14px; }
.pop-tray .receipt-onscreen { margin:0; padding:22px 20px; background:#fff; border:1px solid #e3e9e5; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,.06); }

/* Popup Batalkan Pesanan: gaya sama dengan popup Menu */
#cancelOrderModal { background:rgba(22,40,30,.48); }
.bt-box { box-sizing:border-box; width:100%; max-width:560px; max-height:94vh; overflow-y:auto; padding:24px 28px 22px; border-radius:18px; background:#fff; box-shadow:0 24px 60px rgba(10,30,20,.28); color:#17211b; font-family:'Plus Jakarta Sans',sans-serif; text-align:left; }
.bt-box * { box-sizing:border-box; }
.bt-head { position:relative; padding:0 32px 16px; border-bottom:1px solid #edf1ee; text-align:center; }
.bt-box .bt-head h3 { margin:0; padding:0; border:0; color:#1f5c3a; font-size:22px; font-weight:800; line-height:1.3; text-align:center; }
.bt-sub { margin-top:2px; color:#6b756f; font-size:13px; }
.bt-x { position:absolute; top:-2px; right:-4px; width:30px; height:30px; padding:0; border:0; background:transparent; color:#4b5750; font-size:22px; line-height:1; cursor:pointer; }
.bt-form { display:flex; flex-direction:column; gap:16px; padding-top:18px; }
.bt-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.bt-form label { display:block; margin:0 0 5px; color:#17211b; font-size:13px; font-weight:700; }
.bt-form select, .bt-form input { width:100%; height:44px; margin:0; padding:0 14px; border:1px solid #e0e6e2; border-radius:10px; background-color:#fff; color:#17211b; font-family:inherit; font-size:14px; }
.bt-form select { padding-right:36px; -webkit-appearance:none; appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none' stroke='%2317211b' stroke-width='1.6'%3E%3Cpath d='M1 1l5 5 5-5'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 14px center; cursor:pointer; }
.bt-form select:focus, .bt-form input:focus { outline:0; border-color:#2f7d50; box-shadow:0 0 0 3px rgba(47,125,80,.18); }
.bt-form .error-msg { margin:0; }
.bt-form .error-msg:empty { display:none; }
.bt-foot { display:flex; justify-content:flex-end; gap:10px; margin-top:18px; padding-top:16px; border-top:1px solid #edf1ee; }
.bt-btn { height:42px; margin:0; padding:0 22px; border:1px solid #dce3de; border-radius:10px; background:#fff; color:#17211b; font-family:inherit; font-size:14px; font-weight:700; white-space:nowrap; cursor:pointer; }
.bt-btn-merah { border-color:#c62828; background:#c62828; color:#fff; }
.bt-btn:disabled { opacity:.6; cursor:not-allowed; }

/* Pemberitahuan (pengganti popup Berhasil / Perhatian) */
#alertModal { position:fixed !important; inset:20px 24px auto auto !important; width:auto !important; height:auto !important; min-height:0 !important; padding:0 !important; background:transparent !important; -webkit-backdrop-filter:none !important; backdrop-filter:none !important; z-index:10050 !important; }
.tx-toast { display:flex; align-items:center; gap:10px; box-sizing:border-box; max-width:min(400px,calc(100vw - 32px)); padding:12px 10px 12px 12px; border:1px solid #d9e2db; border-radius:12px; background:#fff; box-shadow:0 10px 30px rgba(15,40,28,.16); color:#17211b; font-size:13px; font-weight:600; line-height:1.4; animation:tx-masuk .25s ease; }
.tx-toast #alertModalMsg { margin:0; color:inherit; font-size:13px; text-align:left; }
.tx-toast-ikon { display:flex; flex:none; align-items:center; justify-content:center; width:24px; height:24px; border-radius:50%; background:#c62828; color:#fff; font-weight:800; }
.tx-toast-ikon::before { content:"!"; }
#alertModal[data-jenis="berhasil"] .tx-toast-ikon { background:#2f7d50; }
#alertModal[data-jenis="berhasil"] .tx-toast-ikon::before { content:"✓"; }
#alertModal:not([data-jenis="berhasil"]) .tx-toast { border-color:#f0c4bf; }
.tx-toast-x { flex:none; width:26px; height:26px; padding:0; border:0; background:transparent; color:#7a857e; font-size:18px; line-height:1; cursor:pointer; }
@keyframes tx-masuk { from { opacity:0; transform:translateY(-8px); } }

@media (max-width:520px) {
  .bt-box { padding:20px 16px; }
  .bt-row { grid-template-columns:1fr; }
  .modal-box.pop { padding:20px; }
  .edit-row { grid-template-columns:minmax(0,1fr) auto 32px; }
  .edit-lt { display:none; }
}
</style>

<div class="panel" id="riwayatPage"
     data-list-url="{{ route('riwayat.data', [], false) }}"
     data-menu-url="{{ route('riwayat.menu-options', [], false) }}"
     data-pay-url="{{ url('/riwayat', [], false) }}">
  {{-- Tab Filter Status Pembayaran --}}
  <div class="cat-tabs" id="histTabs">
    <button class="cat-tab active" data-f="semua" onclick="setHistFilter('semua')">Semua Transaksi</button>
    <button class="cat-tab" data-f="belum" onclick="setHistFilter('belum')">Menunggu Pembayaran</button>
    <button class="cat-tab" data-f="sudah" onclick="setHistFilter('sudah')">Berhasil Dibayar</button>
    <button class="cat-tab" data-f="batal" onclick="setHistFilter('batal')">Dibatalkan</button>
  </div>

  <div class="tx-body">
  {{-- Area Filter dan Pencarian Berlabel Eksplisit --}}
  <div class="hist-filter-card">
    <div class="filter-grid">
      <div class="filter-item filter-search">
        <label for="fSearch">Cari Transaksi</label>
        <input id="fSearch" type="text" placeholder="Ketik invoice atau nama pelanggan..." oninput="renderHistory()">
      </div>

      <div class="filter-item">
        <label for="fPeriode">Periode</label>
        <select id="fPeriode" onchange="txPeriode(this.value)">
          <option value="today" selected>Hari ini</option>
          <option value="week">7 hari terakhir</option>
          <option value="month">Bulan ini</option>
          <option value="all">Semua</option>
          <option value="custom">Pilih tanggal</option>
        </select>
      </div>

      <div class="filter-item">
        <label for="fTipe">Tipe Layanan</label>
        <select id="fTipe" onchange="renderHistory()">
          <option value="">Semua Tipe</option>
          <option value="dine-in">Makan di Tempat</option>
          <option value="takeaway">Bawa Pulang</option>
        </select>
      </div>

      <div class="filter-item">
        <label for="fMetode">Metode Bayar</label>
        <select id="fMetode" onchange="renderHistory()">
          <option value="">Semua Metode</option>
          <option value="cash">Tunai</option>
          <option value="qris">QRIS</option>
          <option value="transfer">Transfer Bank</option>
        </select>
      </div>

      <div class="filter-item tx-date" hidden>
        <label for="fFrom">Dari Tanggal</label>
        <input id="fFrom" type="date" onchange="onDateFilterChange()">
      </div>

      <div class="filter-item tx-date" hidden>
        <label for="fTo">Sampai Tanggal</label>
        <input id="fTo" type="date" onchange="onDateFilterChange()">
      </div>

      <div class="filter-item filter-action">
        <label>&nbsp;</label>
        <button class="btn btn-outline btn-reset" onclick="resetHistFilter(); txPeriode('today')" title="Hapus semua kriteria filter">
          Reset Filter
        </button>
      </div>
    </div>
  </div>

  {{-- Tabel Riwayat Transaksi --}}
  <div style="overflow-x:auto;margin-top:14px;">
    <table class="hist-table">
      <thead>
        <tr>
          <th>Waktu</th>
          <th>No. Invoice</th>
          <th>Pelanggan</th>
          <th>Tipe Layanan</th>
          <th>Total Tagihan</th>
          <th>Metode Bayar</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody id="histBody">
        <tr><td colspan="8" class="empty">Memuat data transaksi...</td></tr>
      </tbody>
    </table>
  </div>
  <div class="tx-semua" id="txSemua" hidden>
    <button type="button" class="btn btn-outline" style="width:auto;" onclick="txPeriode('all')">Lihat semua transaksi</button>
  </div>
  </div>
</div>

{{-- Modal Pembayaran --}}
<div id="paymentModal" class="modal-overlay" style="display:none;">
  <div class="modal-box pay-modal-wide">
    <div class="modal-close" onclick="closePaymentModal()">✕</div>
    <h3 style="margin:0 0 16px;">Konfirmasi Pembayaran</h3>

    {{-- Detail Tagihan Transaksi --}}
    <div class="pay-bill-details" id="payBillCard">
      <div class="pay-bill-row">
        <span>No. Invoice</span>
        <b id="payBillInvoice">-</b>
      </div>
      <div class="pay-bill-row">
        <span>Pelanggan</span>
        <span id="payBillCustomer">-</span>
      </div>
      <div class="pay-bill-row">
        <span>Tipe Layanan</span>
        <span id="payBillType">-</span>
      </div>
      <div class="pay-bill-divider"></div>
      <div class="pay-bill-row">
        <span>Subtotal</span>
        <span id="payBillSubtotal">Rp 0</span>
      </div>
      <div class="pay-bill-row" id="payBillDiscRow" style="display:none;">
        <span>Diskon</span>
        <span id="payBillDiscount" style="color:var(--danger);">- Rp 0</span>
      </div>
      <div class="pay-bill-row total-highlight">
        <span>Total Pembayaran</span>
        <b id="payModalTotal">Rp 0</b>
      </div>
    </div>

    {{-- Pilihan Metode Pembayaran --}}
    <div style="margin:16px 0 8px;font-size:13px;font-weight:600;color:var(--ink);">Metode Pembayaran</div>
    <div class="paymethod-grid" id="payMethodGrid">
      <div class="paymethod-card" data-m="tunai" onclick="selectPayModal('tunai')">
        <div>
          <b>Tunai</b>
          <div class="pm-sub">Uang pas / hitung kembalian</div>
        </div>
      </div>
      <div class="paymethod-card" data-m="qris" onclick="selectPayModal('qris')">
        <div>
          <b>QRIS</b>
          <div class="pm-sub">Semua e-wallet & mobile bank</div>
        </div>
      </div>
      <div class="paymethod-card" data-m="transfer" onclick="selectPayModal('transfer')">
        <div>
          <b>Transfer Bank</b>
          <div class="pm-sub">BCA · Mandiri · BRI</div>
        </div>
      </div>
    </div>

    {{-- Bagian Tunai: Input Uang Diterima & Kembalian --}}
    <div id="cashSection" style="display:none;">
      <div class="field" style="margin-bottom:10px;">
        <label for="cashReceived">Jumlah Uang Diterima (Rp)</label>
        <input id="cashReceived" type="number" oninput="updateChange()" placeholder="0">
      </div>
      <div class="quick-amt-row">
        <button type="button" onclick="setQuickAmt('exact')">Uang Pas</button>
        <button type="button" onclick="setQuickAmt(50000)">Rp 50.000</button>
        <button type="button" onclick="setQuickAmt(100000)">Rp 100.000</button>
        <button type="button" onclick="setQuickAmt(150000)">Rp 150.000</button>
        <button type="button" onclick="setQuickAmt(200000)">Rp 200.000</button>
      </div>
      <div class="change-box">
        <span>Kembalian</span>
        <b id="changeAmt">Rp 0</b>
      </div>
    </div>

    {{-- Tombol Aksi Modal --}}
    <div class="form-row" style="margin-top:20px;gap:10px;">
      <button type="button" class="btn btn-outline" style="flex:1;" onclick="closePaymentModal()">Batal</button>
      <button type="button" class="btn btn-primary" id="payConfirmBtn" style="flex:2;" onclick="confirmPayOrder()">
        Konfirmasi & Cetak Struk
      </button>
    </div>
  </div>
</div>

{{-- Modal Edit Pesanan (yang belum dibayar) --}}
<div id="editOrderModal" class="modal-overlay" style="display:none;" onclick="if(event.target === this) closeEditOrder()">
  <div class="modal-box pop">
    <div class="pop-head">
      <div>
        <h3 class="pop-title">Ubah Menu Pesanan</h3>
        <div class="pop-meta">
          <span class="pop-inv" id="editOrderInv">-</span>
          <span id="editOrderCust">Umum</span>
        </div>
      </div>
      <button type="button" class="pop-x" onclick="closeEditOrder()" aria-label="Tutup">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>

    <div>
      <div class="pop-lbl">Menu dipesan</div>
      <div class="edit-rows" id="editItemList"></div>
    </div>

    <label for="editAddMenu">
      <span class="pop-lbl">Tambah menu</span>
      <select id="editAddMenu" class="pop-select" onchange="addEditItem(this.value)">
        <option value="">+ Tambah menu...</option>
      </select>
    </label>

    <div class="pop-sum">
      <div class="r"><span>Total sebelumnya</span><span id="editOrderPrev">Rp 0</span></div>
      <div class="t"><span>Total Baru</span><b id="editOrderTotal">Rp 0</b></div>
    </div>

    <div class="error-msg" id="editOrderError"></div>

    <div class="pop-foot">
      <button type="button" class="pop-btn" onclick="closeEditOrder()">Batal</button>
      <button type="button" class="pop-btn pop-primary" id="editConfirmBtn" onclick="confirmEditOrder()">Simpan Perubahan</button>
    </div>
  </div>
</div>

{{-- Modal Batalkan Pesanan (yang sudah dibayar) --}}
<div id="cancelOrderModal" class="modal-overlay" style="display:none;" onclick="if(event.target === this) closeCancelOrder()">
  <div class="bt-box" role="dialog" aria-modal="true" aria-labelledby="batalJudul">
    <div class="bt-head">
      <h3 id="batalJudul">Batalkan Pesanan</h3>
      <div class="bt-sub" id="cancelOrderInfo"></div>
      <button type="button" class="bt-x" onclick="closeCancelOrder()" aria-label="Tutup">&times;</button>
    </div>

    <div class="bt-form">
      <div class="bt-row">
        <div>
          <label for="cancelReason">Alasan</label>
          <select id="cancelReason">
            <option value="customer_cancel">Pelanggan batal</option>
            <option value="wrong_input">Salah input</option>
            <option value="menu_unavailable">Menu habis</option>
            <option value="other">Lainnya</option>
          </select>
        </div>
        <div>
          <label for="cancelRefund">Pengembalian uang</label>
          <select id="cancelRefund">
            <option value="cash">Tunai</option>
            <option value="transfer">Transfer / QRIS</option>
            <option value="none">Tidak dikembalikan</option>
          </select>
        </div>
      </div>

      <div>
        <label for="cancelNote">Keterangan (wajib jika "Lainnya")</label>
        <input id="cancelNote" type="text" maxlength="150" placeholder="Contoh: pelanggan pindah meja, pesan ulang">
      </div>

      <div>
        <label for="cancelRestoreStock">Kembalikan stok bahan?</label>
        <select id="cancelRestoreStock">
          <option value="1">Ya, makanan belum dimasak</option>
          <option value="0">Tidak, makanan sudah dimasak</option>
        </select>
      </div>

      <div class="error-msg" id="cancelOrderError"></div>
    </div>

    <div class="bt-foot">
      <button type="button" class="bt-btn" onclick="closeCancelOrder()">Kembali</button>
      <button type="button" class="bt-btn bt-btn-merah" id="cancelConfirmBtn" onclick="confirmCancelOrder()">Batalkan Pesanan</button>
    </div>
  </div>
</div>

{{-- Modal Struk Pembayaran --}}
<div id="receiptModal" class="modal-overlay" style="display:none;">
  <div class="modal-box pop pop-struk">
    <div class="pop-head">
      <div>
        <h3 class="pop-title">Struk Pembayaran</h3>
        <span class="pop-ok">Sudah Bayar</span>
      </div>
      <button type="button" class="pop-x" onclick="closeReceiptModal()" aria-label="Tutup">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>

    <div class="pop-tray">
      <div class="receipt-onscreen" id="receiptModalBody"></div>
    </div>

    <div class="pop-foot">
      <button type="button" class="pop-btn" onclick="closeReceiptModal()">Tutup</button>
      <button type="button" class="pop-btn pop-primary" onclick="printLastReceipt()">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 9V3h10v6M7 17H4v-6h16v6h-3M7 14h10v7H7z"/></svg>
        Cetak Struk
      </button>
    </div>
  </div>
</div>

{{-- Pemberitahuan: melayang di kanan atas, hilang sendiri --}}
<div id="alertModal" class="modal-overlay" style="display:none;">
  <div class="tx-toast" role="status" aria-live="polite">
    <span class="tx-toast-ikon" aria-hidden="true"></span>
    <h3 id="alertModalTitle" hidden>Perhatian</h3>
    <div id="alertModalMsg"></div>
    <button type="button" class="tx-toast-x" onclick="closeAlertModal()" aria-label="Tutup">&times;</button>
  </div>
</div>

<script>
(function () {
    const periode = document.getElementById('fPeriode');
    const dari = document.getElementById('fFrom');
    const sampai = document.getElementById('fTo');
    const body = document.getElementById('histBody');
    const semua = document.getElementById('txSemua');

    // Tanggal lokal (bukan UTC) dalam format YYYY-MM-DD
    function ymd(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    function isiTanggal(p) {
        periode.value = p;
        document.querySelectorAll('#riwayatPage .tx-date').forEach(function (el) { el.hidden = p !== 'custom'; });
        if (p === 'custom') return;
        const now = new Date();
        let awal = new Date(now);
        if (p === 'week') awal.setDate(now.getDate() - 6);
        if (p === 'month') awal = new Date(now.getFullYear(), now.getMonth(), 1);
        dari.value = p === 'all' ? '' : ymd(awal);
        sampai.value = p === 'all' ? '' : ymd(now);
    }
    window.txPeriode = function (p) {
        isiTanggal(p);
        if (typeof onDateFilterChange === 'function') onDateFilterChange();
        rapikan();
    };

    // Rapikan baris yang dibuat oleh JavaScript halaman ini
    function rapikan() {
        body.querySelectorAll('tr').forEach(function (tr) {
            if (tr.children.length < 8) return;
            const waktu = tr.children[0];
            if (!waktu.children.length && waktu.textContent.includes(', ')) {
                const bagian = waktu.textContent.split(', ');
                const jam = document.createElement('span');
                jam.className = 'tx-jam';
                jam.textContent = bagian[1];
                const blok = document.createElement('span');
                blok.className = 'tx-waktu';
                blok.textContent = bagian[0];
                blok.appendChild(jam);
                waktu.textContent = '';
                waktu.appendChild(blok);
            }
            tr.lastElementChild.querySelectorAll('button').forEach(function (b) {
                const teks = b.textContent.trim();
                if (teks === 'Bayar') { b.classList.add('tx-bayar'); return; }
                const jenis = { Struk: 'tx-struk', Batalkan: 'tx-batal', Edit: 'tx-edit', Ubah: 'tx-edit' }[teks];
                if (!jenis) return;
                b.classList.add('tx-icon', jenis);
                b.title = teks;
                b.setAttribute('aria-label', teks);
            });
        });
        const kosong = body.querySelector('td.empty');
        semua.hidden = !(kosong && periode.value === 'today' && !kosong.textContent.includes('Memuat'));
    }
    new MutationObserver(rapikan).observe(body, { childList: true, subtree: true });

    // Bawaan: hari ini
    isiTanggal('today');
    window.addEventListener('load', function () { txPeriode('today'); });
})();
</script>

<script>
// Pemberitahuan menutup sendiri; pesan gagal tampil lebih lama
(function () {
    const kotak = document.getElementById('alertModal');
    const judul = document.getElementById('alertModalTitle');
    const pesan = document.getElementById('alertModalMsg');
    let waktu;

    function atur() {
        clearTimeout(waktu);
        if (kotak.style.display === 'none') return;
        const berhasil = !/gagal|perhatian|error|kesalahan/i.test(judul.textContent)
            && /berhasil|sukses/i.test(judul.textContent + ' ' + pesan.textContent);
        kotak.dataset.jenis = berhasil ? 'berhasil' : 'gagal';
        waktu = setTimeout(function () { closeAlertModal(); }, berhasil ? 3000 : 6000);
    }
    const pantau = new MutationObserver(atur);
    pantau.observe(kotak, { attributes: true, attributeFilter: ['style'] });
    pantau.observe(judul, { childList: true, characterData: true, subtree: true });
    pantau.observe(pesan, { childList: true, characterData: true, subtree: true });
})();
</script>

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
@endpush
@endsection