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

        <div id="menuMessage" role="status" aria-live="polite"></div>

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
            background:rgba(22,40,30,.48); padding:20px;
            align-items:center; justify-content:center;">

    <div class="mm-box" role="dialog" aria-modal="true" aria-labelledby="menuModalTitle">

        <div class="mm-head">
            <h3 id="menuModalTitle">Tambah Menu</h3>
            <div class="mm-sub" id="menuModalSub">Tambahkan menu baru ke daftar.</div>
            <button type="button" class="mm-close" onclick="closeMenuModal()" aria-label="Tutup">&times;</button>
        </div>

        <form id="menuForm" onsubmit="saveMenu(event)">
            <div class="mm-row">
                <div>
                    <label for="mCode">Kode Menu</label>
                    <div class="mm-input">
                        <span class="mm-ikon" aria-hidden="true">#</span>
                        <input id="mCode" type="text" maxlength="30" placeholder="Contoh: MNU-001" required>
                    </div>
                </div>
                <div>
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
            </div>

            <div>
                <label for="mName">Nama Menu</label>
                <div class="mm-input">
                    <span class="mm-ikon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M7 3v18M4 3v5a3 3 0 0 0 6 0V3M18 21V3c-2.5 1.5-3.5 4.5-3.5 9H18"/></svg>
                    </span>
                    <input id="mName" type="text" maxlength="20" placeholder="Contoh: Nasi Goreng" required>
                </div>
            </div>

            <div>
                <label for="mPrice">Harga (Rp)</label>
                <div class="mm-input">
                    <span class="mm-rp" aria-hidden="true">Rp</span>
                    <input id="mPrice" type="number" min="1" step="1" placeholder="15000" required>
                </div>
            </div>

            <div>
                <label for="mDescription">Deskripsi</label>
                <textarea id="mDescription" maxlength="200" placeholder="Contoh: Gurame goreng dengan sambal pedas"></textarea>
            </div>

            <div>
                <label for="mImage">Foto Menu</label>
                <div class="mm-foto">
                    <div class="mm-thumb">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/></svg>
                        <img id="mImagePreview" src="" alt="Preview foto menu" style="display:none;">
                    </div>
                    <div class="mm-foto-teks">
                        <strong id="mFotoNama">Belum ada foto</strong>
                        <small>Format JPG, PNG, atau WEBP</small>
                    </div>
                    <label class="mm-pilih">
                        <span id="mFotoTombol">Pilih File</span>
                        <input id="mImage" type="file" accept="image/jpeg,image/png,image/webp">
                    </label>
                </div>
            </div>

            <div class="mm-foot">
                <button type="button" class="mm-btn" onclick="closeMenuModal()">Batal</button>
                <button type="submit" class="mm-btn mm-btn-utama" id="mSaveBtn">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL HAPUS MENU --}}
<div id="deleteMenuModal"
     style="display:none; position:fixed; inset:0; z-index:10000;
            background:rgba(22,40,30,.48); padding:20px;
            align-items:center; justify-content:center;">

    <div class="mm-box mm-box-hapus" role="dialog" aria-modal="true" aria-labelledby="hapusJudul">

        <div class="mm-head">
            <h3 id="hapusJudul">Hapus Menu</h3>
            <div class="mm-sub" id="deleteMenuSub"></div>
            <button type="button" class="mm-close" onclick="closeDeleteMenuModal()" aria-label="Tutup">&times;</button>
        </div>

        <p class="mm-tanya">
            Yakin ingin menghapus menu <strong id="deleteMenuName"></strong>?<br>
            Tindakan ini tidak bisa dibatalkan.
        </p>

        <div class="mm-dua">
            <button type="button" class="mm-btn" onclick="closeDeleteMenuModal()">Batal</button>
            <button type="button" class="mm-btn mm-btn-hapus" id="confirmDeleteMenu">Ya, Hapus</button>
        </div>
    </div>
</div>

