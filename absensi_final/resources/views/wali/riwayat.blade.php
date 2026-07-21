@extends('layouts.admin')
@section('title','Riwayat '.$siswa->nama)
@section('page-title','Riwayat Absen')
@section('content')

<div style="margin-bottom:18px;">
 <a href="{{ route('wali.home') }}" class="btn btn-ghost btn-sm">Kembali ke Beranda</a>
</div>

<div class="card" style="margin-bottom:18px;">
 <div class="card-body" style="padding:16px 20px;display:flex;align-items:center;gap:16px;">
 <div style="width:48px;height:48px;background:#dbeafe;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:800;color:#1d4ed8;flex-shrink:0;">
 {{ strtoupper(substr($siswa->nama,0,1)) }}
 </div>
 <div>
 <div style="font-size:18px;font-weight:800;color:#0f172a;">{{ $siswa->nama }}</div>
 <div style="font-size:13px;color:#64748b;margin-top:2px;">Kelas {{ $siswa->kelas }} &nbsp;|&nbsp; NIS: {{ $siswa->nis }}</div>
 </div>
 </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;">
 <div class="card">
 <div class="card-header">
 <span class="card-title">Riwayat Kehadiran</span>
 <span style="font-size:12px;color:#64748b;">{{ $presensis->total() }} data</span>
 </div>
 <table class="tbl">
 <thead><tr><th>Tanggal</th><th>Jam</th><th>Status</th></tr></thead>
 <tbody>
 @forelse($presensis as $p)
 <tr>
 <td>{{ \Carbon\Carbon::parse($p->created_at)->isoFormat('D MMM Y') }}</td>
 <td style="font-weight:700;color:#1e3a5f;">{{ \Carbon\Carbon::parse($p->created_at)->format('H:i') }}</td>
 <td><span class="badge {{ $p->status=='Hadir'?'badge-green':'badge-orange' }}">{{ $p->status }}</span></td>
 </tr>
 @empty
 <tr><td colspan="3" style="text-align:center;padding:24px;color:#94a3b8;">Belum ada data</td></tr>
 @endforelse
 </tbody>
 </table>
 <div style="padding:12px 16px;">{{ $presensis->links() }}</div>
 </div>

 <div class="card">
 <div class="card-header">
 <span class="card-title">Riwayat Izin dan Sakit</span>
 <span style="font-size:12px;color:#64748b;">{{ $izins->total() }} data</span>
 </div>
 <table class="tbl">
 <thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th>Berkas</th></tr></thead>
 <tbody>
 @forelse($izins as $iz)
 <tr>
 <td>{{ \Carbon\Carbon::parse($iz->tanggal)->isoFormat('D MMM Y') }}</td>
 <td><span class="badge {{ $iz->jenis=='Sakit'?'badge-red':'badge-blue' }}">{{ $iz->jenis }}</span></td>
 <td style="color:#64748b;font-size:13px;">{{ $iz->keterangan ?? '-' }}</td>
 <td>
    @if($iz->bukti_path)
        <a href="/api/lampiran/{{ $iz->bukti_path }}" target="_blank" class="btn btn-ghost btn-sm">Lihat</a>
    @else
        <span style="color:#cbd5e1">-</span>
    @endif
 </td>
 </tr>
 @empty
 <tr><td colspan="4" style="text-align:center;padding:24px;color:#94a3b8;">Belum ada data</td></tr>
 @endforelse
 </tbody>
 </table>
 <div style="padding:12px 16px;">{{ $izins->links() }}</div>
 </div>
</div>
@endsection
