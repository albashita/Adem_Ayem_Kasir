/**
 * Adem Ayem — Modul Stok Gudang
 *
 * Master bahan (stok_gudang) + Riwayat perubahan harian (riwayat_stok_gudang).
 * Modul independen — tidak terhubung ke Stok Bahan, kasir, menu, atau modul lain.
 * Seluruh pencatatan manual oleh Admin.
 */

'use strict';

// ─── State Modul Master ───────────────────────────────────────────────────────
let sgCurrentPage  = 1;
let sgLastPage     = 1;
let sgTotal        = 0;
let sgPerPage      = 10;
let sgSearchVal    = '';
let sgSearchTimer  = null;

// State hapus
let sgHapusId   = null;
let sgHapusNama = '';

// Cache data master yang sedang ditampilkan (dipakai saat simpan harian)
let sgMasterData = [];

// ─── State Modul Riwayat ──────────────────────────────────────────────────────
let sgRwPage     = 1;
let sgRwLastPage = 1;
let sgRwTotal    = 0;
let sgRwPerPage  = 10;
let sgRwSearch   = '';
let sgRwTimer    = null;
let sgRwLoaded   = false; // flag: sudah pernah load riwayat di sesi ini?

// ─── Tab aktif ────────────────────────────────────────────────────────────────
let sgActiveTab = 'stok';

// ─── URL Helpers ─────────────────────────────────────────────────────────────
function getSgMeta() {
  return document.getElementById('stokGudangPage');
}
function getSgDataUrl()        { const m = getSgMeta(); return m ? (m.dataset.dataUrl || m.getAttribute('data-data-url') || '/stok-gudang/data') : '/stok-gudang/data'; }
function getSgStoreUrl()       { const m = getSgMeta(); return m ? (m.dataset.storeUrl || m.getAttribute('data-store-url') || '/stok-gudang') : '/stok-gudang'; }
function getSgBaseUrl()        { const m = getSgMeta(); const url = m ? (m.dataset.baseUrl || m.getAttribute('data-base-url') || '/stok-gudang') : '/stok-gudang'; return url.replace(/\/+$/, ''); }
function getSgSimpanUrl()      { const m = getSgMeta(); return m ? (m.dataset.simpanUrl || m.getAttribute('data-simpan-url') || '/stok-gudang/simpan-harian') : '/stok-gudang/simpan-harian'; }
function getSgRiwayatDataUrl() { const m = getSgMeta(); return m ? (m.dataset.riwayatDataUrl || m.getAttribute('data-riwayat-data-url') || '/stok-gudang/riwayat/data') : '/stok-gudang/riwayat/data'; }

// ─── Helpers ──────────────────────────────────────────────────────────────────
function sgFmt(val) {
  const n = parseFloat(val);
  if (isNaN(n)) return '0';
  return n % 1 === 0
    ? n.toLocaleString('id-ID')
    : n.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
}

