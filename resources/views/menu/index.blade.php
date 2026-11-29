@extends('layouts.app')

@section('title', 'Kelola Menu - Adem Ayem')
@section('page-title', 'Kelola Menu')

@section('content')
<div class="menu-page"
     id="menuPage"
     data-list-url="{{ route('menu.data') }}"
     data-store-url="{{ route('menu.store') }}"
     data-update-url="{{ url('/menu') }}"
     data-delete-url="{{ url('/menu') }}"
     data-recipe-url="{{ url('/menu') }}">


    <div class="panel menu-card">

        <div class="menu-header">
            <div class="menu-header-left">
                <h3>Daftar Menu</h3>
                <div class="category-filter-wrap">
                    <label for="filterCategory" class="filter-label">Kategori:</label>
                    <select id="filterCategory" class="category-filter-select" onchange="filterMenuByCategory()">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id_categorie }}">
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <button type="button"
                    class="btn btn-primary btn-compact"
                    onclick="openMenuModal()">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Menu
            </button>
        </div>

        <div id="menuMessage"></div>

        <div class="menu-table-responsive" style="overflow-x:auto; -webkit-overflow-scrolling:touch; width:100%;">
            <table class="menu-table">
                <colgroup>
                    <col class="col-foto" style="width: 9%;">
                    <col class="col-kode" style="width: 12%;">
                    <col class="col-nama" style="width: 26%;">
                    <col class="col-kategori" style="width: 15%;">
                    <col class="col-harga" style="width: 15%;">
                    <col class="col-aksi" style="width: 23%;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="col-foto">Foto</th>
                        <th class="col-kode">Kode</th>
                        <th class="col-nama">Nama</th>
                        <th class="col-kategori">Kategori</th>
                        <th class="col-harga">Harga</th>
                        <th class="col-aksi">Aksi</th>
                    </tr>
                </thead>

                <tbody id="menuBody">
                    <tr>
                        <td colspan="6" style="text-align:center; padding:20px; color:#64748b;">Memuat data menu...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL TAMBAH / EDIT MENU --}}
<div id="menuModal"
     style="display:none; position:fixed; inset:0; z-index:9999;
            background:rgba(0,0,0,.5); padding:20px;
            align-items:center; justify-content:center;">

    <div class="panel"
         style="width:100%; max-width:550px; max-height:90vh;
                overflow-y:auto; margin:0;">

          <div class="menu-modal-header">
              <h3 id="menuModalTitle">Tambah Menu</h3>
          </div>

        <form id="menuForm" class="menu-form-grid" onsubmit="saveMenu(event)">
            <div class="field">
                <label for="mCode">Kode Menu</label>
                <input id="mCode" type="text" maxlength="30" placeholder="Contoh: MNU-001" required>
            </div>

            <div class="field">
                <label for="mName">Nama Menu</label>
                <input id="mName" type="text" maxlength="20"
                       placeholder="Contoh: Nasi Goreng" required>
            </div>

            <div class="field">
                <label for="mCat">Kategori</label>
                <select id="mCat" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id_categorie }}">
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="mPrice">Harga (Rp)</label>
                <input id="mPrice" type="number" min="1" step="1"
                       placeholder="15000" required>
            </div>

            <div class="field">
                <label for="mDescription">Deskripsi</label>
                <input
                    id="mDescription"
                    type="text"
                    maxlength="200"
                   placeholder="Contoh: Gurame goreng dengan sambal pedas"
                >
            </div>

            <div class="field">
                 <label for="mImage">Foto Menu</label>
                 <input
                     id="mImage"
                     type="file"
                     accept="image/jpeg,image/png,image/webp"
                  >
                <small>Format JPG, PNG, atau WEBP.</small>

           <div style="margin-top:12px;">
           <img
            id="mImagePreview"
            src=""
            alt="Preview foto menu"
            style="display:none; width:140px; height:110px;
                   object-fit:cover; border-radius:10px;"
        >
        </div>
        </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                <button type="button" class="btn" onclick="closeMenuModal()">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary" id="mSaveBtn">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<div id="deleteMenuModal"
     style="display:none; position:fixed; inset:0; z-index:10000;
            background:rgba(0,0,0,.5); padding:20px;
            align-items:center; justify-content:center;">

    <div class="panel"
         style="width:100%; max-width:420px; margin:auto;">

        <h3>Hapus Menu</h3>

        <p>
            Yakin ingin menghapus menu
            <strong id="deleteMenuName"></strong>?
        </p>

        <div style="display:flex; justify-content:flex-end; gap:10px;">
            <button type="button" class="btn"
                    onclick="closeDeleteMenuModal()">
                Batal
            </button>

            <button type="button" id="confirmDeleteMenu"
                    class="btn"
                    style="background:#dc2626; color:white;">
                Ya, Hapus
            </button>
        </div>
    </div>
