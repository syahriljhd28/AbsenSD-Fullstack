<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\Izin;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Services\FirebaseService;
use Illuminate\Support\Facades\Log;

class PresensiController extends Controller
{
 // SCAN QR Simpan Presensi
 public function store(Request $request)
 {
 $request->validate(['nis' => 'required|exists:siswas,nis']);

 $guru = $request->user();
 $siswa = Siswa::with('parent')
 ->where('nis', $request->nis)
 ->where('status', 'Aktif')
 ->first();

 if (!$siswa) {
 return response()->json([
 'success' => false,
 'message' => 'QR tidak dikenal atau siswa sudah tidak aktif.',
 ], 404);
 }

 $sudahAbsen = Presensi::where('siswa_id', $siswa->id)
 ->whereDate('created_at', Carbon::today())
 ->exists() || Izin::where('siswa_id', $siswa->id)
 ->where('tanggal', Carbon::today()->toDateString())
 ->where(function($q) {
     $q->where('status_pengajuan', 'disetujui')
       ->orWhereNull('status_pengajuan');
 })->exists();

 if ($sudahAbsen) {
 return response()->json([
 'success' => false,
 'message' => $siswa->nama . ' sudah absen hari ini.',
 'nama_siswa' => $siswa->nama,
 ], 422);
 }

     $now = Carbon::now('Asia/Jakarta');
     $status = $now->format('H:i') > '08:00' ? 'Terlambat' : 'Hadir';

     Presensi::create([
         'siswa_id' => $siswa->id,
         'guru_id' => $guru?->id,
         'status' => $status,
         'keterangan' => 'Scan QR oleh ' . ($guru?->name ?? 'Guru'),
     ]);

     // Kirim FCM ke wali
     try {
         if ($siswa->parent && $siswa->parent->fcm_token) {
             $firebase = app(FirebaseService::class);
             $firebase->sendNotification(
                 $siswa->parent->fcm_token,
                 "Ananda {$siswa->nama} Sudah Hadir ",
                 "Putra/Putri Anda hadir pada " . $now->format('H:i') . " Status: {$status}"
             );
         }
     } catch (\Exception $e) {
         Log::error("FCM error: " . $e->getMessage());
     }

     return response()->json([
         'success' => true,
         'message' => "Berhasil! {$siswa->nama} {$status}",
         'nama_siswa' => $siswa->nama,
         'kelas' => $siswa->kelas,
         'status' => $status,
         'waktu' => $now->toIso8601String(),
     ]);
 }

     // Rekap hari ini (Guru & Android)
     public function hariIni(Request $request)
     {
         $today = Carbon::today('Asia/Jakarta');
         $kelas = $request->get('kelas');

         $presensis = Presensi::with('siswa')
             ->whereDate('created_at', $today)
             ->when($kelas, function($q) use ($kelas) {
                 return $q->whereHas('siswa', fn($sq) => $sq->where('kelas', $kelas));
             })
             ->orderBy('created_at', 'desc')->get();

         $izins = Izin::with('siswa')
             ->where('tanggal', $today->toDateString())
             ->when($kelas, function($q) use ($kelas) {
                 return $q->whereHas('siswa', fn($sq) => $sq->where('kelas', $kelas));
             })
             ->get();

         return response()->json([
             'success' => true,
             'presensis' => $presensis,
             'izins' => $izins,
             'total' => $presensis->count() + $izins->count(),
         ]);
     }