function sgFmtDate(str) {
  if (!str) return '-';
  // Ambil 10 karakter pertama (Y-m-d) lalu buat Date lokal
  const parts = String(str).slice(0, 10).split('-');
  if (parts.length !== 3) return str;
  const d = new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2]));
  return d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function sgTodayStr() {
  const d   = new Date();
  const pad = n => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

function sgKategoriLabel(k) {
  return { makanan: 'Makanan', minuman: 'Minuman', gudang: 'Gudang' }[k] || 'Gudang';
}

function sgShowMsg(msg, isError, elId) {
  const id  = elId || 'sgMessage';
  const el  = document.getElementById(id);
  if (!el) return;
  const bg     = isError ? '#fee2e2' : '#dcfce7';
  const color  = isError ? '#991b1b' : '#166534';
  const border = isError ? '#fca5a5' : '#86efac';
  el.innerHTML = `<div style="padding:10px 14px;border-radius:8px;font-size:14px;margin-bottom:4px;background:${bg};color:${color};border:1px solid ${border};">${escapeHTML(msg)}</div>`;
  setTimeout(() => { if (el) el.innerHTML = ''; }, 4500);
}

// ─── Tab ──────────────────────────────────────────────────────────────────────
function sgSwitchTab(tab) {
  sgActiveTab = tab;
  const isStok = tab === 'stok';

  document.getElementById('sgPanelStok').style.display    = isStok ? '' : 'none';
  document.getElementById('sgPanelRiwayat').style.display = isStok ? 'none' : '';

  document.getElementById('tabBtnStok').classList.toggle('active', isStok);
  document.getElementById('tabBtnRiwayat').classList.toggle('active', !isStok);

  // Muat riwayat setiap kali tab dibuka (agar selalu segar setelah simpan harian)
  if (!isStok) {
    sgRwLoad(1);
  }
}

// ─── Load & Render Master Bahan ───────────────────────────────────────────────
function sgLoad() {
  if (!getSgMeta()) return;

  const tbody = document.getElementById('sgTableBody');
  if (tbody) tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:18px 0;">Memuat data...</td></tr>';

  const params = new URLSearchParams({
    page:     sgCurrentPage,
    per_page: sgPerPage,
    search:   sgSearchVal,
  });

  fetch(getSgDataUrl() + '?' + params.toString(), {
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
  })
  .then(r => {
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return r.json();
  })
  .then(res => {
    sgLastPage   = res.last_page || 1;
    sgTotal      = res.total     || 0;
    sgMasterData = res.data      || [];
    sgRenderTable(sgMasterData, res.from, res.to);
    sgRenderPagination();
  })
  .catch(() => {
    if (tbody) tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#ef4444;padding:18px 0;">Gagal memuat data. Coba muat ulang halaman.</td></tr>';
  });
}

function sgRenderTable(data, from, to) {
  const tbody = document.getElementById('sgTableBody');
  if (!tbody) return;

  if (!data || !data.length) {
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:24px 0;">Belum ada bahan yang terdaftar.</td></tr>';
    const info = document.getElementById('sgPaginationInfo');
    if (info) info.textContent = '';
    return;
  }

  const info   = document.getElementById('sgPaginationInfo');
  const fromNo = from != null ? from : (sgCurrentPage - 1) * sgPerPage + 1;
  const toNo   = to   != null ? to   : fromNo + data.length - 1;
  if (info) info.textContent = `Menampilkan ${fromNo}–${toNo} dari ${sgTotal} data`;

  tbody.innerHTML = data.map((row, idx) => {
    const no          = fromNo + idx;
    const id          = row.id_stok_gudang;
    const nama        = row.nama_barang || '';
    const satuan      = row.satuan      || '';
    const kategori    = row.kategori    || 'gudang';
    const namaEsc     = escapeHTML(nama);
    const satuanEsc   = escapeHTML(satuan);
    // stok_saat_ini bisa berupa string "5.00" dari JSON cast decimal Laravel
    const stokSaatIni = parseFloat(row.stok_saat_ini) || 0;

    return `<tr data-id="${id}">
      <td style="text-align:center;">${no}</td>
      <td>
        <div style="font-weight:600;">${namaEsc}</div>
        <div><span class="sg-satuan-badge">${satuanEsc}</span><span class="sg-satuan-badge">${sgKategoriLabel(kategori)}</span></div>
      </td>
      <td style="text-align:center;">
        <input type="number" min="0" step="0.01"
               class="sg-input-cell" data-field="masuk" data-id="${id}"
               value="" placeholder="0"
               oninput="sgHitungSisa(${id})">
      </td>
      <td style="text-align:center;">
        <input type="number" min="0" step="0.01"
               class="sg-input-cell" data-field="keluar" data-id="${id}"
               value="" placeholder="0"
               oninput="sgHitungSisa(${id})">
      </td>
      <td style="text-align:center;">
        <input type="number" min="0" step="0.01"
               class="sg-sisa-cell" data-field="sisa" data-id="${id}"
               value="${stokSaatIni}" placeholder="0"
               oninput="sgMarkSisaManual(${id})"
               data-sisa-manual="false">
      </td>
      <td style="text-align:center;">
        <span class="sg-readonly-cell" data-field="sisa-sebelumnya" data-id="${id}"
              data-value="${stokSaatIni}">
          ${sgFmt(stokSaatIni)}
        </span>
      </td>
      <td style="text-align:center;">
        <div class="aksi-group">
          <button type="button" class="btn-action-edit sg-btn-edit"
                  data-id="${id}"
                  data-nama="${namaEsc}"
                  data-satuan="${satuanEsc}"
                  data-kategori="${kategori}">Ubah</button>
          <button type="button" class="btn-action-delete sg-btn-delete"
                  data-id="${id}"
                  data-nama="${namaEsc}">Hapus</button>
        </div>
      </td>
    </tr>`;
  }).join('');
}

// ─── Event Delegation Tabel Master ───────────────────────────────────────────
function initSgTableEvents() {
  const tbody = document.getElementById('sgTableBody');
  if (!tbody || tbody.dataset.eventsBound === 'true') return;
  tbody.dataset.eventsBound = 'true';

  tbody.addEventListener('click', function (e) {
    const editBtn = e.target.closest('.sg-btn-edit');
    if (editBtn) {
      const id     = editBtn.dataset.id;
      const nama   = editBtn.dataset.nama   || '';
      const satuan = editBtn.dataset.satuan || '';
      const kategori = editBtn.dataset.kategori || 'gudang';
      sgOpenEditBahan(id, nama, satuan, kategori);
      return;
    }

    const deleteBtn = e.target.closest('.sg-btn-delete');
    if (deleteBtn) {
      const id   = deleteBtn.dataset.id;
      const nama = deleteBtn.dataset.nama || '';
      sgOpenHapus(id, nama);
      return;
    }
  });
}
function sgHitungSisa(id) {
  const masukEl    = document.querySelector(`input[data-field="masuk"][data-id="${id}"]`);
  const keluarEl   = document.querySelector(`input[data-field="keluar"][data-id="${id}"]`);
  const sisaEl     = document.querySelector(`input[data-field="sisa"][data-id="${id}"]`);
  const sebelumEl  = document.querySelector(`span[data-field="sisa-sebelumnya"][data-id="${id}"]`);

  if (!masukEl || !keluarEl || !sisaEl || !sebelumEl) return;

  // Jika Sisa sudah diubah manual, jangan timpa
  if (sisaEl.dataset.sisaManual === 'true') return;

  const sebelumnya = parseFloat(sebelumEl.dataset.value) || 0;
  const masuk      = parseFloat(masukEl.value)  || 0;
  const keluar     = parseFloat(keluarEl.value) || 0;
  const hasil      = parseFloat((sebelumnya + masuk - keluar).toFixed(2));

  sisaEl.value            = hasil >= 0 ? hasil : 0;
  sisaEl.style.borderColor = hasil < 0 ? '#ef4444' : '';
}

function sgMarkSisaManual(id) {
  const sisaEl = document.querySelector(`input[data-field="sisa"][data-id="${id}"]`);
  if (sisaEl) sisaEl.dataset.sisaManual = 'true';
}

// ─── Pagination Master ────────────────────────────────────────────────────────
function sgRenderPagination() {
  const wrap = document.getElementById('sgPaginationPages');
  if (!wrap) return;
  if (sgLastPage <= 1) { wrap.innerHTML = ''; return; }

  let html = `<button class="sg-page-btn" ${sgCurrentPage === 1 ? 'disabled' : ''} onclick="sgGoPage(${sgCurrentPage - 1})">‹</button>`;

  const range = [];
  for (let i = 1; i <= sgLastPage; i++) {
    if (i === 1 || i === sgLastPage || (i >= sgCurrentPage - 2 && i <= sgCurrentPage + 2)) range.push(i);
    else if (range[range.length - 1] !== '...') range.push('...');
  }
  range.forEach(p => {
    if (p === '...') html += `<span style="padding:0 4px;line-height:32px;color:#94a3b8;">…</span>`;
    else html += `<button class="sg-page-btn${p === sgCurrentPage ? ' active' : ''}" onclick="sgGoPage(${p})">${p}</button>`;
  });

  html += `<button class="sg-page-btn" ${sgCurrentPage === sgLastPage ? 'disabled' : ''} onclick="sgGoPage(${sgCurrentPage + 1})">›</button>`;
  wrap.innerHTML = html;
}

function sgGoPage(page) {
  if (page < 1 || page > sgLastPage) return;
  sgCurrentPage = page;
  sgLoad();
}

// ─── Pencarian & Per-halaman Master ──────────────────────────────────────────
function sgSearchDebounce() {
  clearTimeout(sgSearchTimer);
  sgSearchTimer = setTimeout(() => {
    sgSearchVal   = (document.getElementById('sgSearch')?.value || '').trim();
    sgCurrentPage = 1;
    sgLoad();
  }, 350);
}

function sgPerPageChange() {
  sgPerPage     = parseInt(document.getElementById('sgPerPage')?.value || '10', 10);
  sgCurrentPage = 1;
  sgLoad();
}

// ─── Simpan Pencatatan Harian ──────────────────────────────────────────────────
function sgSimpanHarian() {
  const tanggal = document.getElementById('sgTanggalHarian')?.value;
  if (!tanggal) {
    sgShowMsg('Tanggal pencatatan wajib diisi.', true);
    return;
  }

  const bahanPayload = [];
  sgMasterData.forEach(row => {
    const id       = row.id_stok_gudang;
    const masukEl  = document.querySelector(`input[data-field="masuk"][data-id="${id}"]`);
    const keluarEl = document.querySelector(`input[data-field="keluar"][data-id="${id}"]`);
    const sisaEl   = document.querySelector(`input[data-field="sisa"][data-id="${id}"]`);

    if (!masukEl || !keluarEl || !sisaEl) return;

    const masuk      = parseFloat(masukEl.value)  || 0;
    const keluar     = parseFloat(keluarEl.value) || 0;
    const sisaManual = sisaEl.dataset.sisaManual === 'true';
    const sisaVal    = parseFloat(sisaEl.value);
    const sisaSebelumnya = parseFloat(row.stok_saat_ini) || 0;

    const adaPerubahan = masuk !== 0 || keluar !== 0 || sisaManual;
    if (!adaPerubahan) return;

    bahanPayload.push({
      id_stok_gudang:     id,
      masuk,
      keluar,
      sisa:               isNaN(sisaVal) ? parseFloat((sisaSebelumnya + masuk - keluar).toFixed(2)) : sisaVal,
      sisa_diubah_manual: sisaManual,
    });
  });

  if (bahanPayload.length === 0) {
    sgShowMsg('Tidak ada perubahan untuk disimpan.', true);
    return;
  }

  const btn = document.getElementById('sgSimpanBtn');
  if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }

  fetch(getSgSimpanUrl(), {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': CSRF_TOKEN,
      'X-Requested-With': 'XMLHttpRequest',
      'Accept': 'application/json',
    },
    body: JSON.stringify({ tanggal, bahan: bahanPayload }),
  })
  .then(async r => {
    const data = await r.json();
    if (!r.ok) {
      const msgs = data.errors
        ? (Array.isArray(data.errors) ? data.errors : Object.values(data.errors).flat())
        : [data.message || 'Terjadi kesalahan.'];
      sgShowMsg(msgs[0], true);
      return;
    }
    sgShowMsg(data.message || 'Pencatatan berhasil disimpan.', false);
    // Reset flag sisa manual setelah simpan berhasil
    document.querySelectorAll('input[data-field="sisa"]').forEach(el => {
      el.dataset.sisaManual = 'false';
    });
    sgLoad(); // reload agar stok_saat_ini terbaru ditampilkan
  })
  .catch(() => sgShowMsg('Gagal menyimpan. Periksa koneksi dan coba lagi.', true))
  .finally(() => {
    if (btn) { btn.disabled = false; btn.textContent = 'Simpan Pencatatan'; }
  });
}

