@extends('layouts.admin')
@section('title','Beranda Guru')
@section('page-title','Beranda')
@section('content')

<div class="stats-grid">
 <div class="stat-card">
 <div class="stat-bar green"></div>
 <div><div class="stat-val">{{ $hadirHariIni }}</div><div class="stat-label">Hadir Hari Ini</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-bar orange"></div>
 <div><div class="stat-val">{{ $terlambat }}</div><div class="stat-label">Terlambat</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-bar blue"></div>
 <div><div class="stat-val">{{ $izinHariIni }}</div><div class="stat-label">Izin / Sakit</div></div>
 </div>
 <div class="stat-card" onclick="location.href='{{ route('guru.persetujuan') }}'" style="cursor:pointer;">
 <div class="stat-bar {{ $menungguPersetujuan > 0 ? 'red' : 'green' }}"></div>
 <div><div class="stat-val">{{ $menungguPersetujuan }}</div><div class="stat-label">Butuh Persetujuan</div></div>
 </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

 <div class="card">
 <div class="card-header">
 <span class="card-title">Absensi Terbaru Hari Ini</span>
 <a href="{{ route('guru.rekap') }}" class="btn btn-ghost btn-sm">Lihat Semua</a>
 </div>
 <table class="tbl">
 <thead><tr><th>Siswa</th><th>Kelas</th><th>Jam</th><th>Status</th></tr></thead>
 <tbody>
 @forelse($absenTerbaru as $p)
 <tr>
 <td style="font-weight:600;">{{ $p->siswa->nama ?? '-' }}</td>
 <td>{{ $p->siswa->kelas ?? '-' }}</td>
 <td style="font-weight:700;color:#1e3a5f;">{{ \Carbon\Carbon::parse($p->created_at)->format('H:i') }}</td>
 <td><span class="badge {{ $p->status=='Hadir'?'badge-green':'badge-orange' }}">{{ $p->status }}</span></td>
 </tr>
 @empty
 <tr><td colspan="4" style="text-align:center;padding:28px;color:#94a3b8;">Belum ada absensi hari ini</td></tr>
 @endforelse
 </tbody>
 </table>
 </div>

 <div class="card">
 <div class="card-header"><span class="card-title">Aksi Cepat</span></div>
 <div class="card-body" style="display:flex;flex-direction:column;gap:12px;">
 <a href="{{ route('guru.scan') }}" class="btn btn-primary" style="justify-content:center;padding:14px;">
 Input Absensi Siswa
 </a>
 <a href="{{ route('guru.persetujuan') }}" class="btn btn-ghost" style="justify-content:center;padding:14px; position:relative;">
 Persetujuan Izin
 @if($menungguPersetujuan > 0)
 <span style="position:absolute; top:-5px; right:-5px; background:red; color:white; border-radius:50%; width:20px; height:20px; font-size:12px; display:flex; align-items:center; justify-content:center;">{{ $menungguPersetujuan }}</span>
 @endif
 </a>
 <a href="{{ route('guru.rekap') }}" class="btn btn-ghost" style="justify-content:center;padding:14px;">
 Lihat Rekap Hari Ini
 </a>
 </div>
 </div>
</div>
@endsection
