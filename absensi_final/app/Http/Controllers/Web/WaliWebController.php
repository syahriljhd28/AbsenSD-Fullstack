<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Siswa;
use App\Models\Presensi;
use App\Models\Izin;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class WaliWebController extends Controller
{
 public function home()
 {
 $wali = auth()->user();
 $siswas = Siswa::where('parent_id', $wali->id)->get();
 $bulan = Carbon::now()->month;
 $tahun = Carbon::now()->year;
 $hariKerja = $this->hitungHariSekolah($bulan, $tahun);

 $data = $siswas->map(function ($siswa) use ($bulan, $tahun, $hariKerja) {
 $p = Presensi::where('siswa_id',$siswa->id)->whereDate('created_at',Carbon::today())->first();
 $iz = Izin::where('siswa_id',$siswa->id)->where('tanggal',Carbon::today()->toDateString())->first();

 if ($p) { $status = $p->status; $jam = Carbon::parse($p->created_at)->format('H:i'); }
 elseif ($iz) { $status = $iz->jenis; $jam = null; }
 else { $status = 'Belum Absen'; $jam = null; }

 return (object)[
 'siswa' => $siswa,
 'status' => $status,
 'jamMasuk' => $jam,
 'hadir' => Presensi::where('siswa_id',$siswa->id)->whereMonth('created_at',$bulan)->whereYear('created_at',$tahun)->where('status','Hadir')->count(),
 'terlambat' => Presensi::where('siswa_id',$siswa->id)->whereMonth('created_at',$bulan)->whereYear('created_at',$tahun)->where('status','Terlambat')->count(),
 'izin' => Izin::where('siswa_id',$siswa->id)->whereMonth('tanggal',$bulan)->whereYear('tanggal',$tahun)->where('jenis','Izin')->count(),
 'sakit' => Izin::where('siswa_id',$siswa->id)->whereMonth('tanggal',$bulan)->whereYear('tanggal',$tahun)->where('jenis','Sakit')->count(),
 'alpa' => max(0, $hariKerja - Presensi::where('siswa_id',$siswa->id)->whereMonth('created_at',$bulan)->whereYear('created_at',$tahun)->count() - Izin::where('siswa_id',$siswa->id)->whereMonth('tanggal',$bulan)->whereYear('tanggal',$tahun)->count()),
 'hariKerja' => $hariKerja,
 ];
 });

 // Ambil pengajuan izin yg masih menunggu
 $pengajuanMenunggu = Izin::whereHas('siswa', fn($q) => $q->where('parent_id', $wali->id))
 ->where('status_pengajuan','menunggu')
 ->orderBy('created_at','desc')->get();

 return view('wali.home', compact('wali','data','pengajuanMenunggu'));
 }

 // Form ajukan izin/sakit
 public function formAjukanIzin($siswa_id)
 {
 $wali = auth()->user();
 $siswa = Siswa::where('id',$siswa_id)->where('parent_id',$wali->id)->firstOrFail();
 return view('wali.ajukan_izin', compact('siswa'));
 }

 // Simpan pengajuan izin/sakit dari wali
 public function ajukanIzin(Request $request)
 {
 $request->validate([
 'siswa_id' => 'required|integer',
 'jenis' => 'required|in:Izin,Sakit',
 'tanggal' => 'required|date',
 'keterangan' => 'required|string|max:500',
 'bukti' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120', // max 5MB
 ]);

 $wali = auth()->user();
 $siswa = Siswa::where('id',$request->siswa_id)->where('parent_id',$wali->id)->firstOrFail();

 $exists = Izin::where('siswa_id',$siswa->id)->where('tanggal',$request->tanggal)->exists();
 if ($exists) {
 return back()->with('error', 'Sudah ada keterangan untuk '.$siswa->nama.' pada tanggal tersebut.');
 }

 $buktiPath = null;
 if ($request->hasFile('bukti')) {
 $buktiPath = $request->file('bukti')->store('bukti-izin', 'public');
 }

 Izin::create([
 'siswa_id' => $siswa->id,
 'guru_id' => null,
 'jenis' => $request->jenis,
 'keterangan' => $request->keterangan,
 'tanggal' => $request->tanggal,
 'bukti_path' => $buktiPath,
 'diajukan_oleh' => 'wali',
 'status_pengajuan' => 'menunggu',
 ]);

 return redirect()->route('wali.home')->with('success',
 'Pengajuan '.$request->jenis.' untuk '.$siswa->nama.' berhasil dikirim. Menunggu konfirmasi guru.'
 );
 }

 // Riwayat lengkap anak
 public function riwayat($siswa_id)
 {
 $wali = auth()->user();
 $siswa = Siswa::where('id',$siswa_id)->where('parent_id',$wali->id)->firstOrFail();
 $presensis = Presensi::where('siswa_id',$siswa->id)->orderBy('created_at','desc')->paginate(20);
 $izins = Izin::where('siswa_id',$siswa->id)->orderBy('tanggal','desc')->paginate(20);
 return view('wali.riwayat', compact('siswa','presensis','izins'));
 }

 public function showRegister() { return view('wali.register'); }

 public function register(Request $request)
 {
     // ... (kode register yang sudah ada)
 }

 public function updateProfil(Request $request)
 {
     $user = auth()->user();
     $request->validate([
         'name' => 'required|string|max:100',
         'email' => 'required|email|unique:users,email,' . $user->id,
         'password' => 'nullable|min:8|confirmed',
     ]);

     $data = [
         'name' => $request->name,
         'email' => $request->email,
     ];

     if ($request->filled('password')) {
         $data['password'] = Hash::make($request->password);
     }

     $user->update($data);

     return redirect()->back()->with('success', 'Profil berhasil diperbarui.');
 }

 private function hitungHariSekolah(int $bulan, int $tahun): int
 {
 $count = 0;
 $total = Carbon::create($tahun,$bulan,1)->daysInMonth;
 for ($d=1; $d<=$total; $d++) {
 $dow = Carbon::create($tahun,$bulan,$d)->dayOfWeek;
 if ($dow>=1 && $dow<=5) $count++;
 }
 return $count;
 }
}
