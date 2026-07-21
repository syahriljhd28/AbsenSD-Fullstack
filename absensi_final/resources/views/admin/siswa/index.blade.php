@extends('layouts.admin')
@section('title', 'Manajemen Siswa')
@section('page-title', 'Manajemen Siswa')

@section('content')
{{-- FLASH MESSAGES --}}
@if(session('error'))
<div class="alert alert-danger"> {{ session('error') }}</div>
@endif
@if(session('success'))
<div class="alert alert-success"> {{ session('success') }}</div>
@endif
@if($errors->any())
<div class="alert alert-danger"> {{ $errors->first() }}</div>
@endif

{{-- FORM TAMBAH --}}
<div class="card" style="margin-bottom:20px;">
 <div class="card-header">
 <span class="card-title"> Tambah Siswa Baru</span>
 <form method="POST" action="{{ route('admin.siswa.naik-kelas') }}"
 onsubmit="return confirm('Proses kenaikan kelas massal untuk semua siswa aktif?')">
 @csrf
 <button type="submit" class="btn btn-sm btn-warning"> Proses Naik Kelas</button>
 </form>
 </div>
 <div class="card-body">
 <form method="POST" action="{{ route('admin.siswa.store') }}">
 @csrf
 <div style="display:grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap:14px; align-items:end;">
 <div class="form-group" style="margin:0;">
 <label class="form-label">NIS</label>
 <input type="text" name="nis" class="form-control" placeholder="Contoh: 20260101" value="{{ old('nis') }}" required>
 @error('nis')<p style="color:#dc2626;font-size:11px;margin-top:3px;">{{ $message }}</p>@enderror
 </div>
 <div class="form-group" style="margin:0;">
 <label class="form-label">Nama Lengkap</label>
 <input type="text" name="nama" class="form-control" placeholder="Nama siswa" value="{{ old('nama') }}" required>
 </div>
 <div class="form-group" style="margin:0;">
 <label class="form-label">Kelas</label>
 <select name="kelas" class="form-control" required>
 <option value="">Pilih kelas</option>
 @for($i=1;$i<=6;$i++)
 <option value="{{ $i }}" {{ old('kelas')==$i?'selected':'' }}>Kelas {{ $i }}</option>
 @endfor
 </select>
 </div>
 <div class="form-group" style="margin:0;">
 <label class="form-label">Wali Murid</label>
 <input list="parent_list" name="parent_id_search" id="parent_search" class="form-control" placeholder="Cari Wali..." oninput="syncParentId(this.value)">
 <datalist id="parent_list">
 @foreach($walis as $w)
 <option value="{{ $w->name }} ({{ $w->email }})" data-id="{{ $w->id }}">
 @endforeach
 </datalist>
 <input type="hidden" name="parent_id" id="parent_id_real">
 </div>
 </div>
 <button type="submit" class="btn btn-primary" style="margin-top:16px;">
 Simpan & Generate QR Code
 </button>
 </form>
 </div>
</div>

<script>
function syncParentId(val) {
 const options = document.getElementById('parent_list').options;
 const realInput = document.getElementById('parent_id_real');
 realInput.value = "";
 for (let i = 0; i < options.length; i++) {
 if (options[i].value === val) {
 realInput.value = options[i].getAttribute('data-id');
 break;
 }
 }
}
</script>


{{-- IMPORT EXCEL --}}
<div class="card" style="margin-bottom:20px;">
 <div class="card-header">
 <span class="card-title"> Import Siswa dari Excel / CSV</span>
 <a href="{{ asset('template_import_siswa.csv') }}" download class="btn btn-sm btn-ghost">
 Download Template
 </a>
 </div>
 <div class="card-body">
 <form method="POST" action="{{ route('admin.siswa.import-excel') }}" enctype="multipart/form-data">
 @csrf
 <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
 <div class="form-group" style="margin:0;flex:1;min-width:200px;">
 <label class="form-label">Pilih File (Simpan Excel sebagai .csv lebih dahulu)</label>
 <input type="file" name="file_excel" class="form-control" accept=".xlsx,.xls,.csv" required>
 <p style="font-size:11px;color:#64748B;margin-top:4px;">
 <b>Mendukung Template Absensi:</b> Sistem akan otomatis mendeteksi Kelas dari header dan mengambil NIS dari kolom NISN/NIS. <br>
 <b>Format Simple:</b> Kolom A=NIS, B=Nama, C=Kelas.
 </p>
 </div>
 <button type="submit" class="btn btn-success"
 onclick="return confirm('Import siswa dari file ini? Pastikan format sudah benar.')"
 style="height:38px;white-space:nowrap;">
 Upload & Import
 </button>
 </div>
 </form>
 </div>
</div>

