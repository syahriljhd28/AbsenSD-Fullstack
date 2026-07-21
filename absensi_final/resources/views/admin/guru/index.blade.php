@extends('layouts.admin')
@section('title', 'Manajemen Guru')
@section('page-title', 'Manajemen Guru')

@section('content')

<div class="card">
    <div class="card-header">
        <span class="card-title"> Daftar Guru</span>
        <div style="display:flex; gap:12px; align-items:center;">
            <span class="badge badge-blue" style="font-size:13px;">{{ $gurus->count() }} guru</span>
            <button type="button" class="btn btn-primary" onclick="openTambahModal()">
                + Tambah Akun Guru
            </button>
        </div>
    </div>
    <div style="overflow-x: auto;">
        <table class="tbl">
            <thead>
                <tr>
                    <th style="width:50px;text-align:center;">No</th>
                    <th>Nama Guru</th>
                    <th>Email</th>
                    <th>NIP</th>
                    <th style="text-align:center;width:180px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($gurus as $idx => $g)
                <tr>
                    <td style="text-align:center;font-weight:700;color:#94a3b8;">{{ $idx + 1 }}</td>
                    <td>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div class="guru-avatar">{{ strtoupper(substr($g->name,0,1)) }}</div>
                            <div>
                                <div style="font-weight:700;color:#0f172a;">{{ $g->name }}</div>
                                <div style="font-size:11px;color:#94a3b8;">ID: {{ $g->id }}</div>
                            </div>
                        </div>
                    </td>
                    <td style="color:#475569; font-size:13px;">{{ $g->email }}</td>
                    <td style="color:#475569; font-size:13px;">{{ $g->nip ?? '-' }}</td>
                    <td style="text-align:center;">
                        <div style="display:flex; gap:8px; justify-content:center;">
                            <button type="button" class="btn-edit-guru" onclick="openEditModal('{{ $g->id }}', '{{ addslashes($g->name) }}', '{{ $g->email }}', '{{ $g->nip }}')">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('admin.guru.destroy', $g->id) }}" onsubmit="return confirm('Hapus akun guru ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-hapus-guru">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center; padding:50px; color:#94a3b8;">Belum ada akun guru.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- MODAL UNTUK EDIT GURU --}}
<div id="guruModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header">
            <h5 id="modalTitle" class="card-title">Edit Profil Guru</h5>
            <button onclick="closeModal()" class="close-x">&times;</button>
        </div>
        <form id="modalForm" method="POST" action="">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="PATCH">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="name" id="m_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="m_email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">NIP</label>
                    <input type="text" name="nip" id="m_nip" class="form-control" placeholder="Nomor Induk Pegawai">
                </div>
                <div id="passwordSection">
                    <hr style="margin:15px 0; border-top:1px solid #eee;">
                    <p style="font-size:11px; color:#64748b; margin-bottom:10px;" id="pwHint">Kosongkan jika tidak ingin diubah.</p>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" id="m_password" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" name="password_confirmation" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal()">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnSubmit">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<style>
.guru-avatar{width:34px;height:34px;border-radius:8px;background:#800000;display:flex;align-items:center;justify-content:center;font-weight:800;color:#fff;font-size:14px;}
.btn-edit-guru{padding:6px 14px;border-radius:8px;font-weight:700;border:1.5px solid #bfdbfe;background:#eff6ff;color:#1d4ed8;cursor:pointer;font-size:12px;transition:all .15s;}
.btn-edit-guru:hover{background:#1d4ed8;color:#fff;}
.btn-hapus-guru{padding:6px 14px;border-radius:8px;font-weight:700;border:1.5px solid #fca5a5;background:#fff5f5;color:#dc2626;cursor:pointer;font-size:12px;transition:all .15s;}
.btn-hapus-guru:hover{background:#dc2626;color:#fff;}

/* CSS MODAL MANUAL (TANPA BOOTSTRAP) */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.6);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}
.modal-card {
    background: #fff;
    width: 90%;
    max-width: 450px;
    border-radius: 14px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    overflow: hidden;
}
.modal-header { padding: 16px 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; background: #fafafa; }
.modal-body { padding: 20px; }
.modal-footer { padding: 14px 20px; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px; background: #fafafa; }
.close-x { background: none; border: none; font-size: 24px; color: #94a3b8; cursor: pointer; }
.close-x:hover { color: #1e293b; }
</style>

<script>
function openTambahModal() {
    const modal = document.getElementById('guruModal');
    const form = document.getElementById('modalForm');
    document.getElementById('modalTitle').innerText = 'Tambah Guru Baru';
    document.getElementById('btnSubmit').innerText = 'Buat Akun Guru';
    document.getElementById('formMethod').value = 'POST';
    document.getElementById('pwHint').style.display = 'none';
    document.getElementById('m_password').required = true;
    form.action = "{{ route('admin.guru.store') }}";

    // Clear values
    document.getElementById('m_name').value = '';
    document.getElementById('m_email').value = '';
    document.getElementById('m_nip').value = '';

    modal.style.display = 'flex';
}

function openEditModal(id, name, email, nip) {
    const modal = document.getElementById('guruModal');
    const form = document.getElementById('modalForm');
    document.getElementById('modalTitle').innerText = 'Edit Profil Guru';
    document.getElementById('btnSubmit').innerText = 'Simpan Perubahan';
    document.getElementById('formMethod').value = 'PATCH';
    document.getElementById('pwHint').style.display = 'block';
    document.getElementById('m_password').required = false;
    form.action = "/admin/guru/" + id;

    document.getElementById('m_name').value = name;
    document.getElementById('m_email').value = email;
    document.getElementById('m_nip').value = (nip === 'null' || !nip) ? '' : nip;

    modal.style.display = 'flex';
}

function closeModal() {
    document.getElementById('guruModal').style.display = 'none';
}

// Tutup jika klik area hitam
window.onclick = function(event) {
    const modal = document.getElementById('guruModal');
    if (event.target == modal) closeModal();
}
</script>

@endsection
