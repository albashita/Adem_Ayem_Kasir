@extends('layouts.app')

@section('title', 'Pengguna & Akses - Adem Ayem')
@section('page-title', 'Pengguna & Akses')

@section('content')
  {{-- Kalau validasi form gagal, modal dibuka lagi dan error tampil di dalam modal --}}
  @php $reopenModal = $errors->any() && old('form_mode'); @endphp

  @if(session('success'))
    <div class="panel" style="color:var(--ok);font-weight:600">{{ session('success') }}</div>
  @endif

  @if($errors->any() && !$reopenModal)
    <div class="panel" style="color:var(--danger)">
      @foreach($errors->all() as $e)
        <div>{{ $e }}</div>
      @endforeach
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
    <div class="modal-box">
      <h3 id="formTitle">Tambah Pengguna</h3>

      @if($reopenModal)
        <div class="error-msg" style="margin:0 0 14px;">
          @foreach($errors->all() as $e)
            <div>{{ $e }}</div>
          @endforeach
        </div>
      @endif

      <form id="userForm" method="POST" action="{{ route('pengguna.store') }}">
        @csrf
        <input type="hidden" name="_method" id="formMethod" value="POST">
        <input type="hidden" name="form_mode" id="fMode" value="{{ old('form_mode', 'add') }}">
        <input type="hidden" name="edit_id" id="fEditId" value="{{ old('edit_id') }}">

        <div class="field"><label>Nama</label>
          <input name="name" id="fName" value="{{ old('name') }}" placeholder="Nama lengkap" required></div>
        <div class="field"><label>Username</label>
          <input name="username" id="fUser" value="{{ old('username') }}" placeholder="username" required></div>
        <div class="field"><label>Password</label>
          <input name="password" id="fPass" type="password" placeholder="min. 6 karakter" required autocomplete="new-password"></div>
        <div class="field"><label>Role</label>
          <select name="role" id="fRole">
            <option value="owner" {{ old('role', 'owner') === 'owner' ? 'selected' : '' }}>Owner</option>
            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
            <option value="kasir" {{ old('role') === 'kasir' ? 'selected' : '' }}>Kasir</option>
          </select></div>

        <div class="profile-actions">
          <button type="submit" class="btn btn-primary btn-compact" id="fSaveBtn">Simpan</button>
          <button type="button" class="btn btn-outline btn-compact" onclick="closePenggunaModal()">Batal</button>
        </div>
      </form>
    </div>
  </div>

  {{-- Modal Konfirmasi Hapus --}}
  <div class="modal-overlay" id="hapusModal" style="display:none;"
       onclick="if (event.target === this) closeHapusPengguna()">
    <div class="modal-box" style="max-width:380px;">
      <h3>Hapus Pengguna</h3>
      <p style="text-align:center;margin:0 0 22px;font-size:14px;color:var(--muted);">
        Yakin ingin menghapus <b id="hapusNama" style="color:var(--ink);"></b>?
        Tindakan ini tidak bisa dibatalkan.
      </p>
      <form id="hapusForm" method="POST" action="">
        @csrf
        @method('DELETE')
        <div class="profile-actions">
          <button type="submit" class="btn btn-danger btn-compact">Hapus</button>
          <button type="button" class="btn btn-outline btn-compact" onclick="closeHapusPengguna()">Batal</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const PENGGUNA_URL   = @json(url('/pengguna'));
    const PENGGUNA_STORE = @json(route('pengguna.store'));

    // Atur tampilan form untuk mode tambah (editId kosong) atau ubah (editId terisi)
    function setPenggunaMode(editId){
      const edit = !!editId;
      document.getElementById('userForm').action = edit ? PENGGUNA_URL + '/' + editId : PENGGUNA_STORE;
      document.getElementById('formMethod').value = edit ? 'PUT' : 'POST';
      document.getElementById('fMode').value = edit ? 'edit' : 'add';
      document.getElementById('fEditId').value = edit ? editId : '';
      document.getElementById('formTitle').textContent = edit ? 'Ubah Pengguna' : 'Tambah Pengguna';
      document.getElementById('fSaveBtn').textContent = edit ? 'Update' : 'Simpan';
      const pass = document.getElementById('fPass');
      pass.required = !edit;
      pass.placeholder = edit ? 'kosongkan jika tidak diubah' : 'min. 6 karakter';
    }

    function openTambahPengguna(){
      ['fName','fUser','fPass'].forEach(id => document.getElementById(id).value = '');
      document.getElementById('fRole').value = 'owner';
      setPenggunaMode(null);
      document.getElementById('penggunaModal').style.display = 'flex';
      document.getElementById('fName').focus();
    }

    function openUbahPengguna(btn){
      document.getElementById('fName').value = btn.dataset.name;
      document.getElementById('fUser').value = btn.dataset.username;
      document.getElementById('fRole').value = btn.dataset.role;
      document.getElementById('fPass').value = '';
      setPenggunaMode(btn.dataset.id);
      document.getElementById('penggunaModal').style.display = 'flex';
      document.getElementById('fName').focus();
    }

    function closePenggunaModal(){
      document.getElementById('penggunaModal').style.display = 'none';
    }

    function openHapusPengguna(btn){
      document.getElementById('hapusNama').textContent = btn.dataset.name;
      document.getElementById('hapusForm').action = PENGGUNA_URL + '/' + btn.dataset.id;
      document.getElementById('hapusModal').style.display = 'flex';
    }

    function closeHapusPengguna(){
      document.getElementById('hapusModal').style.display = 'none';
    }

    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape') { closePenggunaModal(); closeHapusPengguna(); }
    });

    @if($reopenModal)
      setPenggunaMode(@json(old('edit_id')));
      document.getElementById('penggunaModal').style.display = 'flex';
    @endif
  </script>
@endsection