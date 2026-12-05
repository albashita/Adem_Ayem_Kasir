@extends('layouts.app')

@section('title', 'Kasir - Adem Ayem')
@section('page-title', 'Kasir')

@section('content')
<style>
/* Popup Pesanan Tersimpan: gaya sama dengan popup lainnya */
#orderSavedModal { background:rgba(22,40,30,.48); }
.ks-box { box-sizing:border-box; position:relative; width:100%; max-width:440px; max-height:94vh; overflow-y:auto; padding:24px 28px 28px; border-radius:18px; background:#fff; box-shadow:0 24px 60px rgba(10,30,20,.28); color:#17211b; font-family:'Plus Jakarta Sans',sans-serif; text-align:center; }
.ks-box * { box-sizing:border-box; }
.ks-x { position:absolute; top:16px; right:18px; width:30px; height:30px; padding:0; border:0; background:transparent; color:#4b5750; font-size:22px; line-height:1; cursor:pointer; }
.ks-cek { display:flex; align-items:center; justify-content:center; width:52px; height:52px; margin:0 auto 12px; border-radius:50%; background:#e4f1e9; color:#1f5c3a; }
.ks-cek svg { width:26px; height:26px; fill:none; stroke:currentColor; stroke-width:2.6; stroke-linecap:round; stroke-linejoin:round; }
.ks-box h3 { margin:0; padding:0; border:0; color:#1f5c3a; font-size:22px; font-weight:800; line-height:1.3; text-align:center; }
.ks-sub { margin-top:2px; color:#6b756f; font-size:13px; }
.ks-sub #savedInvNo { color:#17211b; font-weight:700; white-space:nowrap; }
.ks-rincian { margin:18px 0 22px; border-top:1px solid #edf1ee; border-bottom:1px solid #edf1ee; padding:6px 0; font-size:14px; }
.ks-baris { display:flex; justify-content:space-between; align-items:center; gap:16px; padding:7px 0; }
.ks-baris > span:first-child { color:#6b756f; }
.ks-baris > :last-child { text-align:right; overflow-wrap:anywhere; }
.ks-baris b { color:#1f5c3a; font-size:18px; font-weight:800; }
.ks-dua { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.ks-btn { min-height:52px; margin:0; padding:6px 10px; border:1px solid #dce3de; border-radius:10px; background:#fff; color:#17211b; font-family:inherit; font-size:14px; font-weight:700; line-height:1.3; cursor:pointer; }
.ks-btn-utama { border-color:#1f5c3a; background:#1f5c3a; color:#fff; }
@media (max-width:420px) { .ks-box { padding:20px 16px; } .ks-dua { grid-template-columns:1fr; } }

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

</style>

@php
    // Ubah IP dan port server di sini jika diperlukan.
    $qrMenuUrl = 'http://10.80.2.198:8000/qr-menu';
@endphp

<div class="pos-layout" id="kasirPage"
     data-menu-url="{{ route('kasir.menu-data') }}"
     data-stock-url="{{ route('kasir.stock-estimates') }}"
     data-order-url="{{ route('kasir.orders.store') }}"
     data-qr-url="{{ $qrMenuUrl }}">

    <div class="pos-products panel">
        <h3>Pilih Menu</h3>

        <div class="pos-toolbar">
            <input id="posSearch" class="pos-search"
                   placeholder="Cari menu..."
                   oninput="renderPOS()">

            <button class="btn btn-outline btn-compact"
                    type="button"
                    onclick="openMenuQr()">
                QR Menu
            </button>
        </div>

        <div class="cat-tabs" id="posCatTabs"></div>
        <div class="prod-grid" id="posProductGrid"></div>
    </div>

    <div class="pos-cart panel">
        <h3>Pesanan Saat Ini</h3>

        <div class="paymethods" id="orderTypeToggle" style="margin-bottom:12px;">
            <button type="button" data-t="dine-in"
                    onclick="selectOrderType('dine-in')">
                Makan di Tempat
            </button>

            <button type="button" data-t="takeaway"
                    onclick="selectOrderType('takeaway')">
                Bawa Pulang
            </button>
        </div>

        <div class="field">
            <label>Nama Pelanggan (opsional)</label>
            <input id="custName" maxlength="30"
                   placeholder="mis. Bu Rina">
        </div>

        <div id="cartBody">
            <div class="empty">Belum ada item</div>
        </div>
   
        <!-- <div class="form-row" style="margin-bottom:8px;">
            <div class="field">
                <label>Diskon (Rp)</label>
                <input id="discountInput" type="number"
                       min="0" placeholder="0">
            </div>

            <button class="btn btn-outline" type="button"
                    onclick="applyDiscount()">
                Terapkan
            </button>
        </div> -->

        <div class="rline-mini">
            <span>Subtotal</span>
            <span id="cartSubtotal">Rp 0</span>
        </div>

        <div class="rline-mini" id="cartDiscountRow" style="display:none;">
            <span>Diskon</span>
            <span id="cartDiscount">Rp 0</span>
        </div>

        <div class="total-row">
            <span>Total</span>
            <span id="cartTotal">Rp 0</span>
        </div>

        <button class="btn btn-accent" id="saveOrderBtn"
                type="button"
                style="width:100%"
                onclick="saveOrder()">
            Simpan Pesanan
        </button>
    </div>
</div>

{{-- Modal QR Menu --}}
<div id="menuQrModal" class="modal-overlay" style="display:none;">
    <div class="modal-box" style="text-align:center;max-width:440px;">

        <div class="modal-close" onclick="closeMenuQr()">✕</div>

        <h3 style="margin-top:0;">QR Menu</h3>

        <div style="font-size:13px;color:var(--muted);margin-bottom:12px;">
            Scan untuk melihat daftar menu pelanggan
        </div>

        {{-- QR Code --}}
        <div id="menuQrBox"></div>

        <pre id="menuQrText" class="menu-qr-text"></pre>

        <div style="display:flex;gap:8px;margin-top:14px;">

            <button
                type="button"
                class="btn btn-outline"
                style="flex:1;"
                onclick="copyMenuQrUrl(this)"
            >
                Salin URL
            </button>

            <button
                type="button"
                class="btn btn-primary"
                style="flex:2;"
                onclick="printMenuQr()"
            >
                Cetak QR Menu
            </button>

        </div>
    </div>
</div>

{{-- Modal Pesanan Tersimpan --}}
<div id="orderSavedModal" class="modal-overlay" style="display:none;">
    <div class="ks-box" role="dialog" aria-modal="true" aria-labelledby="ksJudul">

        <button type="button" class="ks-x" onclick="closeOrderSaved()" aria-label="Tutup">&times;</button>

        <div class="ks-cek" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
        </div>

        <h3 id="ksJudul">Pesanan Tersimpan</h3>
        <div class="ks-sub">Nomor pesanan: <span id="savedInvNo">-</span></div>

        <div class="ks-rincian">
            <div class="ks-baris"><span>Tipe</span><span id="savedType">-</span></div>
            <div class="ks-baris"><span>Pelanggan</span><span id="savedCust">-</span></div>
            <div class="ks-baris"><span>Total</span><b id="savedTotal">Rp 0</b></div>
        </div>

        <div class="ks-dua">
            <button type="button" class="ks-btn" onclick="closeOrderSaved()">Pesanan Baru</button>
            <button type="button" class="ks-btn ks-btn-utama" onclick="payFromSaved()">Lanjut ke Pembayaran</button>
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
<script>
let lastSavedOrder = null;

function showOrderSaved(order) {
    lastSavedOrder = order;

    document.getElementById('savedInvNo').textContent =
        order.invoice ?? '-';

    document.getElementById('savedType').textContent =
        order.type === 'takeaway'
            ? 'Bawa Pulang'
            : 'Makan di Tempat';

    document.getElementById('savedCust').textContent =
        order.customer || '-';

    document.getElementById('savedTotal').textContent =
        order.total ?? 'Rp 0';

    document.getElementById('orderSavedModal').style.display = 'flex';
}

function closeOrderSaved() {
    document.getElementById('orderSavedModal').style.display = 'none';
}

function payFromSaved() {
    closeOrderSaved();
    window.location.href = ROUTE_URLS.riwayat;
}
</script>
@endpush

@endsection