     // Absen massal/manual dari Android
     public function absenMassal(Request $request)
     {
         $request->validate([
             'nis_list' => 'nullable|array',
             'izin_list' => 'nullable|array' // NIS => Jenis (Izin/Sakit)
         ]);

         $guru = $request->user();
         $today = Carbon::today('Asia/Jakarta');
         $now = Carbon::now('Asia/Jakarta');
         $berhasil = [];
         $dilewati = 0;

         // 1. Proses Hadir (nis_list)
         if ($request->nis_list) {
             foreach ($request->nis_list as $nis) {
                 $siswa = Siswa::where('nis', $nis)->first();
                 if (!$siswa) continue;

                 $exists = Presensi::where('siswa_id', $siswa->id)->whereDate('created_at', $today)->exists() ||
                           Izin::where('siswa_id', $siswa->id)->where('tanggal', $today->toDateString())
                           ->where(function($q) {
                               $q->where('status_pengajuan', 'disetujui')
                                 ->orWhereNull('status_pengajuan');
                           })->exists();

                 if ($exists) { $dilewati++; continue; }

                 $status = $now->format('H:i') > '08:00' ? 'Terlambat' : 'Hadir';
                 Presensi::create([
                     'siswa_id' => $siswa->id,
                     'guru_id' => $guru->id,
                     'status' => $status,
                     'keterangan' => 'Absen massal via Android'
                 ]);
                 $berhasil[] = $siswa->nama;

                 // Kirim FCM ke wali (BARU)
                 try {
                     if ($siswa->parent && $siswa->parent->fcm_token) {
                         $firebase = app(\App\Services\FirebaseService::class);
                         $firebase->sendNotification(
                             $siswa->parent->fcm_token,
                             "Ananda {$siswa->nama} Sudah Hadir",
                             "Putra/Putri Anda dicatat {$status} oleh guru pada " . $now->format('H:i')
                         );
                     }
                 } catch (\Exception $e) { \Log::error("FCM Massal Error: " . $e->getMessage()); }
             }
         }

         // 2. Proses Izin/Sakit (izin_list)
         if ($request->izin_list) {
             foreach ($request->izin_list as $nis => $jenis) {
                 $siswa = Siswa::where('nis', $nis)->first();
                 if (!$siswa) continue;

                 $exists = Presensi::where('siswa_id', $siswa->id)->whereDate('created_at', $today)->exists() ||
                           Izin::where('siswa_id', $siswa->id)->where('tanggal', $today->toDateString())
                           ->where(function($q) {
                               $q->where('status_pengajuan', 'disetujui')
                                 ->orWhereNull('status_pengajuan');
                           })->exists();

                 if ($exists) { $dilewati++; continue; }

                 Izin::create([
                     'siswa_id' => $siswa->id,
                     'guru_id' => $guru->id,
                     'jenis' => $jenis,
                     'tanggal' => $today->toDateString(),
                     'keterangan' => 'Dicatat massal oleh Guru',
                     'status_pengajuan' => 'disetujui',
                 ]);
                 $berhasil[] = $siswa->nama;

                 // Kirim FCM ke wali (BARU)
                 try {
                     if ($siswa->parent && $siswa->parent->fcm_token) {
                         $firebase = app(\App\Services\FirebaseService::class);
                         $firebase->sendNotification(
                             $siswa->parent->fcm_token,
                             "Keterangan {$jenis} Dicatat",
                             "Ananda {$siswa->nama} dicatat {$jenis} pada hari ini oleh guru."
                         );
                     }
                 } catch (\Exception $e) { \Log::error("FCM Massal Izin Error: " . $e->getMessage()); }
             }
         }

         return response()->json([
             'success' => true,
             'message' => count($berhasil) . " siswa berhasil dicatat." . ($dilewati > 0 ? " ($dilewati dilewati)." : ""),
             'berhasil' => $berhasil
         ]);
     }

     // Riwayat absen per siswa
 public function riwayat($siswa_id)
 {
 $presensis = Presensi::where('siswa_id', $siswa_id)
 ->orderBy('created_at', 'desc')
 ->paginate(30);
 return response()->json(['success' => true, 'data' => $presensis]);
 }

