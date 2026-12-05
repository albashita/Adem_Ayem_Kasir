@extends('layouts.app')

@section('title', 'Profil Saya - Adem Ayem')
@section('page-title', 'Profil Saya')

@section('content')
<style>
    .pf-grid { display:flex; flex-wrap:wrap; gap:20px; align-items:stretch; }
    .pf-side {
        flex:1 1 240px; box-sizing:border-box; padding:32px 24px;
        display:flex; flex-direction:column; align-items:center; justify-content:center; gap:14px;
        background:#1f5c3a; color:#fff; border-radius:16px; border-bottom:6px solid #b8892e;
        text-align:center;
    }
    .pf-avatar {
        width:128px; height:128px; border-radius:50%; box-sizing:border-box;
        display:flex; align-items:center; justify-content:center;
        background:#2f7d50; border:3px solid #b8892e;
    }
    .pf-avatar svg { width:60px; height:60px; }
    .pf-name { margin:0; font-size:28px; color:#fff; overflow-wrap:anywhere; }
    .pf-role {
        padding:4px 12px; border-radius:99px; font-size:13px; font-weight:600;
        background:#f5ecd9; color:#6b4a12;
    }
    .pf-detail {
        flex:999 1 340px; min-width:0; box-sizing:border-box; padding:32px;
        display:flex; flex-direction:column;
        background:#fff; border:1px solid #d9e2db; border-radius:16px;
    }
    .pf-detail h3 { margin:0 0 16px; font-size:18px; }
    .pf-row {
        display:flex; justify-content:space-between; gap:16px;
        padding:14px 0; border-top:1px solid #e5ece7;
    }
    .pf-row span { color:#56625a; }
    .pf-row strong { font-weight:600; text-align:right; overflow-wrap:anywhere; }
    .pf-edit { align-self:flex-end; margin-top:24px; }
    /* Modal Ubah Profil: panel samping */
    #profileModal .modal-box {
        display:flex; flex-wrap:wrap; box-sizing:border-box; padding:0; text-align:left;
        width:calc(100% - 32px); max-width:700px; max-height:calc(100vh - 32px);
        overflow-y:auto; border:0; border-radius:16px;
    }
    #profileModal .pf-modal-side {
        flex:1 1 180px; box-sizing:border-box; padding:24px 16px;
        display:flex; flex-direction:column; align-items:center; justify-content:center; gap:12px;
        background:#1f5c3a; color:#fff; border-right:5px solid #b8892e; text-align:center;
    }
    #profileModal .pf-modal-side .pf-avatar { width:96px; height:96px; }
    #profileModal .pf-modal-side svg { width:46px; height:46px; }
    #profileModal .pf-modal-side strong { font-size:18px; overflow-wrap:anywhere; }
    #profileModal .pf-modal-body { flex:999 1 320px; min-width:0; box-sizing:border-box; padding:24px 28px; }
    #profileModal h3 { margin:0 0 16px; text-align:left; font-size:20px; color:#1f5c3a; }
    #profileModal .field { margin-bottom:10px; }
    #profileModal .field input { min-width:0; width:100%; box-sizing:border-box; }
    #profileModal .profile-actions {
        display:flex; flex-wrap:wrap; justify-content:flex-end; gap:12px; margin-top:16px;
    }
    #profileModal .profile-actions .btn { flex:0 0 auto; width:auto; min-width:120px; margin:0; }
    /* Ukuran ringkas */
    .pf-grid { gap:16px; }
    .pf-side { flex:1 1 200px; padding:24px 16px; gap:10px; }
    .pf-side .pf-avatar { width:88px; height:88px; }
    .pf-side .pf-avatar svg { width:42px; height:42px; }
    .pf-name { font-size:20px; }
    .pf-detail { padding:20px 24px; font-size:14px; }
    .pf-detail h3 { margin-bottom:10px; font-size:16px; }
    .pf-row { padding:10px 0; }
    .pf-edit { margin-top:14px; }
    #profileModal .modal-box { max-width:620px; }
    #profileModal .pf-modal-side { flex-basis:150px; }
    #profileModal .pf-modal-body { padding:18px 22px; font-size:13px; }
    #profileModal .field { margin-bottom:8px; }
    #profileModal .field input { height:38px; padding-top:0; padding-bottom:0; font-size:13px; }
    /* Pemberitahuan: melayang di kanan atas, sama dengan halaman lain */
    #profileMsg { position:fixed !important; top:20px; right:24px; z-index:10050; display:flex !important; align-items:center; gap:10px; box-sizing:border-box; max-width:min(380px,calc(100vw - 32px)); margin:0 !important; padding:12px 16px 12px 12px !important; border:1px solid #d9e2db; border-radius:12px; background:#fff; box-shadow:0 10px 30px rgba(15,40,28,.16); color:#17211b !important; font-size:13px; font-weight:600; line-height:1.4; text-align:left; opacity:0; visibility:hidden; transform:translateY(-8px); pointer-events:none; transition:opacity .2s,transform .2s,visibility .2s; }
    #profileMsg[data-tampil] { opacity:1; visibility:visible; transform:none; }
    #profileMsg::before { content:"✓"; display:flex; flex:none; align-items:center; justify-content:center; width:24px; height:24px; border-radius:50%; background:#2f7d50; color:#fff; font-size:13px; font-weight:800; }
    #profileMsg[data-jenis="gagal"] { border-color:#f0c4bf; }
    #profileMsg[data-jenis="gagal"]::before { content:"!"; background:#c62828; }
