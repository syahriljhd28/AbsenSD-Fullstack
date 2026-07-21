<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Siswa;
use App\Models\User;
use App\Models\Presensi;
use App\Models\Izin;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class AdminController extends Controller
{
 // Dashboard utama
 public function dashboard()
 {
 $totalSiswa = Siswa::where('status', 'Aktif')->count();
 $hadirHariIni = Presensi::whereDate('created_at', Carbon::today())->count();
 $izinHariIni = Izin::where('tanggal', Carbon::today()->toDateString())->count();
 $totalGuru = User::where('role', 'guru')->count();
 $alphaHariIni = max(0, $totalSiswa - $hadirHariIni - $izinHariIni);

 $presensitTerbaru = Presensi::with('siswa')
 ->whereDate('created_at', Carbon::today())
 ->orderBy('created_at', 'desc')
 ->take(8)->get();

 // Rekap per kelas untuk progress bar
 $rekapPerKelas = collect(range(1, 6))->map(function ($i) {
 $total = Siswa::where('kelas', $i)->where('status', 'Aktif')->count();
 $hadir = Presensi::whereDate('created_at', Carbon::today('Asia/Jakarta'))
 ->whereHas('siswa', fn($q) => $q->where('kelas', $i))->count();
 $izin = Izin::where('tanggal', Carbon::today('Asia/Jakarta')->toDateString())
 ->whereHas('siswa', fn($q) => $q->where('kelas', $i))->count();
 return (object)[
 'kelas' => $i,
 'total' => $total,
 'hadir' => $hadir,
 'izin' => $izin,
 'persen' => $total > 0 ? round(($hadir + $izin) / $total * 100) : 0
 ];
 })->filter(fn($r) => $r->total > 0);

 return view('admin.dashboard', compact(
 'totalSiswa', 'hadirHariIni', 'izinHariIni',
 'totalGuru', 'alphaHariIni', 'presensitTerbaru', 'rekapPerKelas'
 ));
 }

 // Halaman manajemen siswa
 public function siswaIndex(Request $request)
 {
 $query = Siswa::with('parent')->orderBy('kelas')->orderBy('nama');
 if ($request->filled('search')) {
 $query->where(function($q) use ($request) {
 $q->where('nama', 'like', '%' . $request->search . '%')
 ->orWhere('nis', 'like', '%' . $request->search . '%');
 });
 }
 if ($request->filled('kelas')) $query->where('kelas', $request->kelas);
 if ($request->filled('status')) $query->where('status', $request->status);

 $siswas = $query->get();
 $walis = User::where('role', 'ortu')->orderBy('name')->get();
 return view('admin.siswa.index', compact('siswas', 'walis'));
 }

 // Edit status siswa
 public function editStatus(Request $request, $id)
 {
 $request->validate(['status' => 'required|in:Aktif,Lulus,Pindah,Tinggal']);
 $siswa = Siswa::findOrFail($id);
 $siswa->update(['status' => $request->status]);
 return redirect()->back()->with('success', 'Status ' . $siswa->nama . ' diubah ke ' . $request->status);
 }

 // Hubungkan wali ke siswa
 public function hubungWali(Request $request, $id)
 {
 $request->validate(['parent_id' => 'nullable|exists:users,id']);
 $siswa = Siswa::findOrFail($id);
 $siswa->update(['parent_id' => $request->parent_id ?: null]);
 return redirect()->back()->with('success', 'Wali murid ' . $siswa->nama . ' berhasil diperbarui.');
 }

 // Halaman rekap absensi
 public function rekapIndex(Request $request)
 {
     $tanggal = $request->tanggal ?? Carbon::today()->toDateString();
     $kelas = $request->kelas;
     $range = $request->range ?? 'harian';
     $carbonDate = Carbon::parse($tanggal);

     $siswas = Siswa::where('status', 'Aktif')
         ->when($kelas, fn($q) => $q->where('kelas', $kelas))
         ->orderBy('nama')->get();

     $dataRekap = [];
     $startDate = $carbonDate->copy()->startOfMonth();
     $endDate = $carbonDate->copy()->endOfMonth();
     $daysInMonth = $carbonDate->daysInMonth;

     foreach ($siswas as $siswa) {
         $presensiBulanIni = Presensi::where('siswa_id', $siswa->id)
             ->whereBetween('created_at', [$startDate->startOfDay(), $endDate->endOfDay()])
             ->get();

         $izinBulanIni = Izin::where('siswa_id', $siswa->id)
             ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
             ->get();

         $absensi = [];
         for ($d = 1; $d <= $daysInMonth; $d++) {
             $currentDate = $carbonDate->copy()->day($d)->toDateString();
             $p = $presensiBulanIni->filter(fn($item) => Carbon::parse($item->created_at)->toDateString() == $currentDate)->first();
             $i = $izinBulanIni->filter(fn($item) => $item->tanggal->toDateString() == $currentDate)->first();

             if ($p) $absensi[$d] = 'H';
             elseif ($i) $absensi[$d] = ($i->jenis == 'Sakit' ? 'S' : 'I');
             else $absensi[$d] = (Carbon::parse($currentDate)->isPast() && !Carbon::parse($currentDate)->isToday() ? 'A' : '');
         }

         $dataRekap[] = (object)[
             'siswa' => $siswa,
             'absensi' => $absensi,
             'total' => (object)[
                 'H' => count(array_filter($absensi, fn($v) => $v == 'H')),
                 'S' => count(array_filter($absensi, fn($v) => $v == 'S')),
                 'I' => count(array_filter($absensi, fn($v) => $v == 'I')),
                 'A' => count(array_filter($absensi, fn($v) => $v == 'A')),
             ]
         ];
     }

     return view('admin.rekap.index', compact('dataRekap', 'tanggal', 'kelas', 'daysInMonth', 'range'));
 }

 // Export rekap PDF
 public function rekapPdf(Request $request)
 {
     $tanggal = $request->tanggal ?? Carbon::today()->toDateString();
     $kelas = $request->kelas;
     $carbonDate = Carbon::parse($tanggal);

     $siswas = Siswa::where('status', 'Aktif')
         ->when($kelas, fn($q) => $q->where('kelas', $kelas))
         ->orderBy('nama')->get();

     $waliKelas = User::where('role', 'guru')
         ->whereHas('presensis', function($q) use ($kelas) {
             $q->whereHas('siswa', fn($sq) => $sq->where('kelas', $kelas));
         })->first();

     $dataRekap = [];
     $startDate = $carbonDate->copy()->startOfMonth();
     $endDate = $carbonDate->copy()->endOfMonth();
     $daysInMonth = $carbonDate->daysInMonth;

     foreach ($siswas as $siswa) {
         $presensiBulanIni = Presensi::where('siswa_id', $siswa->id)
             ->whereBetween('created_at', [$startDate->startOfDay(), $endDate->endOfDay()])
             ->get();

         $izinBulanIni = Izin::where('siswa_id', $siswa->id)
             ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
             ->get();

         $absensi = [];
         for ($d = 1; $d <= $daysInMonth; $d++) {
             $currentDate = $carbonDate->copy()->day($d)->toDateString();
             $p = $presensiBulanIni->filter(fn($item) => Carbon::parse($item->created_at)->toDateString() == $currentDate)->first();
             $i = $izinBulanIni->filter(fn($item) => $item->tanggal->toDateString() == $currentDate)->first();

             if ($p) $absensi[$d] = 'H';
             elseif ($i) $absensi[$d] = ($i->jenis == 'Sakit' ? 'S' : 'I');
             else $absensi[$d] = (Carbon::parse($currentDate)->isPast() && !Carbon::parse($currentDate)->isToday() ? 'A' : '');
         }

         $dataRekap[] = (object)[
             'siswa' => $siswa,
             'absensi' => $absensi,
             'total' => (object)[
                 'H' => count(array_filter($absensi, fn($v) => $v == 'H')),
                 'S' => count(array_filter($absensi, fn($v) => $v == 'S')),
                 'I' => count(array_filter($absensi, fn($v) => $v == 'I')),
                 'A' => count(array_filter($absensi, fn($v) => $v == 'A')),
             ]
         ];
     }

     $pdf = Pdf::loadView('admin.rekap.pdf_grid', [
         'data' => $dataRekap,
         'tanggal' => $tanggal,
         'kelas' => $kelas,
         'daysInMonth' => $daysInMonth,
         'monthName' => $carbonDate->isoFormat('MMMM Y'),
         'waliKelas' => $waliKelas
     ])->setPaper('a4', 'landscape');

     return $pdf->stream('Rekap_Absen_' . $tanggal . '.pdf');
 }

 // Export rekap Excel (Format XML Spreadsheet agar tidak butuh library tambahan)
 public function rekapExcel(Request $request)
 {
     $tanggal = $request->tanggal ?? Carbon::today()->toDateString();
     $kelas = $request->kelas;
     $carbonDate = Carbon::parse($tanggal);
     $daysInMonth = $carbonDate->daysInMonth;
     $monthName = strtoupper($carbonDate->isoFormat('MMMM Y'));

     $siswas = Siswa::where('status', 'Aktif')->when($kelas, fn($q) => $q->where('kelas', $kelas))->orderBy('nama')->get();

     $output = '<?xml version="1.0"?>
     <?mso-application progid="Excel.Sheet"?>
     <Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
      xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:x="urn:schemas-microsoft-com:office:excel"
      xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
      xmlns:html="http://www.w3.org/TR/REC-html40">
      <Styles>
       <Style ss:ID="Default" ss:Name="Normal">
        <Alignment ss:Vertical="Center"/>
        <Borders/>
        <Font ss:FontName="Arial"/>
        <Interior/>
        <NumberFormat/>
        <Protection/>
       </Style>
       <Style ss:ID="Header">
        <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
        <Borders>
         <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
         <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
         <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
         <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Font ss:Bold="1" ss:Size="9"/>
        <Interior ss:Color="#F2F2F2" ss:Pattern="Solid"/>
       </Style>
       <Style ss:ID="DataCenter">
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
        <Borders>
         <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
         <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
         <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
         <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Font ss:Size="9"/>
       </Style>
       <Style ss:ID="DataLeft">
        <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
        <Borders>
         <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
         <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
         <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
         <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Font ss:Size="9"/>
       </Style>
       <Style ss:ID="Title">
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
        <Font ss:Bold="1" ss:Size="12"/>
       </Style>
      </Styles>
      <Worksheet ss:Name="Rekap Absensi">
       <Table ss:ExpandedColumnCount="'.($daysInMonth + 8).'" ss:ExpandedRowCount="'.(count($siswas) + 10).'" x:FullColumns="1" x:FullRows="1">
        <Column ss:Width="30"/> <!-- No -->
        <Column ss:Width="80"/> <!-- NISN -->
        <Column ss:Width="150"/> <!-- Nama -->
        <Column ss:Width="30"/> <!-- LP -->';

        for($i=1; $i<=$daysInMonth; $i++) {
            $output .= '<Column ss:Width="20"/>'; // Tanggal
        }
        $output .= '<Column ss:Width="25"/> <!-- S -->
                    <Column ss:Width="25"/> <!-- I -->
                    <Column ss:Width="25"/> <!-- A -->
                    <Column ss:Width="25"/> <!-- H -->';

        // Judul
        $output .= '<Row ss:AutoFitHeight="0" ss:Height="20">
         <Cell ss:MergeAcross="'.($daysInMonth + 7).'" ss:StyleID="Title"><Data ss:Type="String">DAFTAR HADIR SISWA - KELAS '.$kelas.'</Data></Cell>
        </Row>
        <Row ss:AutoFitHeight="0" ss:Height="15">
         <Cell ss:MergeAcross="'.($daysInMonth + 7).'" ss:StyleID="Title"><Data ss:Type="String">BULAN: '.$monthName.'</Data></Cell>
        </Row>
        <Row ss:Index="4">
         <Cell ss:StyleID="Header"><Data ss:Type="String">NO</Data></Cell>
         <Cell ss:StyleID="Header"><Data ss:Type="String">NISN</Data></Cell>
         <Cell ss:StyleID="Header"><Data ss:Type="String">NAMA SISWA</Data></Cell>
         <Cell ss:StyleID="Header"><Data ss:Type="String">L/P</Data></Cell>';
         for($i=1; $i<=$daysInMonth; $i++) { $output .= '<Cell ss:StyleID="Header"><Data ss:Type="Number">'.$i.'</Data></Cell>'; }
         $output .= '<Cell ss:StyleID="Header"><Data ss:Type="String">S</Data></Cell>
                     <Cell ss:StyleID="Header"><Data ss:Type="String">I</Data></Cell>
                     <Cell ss:StyleID="Header"><Data ss:Type="String">A</Data></Cell>
                     <Cell ss:StyleID="Header"><Data ss:Type="String">H</Data></Cell>
        </Row>';

        // Data Siswa
        foreach ($siswas as $idx => $siswa) {
            $presensiBulanIni = Presensi::where('siswa_id', $siswa->id)
                ->whereBetween('created_at', [$carbonDate->copy()->startOfMonth()->startOfDay(), $carbonDate->copy()->endOfMonth()->endOfDay()])
                ->get();
            $izinBulanIni = Izin::where('siswa_id', $siswa->id)
                ->whereBetween('tanggal', [$carbonDate->copy()->startOfMonth()->toDateString(), $carbonDate->copy()->endOfMonth()->toDateString()])
                ->get();

            $totalS = 0; $totalI = 0; $totalA = 0; $totalH = 0;

            $output .= '<Row ss:Height="15">
             <Cell ss:StyleID="DataCenter"><Data ss:Type="Number">'.($idx+1).'</Data></Cell>
             <Cell ss:StyleID="DataCenter"><Data ss:Type="String">'.$siswa->nis.'</Data></Cell>
             <Cell ss:StyleID="DataLeft"><Data ss:Type="String">'.strtoupper($siswa->nama).'</Data></Cell>
             <Cell ss:StyleID="DataCenter"><Data ss:Type="String">'.$siswa->jenis_kelamin.'</Data></Cell>';

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $currentDate = $carbonDate->copy()->day($d)->toDateString();
                $p = $presensiBulanIni->filter(fn($item) => Carbon::parse($item->created_at)->toDateString() == $currentDate)->first();
                $i = $izinBulanIni->filter(fn($item) => $item->tanggal->toDateString() == $currentDate)->first();

                $val = '';
                if ($p) { $val = 'H'; $totalH++; }
                elseif ($i) {
                    $val = ($i->jenis == 'Sakit' ? 'S' : 'I');
                    if($val == 'S') $totalS++; else $totalI++;
                } else {
                    if (Carbon::parse($currentDate)->isPast() && !Carbon::parse($currentDate)->isToday()) { $val = 'A'; $totalA++; }
                }
                $output .= '<Cell ss:StyleID="DataCenter"><Data ss:Type="String">'.$val.'</Data></Cell>';
            }

            $output .= '<Cell ss:StyleID="DataCenter"><Data ss:Type="'.($totalS?'Number':'String').'">'.($totalS?:'').'</Data></Cell>
                        <Cell ss:StyleID="DataCenter"><Data ss:Type="'.($totalI?'Number':'String').'">'.($totalI?:'').'</Data></Cell>
                        <Cell ss:StyleID="DataCenter"><Data ss:Type="'.($totalA?'Number':'String').'">'.($totalA?:'').'</Data></Cell>
                        <Cell ss:StyleID="DataCenter"><Data ss:Type="'.($totalH?'Number':'String').'">'.($totalH?:'').'</Data></Cell>
            </Row>';
        }

        $output .= '   </Table>
       <WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">
        <PageSetup>
         <Layout x:Orientation="Landscape"/>
        </PageSetup>
        <Print>
         <ValidPrinterInfo/>
         <PaperSizeIndex>9</PaperSizeIndex>
         <HorizontalResolution>600</HorizontalResolution>
         <VerticalResolution>600</VerticalResolution>
        </Print>
        <Selected/>
        <Panes>
         <Pane>
          <Number>3</Number>
          <ActiveRow>1</ActiveRow>
          <ActiveCol>1</ActiveCol>
         </Pane>
        </Panes>
        <ProtectObjects>False</ProtectObjects>
        <ProtectScenarios>False</ProtectScenarios>
       </WorksheetOptions>
      </Worksheet>
     </Workbook>';

     return response($output)
        ->header('Content-Type', 'application/vnd.ms-excel')
        ->header('Content-Disposition', 'attachment; filename="Rekap_Absen_'.$kelas.'_'.$tanggal.'.xls"');
 }

 // Export rekap CSV
 public function rekapCsv(Request $request)
 {
 $kelas = $request->kelas;
 $tanggal = $request->tanggal ?? Carbon::today()->toDateString();

 $presensis = Presensi::with('siswa')
 ->whereDate('created_at', $tanggal)
 ->when($kelas, fn($q) => $q->whereHas('siswa', fn($sq) => $sq->where('kelas', $kelas)))
 ->orderBy('created_at')
 ->get();

 $izins = Izin::with('siswa')
 ->where('tanggal', $tanggal)
 ->when($kelas, fn($q) => $q->whereHas('siswa', fn($sq) => $sq->where('kelas', $kelas)))
 ->get();

 $namaFile = 'Rekap_Absen_' . $tanggal . ($kelas ? '_Kelas' . $kelas : '') . '.csv';

 $headers = [
 'Content-Type' => 'text/csv; charset=UTF-8',
 'Content-Disposition' => 'attachment; filename="' . $namaFile . '"',
 ];

 $callback = function () use ($presensis, $izins, $tanggal, $kelas) {
 $handle = fopen('php://output', 'w');

 // BOM agar Excel membaca UTF-8 dengan benar
 fputs($handle, "\xEF\xBB\xBF");

 // Baris judul
 fputcsv($handle, ['Rekap Absensi' . ($kelas ? ' - Kelas ' . $kelas : ' Semua Kelas')]);
 fputcsv($handle, ['Tanggal', Carbon::parse($tanggal)->translatedFormat('d F Y')]);
 fputcsv($handle, []);

 // Header kolom kehadiran
 fputcsv($handle, ['No', 'NIS', 'Nama Siswa', 'Kelas', 'Status', 'Jam Masuk']);

 foreach ($presensis as $i => $p) {
 fputcsv($handle, [
 $i + 1,
 $p->siswa->nis ?? '-',
 $p->siswa->nama ?? '-',
 $p->siswa->kelas ?? '-',
 $p->status,
 Carbon::parse($p->created_at)->format('H:i'),
 ]);
 }

 // Baris kosong pemisah sebelum data izin
 fputcsv($handle, []);
 fputcsv($handle, ['Izin dan Sakit']);
 fputcsv($handle, ['Nama Siswa', 'Kelas', 'Jenis', 'Keterangan']);

 foreach ($izins as $iz) {
 fputcsv($handle, [
 $iz->siswa->nama ?? '-',
 $iz->siswa->kelas ?? '-',
 $iz->jenis,
 $iz->keterangan ?? '-',
 ]);
 }

 // Ringkasan
 fputcsv($handle, []);
 fputcsv($handle, ['Total Hadir', $presensis->where('status', 'Hadir')->count()]);
 fputcsv($handle, ['Total Terlambat', $presensis->where('status', 'Terlambat')->count()]);
 fputcsv($handle, ['Total Izin/Sakit', $izins->count()]);

 fclose($handle);
 };

 return response()->stream($callback, 200, $headers);
 }

 // Riwayat absen per siswa
 public function riwayatSiswa($id)
 {
 $siswa = Siswa::with('parent')->findOrFail($id);
 $presensis = Presensi::where('siswa_id', $id)->orderBy('created_at', 'desc')->paginate(20);
 $izins = Izin::where('siswa_id', $id)->orderBy('tanggal', 'desc')->paginate(20);
 return view('admin.siswa.riwayat', compact('siswa', 'presensis', 'izins'));
 }
}
