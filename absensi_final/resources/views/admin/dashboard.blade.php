@extends('layouts.admin')
@section('title','Dashboard')
@section('page-title','Dashboard')

@section('content')
<div class="stats-grid">
 <div class="stat-card">
 <div class="stat-icon blue"></div>
 <div><div class="stat-val">{{ $totalSiswa }}</div><div class="stat-label">Total Siswa Aktif</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-icon green"></div>
 <div><div class="stat-val">{{ $hadirHariIni }}</div><div class="stat-label">Hadir Hari Ini</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-icon orange"></div>
 <div><div class="stat-val">{{ $izinHariIni }}</div><div class="stat-label">Izin / Sakit Hari Ini</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-icon red"></div>
 <div><div class="stat-val">{{ $alphaHariIni }}</div><div class="stat-label">Belum Absen</div></div>
 </div>
 <div class="stat-card">
 <div class="stat-icon blue"></div>
 <div><div class="stat-val">{{ $totalGuru }}</div><div class="stat-label">Total Guru</div></div>
 </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

 {{-- Absensi terbaru hari ini --}}
 <div class="card">
 <div class="card-header">
 <span class="card-title"> Absensi Terbaru Hari Ini</span>
 <a href="{{ route('admin.rekap.index') }}" class="btn btn-ghost btn-sm">Lihat Semua</a>
 </div>
 <div class="card-body" style="padding:0;">
 <table class="tbl">
 <thead><tr><th>Siswa</th><th>Kelas</th><th>Jam</th><th>Status</th></tr></thead>
 <tbody>
 @forelse($presensitTerbaru as $p)
 <tr>
 <td style="font-weight:600;">{{ $p->siswa->nama ?? '-' }}</td>
 <td>{{ $p->siswa->kelas ?? '-' }}</td>
 <td>{{ \Carbon\Carbon::parse($p->created_at)->format('H:i') }}</td>
 <td><span class="badge {{ $p->status=='Hadir' ? 'badge-green' : 'badge-orange' }}">{{ $p->status }}</span></td>
 </tr>
 @empty
 <tr><td colspan="4" style="text-align:center;color:#94a3b8;padding:24px;">Belum ada absensi hari ini</td></tr>
 @endforelse
 </tbody>
 </table>
 </div>
 </div>

 {{-- Rekap per kelas --}}
 <div class="card">
 <div class="card-header">
 <span class="card-title"> Kehadiran per Kelas Hari Ini</span>
 </div>
 <div class="card-body" style="padding:0;">
 <table class="tbl">
 <thead><tr><th>Kelas</th><th>Siswa</th><th>Hadir/Izin</th><th>Persentase</th></tr></thead>
 <tbody>
 @foreach($rekapPerKelas as $r)
 <tr>
 <td style="font-weight:600;">Kelas {{ $r->kelas }}</td>
 <td>{{ $r->total }}</td>
 <td><span style="color:#16a34a;font-weight:700;">{{ $r->hadir }}</span> / <span style="color:#3b82f6;font-weight:700;">{{ $r->izin }}</span></td>
 <td>
 <div style="display:flex;align-items:center;gap:8px;">
 <div style="flex:1;height:7px;background:#f1f5f9;border-radius:4px;">
 <div style="width:{{$r->persen}}%;height:100%;background:{{ $r->persen>=80 ? '#16a34a' : ($r->persen>=50 ? '#ea580c' : '#dc2626') }};border-radius:4px;"></div>
 </div>
 <span style="font-size:12px;font-weight:700;color:#374151;">{{$r->persen}}%</span>
 </div>
 </td>
 </tr>
 @endforeach
 </tbody>
 </table>
 </div>
 </div>

</div>
@endsection