// ─── Modal Tambah Bahan ───────────────────────────────────────────────────────
function sgOpenTambahBahan() {
  document.getElementById('sgNamaBarangBaru').value  = '';
  document.getElementById('sgSatuanBaru').value      = '';
  document.getElementById('sgStokAwal').value        = '';
  document.getElementById('sgKategoriBaru').value    = 'gudang';
  document.getElementById('sgTambahError').textContent = '';
  const btn = document.getElementById('sgTambahSaveBtn');
  if (btn) { btn.disabled = false; btn.textContent = 'Simpan'; }
  document.getElementById('sgModalTambahBahan').style.display = 'flex';
  setTimeout(() => document.getElementById('sgNamaBarangBaru')?.focus(), 50);
}

function sgCloseTambahBahan() {
  document.getElementById('sgModalTambahBahan').style.display = 'none';
}

function sgSaveTambahBahan() {
  const nama     = document.getElementById('sgNamaBarangBaru').value.trim();
  const satuan   = document.getElementById('sgSatuanBaru').value.trim();
  const stokAwal = document.getElementById('sgStokAwal').value;
  const kategori = document.getElementById('sgKategoriBaru').value;
  const errEl    = document.getElementById('sgTambahError');
  const btn      = document.getElementById('sgTambahSaveBtn');

  errEl.textContent = '';

  if (!nama)                       { errEl.textContent = 'Nama bahan wajib diisi.'; return; }
  if (!satuan)                     { errEl.textContent = 'Satuan wajib diisi.'; return; }
  if (stokAwal === '')             { errEl.textContent = 'Stok awal wajib diisi.'; return; }
  if (parseFloat(stokAwal) < 0)   { errEl.textContent = 'Stok awal tidak boleh negatif.'; return; }
  if (!kategori)                   { errEl.textContent = 'Kategori wajib dipilih.'; return; }

  btn.disabled = true; btn.textContent = 'Menyimpan...';

  fetch(getSgStoreUrl(), {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': CSRF_TOKEN,
      'X-Requested-With': 'XMLHttpRequest',
      'Accept': 'application/json',
    },
    body: JSON.stringify({ nama_barang: nama, satuan, stok_awal: stokAwal, kategori }),
  })
  .then(async r => {
    const data = await r.json();
    if (!r.ok) {
      const msgs = data.errors ? Object.values(data.errors).flat() : [data.message || 'Terjadi kesalahan.'];
      errEl.textContent = msgs[0];
      btn.disabled = false; btn.textContent = 'Simpan';
      return;
    }
    sgCloseTambahBahan();
    sgShowMsg(data.message || 'Bahan berhasil ditambahkan.', false);
    sgLoad();
  })
  .catch(() => {
    errEl.textContent = 'Gagal menyimpan. Coba lagi.';
    btn.disabled = false; btn.textContent = 'Simpan';
  });
}

