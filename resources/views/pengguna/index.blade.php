@extends('layouts.app')

@section('title', 'Pengguna & Akses - Adem Ayem')
@section('page-title', 'Pengguna & Akses')

@section('content')
  {{-- Kalau validasi form gagal, modal dibuka lagi dan error tampil di dalam modal --}}
  @php $reopenModal = $errors->any() && old('form_mode'); @endphp

  {{-- Pemberitahuan melayang di kanan atas, hilang sendiri --}}
  @php
    $toastGagal = session('error') ? [session('error')] : (($errors->any() && !$reopenModal) ? $errors->all() : []);
    $toastPesan = $toastGagal ?: (session('success') ? [session('success')] : []);
  @endphp

  @if($toastPesan)
    <div class="pg-toast {{ $toastGagal ? 'gagal' : '' }}" id="pgToast" role="status" aria-live="polite">
      <span class="pg-toast-ikon" aria-hidden="true">{{ $toastGagal ? '!' : '✓' }}</span>
      <div>
        @foreach($toastPesan as $pesan)
          <div>{{ $pesan }}</div>
        @endforeach
      </div>
    </div>
  @endif

  <style>
    .pg-card{padding:0;overflow:hidden;border:0;border-radius:14px;background:#fff;box-shadow:0 1px 2px rgba(20,50,35,.06),0 12px 32px rgba(20,50,35,.06)}
    .pg-head{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:16px 20px}
    .pg-card .pg-head h3{margin:0;padding:0;border:0;font-size:16px;font-weight:800}
    .pg-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:34px;border-radius:8px;font-family:inherit;font-size:12px;font-weight:700;line-height:1;cursor:pointer}
    .pg-btn svg{width:14px;height:14px;flex:none;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
    .pg-add{height:36px;padding:0 14px;border:0;background:#1f5c3a;color:#fff;font-size:13px}
    .pg-edit{width:82px;border:1px solid #cfded5;background:#fff;color:#1f5c3a}
    .pg-del{width:82px;border:1px solid #f3d5d1;background:#fff5f4;color:#aa2e24}
    .pg-btn:hover{filter:brightness(.95)}

    .pg-scroll{overflow-x:auto;padding-bottom:14px}
    .pg-card table{display:block;width:100%;min-width:720px;margin:0;border:0;border-collapse:collapse}
    .pg-card thead,.pg-card tbody{display:block}
    .pg-card tr{display:grid;grid-template-columns:88px 72px 60px 172px;justify-content:space-between;align-items:center;column-gap:16px}
    .pg-card th,.pg-card td{display:block;padding:0;border:0;background:transparent;text-align:center;white-space:nowrap}
    .pg-card thead tr{height:42px;margin:0 12px 4px;padding:0 28px;border-radius:10px;background:#eef6f1;box-shadow:inset 0 0 0 1px #bfdacb}
    .pg-card th{justify-self:center;color:#12452a;font-size:14px;font-weight:800;text-transform:none;letter-spacing:0}
    .pg-card tbody tr{height:58px;padding:0 40px}
    .pg-card tbody tr + tr{border-top:1px solid #edf1ee}
    .pg-card tbody td{justify-self:center;font-size:13px}

    .pg-card tbody td.pg-name{justify-self:start;display:flex;align-items:center;gap:10px;width:200px;text-align:left;color:#17231c;font-size:13px;font-weight:700}
    .pg-name span:last-child{overflow:hidden;text-overflow:ellipsis}
    .pg-avatar{display:flex;flex:none;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;background:#e4efe8;color:#1f5c3a;font-size:13px;font-weight:800}
    .pg-card tbody td.pg-user{color:#617068}
    .pg-role{display:inline-block;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700}
    .pg-role-owner{background:#efe7f8;color:#573083}
    .pg-role-admin{background:#e3eefb;color:#1b4f8a}
    .pg-role-kasir{background:#f8ecdf;color:#804812}
    .pg-card tbody td.pg-actions{display:flex;justify-content:center;gap:8px}
    .pg-card tbody tr.pg-empty-row{display:block;height:auto;padding:32px 24px}

    /* ===== POPUP BARU: Tambah / Ubah Pengguna ===== */
    .modal-box.um{width:100%;max-width:500px;padding:28px;border:0;border-radius:20px;box-shadow:0 24px 60px rgba(0,0,0,.28);display:flex;flex-direction:column;gap:18px}
    .um-head{position:relative;padding:0 48px;text-align:center}
    .modal-box .um-title{margin:0;font-size:24px;font-weight:800;letter-spacing:-.01em;color:var(--ink);text-align:center}
    .um-sub{margin:6px 0 0;font-size:13px;color:var(--muted)}
    .um-x{position:absolute;top:0;right:0;width:36px;height:36px;display:flex;align-items:center;justify-content:center;border:1px solid var(--line);border-radius:10px;background:#fff;color:#5b665f;cursor:pointer}
    .um-x:hover{background:#f4f7f5}
    .um-who{display:none;flex-direction:column;align-items:center;gap:8px;margin-top:16px}
    .um-who.show{display:flex}
    .um-av{width:40px;height:40px;display:flex;align-items:center;justify-content:center;border-radius:50%;background:#e3f1e8;color:#17512f;font-weight:800}
    .um-who b{display:block;font-size:14px}
    .um-who span{font-size:12px;color:var(--muted)}

    .um-form{display:flex;flex-direction:column;gap:18px;margin:0}
    .um-fld{display:flex;flex-direction:column;gap:8px;margin:0}
    .um-lbl{font-size:12px;font-weight:700;color:#3a463f;text-transform:uppercase;letter-spacing:.04em}
    .um-inp{display:flex;align-items:center;gap:10px;min-height:46px;padding:0 14px;border:1px solid var(--line);border-radius:12px;background:#fff}
    .um-inp:focus-within{border-color:var(--brand);box-shadow:0 0 0 3px rgba(47,125,80,.15)}
    .um-inp svg{flex:none;color:#8a958e}
    .um-inp input{flex:1;min-width:0;height:44px;padding:0;border:0;outline:0;background:none;color:var(--ink);font-family:inherit;font-size:14px;font-weight:500}
    .um-inp input::placeholder{color:#8a958e}
    .um-inp input::-ms-reveal,.um-inp input::-ms-clear{display:none}
    .um-eye{display:flex;padding:4px;border:0;background:none;color:#68706a;cursor:pointer}
    .um-hint{font-size:12px;color:var(--muted)}

    .um-roles{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
    .um-role{position:relative;display:block;cursor:pointer}
    .um-role input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
    .um-rc{display:flex;flex-direction:column;gap:4px;height:100%;box-sizing:border-box;padding:12px 14px;border:1.5px solid var(--line);border-radius:12px;background:#fff}
    .um-rc b{font-size:14px;font-weight:800}
    .um-rc small{font-size:12px;line-height:1.35;color:var(--muted)}
    .um-role input:checked + .um-rc{border-color:var(--brand);background:#f1f8f4}
    .um-role input:checked + .um-rc::after{content:"";position:absolute;top:10px;right:10px;width:16px;height:16px;border-radius:50%;background:var(--brand) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='3.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 12l4 4 8-8'/%3E%3C/svg%3E") center/11px no-repeat}
    .um-role input:focus-visible + .um-rc{outline:2px solid var(--accent);outline-offset:2px}

    .um-foot{display:flex;gap:12px;margin-top:4px}
    .um-btn{min-height:46px;padding:0 24px;border:1.5px solid var(--line);border-radius:12px;background:#fff;color:var(--ink);font-family:inherit;font-size:14px;font-weight:700;cursor:pointer}
    .um-btn:hover{background:#f4f7f5}
    .um-btn.um-primary{flex:1;border:0;background:var(--brand);color:#fff;font-weight:800}
    .um-btn.um-primary:hover{background:var(--brand-dark)}
    /* Pemberitahuan */
    .pg-toast{position:fixed;top:20px;right:24px;z-index:10050;display:flex;align-items:center;gap:10px;box-sizing:border-box;max-width:min(380px,calc(100vw - 32px));padding:12px 16px 12px 12px;border:1px solid #d9e2db;border-radius:12px;background:#fff;box-shadow:0 10px 30px rgba(15,40,28,.16);color:#17211b;font-size:13px;font-weight:600;line-height:1.4;transition:opacity .2s,transform .2s,visibility .2s;animation:pg-masuk .25s ease}
    .pg-toast.tutup{opacity:0;visibility:hidden;transform:translateY(-8px)}
    .pg-toast-ikon{display:flex;flex:none;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#2f7d50;color:#fff;font-size:13px;font-weight:800}
    .pg-toast.gagal{border-color:#f0c4bf}
    .pg-toast.gagal .pg-toast-ikon{background:#c62828}
    @keyframes pg-masuk{from{opacity:0;transform:translateY(-8px)}}

    /* Popup Hapus: sama dengan popup Hapus Menu */
    #hapusModal{background:rgba(22,40,30,.48)}
    .hp-box{box-sizing:border-box;position:relative;width:100%;max-width:440px;max-height:94vh;overflow-y:auto;padding:24px 28px 28px;border-radius:18px;background:#fff;box-shadow:0 24px 60px rgba(10,30,20,.28);color:#17211b;font-family:'Plus Jakarta Sans',sans-serif;text-align:center}
    .hp-box *{box-sizing:border-box}
    .hp-head{position:relative;padding:0 32px}
    .hp-box .hp-head h3{margin:0;padding:0;border:0;color:#1f5c3a;font-size:22px;font-weight:800;line-height:1.3}
    .hp-sub{margin-top:2px;color:#6b756f;font-size:13px}
    .hp-x{position:absolute;top:-2px;right:-4px;width:30px;height:30px;padding:0;border:0;background:transparent;color:#4b5750;font-size:22px;line-height:1;cursor:pointer}
    .hp-box .hp-tanya{margin:28px 0;color:#56625a;font-size:14px;line-height:1.6}
    .hp-tanya b{color:#17211b}
    .hp-box form{margin:0}
    .hp-dua{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .hp-btn{height:52px;margin:0;padding:0 22px;border:1px solid #dce3de;border-radius:10px;background:#fff;color:#17211b;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer}
    .hp-btn-hapus{border-color:#c62828;background:#c62828;color:#fff}

    @media(max-width:520px){
      .modal-box.um{padding:20px}
      .um-roles{grid-template-columns:1fr}
    }
  </style>

  <div class="panel pg-card">
    <div class="pg-head">
      <h3>Daftar Pengguna</h3>
      <button type="button" class="pg-btn pg-add" onclick="openTambahPengguna()">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        Tambah Pengguna
      </button>
    </div>

    <div class="pg-scroll">
      <table>
        <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Aksi</th></tr></thead>
        <tbody>
          @forelse($users as $u)
            <tr>
              <td class="pg-name">
                <span class="pg-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                <span title="{{ $u->name }}">{{ $u->name }}</span>
              </td>
              <td class="pg-user">{{ $u->username }}</td>
              <td><span class="pg-role pg-role-{{ in_array($u->role, ['owner', 'admin', 'kasir']) ? $u->role : 'kasir' }}">{{ ucfirst($u->role) }}</span></td>
              <td class="pg-actions">
                <button type="button" class="pg-btn pg-edit"
                        data-id="{{ $u->id_user }}"
                        data-name="{{ $u->name }}"
                        data-username="{{ $u->username }}"
                        data-role="{{ $u->role }}"
                        onclick="openUbahPengguna(this)">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16z"/></svg>
                  Ubah
                </button>

                <button type="button" class="pg-btn pg-del"
                        data-id="{{ $u->id_user }}"
                        data-name="{{ $u->name }}"
                        data-username="{{ $u->username }}"
                        data-role="{{ $u->role }}"
                        onclick="openHapusPengguna(this)">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>
                  Hapus
                </button>
              </td>
            </tr>
          @empty
            <tr class="pg-empty-row"><td colspan="4" class="empty">Belum ada pengguna</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  {{-- Modal Tambah / Ubah Pengguna --}}
  <div class="modal-overlay" id="penggunaModal" style="display:none;"
       onclick="if (event.target === this) closePenggunaModal()">
    <div class="modal-box um" role="dialog" aria-modal="true" aria-labelledby="formTitle">

      <div class="um-head">
        <h3 class="um-title" id="formTitle">Tambah Pengguna</h3>
        <p class="um-sub" id="formSub">Buat akun baru untuk anggota tim.</p>

        <div class="um-who" id="formWho">
          <div class="um-av" id="formWhoAv" aria-hidden="true">A</div>
          <div>
            <b id="formWhoName">-</b>
            <span id="formWhoRole">-</span>
          </div>
        </div>

        <button type="button" class="um-x" onclick="closePenggunaModal()" aria-label="Tutup">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
      </div>

      @if($reopenModal)
        <div class="error-msg" style="margin:0;">
          @foreach($errors->all() as $e)
            <div>{{ $e }}</div>
          @endforeach
        </div>
      @endif

      <form id="userForm" class="um-form" method="POST" action="{{ route('pengguna.store') }}">
        @csrf
        <input type="hidden" name="_method" id="formMethod" value="POST">
        <input type="hidden" name="form_mode" id="fMode" value="{{ old('form_mode', 'add') }}">
        <input type="hidden" name="edit_id" id="fEditId" value="{{ old('edit_id') }}">

        <label class="um-fld">
          <span class="um-lbl">Nama</span>
          <span class="um-inp">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>
            <input name="name" id="fName" value="{{ old('name') }}" placeholder="Nama lengkap" required>
          </span>
        </label>

        <label class="um-fld">
          <span class="um-lbl">Username</span>
          <span class="um-inp">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/></svg>
            <input name="username" id="fUser" value="{{ old('username') }}" placeholder="username" required>
          </span>
        </label>

        <div class="um-fld">
          <label class="um-lbl" for="fPass">Password</label>
          <span class="um-inp">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
            <input name="password" id="fPass" type="password" placeholder="min. 6 karakter" required autocomplete="new-password">
            <button type="button" class="um-eye" id="fPassEye" onclick="toggleUserPass()" aria-label="Tampilkan password"></button>
          </span>
          <span class="um-hint" id="fPassHint">Minimal 6 karakter.</span>
        </div>

        <div class="um-fld">
          <span class="um-lbl" id="umRoleLbl">Role</span>
          <div class="um-roles" role="radiogroup" aria-labelledby="umRoleLbl">
            <label class="um-role">
              <input type="radio" name="role" value="owner" {{ old('role') === 'owner' ? 'checked' : '' }}>
              <span class="um-rc"><b>Owner</b><small>Akses penuh</small></span>
            </label>
            <label class="um-role">
              <input type="radio" name="role" value="admin" {{ old('role') === 'admin' ? 'checked' : '' }}>
              <span class="um-rc"><b>Admin</b><small>Kelola stok &amp; laporan stok</small></span>
            </label>
            <label class="um-role">
              <input type="radio" name="role" value="kasir" {{ old('role', 'kasir') === 'kasir' ? 'checked' : '' }}>
              <span class="um-rc"><b>Kasir</b><small>Transaksi &amp; pembayaran</small></span>
            </label>
          </div>
        </div>

        <div class="um-foot">
          <button type="button" class="um-btn" onclick="closePenggunaModal()">Batal</button>
          <button type="submit" class="um-btn um-primary" id="fSaveBtn">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Modal Konfirmasi Hapus --}}
  <div class="modal-overlay" id="hapusModal" style="display:none;"
       onclick="if (event.target === this) closeHapusPengguna()">
    <div class="hp-box" role="dialog" aria-modal="true" aria-labelledby="hapusJudul">
      <div class="hp-head">
        <h3 id="hapusJudul">Hapus Pengguna</h3>
        <div class="hp-sub" id="hapusSub"></div>
        <button type="button" class="hp-x" onclick="closeHapusPengguna()" aria-label="Tutup">&times;</button>
      </div>

      <p class="hp-tanya">
        Yakin ingin menghapus pengguna <b id="hapusNama"></b>?<br>
        Tindakan ini tidak bisa dibatalkan.
      </p>

      <form id="hapusForm" method="POST" action="">
        @csrf
        @method('DELETE')
        <div class="hp-dua">
          <button type="button" class="hp-btn" onclick="closeHapusPengguna()">Batal</button>
          <button type="submit" class="hp-btn hp-btn-hapus">Ya, Hapus</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const PENGGUNA_URL   = @json(url('/pengguna'));
    const PENGGUNA_STORE = @json(route('pengguna.store'));

    const ICON_EYE =
      '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    const ICON_EYE_OFF =
      '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 6.2A9.7 9.7 0 0 1 12 6c6 0 10 6 10 6a17 17 0 0 1-3.2 3.8M6.5 6.8C3.8 8.6 2 12 2 12s4 7 10 7a9.6 9.6 0 0 0 3.5-.7M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

    // Pilih kartu role; kalau nilainya tidak dikenal, pakai Kasir (akses paling kecil)
    function setRole(value){
      const pilih = document.querySelector('input[name="role"][value="' + value + '"]')
                 || document.querySelector('input[name="role"][value="kasir"]');
      pilih.checked = true;
    }

    // Tombol mata di kolom password: tampilkan / sembunyikan isi
    function resetPassView(){
      const pass = document.getElementById('fPass');
      const eye  = document.getElementById('fPassEye');
      pass.type = 'password';
      eye.innerHTML = ICON_EYE;
      eye.setAttribute('aria-label', 'Tampilkan password');
    }

    function toggleUserPass(){
      const pass = document.getElementById('fPass');
      const eye  = document.getElementById('fPassEye');
      const tampil = pass.type === 'password';
      pass.type = tampil ? 'text' : 'password';
      eye.innerHTML = tampil ? ICON_EYE_OFF : ICON_EYE;
      eye.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
    }

    // Atur tampilan form untuk mode tambah (editId kosong) atau ubah (editId terisi)
    function setPenggunaMode(editId, name, role){
      const edit = !!editId;
      document.getElementById('userForm').action = edit ? PENGGUNA_URL + '/' + editId : PENGGUNA_STORE;
      document.getElementById('formMethod').value = edit ? 'PUT' : 'POST';
      document.getElementById('fMode').value = edit ? 'edit' : 'add';
      document.getElementById('fEditId').value = edit ? editId : '';
      document.getElementById('formTitle').textContent = edit ? 'Ubah Pengguna' : 'Tambah Pengguna';
      document.getElementById('fSaveBtn').textContent = edit ? 'Simpan Perubahan' : 'Simpan';

      // Keterangan di bawah judul: saat tambah berupa kalimat, saat ubah berupa nama pengguna
      document.getElementById('formSub').style.display = edit ? 'none' : '';
      document.getElementById('formWho').classList.toggle('show', edit);
      if (edit) {
        const nama = name || '-';
        document.getElementById('formWhoAv').textContent = nama.charAt(0).toUpperCase();
        document.getElementById('formWhoName').textContent = nama;
        const r = role || '';
        document.getElementById('formWhoRole').textContent = r.charAt(0).toUpperCase() + r.slice(1);
      }

      const pass = document.getElementById('fPass');
      pass.required = !edit;
      pass.placeholder = edit ? 'kosongkan jika tidak diubah' : 'min. 6 karakter';
      document.getElementById('fPassHint').textContent = edit
        ? 'Biarkan kosong jika password tidak ingin diganti.'
        : 'Minimal 6 karakter.';
      resetPassView();
    }

    function openTambahPengguna(){
      ['fName','fUser','fPass'].forEach(id => document.getElementById(id).value = '');
      setRole('kasir');
      setPenggunaMode(null);
      document.getElementById('penggunaModal').style.display = 'flex';
      document.getElementById('fName').focus();
    }

    function openUbahPengguna(btn){
      document.getElementById('fName').value = btn.dataset.name;
      document.getElementById('fUser').value = btn.dataset.username;
      document.getElementById('fPass').value = '';
      setRole(btn.dataset.role);
      setPenggunaMode(btn.dataset.id, btn.dataset.name, btn.dataset.role);
      document.getElementById('penggunaModal').style.display = 'flex';
      document.getElementById('fName').focus();
    }

    function closePenggunaModal(){
      document.getElementById('penggunaModal').style.display = 'none';
    }

    function openHapusPengguna(btn){
      document.getElementById('hapusNama').textContent = btn.dataset.name;
      const role = btn.dataset.role || '';
      document.getElementById('hapusSub').textContent =
        'Username: ' + btn.dataset.username + ' • Role: ' + role.charAt(0).toUpperCase() + role.slice(1);
      document.getElementById('hapusForm').action = PENGGUNA_URL + '/' + btn.dataset.id;
      document.getElementById('hapusModal').style.display = 'flex';
    }

    function closeHapusPengguna(){
      document.getElementById('hapusModal').style.display = 'none';
    }

    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape') { closePenggunaModal(); closeHapusPengguna(); }
    });

    // Cegah form hapus terkirim dua kali (klik ganda)
    let sedangHapus = false;
    document.getElementById('hapusForm').addEventListener('submit', function(e){
      if (sedangHapus) { e.preventDefault(); return; }
      sedangHapus = true;
      const tombol = this.querySelector('.hp-btn-hapus');
      tombol.disabled = true;
      tombol.textContent = 'Menghapus...';
    });
    // Kalau halaman dibuka lagi lewat tombol Back, muat ulang supaya datanya terbaru
    window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });

    // Pemberitahuan hilang sendiri (pesan gagal tampil lebih lama)
    const toast = document.getElementById('pgToast');
    if (toast) {
      setTimeout(() => toast.classList.add('tutup'), toast.classList.contains('gagal') ? 6000 : 3000);
    }

    // Ikon mata awal
    resetPassView();

    @if($reopenModal)
      setPenggunaMode(@json(old('edit_id')), @json(old('name')), @json(old('role')));
      document.getElementById('penggunaModal').style.display = 'flex';
    @endif
  </script>
@endsection