 // === WALI MURID: Data Landing Page ===
 // Menampilkan: status hari ini + ringkasan bulan ini per anak
 public function homeWali(Request $request)
 {
 $wali = $request->user();
 $siswas = Siswa::where('parent_id', $wali->id)->get();

 if ($siswas->isEmpty()) {
 return response()->json([
 'success' => true,
 'data' => [],
 'message' => 'Belum ada data anak terhubung. Hubungi admin sekolah.',
 ]);
 }

     $bulanIni = Carbon::now('Asia/Jakarta')->month;
     $tahunIni = Carbon::now('Asia/Jakarta')->year;
     $hariKerja = $this->hitungHariSekolah($bulanIni, $tahunIni);

 $result = $siswas->map(function ($siswa) use ($bulanIni, $tahunIni, $hariKerja) {

         // Status hari ini
         $presensiHariIni = Presensi::where('siswa_id', $siswa->id)
             ->whereDate('created_at', Carbon::today('Asia/Jakarta'))
             ->first();

         $izinHariIni = Izin::where('siswa_id', $siswa->id)
             ->where('tanggal', Carbon::today('Asia/Jakarta')->toDateString())
             ->first();

 if ($presensiHariIni) {
 $statusHariIni = $presensiHariIni->status; // Hadir / Terlambat
 $jamMasuk = Carbon::parse($presensiHariIni->created_at)->format('H:i');
 } elseif ($izinHariIni) {
 $statusHariIni = $izinHariIni->jenis; // Izin / Sakit
 $jamMasuk = null;
 } else {
 $statusHariIni = 'Belum Absen';
 $jamMasuk = null;
 }

 // Ringkasan bulan ini
 $hadirBulan = Presensi::where('siswa_id', $siswa->id)
 ->whereMonth('created_at', $bulanIni)
 ->whereYear('created_at', $tahunIni)
 ->where('status', 'Hadir')
 ->count();

 $terlambatBulan = Presensi::where('siswa_id', $siswa->id)
 ->whereMonth('created_at', $bulanIni)
 ->whereYear('created_at', $tahunIni)
 ->where('status', 'Terlambat')
 ->count();

 $izinBulan = Izin::where('siswa_id', $siswa->id)
 ->whereMonth('tanggal', $bulanIni)
 ->whereYear('tanggal', $tahunIni)
 ->where('jenis', 'Izin')
 ->count();

 $sakitBulan = Izin::where('siswa_id', $siswa->id)
 ->whereMonth('tanggal', $bulanIni)
 ->whereYear('tanggal', $tahunIni)
 ->where('jenis', 'Sakit')
 ->count();

 $totalAbsen = $hadirBulan + $terlambatBulan;
 $alphaBulan = max(0, $hariKerja - $totalAbsen - $izinBulan - $sakitBulan);

 return [
 'siswa' => $siswa,
 'status_hari_ini'=> $statusHariIni,
 'jam_masuk' => $jamMasuk,
 'bulan' => [
 'hadir' => $hadirBulan,
 'terlambat' => $terlambatBulan,
 'izin' => $izinBulan,
 'sakit' => $sakitBulan,
 'alpa' => $alphaBulan,
 'hari_sekolah' => $hariKerja,
 ],
 ];
 });

 return response()->json(['success' => true, 'data' => $result]);
 }

 // Riwayat lengkap anak (Wali Detail)
 public function riwayatAnak(Request $request)
 {
 $wali = $request->user();
 $siswas = Siswa::where('parent_id', $wali->id)->get();

 if ($siswas->isEmpty()) {
 return response()->json(['success' => false, 'message' => 'Tidak ada data anak.'], 404);
 }

 $result = $siswas->map(function ($siswa) {
 $presensis = Presensi::where('siswa_id', $siswa->id)
 ->orderBy('created_at', 'desc')->take(60)->get();
 $izins = Izin::where('siswa_id', $siswa->id)
 ->orderBy('tanggal', 'desc')->take(30)->get();
 return ['siswa' => $siswa, 'presensis' => $presensis, 'izins' => $izins];
 });

 return response()->json(['success' => true, 'data' => $result]);
 }

 // Hitung estimasi hari sekolah dalam sebulan (Senin-Jumat)
 private function hitungHariSekolah(int $bulan, int $tahun): int
 {
 $count = 0;
 $total = Carbon::create($tahun, $bulan, 1)->daysInMonth;
 for ($d = 1; $d <= $total; $d++) {
 $dow = Carbon::create($tahun, $bulan, $d)->dayOfWeek;
 if ($dow >= 1 && $dow <= 5) $count++;
 }
 return $count;
 }
}