// ─── Modal Edit Bahan ─────────────────────────────────────────────────────────
function sgOpenEditBahan(id, nama, satuan, kategori) {
  document.getElementById('sgEditBahanId').value     = id;
  document.getElementById('sgEditNamaBahan').value   = nama;
  document.getElementById('sgEditSatuan').value      = satuan;
  document.getElementById('sgEditKategori').value    = kategori || 'gudang';
  document.getElementById('sgEditError').textContent = '';
  const btn = document.getElementById('sgEditSaveBtn');
  if (btn) { btn.disabled = false; btn.textContent = 'Simpan'; }
  document.getElementById('sgModalEditBahan').style.display = 'flex';
  setTimeout(() => document.getElementById('sgEditNamaBahan')?.focus(), 50);
}

function sgCloseEditBahan() {
  document.getElementById('sgModalEditBahan').style.display = 'none';
}

function sgSaveEditBahan() {
  const id     = document.getElementById('sgEditBahanId').value;
  const nama   = document.getElementById('sgEditNamaBahan').value.trim();
  const satuan = document.getElementById('sgEditSatuan').value.trim();
  const kategori = document.getElementById('sgEditKategori').value;
  const errEl  = document.getElementById('sgEditError');
  const btn    = document.getElementById('sgEditSaveBtn');

  errEl.textContent = '';

  if (!id)     { errEl.textContent = 'ID bahan tidak valid.'; return; }
  if (!nama)   { errEl.textContent = 'Nama bahan wajib diisi.'; return; }
  if (!satuan) { errEl.textContent = 'Satuan wajib diisi.'; return; }

  btn.disabled = true; btn.textContent = 'Menyimpan...';

  // PUT /stok-gudang/{id}
  fetch(`${getSgBaseUrl()}/${id}`, {
    method: 'PUT',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': CSRF_TOKEN,
      'X-Requested-With': 'XMLHttpRequest',
      'Accept': 'application/json',
    },
    body: JSON.stringify({ nama_barang: nama, satuan, kategori }),
  })
  .then(async r => {
    const data = await r.json();
    if (!r.ok) {
      const msgs = data.errors ? Object.values(data.errors).flat() : [data.message || 'Terjadi kesalahan.'];
      errEl.textContent = msgs[0];
      btn.disabled = false; btn.textContent = 'Simpan';
      return;
    }
    sgCloseEditBahan();
    sgShowMsg(data.message || 'Bahan berhasil diperbarui.', false);
    sgLoad();
  })
  .catch(() => {
    errEl.textContent = 'Gagal menyimpan. Coba lagi.';
    btn.disabled = false; btn.textContent = 'Simpan';
  });
}