</style>

<div class="pf-grid">

    <section class="pf-side">
        <div class="pf-avatar">
            <svg viewBox="0 0 24 24" fill="none"
                stroke="#F2CF74" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="8" r="4"/>
                <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/>
            </svg>
        </div>

        <h2 class="pf-name" id="heroName">{{ auth()->user()->name }}</h2>
        <span class="pf-role">{{ auth()->user()->role }}</span>
    </section>

    <section class="pf-detail">
        <div id="profileView">
            <h3>Detail Akun</h3>

            <div class="pf-row">
                <span>Nama</span>
                <strong id="detailName">{{ auth()->user()->name }}</strong>
            </div>
            <div class="pf-row">
                <span>Username</span>
                <strong>{{ auth()->user()->username }}</strong>
            </div>
            <div class="pf-row">
                <span>Peran</span>
                <strong>{{ auth()->user()->role }}</strong>
            </div>
            <div class="pf-row">
                <span>Password</span>
                <strong>••••••••</strong>
            </div>
        </div>

        <div class="error-msg" id="profileMsg" role="status" aria-live="polite"></div>

        <button type="button" class="btn btn-primary btn-compact pf-edit"
                onclick="editProfile(true)">
            Ubah Profil
        </button>
    </section>
</div>

<script>
    // Tampilkan pemberitahuan sebentar lalu sembunyikan sendiri
    (function () {
        const pesan = document.getElementById('profileMsg');
        let waktu;
        new MutationObserver(function () {
            clearTimeout(waktu);
            const teks = pesan.textContent.trim();
            if (!teks) { pesan.removeAttribute('data-tampil'); return; }
            const berhasil = /berhasil|sukses|diperbarui|disimpan/i.test(teks) && !/gagal|tidak/i.test(teks);
            pesan.dataset.jenis = berhasil ? 'berhasil' : 'gagal';
            pesan.setAttribute('data-tampil', '');
            waktu = setTimeout(function () { pesan.removeAttribute('data-tampil'); }, berhasil ? 3000 : 6000);
        }).observe(pesan, { childList: true, characterData: true, subtree: true });
    })();
</script>

<script>
    // Samakan nama di "Detail Akun" jika nama di panel kiri diperbarui tanpa reload
    (function () {
        const hero = document.getElementById('heroName');
        new MutationObserver(function () {
            document.getElementById('detailName').textContent = hero.textContent;
            const modalName = document.getElementById('modalName');
            if (modalName) modalName.textContent = hero.textContent;
        }).observe(hero, { childList: true, characterData: true, subtree: true });
    })();
</script>

{{-- Modal Ubah Profil (memakai class modal-overlay / modal-box yang sudah ada di app.css) --}}
<div class="modal-overlay" id="profileModal" style="display:none;"
     onclick="if (event.target === this) editProfile(false)">
    <div class="modal-box">
        <div class="pf-modal-side">
            <div class="pf-avatar">
                <svg viewBox="0 0 24 24" fill="none"
                    stroke="#F2CF74" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/>
                </svg>
            </div>
            <strong id="modalName">{{ auth()->user()->name }}</strong>
        </div>

        <div class="pf-modal-body">
        <h3>Ubah Profil</h3>

        <div class="field">
            <label>Nama</label>
            <input id="myName">
        </div>

        <div class="field">
            <label>Username</label>
            <input id="myUser">
        </div>
        @foreach ([
            ['myOldPass',     'Password Lama (wajib jika ganti password)', 'Password saat ini'],
            ['myPass',        'Password Baru',                  'Biarkan kosong jika tidak diubah'],
            ['myPassConfirm', 'Konfirmasi Password Baru',                  'Ulangi password baru'],
        ] as [$id, $label, $placeholder])
        <div class="field">
            <label>{{ $label }}</label>
            <div style="display:flex;gap:10px;align-items:center;">
                <input id="{{ $id }}" type="password"
                       placeholder="{{ $placeholder }}" style="flex:1;">
                <button type="button" class="eye-btn"
                        onclick="togglePw('{{ $id }}', this)"
                        aria-label="Tampilkan password">
                    <svg class="ic-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg class="ic-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17.9 17.9A10.9 10.9 0 0 1 12 19C5.6 19 2 12 2 12a18.5 18.5 0 0 1 4.1-5.1"/>
                        <path d="M9.9 5.2A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a18.6 18.6 0 0 1-2.2 3.2"/>
                        <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
                        <path d="M1 1l22 22"/>
                    </svg>
                </button>
            </div>
        </div>
        @endforeach

        <div class="error-msg" id="modalMsg"></div>

        <div class="profile-actions">
            <button type="button" class="btn btn-outline btn-compact"
                    onclick="editProfile(false)">
                Batal
            </button>
            <button type="button" class="btn btn-primary btn-compact"
                    onclick="saveProfile()">
                Simpan
            </button>
        </div>
        </div>
    </div>
</div>
@endsection