{{-- MODAL ATUR RESEP MENU --}}
<div id="recipeModal"
     style="display:none; position:fixed; inset:0; z-index:9999;
            background:rgba(0,0,0,.5); padding:20px;
            align-items:center; justify-content:center;">

    <div class="rm-box" role="dialog" aria-modal="true" aria-labelledby="rmTitle">

        <div class="rm-head">
            <h3 id="rmTitle">Atur Resep Menu</h3>
            <div class="rm-sub">
                Menu: <span id="recipeMenuName">-</span> &nbsp;•&nbsp; Kode: <span id="recipeMenuCode">-</span>
            </div>
            <button type="button" class="rm-close" onclick="closeRecipeModal()" aria-label="Tutup">&times;</button>
        </div>

        <div id="recipeAlert" style="display:none; padding:8px 12px; border-radius:8px; font-size:13px;"></div>

        {{-- FORM TAMBAH BAHAN BAKU --}}
        <div class="rm-form">
            <div>
                <label for="recipeStockSelect">Bahan baku</label>
                <select id="recipeStockSelect" onchange="onRecipeStockSelectChange()">
                    <option value="">-- Pilih Bahan Baku --</option>
                </select>
            </div>
            <div>
                <label for="recipeQtyInput">Jumlah per porsi</label>
                <div class="rm-qty">
                    <input id="recipeQtyInput" type="number" step="any" min="0.001" placeholder="Contoh: 1">
                    <span id="recipeUnitDisplay">-</span>
                </div>
            </div>
            <button type="button" class="rm-btn rm-btn-utama" onclick="addRecipeIngredient()">+ Tambah</button>
        </div>

        {{-- DAFTAR BAHAN BAKU --}}
        <div class="rm-list">
            <table class="rm-table">
                <colgroup>
                    <col style="width:44px"><col><col style="width:90px"><col style="width:80px"><col style="width:56px">
                </colgroup>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Bahan Baku</th>
                        <th>Jumlah</th>
                        <th>Satuan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="recipeTableBody">
                    <tr>
                        <td colspan="5">Memuat data resep...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="rm-foot">
            <button type="button" class="rm-btn" onclick="closeRecipeModal()">Batal</button>
            <button type="button" class="rm-btn rm-btn-utama" id="btnSaveRecipe" onclick="saveRecipe()" disabled>Simpan Resep</button>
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
.category-filter-select{min-width:170px;height:40px;padding:0 10px;border:1px solid #cfded5;border-radius:8px;background:#fff;color:#17231c;font-family:inherit;font-size:13px;cursor:pointer}
.category-filter-select:focus{outline:2px solid rgba(31,92,58,.35);outline-offset:1px}
.menu-page .menu-header > .btn{display:inline-flex;align-items:center;gap:6px;height:40px;padding:0 14px;border:0;border-radius:8px;background:#1f5c3a;color:#fff;font-size:13px;font-weight:700}
.menu-header > .btn svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}
/* Pemberitahuan: melayang di kanan atas, tidak mendorong tabel */
#menuMessage{position:fixed !important;top:20px;right:24px;z-index:10050;display:flex !important;align-items:center;gap:10px;box-sizing:border-box;max-width:min(380px,calc(100vw - 32px));margin:0 !important;padding:12px 16px 12px 12px !important;border:1px solid #d9e2db;border-radius:12px;background:#fff;box-shadow:0 10px 30px rgba(15,40,28,.16);color:#17211b;font-size:13px;font-weight:600;line-height:1.4;opacity:0;visibility:hidden;transform:translateY(-8px);pointer-events:none;transition:opacity .2s,transform .2s,visibility .2s}
#menuMessage[data-tampil]{opacity:1;visibility:visible;transform:none}
#menuMessage::before{content:"✓";display:flex;flex:none;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#2f7d50;color:#fff;font-size:13px;font-weight:800}
#menuMessage[data-jenis="gagal"]{border-color:#f0c4bf}
#menuMessage[data-jenis="gagal"]::before{content:"!";background:#c62828}
#menuMessage > *{margin:0 !important;padding:0 !important;border:0 !important;background:transparent !important;color:inherit !important;font-size:inherit !important}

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

/* Modal Tambah / Ubah / Hapus Menu */
.mm-box{box-sizing:border-box;position:relative;width:100%;max-width:560px;max-height:94vh;overflow-y:auto;padding:24px 28px 22px;border-radius:18px;background:#fff;box-shadow:0 24px 60px rgba(10,30,20,.28);color:#17211b;font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;text-align:left}
.mm-box *{box-sizing:border-box}
.mm-box .mm-head{position:relative;padding:0 32px;text-align:center}
.mm-box .mm-head h3{margin:0;padding:0;border:0;color:#1f5c3a;font-size:22px;font-weight:800;line-height:1.3}
.mm-box .mm-sub{margin-top:2px;color:#6b756f;font-size:13px}
.mm-box .mm-close{position:absolute;top:-2px;right:-4px;width:30px;height:30px;padding:0;border:0;background:transparent;color:#4b5750;font-size:22px;line-height:1;cursor:pointer}
#menuModal .mm-head{padding-bottom:16px;border-bottom:1px solid #edf1ee}
#menuForm{display:flex;flex-direction:column;gap:16px;margin:0;padding-top:18px}
#menuForm .mm-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
#menuForm label:not(.mm-pilih){display:block;margin:0 0 5px;color:#17211b;font-size:13px;font-weight:700}
#menuForm .mm-input,#menuForm select,#menuForm textarea{width:100%;margin:0;border:1px solid #e0e6e2;border-radius:10px;background-color:#fff;color:#17211b;font-family:inherit;font-size:14px}
#menuForm .mm-input{display:flex;align-items:center;height:44px;padding:0 14px}
#menuForm .mm-input input{flex:1;width:100%;min-width:0;height:100%;margin:0;padding:0;border:0;border-radius:0;outline:0;box-shadow:none;background:transparent;color:inherit;font-family:inherit;font-size:14px}
#menuForm .mm-ikon{display:flex;justify-content:center;width:18px;margin-right:12px;color:#8a958e;font-size:18px}
#menuForm .mm-ikon svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
#menuForm .mm-rp{align-self:center;margin-right:12px;padding-right:11px;border-right:1px solid #e0e6e2;color:#56625a;font-size:13px;font-weight:700;line-height:18px}
#menuForm select{height:44px;padding:0 36px 0 18px;-webkit-appearance:none;appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none' stroke='%2317211b' stroke-width='1.6'%3E%3Cpath d='M1 1l5 5 5-5'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 16px center;cursor:pointer}
#menuForm textarea{display:block;height:72px;padding:12px 14px;resize:none}
#menuForm .mm-input:focus-within,#menuForm select:focus,#menuForm textarea:focus{outline:0;border-color:#2f7d50;box-shadow:0 0 0 3px rgba(47,125,80,.18)}
#menuForm .mm-foto{display:flex;align-items:center;gap:14px;padding:12px 14px;border:1px dashed #c3d0c7;border-radius:12px;background:#f8faf8}
#menuForm .mm-thumb{position:relative;display:flex;flex:none;align-items:center;justify-content:center;width:56px;height:56px;overflow:hidden;border-radius:10px;background:#e6efe9;color:#7d9c8a}
#menuForm .mm-thumb svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:2}
#menuForm #mImagePreview{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
#menuForm .mm-foto-teks{display:flex;flex:1;flex-direction:column;min-width:0}
#menuForm .mm-foto-teks strong{overflow:hidden;font-size:14px;white-space:nowrap;text-overflow:ellipsis}
#menuForm .mm-foto-teks small{color:#6b756f;font-size:12px}
#menuForm .mm-pilih{position:relative;display:flex;flex:none;align-items:center;height:36px;margin:0;padding:0 16px;border:1px solid #dce3de;border-radius:9px;background:#fff;color:#17211b;font-size:13px;font-weight:700;cursor:pointer}
#menuForm .mm-pilih:focus-within{box-shadow:0 0 0 3px rgba(47,125,80,.25)}
#menuForm .mm-pilih input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;font-size:0}
#menuForm .mm-foot{display:flex;justify-content:flex-end;gap:10px;margin-top:2px;padding-top:16px;border-top:1px solid #edf1ee}
.mm-box .mm-btn{height:42px;margin:0;padding:0 22px;border:1px solid #dce3de;border-radius:10px;background:#fff;color:#17211b;font-family:inherit;font-size:14px;font-weight:700;white-space:nowrap;cursor:pointer}
.mm-box .mm-btn-utama{padding:0 24px;border-color:#1f5c3a;background:#1f5c3a;color:#fff}
.mm-box .mm-btn:disabled{opacity:.6;cursor:not-allowed}
.mm-box.mm-box-hapus{max-width:440px;padding:24px 28px 28px}
.mm-box .mm-tanya{margin:28px 0;color:#56625a;font-size:14px;line-height:1.6;text-align:center}
.mm-box .mm-tanya strong{color:#17211b}
.mm-box .mm-dua{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.mm-box .mm-dua .mm-btn{height:52px}
.mm-box .mm-btn-hapus{border-color:#c62828;background:#c62828;color:#fff}
@media (max-width:520px){ #menuForm .mm-row{grid-template-columns:1fr} .mm-box{padding:20px 16px} }

/* Modal Atur Resep */
#recipeModal .rm-foot{display:flex;justify-content:flex-end;gap:12px;padding-top:4px}
#recipeModal .rm-box{box-sizing:border-box;display:flex;flex-direction:column;gap:20px;width:100%;max-width:700px;max-height:90vh;overflow-y:auto;padding:28px 36px;border-radius:14px;background:#fff;color:#17211b;font-family:'Plus Jakarta Sans',sans-serif;font-size:13px}
#recipeModal .rm-box > *{flex:none}
#recipeModal .rm-head{position:relative;padding:0 32px 18px;border-bottom:1px solid #e2e9e4;text-align:center}
#recipeModal .rm-head h3{margin:0 0 4px;padding:0;border:0;color:#1f5c3a;font-size:21px;font-weight:700}
#recipeModal .rm-sub{color:#4b5750}
#recipeModal .rm-sub span{font-weight:400}
#recipeModal .rm-close{position:absolute;top:-4px;right:-6px;width:32px;height:32px;padding:0;border:0;background:transparent;color:#56625a;font-size:24px;line-height:1;cursor:pointer}
#recipeModal .rm-form{display:grid;grid-template-columns:minmax(0,1fr) 170px auto;gap:14px;align-items:end}
#recipeModal .rm-form label{display:block;margin:0 0 6px;color:#17211b;font-size:13px;font-weight:600}
#recipeModal .rm-form select,#recipeModal .rm-form input{box-sizing:border-box;width:100%;min-width:0;height:40px;margin:0;padding:0 12px;border:1px solid #c3d0c7;border-radius:8px;background-color:#fff;color:#17211b;font-family:inherit;font-size:13px}
#recipeModal .rm-qty{display:flex}
#recipeModal .rm-qty input{border-radius:8px 0 0 8px}
#recipeModal #recipeUnitDisplay{display:flex;align-items:center;justify-content:center;min-width:48px;height:40px;box-sizing:border-box;padding:0 8px;border:1px solid #c3d0c7;border-left:0;border-radius:0 8px 8px 0;background:#f1f5f2;color:#4b5750;font-size:12px;white-space:nowrap}
#recipeModal .rm-btn{box-sizing:border-box;height:40px;margin:0;padding:0 16px;border:1px solid #c3d0c7;border-radius:8px;background:#fff;color:#17211b;font-family:inherit;font-size:13px;font-weight:600;white-space:nowrap;cursor:pointer}
#recipeModal .rm-btn-utama{border-color:#1f5c3a;background:#1f5c3a;color:#fff}
#recipeModal #btnSaveRecipe:disabled{opacity:.5;cursor:not-allowed}
#recipeModal .rm-list{overflow-x:auto}
#recipeModal .rm-table{width:100%;min-width:420px;margin:0;border:0;border-collapse:collapse;table-layout:fixed;font-size:13px}
#recipeModal .rm-table th{height:40px;padding:0 6px !important;border:0;background:#e8efea;color:#17211b;font-size:13px;font-weight:700;text-align:center !important;text-transform:none;letter-spacing:0}
#recipeModal .rm-table th:first-child{border-radius:8px 0 0 8px}
#recipeModal .rm-table th:last-child{border-radius:0 8px 8px 0}
#recipeModal .rm-table td{height:50px;padding:0 6px !important;border:0;border-bottom:1px solid #e2e9e4;font-size:13px;text-align:center !important;vertical-align:middle;overflow-wrap:break-word}
#recipeModal .rm-table th:nth-child(2),#recipeModal .rm-table td:nth-child(2):not([colspan]){text-align:left !important}
#recipeModal .rm-table td[colspan]{height:auto;padding:32px 12px !important;line-height:1.8}
#recipeModal .rm-table input{box-sizing:border-box;width:100%;height:30px;padding:0 6px;text-align:center}
#recipeModal .rm-table button.rm-hapus{display:inline-flex !important;align-items:center;justify-content:center;width:28px !important;height:28px !important;margin:0 !important;padding:0 !important;border:1px solid #f0b4ae !important;border-radius:8px;background:#fff !important;color:#b42318 !important;font-size:0 !important;cursor:pointer}
#recipeModal .rm-table button.rm-hapus svg{width:16px;height:16px;pointer-events:none}

@media (max-width:640px){
  .menu-header-left{width:100%;justify-content:space-between}
  .category-filter-wrap{flex:1;justify-content:flex-end}
  .category-filter-select{min-width:140px}
  #recipeModal .rm-box{padding:18px 16px}
  #recipeModal .rm-form{grid-template-columns:1fr}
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

<script>
// Tombol hapus bahan di tabel resep tampil sebagai ikon tempat sampah
(function () {
    const body = document.getElementById('recipeTableBody');
    if (!body) return;

    const svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/></svg>';

    function hias() {
        body.querySelectorAll('td:last-child button:not(.rm-hapus)').forEach(btn => {
            btn.classList.add('rm-hapus');
            btn.title = 'Hapus';
            btn.setAttribute('aria-label', 'Hapus');
            btn.innerHTML = svg;
        });
    }

    new MutationObserver(hias).observe(body, { childList: true, subtree: true });
    hias();
})();
</script>

<script>
// Judul, keterangan, dan kotak foto pada modal Tambah / Ubah / Hapus
(function () {
    const el = id => document.getElementById(id);
    const modal = el('menuModal'), hapus = el('deleteMenuModal'), preview = el('mImagePreview');
    const terbuka = m => m.style.display !== 'none';

    function foto() {
        const file = el('mImage').files[0];
        const ada = preview.style.display !== 'none' && !!preview.getAttribute('src');
        el('mFotoNama').textContent = file ? file.name : (ada ? 'Foto saat ini' : 'Belum ada foto');
    }

    let sebelumnya = false;
    new MutationObserver(() => {
        const buka = terbuka(modal);
        if (buka && !sebelumnya) {
            const ubah = /edit|ubah/i.test(el('menuModalTitle').textContent);
            el('menuModalTitle').textContent = ubah ? 'Ubah Menu' : 'Tambah Menu';
            el('menuModalSub').textContent = ubah
                ? 'Menu: ' + el('mName').value + ' • Kode: ' + el('mCode').value
                : 'Tambahkan menu baru ke daftar.';
            el('mSaveBtn').textContent = ubah ? 'Simpan Perubahan' : 'Simpan';
            el('mFotoTombol').textContent = ubah ? 'Ganti Foto' : 'Pilih File';
            foto();
        }
        sebelumnya = buka;
    }).observe(modal, { attributes: true, attributeFilter: ['style'] });

    new MutationObserver(foto).observe(preview, { attributes: true, attributeFilter: ['src', 'style'] });
    el('mImage').addEventListener('change', foto);

    // Kode menu pada modal hapus diambil dari baris tabel
    function subHapus() {
        if (!terbuka(hapus)) return;
        const nama = el('deleteMenuName').textContent.trim();
        const baris = [...document.querySelectorAll('#menuBody tr')].find(tr => {
            const td = tr.querySelector('.col-nama');
            return td && td.textContent.trim() === nama;
        });
        const kode = baris && baris.querySelector('.col-kode');
        el('deleteMenuSub').textContent = 'Menu: ' + nama + (kode ? ' • Kode: ' + kode.textContent.trim() : '');
    }
    new MutationObserver(subHapus).observe(hapus, { attributes: true, attributeFilter: ['style'] });
})();
</script>

<script>
// Tampilkan pemberitahuan sebentar lalu sembunyikan sendiri
(function () {
    const pesan = document.getElementById('menuMessage');
    if (!pesan) return;
    let waktu;

    new MutationObserver(() => {
        clearTimeout(waktu);
        const teks = pesan.textContent.trim();
        if (!teks) { pesan.removeAttribute('data-tampil'); return; }

        const berhasil = /berhasil|sukses/i.test(teks);
        pesan.dataset.jenis = berhasil ? 'berhasil' : 'gagal';
        pesan.setAttribute('data-tampil', '');
        waktu = setTimeout(() => pesan.removeAttribute('data-tampil'), berhasil ? 3000 : 6000);
    }).observe(pesan, { childList: true, subtree: true, characterData: true });
})();
</script>

@endsection