// ─── Modal Hapus Bahan ────────────────────────────────────────────────────────
function sgOpenHapus(id, nama) {
  sgHapusId   = id;
  sgHapusNama = nama;
  document.getElementById('sgHapusNama').textContent = nama;
  document.getElementById('sgModalHapus').style.display = 'flex';
}

function sgCloseHapus() {
  sgHapusId   = null;
  sgHapusNama = '';
  document.getElementById('sgModalHapus').style.display = 'none';
}

function sgKonfirmasiHapus() {
  if (!sgHapusId) return;

  const btn = document.getElementById('sgHapusConfirmBtn');
  if (btn) { btn.disabled = true; btn.textContent = 'Menghapus...'; }

  // DELETE /stok-gudang/{id}
  fetch(`${getSgBaseUrl()}/${sgHapusId}`, {
    method: 'DELETE',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': CSRF_TOKEN,
      'X-Requested-With': 'XMLHttpRequest',
      'Accept': 'application/json',
    },
  })
  .then(async r => {
    const data = await r.json();
    sgCloseHapus();
    if (!r.ok) {
      sgShowMsg(data.message || 'Gagal menghapus.', true);
      return;
    }
    sgShowMsg(data.message || 'Bahan berhasil dihapus.', false);
    // Jika halaman terakhir jadi kosong, mundur satu halaman
    if (sgCurrentPage > 1 && sgTotal - 1 <= (sgCurrentPage - 1) * sgPerPage) {
      sgCurrentPage--;
    }
    sgLoad();
  })
  .catch(() => {
    sgCloseHapus();
    sgShowMsg('Gagal menghapus. Coba lagi.', true);
  })
  .finally(() => {
    if (btn) { btn.disabled = false; btn.textContent = 'Ya, Hapus'; }
  });
}

