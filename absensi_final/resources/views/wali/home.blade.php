@extends('layouts.admin')
@section('title','Beranda Wali Murid')
@section('page-title','Pantau Kehadiran Anak')

@section('content')

<div style="display:flex; justify-content:flex-end; margin-bottom: 20px;">
    <button class="btn btn-ghost" onclick="openWaliProfileModal()">
        Edit Profil Saya
    </button>
</div>

{{-- Pengajuan menunggu konfirmasi --}}
@if($pengajuanMenunggu->isNotEmpty())
<div class="notif-menunggu">
 <div style="font-weight:700;font-size:13px;color:#92400e;margin-bottom:8px;"> Menunggu Konfirmasi Guru</div>
 @foreach($pengajuanMenunggu as $pm)
 <div class="menunggu-item">
 <div>
 <strong>{{ $pm->siswa->nama }}</strong>
 {{ $pm->jenis }} pada {{ \Carbon\Carbon::parse($pm->tanggal)->isoFormat('D MMM Y') }}
 @if($pm->keterangan)
 <span style="color:#78350f;font-size:12px;">"{{ $pm->keterangan }}"</span>
 @endif
 @if($pm->bukti_path)
    <a href="/api/lampiran/{{ $pm->bukti_path }}" target="_blank" style="font-size: 11px; color: #2563eb; text-decoration: underline; margin-left: 8px;">Lihat Berkas</a>
 @endif
 </div>
 <span class="badge-menunggu">Menunggu</span>
 </div>
 @endforeach
</div>
@endif

@if($data->isEmpty())
 <div class="card">
 <div class="card-body" style="text-align:center;padding:48px;">
 <div style="font-size:15px;font-weight:700;color:#1e293b;margin-bottom:8px;">Belum Ada Data Anak</div>
 <p style="color:#64748b;font-size:13px;line-height:1.7;">
 Akun Anda belum dihubungkan dengan data siswa. Hubungi admin sekolah.
 </p>
 </div>
 </div>
@else
 @foreach($data as $d)
 <div class="card" style="margin-bottom:20px;">
 <div style="background:#800000;padding:18px 22px;border-radius:12px 12px 0 0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
 <div>
 <div style="font-size:18px;font-weight:800;color:#fff;">{{ $d->siswa->nama }}</div>
 <div style="font-size:12px;color:#ffedd5;margin-top:2px;">Kelas {{ $d->siswa->kelas }} &nbsp;|&nbsp; NIS: {{ $d->siswa->nis }}</div>
 </div>
 <div style="display:flex;gap:8px;">
 <a href="{{ route('wali.siswa.cetak', $d->siswa->id) }}" target="_blank" class="btn btn-sm btn-success">Cetak Kartu</a>
 <a href="{{ route('wali.ajukan-izin.form', $d->siswa->id) }}" class="btn btn-sm btn-orange">Ajukan Izin/Sakit</a>
 <a href="{{ route('wali.riwayat', $d->siswa->id) }}" class="btn btn-sm btn-ghost">Riwayat</a>
 </div>
 </div>
 <div class="card-body">
 <div class="stat-grid">
 <div class="stat-item"><div class="stat-val" style="color:#16a34a;">{{ $d->hadir }}</div><div class="stat-lbl">Hadir</div></div>
 <div class="stat-item"><div class="stat-val" style="color:#ea580c;">{{ $d->terlambat }}</div><div class="stat-lbl">Telat</div></div>
 <div class="stat-item"><div class="stat-val" style="color:#2563eb;">{{ $d->izin }}</div><div class="stat-lbl">Izin</div></div>
 <div class="stat-item"><div class="stat-val" style="color:#dc2626;">{{ $d->sakit }}</div><div class="stat-lbl">Sakit</div></div>
 <div class="stat-item"><div class="stat-val" style="color:#94a3b8;">{{ $d->alpa }}</div><div class="stat-lbl">Alpa</div></div>
 </div>
 </div>
 </div>
 @endforeach
@endif

{{-- MODAL EDIT PROFIL WALI --}}
<div id="waliProfileModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header">
            <span class="card-title">Edit Profil Saya</span>
            <button onclick="closeWaliModal()" class="close-x">&times;</button>
        </div>
        <form method="POST" action="{{ route('wali.profil.update') }}">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" value="{{ $wali->name }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="{{ $wali->email }}" required>
                </div>
                <hr style="margin:15px 0; border-top:1px solid #eee;">
                <p style="font-size:11px; color:#64748b; margin-bottom:10px;">Kosongkan jika tidak ingin ganti password.</p>
                <div class="form-group">
                    <label class="form-label">Password Baru</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeWaliModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Profil</button>
            </div>
        </form>
    </div>
</div>

<style>
.notif-menunggu{background:#fffbeb;border:1.5px solid #fde68a;border-radius:12px;padding:12px 18px;margin-bottom:16px;}
.menunggu-item{display:flex;align-items:center;justify-content:space-between;padding:5px 0;font-size:12.5px;}
.badge-menunggu{background:#fef3c7;color:#92400e;padding:2px 10px;border-radius:20px;font-size:10px;font-weight:700;}
.stat-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;}
.stat-item{background:#f8fafc;border-radius:10px;padding:12px;text-align:center;border:1px solid #e2e8f0;}
.stat-val{font-size:24px;font-weight:800;line-height:1;}
.stat-lbl{font-size:10px;color:#64748b;margin-top:4px;}

/* MODAL STYLES */
.modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1000; align-items: center; justify-content: center; }
.modal-card { background: #fff; width: 90%; max-width: 450px; border-radius: 14px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); overflow: hidden; }
.modal-header { padding: 16px 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; background: #fafafa; }
.modal-body { padding: 20px; }
.modal-footer { padding: 14px 20px; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 10px; background: #fafafa; }
.close-x { background: none; border: none; font-size: 24px; color: #94a3b8; cursor: pointer; }
</style>

<script>
function openWaliProfileModal() { document.getElementById('waliProfileModal').style.display = 'flex'; }
function closeWaliModal() { document.getElementById('waliProfileModal').style.display = 'none'; }
window.onclick = function(event) { if (event.target == document.getElementById('waliProfileModal')) closeWaliModal(); }
</script>
@endsection