{{-- FILTER --}}
<div class="card" style="margin-bottom:20px;">
 <div class="card-body" style="padding:16px 20px;">
 <form method="GET" action="{{ route('admin.siswa.index') }}" class="search-bar">
 <input type="text" name="search" class="form-control search-input"
 placeholder=" Cari nama atau NIS..." value="{{ request('search') }}">
 <select name="kelas" class="form-control" style="width:140px;">
 <option value="">Semua Kelas</option>
 @for($i=1;$i<=6;$i++)
 <option value="{{ $i }}" {{ request('kelas')==$i?'selected':'' }}>Kelas {{ $i }}</option>
 @endfor
 </select>
 <select name="status" class="form-control" style="width:140px;">
 <option value="">Semua Status</option>
 @foreach(['Aktif','Lulus','Pindah','Tinggal'] as $s)
 <option value="{{ $s }}" {{ request('status')==$s?'selected':'' }}>{{ $s }}</option>
 @endforeach
 </select>
 <button type="submit" class="btn btn-primary">Cari</button>
 <a href="{{ route('admin.siswa.index') }}" class="btn btn-ghost">Reset</a>
 </form>
 </div>
</div>

{{-- TABEL SISWA --}}
<div class="card">
 <div class="card-header">
 <span class="card-title"> Daftar Siswa <span class="badge badge-blue" style="font-size:13px;margin-left:6px;">{{ $siswas->count() }} siswa</span></span>
 <div style="display:flex;gap:8px;">
 <a href="{{ route('admin.rekap.pdf', ['tanggal' => date('Y-m-d')]) }}" target="_blank"
 class="btn btn-sm btn-danger"> Rekap PDF</a>
 </div>
 </div>
 <div style="overflow-x:auto;">
 <table class="tbl">
 <thead>
 <tr>
 <th style="width:44px;text-align:center;">No</th>
 <th>NIS</th>
 <th>Nama Siswa</th>
 <th style="text-align:center;">Kelas</th>
 <th>Status</th>
 <th>Jam Masuk Hari Ini</th>
 <th>Wali Murid</th>
 <th style="text-align:center;min-width:200px;">Aksi</th>
 </tr>
 </thead>
 <tbody>
 @forelse($siswas as $idx => $s)
 @php
 $presensiHariIni = \App\Models\Presensi::where('siswa_id',$s->id)->whereDate('created_at',today())->first();
 $izinHariIni = \App\Models\Izin::where('siswa_id',$s->id)->where('tanggal',today()->toDateString())->first();
 @endphp
 <tr>
 {{-- No --}}
 <td style="text-align:center;font-weight:700;color:#94a3b8;font-size:12px;">{{ $idx + 1 }}</td>

 {{-- NIS --}}
 <td>
 <span class="nis-badge">{{ $s->nis }}</span>
 </td>

 {{-- Nama --}}
 <td>
 <div style="display:flex;align-items:center;gap:10px;">
    <div style="position:relative; cursor:pointer;" onclick="document.getElementById('upload-foto-{{ $s->id }}').click()" title="Klik untuk ganti foto">
        @if($s->foto_path)
            <img src="{{ asset('storage/' . $s->foto_path) }}" class="avatar-sm" style="object-fit:cover; border:2px solid #bae6fd;">
        @else
            <div class="avatar-sm">{{ strtoupper(substr($s->nama,0,1)) }}</div>
        @endif
        <div style="position:absolute; bottom:-2px; right:-2px; background:#fff; border-radius:50%; width:14px; height:14px; display:flex; align-items:center; justify-content:center; box-shadow:0 1px 3px rgba(0,0,0,0.2); font-size:9px; color:#64748b;">+</div>
    </div>
    <form action="{{ route('admin.siswa.upload-foto', $s->id) }}" method="POST" enctype="multipart/form-data" id="form-foto-{{ $s->id }}" style="display:none;">
        @csrf
        <input type="file" name="foto" id="upload-foto-{{ $s->id }}" onchange="document.getElementById('form-foto-{{ $s->id }}').submit()" accept="image/*">
    </form>
    <span style="font-weight:600;color:#0f172a;">{{ $s->nama }}</span>
 </div>
 </td>

 {{-- Kelas --}}
 <td style="text-align:center;">
 <span class="badge badge-blue" style="font-size:12px;">Kelas {{ $s->kelas }}</span>
 </td>

 {{-- Status --}}
 <td>
 <form action="{{ route('admin.siswa.status', $s->id) }}" method="POST">
 @csrf @method('PATCH')
 <select name="status" onchange="this.form.submit()" class="status-select {{ $s->status=='Aktif'?'status-aktif':'status-lain' }}">
 @foreach(['Aktif','Lulus','Pindah','Tinggal'] as $opt)
 <option value="{{ $opt }}" {{ $s->status==$opt?'selected':'' }}>{{ $opt }}</option>
 @endforeach
 </select>
 </form>
 </td>

 {{-- Jam Masuk Hari Ini --}}
 <td>
 @if($presensiHariIni)
 <div style="display:flex;align-items:center;gap:6px;">
 <span class="jam-badge">{{ \Carbon\Carbon::parse($presensiHariIni->created_at)->format('H:i') }}</span>
 <span class="badge {{ $presensiHariIni->status=='Hadir'?'badge-green':'badge-orange' }}">
 {{ $presensiHariIni->status }}
 </span>
 </div>
 @elseif($izinHariIni)
 <div style="display:flex;align-items:center;gap:6px;">
 <span class="badge {{ $izinHariIni->jenis=='Sakit'?'badge-red':'badge-blue' }}">
 {{ $izinHariIni->jenis }}
 </span>
 @if($izinHariIni->keterangan)
 <span style="font-size:11px;color:#64748b;">{{ Str::limit($izinHariIni->keterangan,20) }}</span>
 @endif
 </div>
 @else
 <span class="badge badge-gray" style="font-size:11.5px;"> Belum Absen</span>
 @endif
 </td>

 {{-- Wali Murid --}}
 <td>
 <form action="{{ route('admin.siswa.wali', $s->id) }}" method="POST">
 @csrf @method('PATCH')
 <select name="parent_id" onchange="this.form.submit()" class="form-control-sm" style="min-width:130px;">
 <option value="">-- Tidak Ada --</option>
 @foreach($walis as $w)
 <option value="{{ $w->id }}" {{ $s->parent_id==$w->id?'selected':'' }}>{{ $w->name }}</option>
 @endforeach
 </select>
 </form>
 </td>

 {{-- Aksi --}}
 <td style="text-align:center; white-space:nowrap;">
 <div style="display:flex;gap:6px;justify-content:center;align-items:center;">
 <a href="{{ route('admin.siswa.cetak', $s->id) }}" target="_blank"
 class="btn-aksi btn-cetak" title="Cetak Kartu QR">
 Cetak
 </a>
 <a href="{{ route('admin.siswa.riwayat', $s->id) }}"
 class="btn-aksi btn-riwayat" title="Lihat Riwayat Absen">
 Riwayat
 </a>
 </div>
 </td>
 </tr>
 @empty
 <tr>
 <td colspan="8" style="text-align:center; padding:40px; color:#94a3b8;">
 <div style="font-size:36px;margin-bottom:8px;"></div>
 <div style="font-weight:600;">Tidak ada data siswa</div>
 <div style="font-size:12px;margin-top:4px;">Coba ubah filter pencarian</div>
 </td>
 </tr>
 @endforelse
 </tbody>
 </table>
 </div>
