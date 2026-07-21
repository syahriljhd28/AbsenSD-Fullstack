@extends('layouts.admin')
@section('title', 'Rekap Absensi')
@section('page-title', 'Rekap Absensi Bulanan')

@section('content')
<style>
    .filter-card { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 24px; }
    .filter-body { padding: 20px; }
    .search-bar { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }

    .table-container { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; padding: 20px; }
    .rekap-table { width: 100%; border-collapse: collapse; font-size: 11px; }
    .rekap-table th, .rekap-table td { border: 1px solid #e2e8f0; text-align: center; padding: 4px 2px; }
    .rekap-table thead th { background: #f8fafc; font-weight: 700; color: #475569; text-transform: uppercase; }

    .col-nama { text-align: left !important; padding-left: 8px !important; min-width: 150px; }
    .col-tgl { width: 22px; }
    .col-summary { width: 25px; font-weight: bold; background: #f1f5f9; }

    .mark-h { color: #10b981; font-weight: bold; }
    .mark-s { color: #3b82f6; font-weight: bold; }
    .mark-i { color: #f59e0b; font-weight: bold; }
    .mark-a { color: #ef4444; font-weight: bold; }

    .legend { display: flex; gap: 15px; margin-top: 15px; font-size: 12px; font-weight: 600; }
    .legend-item { display: flex; align-items: center; gap: 4px; }
    .legend-item span { font-size: 14px; }
</style>

{{-- FILTER --}}
<div class="filter-card">
    <div class="filter-body">
        <form method="GET" action="{{ route('admin.rekap.index') }}" class="search-bar">
            <div style="flex: 1; min-width: 200px;">
                <label class="form-label" style="font-size: 12px; margin-bottom: 4px; display: block;">Pilih Bulan</label>
                <input type="date" name="tanggal" class="form-control" value="{{ $tanggal }}">
            </div>
            <div style="width: 180px;">
                <label class="form-label" style="font-size: 12px; margin-bottom: 4px; display: block;">Pilih Kelas</label>
                <select name="kelas" class="form-control">
                    <option value="">Semua Kelas</option>
                    @for($i=1;$i<=6;$i++)
                    <option value="{{ $i }}" {{ request('kelas')==$i?'selected':'' }}>Kelas {{ $i }}</option>
                    @endfor
                </select>
            </div>
            <div style="display: flex; gap: 8px; align-items: flex-end; padding-top: 18px;">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
                <a href="{{ route('admin.rekap.pdf', ['tanggal' => $tanggal, 'kelas' => request('kelas')]) }}" target="_blank" class="btn btn-danger">Export PDF</a>
                <a href="{{ route('admin.rekap.excel', ['tanggal' => $tanggal, 'kelas' => request('kelas')]) }}" class="btn btn-success">Export Excel</a>
                <button type="button" class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#modalKepsek">Setting Kepsek</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Setting Kepsek --}}
<div class="modal fade" id="modalKepsek" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('admin.settings.update-kepsek') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Pengaturan Kepala Sekolah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @php
                    $sk_nama = \DB::table('settings')->where('key', 'nama_kepsek')->value('value');
                    $sk_nip = \DB::table('settings')->where('key', 'nip_kepsek')->value('value');
                @endphp
                <div class="mb-3">
                    <label class="form-label">Nama Kepala Sekolah</label>
                    <input type="text" name="nama_kepsek" class="form-control" value="{{ $sk_nama }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">NIP</label>
                    <input type="text" name="nip_kepsek" class="form-control" value="{{ $sk_nip }}" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<div class="table-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h5 style="margin: 0; font-weight: 700;">Rekap Bulan: {{ \Carbon\Carbon::parse($tanggal)->isoFormat('MMMM Y') }}</h5>
        <div class="legend">
            <div class="legend-item"><span class="mark-h">✔</span> Hadir</div>
            <div class="legend-item"><span class="mark-s">S</span> Sakit</div>
            <div class="legend-item"><span class="mark-i">I</span> Izin</div>
            <div class="legend-item"><span class="mark-a">A</span> Alpha</div>
        </div>
    </div>

    <div style="overflow-x: auto;">
        <table class="rekap-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 40px;">No</th>
                    <th rowspan="2">Nama Siswa</th>
                    <th rowspan="2" style="width: 40px;">L/P</th>
                    <th colspan="{{ $daysInMonth }}">Tanggal</th>
                    <th colspan="4">Total</th>
                </tr>
                <tr>
                    @for($d=1; $d<=$daysInMonth; $d++)
                        <th class="col-tgl">{{ $d }}</th>
                    @endfor
                    <th class="col-summary">S</th>
                    <th class="col-summary">I</th>
                    <th class="col-summary">A</th>
                    <th class="col-summary">H</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dataRekap as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="col-nama">{{ strtoupper($row->siswa->nama) }}</td>
                    <td>{{ $row->siswa->jenis_kelamin ?? '-' }}</td>
                    @for($d=1; $d<=$daysInMonth; $d++)
                        <td>
                            @if($row->absensi[$d] == 'H')
                                <span class="mark-h">✔</span>
                            @elseif($row->absensi[$d] == 'S')
                                <span class="mark-s">S</span>
                            @elseif($row->absensi[$d] == 'I')
                                <span class="mark-i">I</span>
                            @elseif($row->absensi[$d] == 'A')
                                <span class="mark-a">A</span>
                            @endif
                        </td>
                    @endfor
                    <td class="col-summary">{{ $row->total->S ?: '' }}</td>
                    <td class="col-summary">{{ $row->total->I ?: '' }}</td>
                    <td class="col-summary">{{ $row->total->A ?: '' }}</td>
                    <td class="col-summary">{{ $row->total->H ?: '' }}</td>
                </tr>
                @empty
                <tr><td colspan="{{ $daysInMonth + 7 }}">Tidak ada data siswa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