</div>

{{-- MODAL ATUR RESEP MENU --}}
<div id="recipeModal"
     style="display:none; position:fixed; inset:0; z-index:9999;
            background:rgba(0,0,0,.5); padding:20px;
            align-items:center; justify-content:center;">

    <div class="panel"
         style="width:100%; max-width:680px; max-height:90vh;
                overflow-y:auto; margin:0; display:flex; flex-direction:column; gap:16px;">

        <div style="display:flex; justify-content:space-between; align-items:flex-start; border-bottom:1px solid #e2e8f0; padding-bottom:12px;">
            <div>
                <h3 style="margin:0 0 4px; font-size:18px; font-weight:700; color:#1e293b;">Atur Resep Menu</h3>
                <div style="font-size:13px; color:#64748b; display:flex; gap:10px; align-items:center;">
                    <span>Menu: <strong id="recipeMenuName" style="color:#0f172a;">-</strong></span>
                    <span>•</span>
                    <span>Kode: <strong id="recipeMenuCode" style="color:#0f172a;">-</strong></span>
                </div>
            </div>
            <button type="button"
                    onclick="closeRecipeModal()"
                    style="background:none; border:none; font-size:24px; cursor:pointer; color:#94a3b8; line-height:1; padding:0 4px;"
                    aria-label="Tutup">
                &times;
            </button>
        </div>

        <div id="recipeAlert" style="display:none; padding:10px 14px; border-radius:6px; font-size:13px;"></div>

        {{-- FORM TAMBAH BAHAN BAKU --}}
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px;">
            <div style="font-size:13px; font-weight:600; color:#334155; margin-bottom:10px;">
                + Tambah Bahan Baku ke Resep
            </div>
            <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end;">
                <div style="flex:2; min-width:180px;">
                    <label for="recipeStockSelect" style="display:block; font-size:12px; font-weight:500; color:#475569; margin-bottom:4px;">
                        Pilih Bahan Baku (dari Stok Barang)
                    </label>
                    <select id="recipeStockSelect" onchange="onRecipeStockSelectChange()" style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <option value="">-- Pilih Bahan Baku --</option>
                    </select>
                </div>

                <div style="flex:1; min-width:130px;">
                    <label for="recipeQtyInput" style="display:block; font-size:12px; font-weight:500; color:#475569; margin-bottom:4px;">
                        Jumlah per Porsi
                    </label>
                    <div style="display:flex; align-items:center;">
                        <input id="recipeQtyInput"
                               type="number"
                               step="any"
                               min="0.001"
                               placeholder="Contoh: 1"
                               style="width:100%; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px 0 0 6px; font-size:13px;">
                        <span id="recipeUnitDisplay"
                              style="background:#e2e8f0; color:#475569; padding:8px 10px; border:1px solid #cbd5e1; border-left:none; border-radius:0 6px 6px 0; font-size:12px; font-weight:600; white-space:nowrap; min-width:48px; text-align:center;">
                            -
                        </span>
                    </div>
                </div>

                <div>
                    <button type="button"
                            class="btn btn-primary btn-compact"
                            onclick="addRecipeIngredient()"
                            style="padding:8px 16px; height:37px; font-size:13px;">
                        + Tambah
                    </button>
                </div>
            </div>
            <div style="font-size:11.5px; color:#64748b; margin-top:6px;">
                * Jumlah bahan baku yang ditentukan adalah kebutuhan untuk membuat 1 porsi menu. Satuan otomatis mengikuti data Stok Barang.
            </div>
        </div>

        {{-- DAFTAR BAHAN BAKU --}}
        <div>
            <div style="font-size:13.5px; font-weight:600; color:#334155; margin-bottom:8px;">
                Daftar Bahan Baku Yang Digunakan
            </div>
            <div style="overflow-x:auto; border:1px solid #e2e8f0; border-radius:8px;">
                <table style="width:100%; margin:0; font-size:13px;">
                    <thead style="background:#f8fafc;">
                        <tr>
                            <th style="width:44px; text-align:center;">No</th>
                            <th>Bahan Baku</th>
                            <th style="width:150px; text-align:center;">Jumlah per Porsi</th>
                            <th style="width:90px; text-align:center;">Satuan</th>
                            <th style="width:70px; text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="recipeTableBody">
                        <tr>
                            <td colspan="5" style="text-align:center; padding:16px; color:#64748b;">
                                Memuat data resep...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid #e2e8f0; padding-top:14px; margin-top:4px;">
            <div style="font-size:12px; color:#64748b;">
                * Resep ini tidak langsung memotong stok barang saat disimpan.
            </div>
            <div style="display:flex; gap:10px;">
                <button type="button" class="btn" onclick="closeRecipeModal()">
                    Batal
                </button>
                <button type="button" class="btn btn-primary" id="btnSaveRecipe" onclick="saveRecipe()" disabled>
                    Simpan Resep
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Kartu & header */
.menu-page .menu-card{padding:0 0 12px;border:0;border-radius:14px;background:#fff;box-shadow:0 1px 2px rgba(20,50,35,.06),0 12px 32px rgba(20,50,35,.06)}
.menu-page .menu-header{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;padding:16px 20px}
.menu-header-left{display:flex;align-items:center;gap:20px;flex-wrap:wrap}
.menu-page .menu-header-left h3{margin:0;padding:0;border:0;font-size:16px;font-weight:800;color:#17231c}
.category-filter-wrap{display:inline-flex;align-items:center;gap:8px}
.category-filter-wrap .filter-label{margin:0;font-size:13px;font-weight:500;color:#617068;white-space:nowrap}
.category-filter-select{min-width:170px;height:36px;padding:0 10px;border:1px solid #cfded5;border-radius:8px;background:#fff;color:#17231c;font-family:inherit;font-size:13px;cursor:pointer}
.category-filter-select:focus{outline:2px solid rgba(31,92,58,.35);outline-offset:1px}
.menu-page .menu-header > .btn{display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 14px;border:0;border-radius:8px;background:#1f5c3a;color:#fff;font-size:13px;font-weight:700}
.menu-header > .btn svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}
#menuMessage:not(:empty){margin:0 20px 12px}

/* Tabel: tiap baris memakai kolom yang sama */
.menu-page .menu-table{display:block;width:100%;min-width:800px;margin:0;border:0;border-collapse:collapse;font-size:13px}
.menu-table colgroup{display:none}
.menu-page .menu-table thead,.menu-page .menu-table tbody{display:block}
.menu-page .menu-table tr{display:grid;grid-template-columns:40px 92px 170px 96px 96px 172px;justify-content:space-between;align-items:center;column-gap:8px;background:transparent}
.menu-page .menu-table th,.menu-page .menu-table td{display:block;min-width:0;padding:0;border:0;background:transparent;text-align:center}
.menu-page .menu-table thead tr{height:42px;margin:0 12px 4px;padding:0 28px;border-radius:10px;background:#eef6f1;box-shadow:inset 0 0 0 1px #bfdacb}
.menu-page .menu-table th{color:#12452a;font-size:14px;font-weight:800;text-transform:none;letter-spacing:0;white-space:nowrap}
.menu-page .menu-table tbody tr{min-height:58px;padding:0 40px}
.menu-page .menu-table tbody tr + tr{border-top:1px solid #edf1ee}
.menu-page .menu-table th.col-nama,.menu-page .menu-table td.col-nama{text-align:left}
.menu-page .menu-table td.col-foto img{display:block;width:40px;height:40px;margin:0 auto;border:0;border-radius:10px;object-fit:cover;background:#eef3ef}
.menu-page .menu-table td.col-kode{overflow:hidden;color:#617068;white-space:nowrap;text-overflow:ellipsis}
.menu-page .menu-table td.col-nama{color:#17231c;font-weight:700;line-height:1.4;overflow-wrap:break-word}
.menu-page .menu-table td.col-kategori > *{display:inline-block;padding:4px 10px;border-radius:20px;background:#e4f1e9;color:#1f5c3a;font-size:11px;font-weight:700;white-space:nowrap}
.menu-page .menu-table td.col-kategori[data-kategori="minuman"] > *{background:#e3eefb;color:#1b4f8a}
.menu-page .menu-table td.col-kategori[data-kategori="camilan"] > *{background:#f8ecdf;color:#804812}
.menu-page .menu-table td.col-harga{color:#1f5c3a;font-weight:800;white-space:nowrap}
/* Baris "Memuat data" / kosong */
.menu-page .menu-table tbody tr > td[colspan]{grid-column:1 / -1;padding:20px;text-align:center}

/* Tombol aksi */
.menu-page .menu-table td.col-aksi,.menu-page .menu-table .row-actions{display:flex;justify-content:flex-end;align-items:center;flex-wrap:nowrap;gap:8px;white-space:nowrap}
.menu-page .menu-table .col-aksi button{display:inline-flex;flex:none;align-items:center;justify-content:center;width:34px;height:34px;margin:0;padding:0;border:1px solid #d8e0db;border-radius:8px;background:#fff;color:#26332c;font-family:inherit;font-size:0;cursor:pointer}
.menu-page .menu-table .col-aksi button:hover{background:#f4f7f5;border-color:#b9c8bf}
.menu-page .menu-table .col-aksi button.btn-recipe{width:88px;color:#4b5a52;font-size:12px;font-weight:700}
/* Ubah & Hapus tampil sebagai ikon (SVG dipasang oleh skrip di bawah) */
.menu-page #menuBody button.pg-ikon{display:inline-flex !important;flex:none;align-items:center;justify-content:center;width:34px !important;height:34px !important;padding:0 !important;border:1px solid #d8e0db;border-radius:8px;background:#fff;color:#26332c !important;font-size:0 !important;cursor:pointer}
.menu-page #menuBody button.pg-ikon::before{content:none !important}
.menu-page #menuBody button.pg-ikon svg{display:block !important;width:16px !important;height:16px !important;fill:none !important;stroke:currentColor !important;stroke-width:2 !important;stroke-linecap:round;stroke-linejoin:round;opacity:1 !important;visibility:visible !important;pointer-events:none}
.menu-page #menuBody button.pg-ikon.pg-hapus{color:#aa2e24 !important}
.menu-page #menuBody button.pg-ikon.pg-hapus:hover{background:#fff5f4;border-color:#f3d5d1}

#btnSaveRecipe:disabled{opacity:.55;cursor:not-allowed;background:#94a3b8 !important;border-color:#94a3b8 !important}

@media (max-width:640px){
  .menu-header-left{width:100%;justify-content:space-between}
  .category-filter-wrap{flex:1;justify-content:flex-end}
  .category-filter-select{min-width:140px}
}
</style>

<script>
// Ikon tombol aksi + warna badge kategori, diterapkan setiap tabel digambar ulang
(function () {
    const body = document.getElementById('menuBody');
    if (!body) return;

    const ikon = {
        ubah:  'M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4',
        hapus: 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13'
    };

    function hias() {
        body.querySelectorAll('td.col-kategori').forEach(td => {
            td.dataset.kategori = td.textContent.trim().toLowerCase();
        });

        body.querySelectorAll('button').forEach(btn => {
            const label = btn.textContent.trim();
            const jenis = label.toLowerCase();
            if (!ikon[jenis]) return; // tombol lain, atau sudah berikon

            btn.classList.add('pg-ikon', 'pg-' + jenis);
            btn.title = label;
            btn.setAttribute('aria-label', label);
            btn.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" aria-hidden="true"><path d="' + ikon[jenis] + '"/></svg>';
        });
    }

    new MutationObserver(hias).observe(body, { childList: true, subtree: true });
    hias();
})();
</script>

@endsection