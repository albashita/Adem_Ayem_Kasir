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
  <div class="modal-box" style="max-width:480px;">
    <div class="modal-close" onclick="closeEditOrder()">✕</div>

    <h3 style="margin:0 0 4px;">Ubah Menu Pesanan</h3>
    <div id="editOrderInfo" style="font-size:13px;font-weight:600;color:var(--muted);margin-bottom:10px;"></div>

    <div id="editItemList" style="max-height:260px;overflow-y:auto;"></div>

    <div class="field" style="margin-top:12px;">
      <label for="editAddMenu">Tambah menu</label>
      <select id="editAddMenu" onchange="addEditItem(this.value)"
              style="width:100%;padding:9px 12px;border:1px solid #d5ded8;border-radius:8px;background:white;">
        <option value="">+ Tambah menu...</option>
      </select>
    </div>

    <div class="change-box" style="margin:12px 0;">
      <span>Total Baru</span>
      <b id="editOrderTotal">Rp 0</b>
    </div>

    <div class="error-msg" id="editOrderError" style="margin-bottom:10px;"></div>

    <div class="form-row" style="gap:10px;">
      <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeEditOrder()">Batal</button>
      <button type="button" class="btn btn-primary" id="editConfirmBtn" style="flex:2;" onclick="confirmEditOrder()">
        Simpan Perubahan
      </button>
    </div>
  </div>
</div>

{{-- Modal Batalkan Pesanan (yang sudah dibayar) --}}
<div id="cancelOrderModal" class="modal-overlay" style="display:none;" onclick="if(event.target === this) closeCancelOrder()">
  <div class="modal-box" style="max-width:440px;">
    <div class="modal-close" onclick="closeCancelOrder()">✕</div>

    <h3 style="margin:0 0 4px;">Batalkan Pesanan</h3>
    <div id="cancelOrderInfo" style="font-size:13px;font-weight:600;color:var(--muted);margin-bottom:14px;"></div>

    <div class="field">
      <label for="cancelReason">Alasan</label>
      <select id="cancelReason" style="width:100%;padding:9px 12px;border:1px solid #d5ded8;border-radius:8px;background:white;">
        <option value="customer_cancel">Pelanggan batal</option>
        <option value="wrong_input">Salah input</option>
        <option value="menu_unavailable">Menu habis</option>
        <option value="other">Lainnya</option>
      </select>
    </div>

    <div class="field">
      <label for="cancelNote">Keterangan (wajib jika "Lainnya")</label>
      <input id="cancelNote" type="text" maxlength="150" placeholder="Contoh: pelanggan pindah meja, pesan ulang">
    </div>

    <div class="field">
      <label for="cancelRefund">Pengembalian uang</label>
      <select id="cancelRefund" style="width:100%;padding:9px 12px;border:1px solid #d5ded8;border-radius:8px;background:white;">
        <option value="cash">Tunai</option>
        <option value="transfer">Transfer / QRIS</option>
        <option value="none">Tidak dikembalikan</option>
      </select>
    </div>

    <div class="field">
      <label for="cancelRestoreStock">Kembalikan stok bahan?</label>
      <select id="cancelRestoreStock" style="width:100%;padding:9px 12px;border:1px solid #d5ded8;border-radius:8px;background:white;">
        <option value="1">Ya, makanan belum dimasak</option>
        <option value="0">Tidak, makanan sudah dimasak</option>
      </select>
    </div>

    <div class="error-msg" id="cancelOrderError" style="margin-bottom:10px;"></div>

    <div class="form-row" style="gap:10px;">
      <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeCancelOrder()">Kembali</button>
      <button type="button" class="btn btn-primary" id="cancelConfirmBtn"
              style="flex:1;background:#dc2626;border-color:#dc2626;" onclick="confirmCancelOrder()">
        Batalkan Pesanan
      </button>
    </div>
  </div>
</div>

{{-- Modal Struk Pembayaran --}}
<div id="receiptModal" class="modal-overlay" style="display:none;">
  <div class="modal-box">
    <div class="modal-close" onclick="closeReceiptModal()">✕</div>
    <h3 style="margin-top:0;">Struk Pembayaran</h3>
    <div class="receipt-onscreen" id="receiptModalBody"></div>
    <div class="form-row" style="margin-top:10px;">
      <button class="btn btn-primary" style="flex:1;" onclick="printLastReceipt()">Cetak Struk</button>
    </div>
    <button class="btn btn-outline" style="width:100%;margin-top:8px;" onclick="closeReceiptModal()">Tutup</button>
  </div>
</div>

{{-- Modal Alert / Notifikasi --}}
<div id="alertModal" class="modal-overlay" style="display:none;">
  <div class="modal-box" style="text-align:center;max-width:360px;">
    <h3 id="alertModalTitle" style="margin:0 0 8px;">Perhatian</h3>
    <div id="alertModalMsg" style="font-size:14px;color:var(--muted);margin-bottom:18px;"></div>
    <button class="btn btn-primary" style="width:100%;" onclick="closeAlertModal()">OK</button>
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

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
@endpush
@endsection