// ─── Riwayat — Load & Render ──────────────────────────────────────────────────
function sgRwLoad(page) {
  sgRwPage = (page && page >= 1) ? page : sgRwPage;

  const tbody = document.getElementById('sgRwTableBody');
  if (tbody) tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:18px 0;">Memuat data...</td></tr>';

  const dari   = (document.getElementById('sgRwDari')?.value   || '').trim();
  const sampai = (document.getElementById('sgRwSampai')?.value || '').trim();
  const search = (sgRwSearch || '').trim();

  const params = new URLSearchParams();
  params.set('page', String(sgRwPage));
  params.set('per_page', String(sgRwPerPage));
  if (search) params.set('search', search);
  if (dari)   params.set('tanggal_dari', dari);
  if (sampai) params.set('tanggal_sampai', sampai);

  // Gunakan URL dari data attribute (getSgRiwayatDataUrl)
  fetch(getSgRiwayatDataUrl() + '?' + params.toString(), {
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
  })
  .then(r => {
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return r.json();
  })
  .then(res => {
    sgRwLastPage = res.last_page || 1;
    sgRwTotal    = res.total     || 0;
    sgRwLoaded   = true;
    sgRwRenderTable(res.data || [], res.from, res.to);
    sgRwRenderPagination();
  })
  .catch(err => {
    console.error('[StokGudang] Gagal memuat riwayat:', err);
    if (tbody) tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:#ef4444;padding:18px 0;">Gagal memuat riwayat. Coba lagi.</td></tr>';
  });
}

function sgRwRenderTable(data, from, to) {
  const tbody = document.getElementById('sgRwTableBody');
  if (!tbody) return;

  const info = document.getElementById('sgRwPaginationInfo');

  if (!data || !data.length) {
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:#94a3b8;padding:24px 0;">Belum ada riwayat pencatatan.</td></tr>';
    if (info) info.textContent = '';
    return;
  }

  const fromNo = from != null ? from : (sgRwPage - 1) * sgRwPerPage + 1;
  const toNo   = to   != null ? to   : fromNo + data.length - 1;
  if (info) info.textContent = `Menampilkan ${fromNo}–${toNo} dari ${sgRwTotal} data`;

  tbody.innerHTML = data.map((row, idx) => {
    const no = fromNo + idx;
    return `<tr>
      <td style="text-align:center;">${no}</td>
      <td>${escapeHTML(sgFmtDate(row.tanggal))}</td>
      <td style="font-weight:600;">${escapeHTML(row.nama_barang_snapshot || '-')}</td>
      <td style="text-align:center;">${sgFmt(row.masuk)}</td>
      <td style="text-align:center;">${sgFmt(row.keluar)}</td>
      <td style="text-align:center;font-weight:600;color:var(--brand,#3E7A52);">${sgFmt(row.sisa)}</td>
      <td style="text-align:center;color:#64748b;">${sgFmt(row.sisa_sebelumnya)}</td>
      <td><span class="sg-satuan-badge">${escapeHTML(row.satuan || '')}</span></td>
    </tr>`;
  }).join('');
}

