<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\Izin;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Log;

class GuruWebController extends Controller
{
 public function home()
 {
 $guru = auth()->user();
 $hadirHariIni = Presensi::whereDate('created_at', Carbon::today())->count();
 $terlambat = Presensi::whereDate('created_at', Carbon::today())->where('status','Terlambat')->count();
 $izinHariIni = Izin::where('tanggal', Carbon::today()->toDateString())->count();
 $totalSiswa = Siswa::where('status','Aktif')->count();
 $absenTerbaru = Presensi::with('siswa')->whereDate('created_at', Carbon::today())->orderBy('created_at','desc')->take(5)->get();
 // Sinkronisasi: Hanya hitung pengajuan 'menunggu' untuk HARI INI saja
 $menungguPersetujuan = Izin::where('status_pengajuan', 'menunggu')
    ->whereDate('tanggal', Carbon::today('Asia/Jakarta'))
    ->count();

 return view('guru.home', compact('guru','hadirHariIni','terlambat','izinHariIni','totalSiswa','absenTerbaru', 'menungguPersetujuan'));
 }

 // Halaman scan QR (hapus form NIS manual)
 public function scan(Request $request)
 {
 $kelas = $request->kelas;
 $siswas = Siswa::where('status','Aktif')
 ->when($kelas, fn($q) => $q->where('kelas', $kelas))
 ->orderBy('nama')->get();

 return view('guru.scan', compact('siswas','kelas'));
 }

 // Halaman absen manual (ganti nama dari massal) - checkbox + pilih status Hadir/Izin/Sakit
 public function absenManual(Request $request)
 {
 $kelas = $request->kelas;
 $siswas = Siswa::where('status','Aktif')
 ->when($kelas, fn($q) => $q->where('kelas', $kelas))
 ->orderBy('kelas')->orderBy('nama')->get();

 return view('guru.absen_manual', compact('siswas','kelas'));
 }

 // Simpan absen manual
 public function simpanManual(Request $request)
 {
     \Illuminate\Support\Facades\DB::beginTransaction();
     try {
         if (!$request->has('absen') || !is_array($request->absen)) {
             return redirect()->back()->with('error', 'Pilih minimal satu siswa untuk diabsenkan.');
         }

         $guru = auth()->user();
         $berhasil = 0;
         $dilewati = 0;
         $today = Carbon::today('Asia/Jakarta')->toDateString();

         foreach ($request->absen as $index => $item) {
             if (!isset($item['nis'])) {
                 Log::warning("Indeks $index diabaikan karena NIS tidak ditemukan.");
                 continue;
             }

             $siswa = Siswa::where('nis', $item['nis'])->first();
             if (!$siswa) {
                 Log::warning("Siswa dengan NIS {$item['nis']} tidak ditemukan.");
                 continue;
             }

             $status = $item['status'] ?? null;
             if (!$status) {
                 Log::warning("Siswa {$siswa->nama} dilewati karena status kosong.");
                 continue;
             }

             // Proteksi duplikat
             $exists = Presensi::where('siswa_id', $siswa->id)->whereDate('created_at', $today)->exists() ||
                       Izin::where('siswa_id', $siswa->id)->where('tanggal', $today)->exists();

             if ($exists) {
                 $dilewati++;
                 continue;
             }

             if (in_array($status, ['Hadir', 'Terlambat'])) {
                 Presensi::create([
                     'siswa_id' => $siswa->id,
                     'guru_id' => $guru->id,
                     'status' => $status,
                     'keterangan' => 'Absen manual oleh Guru',
                 ]);
             } else {
                 Izin::create([
                     'siswa_id' => $siswa->id,
                     'guru_id' => $guru->id,
                     'jenis' => $status,
                     'keterangan' => 'Dicatat manual oleh Guru',
                     'tanggal' => $today,
                     'diajukan_oleh' => 'guru',
                     'status_pengajuan' => 'disetujui',
                 ]);
             }
             $berhasil++;
         }

         \Illuminate\Support\Facades\DB::commit();

         $pesan = "$berhasil siswa berhasil dicatat.";
         if ($dilewati > 0) $pesan .= " ($dilewati siswa dilewati karena sudah absen).";

         return redirect()->route('guru.absen-manual')->with('success', $pesan);

     } catch (\Exception $e) {
         \Illuminate\Support\Facades\DB::rollBack();
         Log::error("CRITICAL ERROR Simpan Manual: " . $e->getMessage() . " File: " . $e->getFile() . " Line: " . $e->getLine());
         return redirect()->back()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
     }
 }

