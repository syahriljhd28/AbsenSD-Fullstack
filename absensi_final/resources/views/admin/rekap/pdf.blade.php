<!DOCTYPE html>
<html lang="id">
<head>
 <meta charset="UTF-8">
 <style>
 body { font-family: Arial, sans-serif; font-size: 11px; }
 h2 { text-align: center; color: #800000; margin-bottom: 5px; }
 p { text-align: center; margin-top: 0; color: #666; }
 table { width: 100%; border-collapse: collapse; margin-top: 10px; }
 th, td { border: 1px solid #ddd; padding: 8px 10px; text-align: left; }
 th { background: #800000; color: white; text-transform: uppercase; font-size: 10px; }
 tr:nth-child(even) { background: #f9f9f9; }
 .status-box { padding: 3px 8px; border-radius: 4px; font-weight: bold; color: white; display: inline-block; font-size: 9px; }
 .bg-hadir { background: #10B981; }
 .bg-terlambat { background: #F59E0B; }
 .bg-sakit { background: #EF4444; }
 .bg-izin { background: #3B82F6; }
 .footer-summary { margin-top: 20px; padding: 10px; border-top: 2px solid #800000; }
 </style>
</head>
<body>
 <h2>{{ $title ?? 'REKAP ABSENSI SISWA' }}</h2>
 <p>{{ $kelas ? 'Kelas '.$kelas.' | ' : '' }}{{ $dateRange ?? \Carbon\Carbon::parse($tanggal)->isoFormat('dddd, D MMMM Y') }}</p>

 <h3>A. Data Kehadiran (Scan QR)</h3>
 <table>
 <thead>
 <tr>
 <th style="width: 30px; text-align: center;">No</th>
 <th>NIS</th>
 <th>Nama Siswa</th>
 <th style="text-align: center;">Kelas</th>
 <th style="text-align: center;">Status</th>
 <th style="text-align: center;">Jam Masuk</th>
 </tr>
 </thead>
 <tbody>
 @forelse($presensis as $i => $p)
 <tr>
 <td style="text-align: center;">{{ $i+1 }}</td>
 <td>{{ $p->siswa->nis ?? '-' }}</td>
 <td style="font-weight: bold;">{{ $p->siswa->nama ?? '-' }}</td>
 <td style="text-align: center;">{{ $p->siswa->kelas ?? '-' }}</td>
 <td style="text-align: center;">
 <span class="status-box {{ $p->status=='Hadir'?'bg-hadir':'bg-terlambat' }}">{{ strtoupper($p->status) }}</span>
 </td>
 <td style="text-align: center;">{{ \Carbon\Carbon::parse($p->created_at)->format('H:i') }}</td>
 </tr>
 @empty
 <tr><td colspan="6" style="text-align:center; padding: 20px;">Tidak ada data scan hari ini.</td></tr>
 @endforelse
 </tbody>
 </table>

 @if(count($izins) > 0)
 <h3 style="margin-top: 25px;">B. Data Izin & Sakit</h3>
 <table>
 <thead>
 <tr>
 <th style="width: 30px; text-align: center;">No</th>
 <th>Nama Siswa</th>
 <th style="text-align: center;">Kelas</th>
 <th style="text-align: center;">Jenis</th>
 <th>Keterangan</th>
 </tr>
 </thead>
 <tbody>
 @foreach($izins as $idx => $iz)
 <tr>
 <td style="text-align: center;">{{ $idx+1 }}</td>
 <td style="font-weight: bold;">{{ $iz->siswa->nama ?? '-' }}</td>
 <td style="text-align: center;">{{ $iz->siswa->kelas ?? '-' }}</td>
 <td style="text-align: center;">
 <span class="status-box {{ $iz->jenis=='Sakit'?'bg-sakit':'bg-izin' }}">{{ strtoupper($iz->jenis) }}</span>
 </td>
 <td>{{ $iz->keterangan ?? '-' }}</td>
 </tr>
 @endforeach
 </tbody>
 </table>
 @endif

 <div class="footer-summary">
 <table style="border: none; width: auto; margin-left: 0;">
 <tr style="border: none; background: none;">
 <td style="border: none; padding: 4px 0;">Total Hadir:</td>
 <td style="border: none; padding: 4px 10px;"><strong>{{ $presensis->where('status','Hadir')->count() }}</strong></td>
 </tr>
 <tr style="border: none; background: none;">
 <td style="border: none; padding: 4px 0;">Total Terlambat:</td>
 <td style="border: none; padding: 4px 10px;"><strong>{{ $presensis->where('status','Terlambat')->count() }}</strong></td>
 </tr>
 <tr style="border: none; background: none;">
 <td style="border: none; padding: 4px 0;">Total Izin/Sakit:</td>
 <td style="border: none; padding: 4px 10px;"><strong>{{ count($izins) }}</strong></td>
 </tr>
 </table>
 </div>

 <div style="margin-top: 40px; float: right; width: 200px; text-align: center;">
 <p>Dicetak pada: {{ date('d/m/Y H:i') }}</p>
 <br><br><br>
 <p><strong>Petugas Absensi</strong></p>
 </div>
</body>
</html>