</div>

<style>
.alert{padding:12px 18px;border-radius:10px;margin-bottom:16px;font-weight:600;font-size:13.5px;}
.alert-success{background:#dcfce7;color:#15803d;border:1px solid #bbf7d0;}
.alert-danger{background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;}
.search-bar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;}
.search-input{flex:1;min-width:200px;}
.btn-ghost{background:#f1f5f9;color:#374151;} .btn-ghost:hover{background:#e2e8f0;}
.btn-warning{background:#f59e0b;color:#fff;} .btn-warning:hover{background:#d97706;}

/* NIS badge */
.nis-badge{font-family:monospace;font-size:12px;color:#475569;background:#f8fafc;padding:3px 8px;border-radius:6px;border:1px solid #e2e8f0;letter-spacing:.5px;}

/* Avatar kecil */
.avatar-sm{width:30px;height:30px;border-radius:8px;background:#dbeafe;display:flex;align-items:center;justify-content:center;font-weight:700;color:#1e40af;font-size:12px;flex-shrink:0;}

/* Jam masuk */
.jam-badge{font-weight:800;font-size:13px;color:#0f2744;background:#f0f9ff;padding:2px 8px;border-radius:6px;border:1px solid #bae6fd;}

/* Status select */
.status-select{padding:4px 8px;border-radius:6px;font-size:12.5px;font-weight:600;border:1.5px solid #e2e8f0;cursor:pointer;outline:none;}
.status-aktif{background:#dcfce7;color:#15803d;border-color:#86efac;}
.status-lain{background:#fff7ed;color:#c2410c;border-color:#fed7aa;}

/* Tombol Aksi */
.btn-aksi{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .15s;border:1.5px solid transparent;}
.btn-cetak{background:#f0f9ff;color:#0369a1;border-color:#bae6fd;} .btn-cetak:hover{background:#0ea5e9;color:#fff;border-color:#0ea5e9;}
.btn-riwayat{background:#f5f3ff;color:#7c3aed;border-color:#ddd6fe;} .btn-riwayat:hover{background:#7c3aed;color:#fff;border-color:#7c3aed;}

table{width:100%;border-collapse:collapse;}
thead th{background:#f8fafc;padding:11px 14px;text-align:left;font-size:10.5px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid #e2e8f0;}
tbody td{padding:11px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:#fafbff;}
</style>
@endsection