function sgRwRenderPagination() {
  const wrap = document.getElementById('sgRwPaginationPages');
  if (!wrap) return;
  if (sgRwLastPage <= 1) { wrap.innerHTML = ''; return; }

  let html = `<button class="sg-page-btn" ${sgRwPage === 1 ? 'disabled' : ''} onclick="sgRwLoad(${sgRwPage - 1})">‹</button>`;

  const range = [];
  for (let i = 1; i <= sgRwLastPage; i++) {
    if (i === 1 || i === sgRwLastPage || (i >= sgRwPage - 2 && i <= sgRwPage + 2)) range.push(i);
    else if (range[range.length - 1] !== '...') range.push('...');
  }
  range.forEach(p => {
    if (p === '...') html += `<span style="padding:0 4px;line-height:32px;color:#94a3b8;">…</span>`;
    else html += `<button class="sg-page-btn${p === sgRwPage ? ' active' : ''}" onclick="sgRwLoad(${p})">${p}</button>`;
  });
  html += `<button class="sg-page-btn" ${sgRwPage === sgRwLastPage ? 'disabled' : ''} onclick="sgRwLoad(${sgRwPage + 1})">›</button>`;
  wrap.innerHTML = html;
}

// ─── Pencarian & Per-halaman Riwayat ─────────────────────────────────────────
function sgRwSearchDebounce() {
  clearTimeout(sgRwTimer);
  sgRwTimer = setTimeout(() => {
    sgRwSearch = (document.getElementById('sgRwSearch')?.value || '').trim();
    sgRwLoad(1);
  }, 350);
}

function sgRwPerPageChange() {
  sgRwPerPage = parseInt(document.getElementById('sgRwPerPage')?.value || '10', 10);
  sgRwLoad(1);
}

// ─── Entry Point ──────────────────────────────────────────────────────────────
function renderStokGudang() {
  if (!getSgMeta()) return;

  initSgTableEvents();

  // Set tanggal hari ini sebagai default pencatatan
  const tanggalEl = document.getElementById('sgTanggalHarian');
  if (tanggalEl && !tanggalEl.value) tanggalEl.value = sgTodayStr();

  sgCurrentPage = 1;
  sgPerPage     = parseInt(document.getElementById('sgPerPage')?.value || '10', 10);
  sgSearchVal   = '';
  sgLoad();
}

// ─── Window Bindings (Akses Global & Event Handlers) ─────────────────────────
window.sgSwitchTab            = sgSwitchTab;
window.sgLoad                 = sgLoad;
window.sgRenderTable          = sgRenderTable;
window.sgRenderPagination     = sgRenderPagination;
window.sgGoPage               = sgGoPage;
window.sgSearchDebounce       = sgSearchDebounce;
window.sgPerPageChange        = sgPerPageChange;
window.sgHitungSisa           = sgHitungSisa;
window.sgMarkSisaManual       = sgMarkSisaManual;
window.sgSimpanHarian         = sgSimpanHarian;
window.sgOpenTambahBahan      = sgOpenTambahBahan;
window.sgCloseTambahBahan     = sgCloseTambahBahan;
window.sgSaveTambahBahan      = sgSaveTambahBahan;
window.sgOpenEditBahan        = sgOpenEditBahan;
window.sgCloseEditBahan       = sgCloseEditBahan;
window.sgSaveEditBahan        = sgSaveEditBahan;
window.sgOpenHapus            = sgOpenHapus;
window.sgCloseHapus           = sgCloseHapus;
window.sgKonfirmasiHapus      = sgKonfirmasiHapus;
window.sgRwLoad               = sgRwLoad;
window.sgRwRenderTable        = sgRwRenderTable;
window.sgRwRenderPagination   = sgRwRenderPagination;
window.sgRwSearchDebounce     = sgRwSearchDebounce;
window.sgRwPerPageChange      = sgRwPerPageChange;
window.renderStokGudang       = renderStokGudang;
window.initSgTableEvents      = initSgTableEvents;