 // Rekap
 public function rekap(Request $request)
 {
     $tanggal = $request->tanggal ?? Carbon::today()->toDateString();
     $kelas = $request->kelas;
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
         $buktiMap = [];
         for ($d = 1; $d <= $daysInMonth; $d++) {
             $currentDate = $carbonDate->copy()->day($d)->toDateString();
             $p = $presensiBulanIni->filter(fn($item) => Carbon::parse($item->created_at)->toDateString() == $currentDate)->first();
             $i = $izinBulanIni->filter(fn($item) => $item->tanggal->toDateString() == $currentDate)->first();

             if ($p) $absensi[$d] = 'H';
             elseif ($i) {
                 $absensi[$d] = ($i->jenis == 'Sakit' ? 'S' : 'I');
                 if ($i->bukti_path) $buktiMap[$d] = $i->bukti_path;
             }
             else $absensi[$d] = (Carbon::parse($currentDate)->isPast() && !Carbon::parse($currentDate)->isToday() ? 'A' : '');
         }

         $dataRekap[] = (object)[
             'siswa' => $siswa,
             'absensi' => $absensi,
             'buktiMap' => $buktiMap,
             'total' => (object)[
                 'H' => count(array_filter($absensi, fn($v) => $v == 'H')),
                 'S' => count(array_filter($absensi, fn($v) => $v == 'S')),
                 'I' => count(array_filter($absensi, fn($v) => $v == 'I')),
                 'A' => count(array_filter($absensi, fn($v) => $v == 'A')),
             ]
         ];
     }

     return view('guru.rekap', compact('dataRekap', 'tanggal', 'kelas', 'daysInMonth'));
 }

 public function exportPdf(Request $request)
 {
     $tanggal = $request->tanggal ?? Carbon::today()->toDateString();
     $kelas = $request->kelas;
     $carbonDate = Carbon::parse($tanggal);

     $siswas = Siswa::where('status', 'Aktif')
         ->when($kelas, fn($q) => $q->where('kelas', $kelas))
         ->orderBy('nama')->get();

     // Ambil data wali kelas (Guru yang sedang login)
     $waliKelas = auth()->user();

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

         $dataRekap[] = [
             'siswa' => $siswa,
             'absensi' => $absensi,
             'total' => [
                 'H' => count(array_filter($absensi, fn($v) => $v == 'H')),
                 'S' => count(array_filter($absensi, fn($v) => $v == 'S')),
                 'I' => count(array_filter($absensi, fn($v) => $v == 'I')),
                 'A' => count(array_filter($absensi, fn($v) => $v == 'A')),
             ]
         ];
     }

     $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.rekap.pdf_grid', [
         'data' => $dataRekap,
         'tanggal' => $tanggal,
         'kelas' => $kelas,
         'daysInMonth' => $daysInMonth,
         'monthName' => $carbonDate->isoFormat('MMMM Y'),
         'waliKelas' => $waliKelas
     ])->setPaper('a4', 'landscape');

     return $pdf->download("Rekap_Absen_Kelas{$kelas}_{$tanggal}.pdf");
 }

 public function persetujuan(Request $request)
 {
 $kelas = $request->kelas;
 // Sinkronisasi: Hanya tampilkan pengajuan yang untuk HARI INI agar data tidak menumpuk
 $pengajuans = Izin::with('siswa')
 ->where('status_pengajuan', 'menunggu')
 ->whereDate('tanggal', Carbon::today('Asia/Jakarta'))
 ->when($kelas, fn($q) => $q->whereHas('siswa', fn($sq) => $sq->where('kelas', $kelas)))
 ->orderBy('tanggal', 'desc')
 ->get();

 return view('guru.persetujuan', compact('pengajuans', 'kelas'));
 }

 public function konfirmasiIzin(Request $request, $id)
 {
 $request->validate([
 'aksi' => 'required|in:disetujui,ditolak'
 ]);

 $izin = Izin::with('siswa.parent')->findOrFail($id);
 $izin->update([
 'status_pengajuan' => $request->aksi,
 'guru_id' => auth()->id()
 ]);

 // Kirim Notifikasi ke Wali Murid
 try {
 if ($izin->siswa->parent?->fcm_token) {
 $pesan = $request->aksi == 'disetujui'
 ? "Pengajuan {$izin->jenis} untuk {$izin->siswa->nama} pada tanggal {$izin->tanggal->format('d/m/Y')} telah DISETUJUI."
 : "Pengajuan {$izin->jenis} untuk {$izin->siswa->nama} pada tanggal {$izin->tanggal->format('d/m/Y')} DITOLAK.";

 app(FirebaseService::class)->sendNotification(
 $izin->siswa->parent->fcm_token,
 "Status Pengajuan {$izin->jenis}",
 $pesan
 );
 }
 } catch (\Exception $e) {
 Log::error("Gagal kirim notif konfirmasi: " . $e->getMessage());
 }

 return redirect()->back()->with('success', "Pengajuan berhasil " . $request->aksi);
 }
}
