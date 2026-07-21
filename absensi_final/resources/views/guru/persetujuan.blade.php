@extends('layouts.admin')
@section('title','Persetujuan Izin')
@section('page-title','Persetujuan Izin')
@section('content')

<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 18px;">
        <form method="GET" action="{{ route('guru.persetujuan') }}" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <span style="font-size:13px;font-weight:600;color:#374151;white-space:nowrap;">Filter Kelas:</span>
            <select name="kelas" class="form-control" style="width:140px;" onchange="this.form.submit()">
                <option value="">Semua Kelas</option>
                @for($i=1;$i<=6;$i++)
                <option value="{{ $i }}" {{ $kelas==$i?'selected':'' }}>Kelas {{ $i }}</option>
                @endfor
            </select>
            <a href="{{ route('guru.persetujuan') }}" class="btn btn-ghost btn-sm">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">Daftar Pengajuan Izin/Sakit dari Wali Murid</span>
    </div>
    <div class="card-body">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Siswa</th>
                    <th>Kelas</th>
                    <th>Jenis</th>
                    <th>Tanggal</th>
                    <th>Keterangan</th>
                    <th>Berkas</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pengajuans as $p)
                <tr>
                    <td style="font-weight:600;">{{ $p->siswa->nama }}</td>
                    <td>{{ $p->siswa->kelas }}</td>
                    <td>
                        <span class="badge {{ $p->jenis == 'Izin' ? 'badge-blue' : 'badge-orange' }}">
                            {{ $p->jenis }}
                        </span>
                    </td>
                    <td>{{ $p->tanggal->format('d/m/Y') }}</td>
                    <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $p->keterangan }}">
                        {{ $p->keterangan }}
                    </td>
                    <td>
                        @if($p->bukti_path)
                            <a href="/api/lampiran/{{ $p->bukti_path }}" target="_blank" class="btn btn-ghost btn-sm">
                                Lihat Berkas
                            </a>
                        @else
                            <span style="color:#94a3b8; font-size:12px;">Tanpa Berkas</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex; gap:8px;">
                            <form action="{{ route('guru.persetujuan.konfirmasi', $p->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="aksi" value="disetujui">
                                <button type="submit" class="btn btn-success btn-sm">Setujui</button>
                            </form>
                            <form action="{{ route('guru.persetujuan.konfirmasi', $p->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="aksi" value="ditolak">
                                <button type="submit" class="btn btn-danger btn-sm">Tolak</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align:center;padding:40px;color:#94a3b8;">
                        Tidak ada pengajuan izin yang menunggu persetujuan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
