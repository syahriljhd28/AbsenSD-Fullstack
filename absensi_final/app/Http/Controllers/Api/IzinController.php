<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Izin;
use App\Models\Siswa;
use App\Services\FirebaseService;
use Illuminate\Http\Request;

class IzinController extends Controller
{
 // List pengajuan izin yang butuh konfirmasi guru
 public function indexGuru()
 {
     // Ambil izin yang masih 'menunggu' dan HANYA untuk hari ini
     $izins = Izin::with(['siswa' => fn($q) => $q->where('status', 'Aktif')])
         ->where('status_pengajuan', 'menunggu')
         ->whereDate('tanggal', \Carbon\Carbon::today('Asia/Jakarta'))
         ->orderBy('created_at', 'desc')
         ->get();

     return response()->json(['success' => true, 'data' => $izins]);
 }

 // Konfirmasi izin dari wali murid
 public function konfirmasi(Request $request, $id)
 {
     $request->validate(['status' => 'required|in:disetujui,ditolak']);

     $izin = Izin::with('siswa.parent')->findOrFail($id);
     $izin->update(['status_pengajuan' => $request->status]);

     // Kirim notifikasi balik ke wali
     try {
         if ($izin->siswa->parent && $izin->siswa->parent->fcm_token) {
             $firebase = app(FirebaseService::class);
             $title = "Pengajuan Izin " . ($request->status == 'disetujui' ? 'Disetujui' : 'Ditolak');
             $body = "Izin {$izin->siswa->nama} pada tanggal {$izin->tanggal->toDateString()} telah {$request->status} oleh guru.";
             $firebase->sendNotification($izin->siswa->parent->fcm_token, $title, $body);
         }
     } catch (\Exception $e) {}

     return response()->json(['success' => true, 'message' => 'Status pengajuan berhasil diperbarui']);
 }

 // Input Izin / Sakit dari Guru
 public function store(Request $request)
 {
 $request->validate([
 'nis' => 'required|exists:siswas,nis',
 'jenis' => 'required|in:Izin,Sakit',
 'keterangan' => 'nullable|string|max:255',
 'tanggal' => 'required|date',
 ]);

 $siswa = Siswa::with('parent')
 ->where('nis', $request->nis)
 ->where('status', 'Aktif')
 ->firstOrFail();

 // Cek sudah ada izin di tanggal yang sama
 $exists = Izin::where('siswa_id', $siswa->id)
 ->where('tanggal', $request->tanggal)
 ->exists();

 if ($exists) {
 return response()->json([
 'success' => false,
 'message' => $siswa->nama . ' sudah memiliki keterangan izin/sakit pada tanggal tersebut.',
 ], 422);
 }

 Izin::create([
 'siswa_id' => $siswa->id,
 'guru_id' => $request->user()->id,
 'jenis' => $request->jenis,
 'keterangan' => $request->keterangan,
 'tanggal' => $request->tanggal,
 'status_pengajuan' => 'disetujui', // Langsung setuju jika diinput guru
 'created_at' => \Carbon\Carbon::now('Asia/Jakarta'),
 ]);

 // Kirim notifikasi ke wali bahwa izin/sakit telah dicatat guru
 try {
 if ($siswa->parent && $siswa->parent->fcm_token) {
 $firebase = app(FirebaseService::class);
 $firebase->sendNotification(
 $siswa->parent->fcm_token,
 "Keterangan {$request->jenis} Dicatat",
 "Ananda {$siswa->nama} dicatat {$request->jenis} pada {$request->tanggal} oleh guru."
 );
 }
 } catch (\Exception $e) {
 // Notifikasi gagal tidak menghentikan proses utama
 }

 return response()->json([
 'success' => true,
 'message' => $siswa->nama . ' dicatat ' . $request->jenis . ' pada ' . $request->tanggal,
 'nama_siswa' => $siswa->nama,
 ]);
 }

    // Wali mengajukan izin via Android
    public function ajukanWali(Request $request)
    {
        $request->validate([
            'siswa_id' => 'required|exists:siswas,id',
            'jenis'    => 'required|in:Izin,Sakit',
            'tanggal'  => 'required|date',
            'keterangan' => 'required|string|max:255'
        ]);

        $user = $request->user();
        // Pastikan ini anaknya
        $siswa = Siswa::where('id', $request->siswa_id)
            ->where('parent_id', $user->id)
            ->firstOrFail();

        // VALIDASI GANDA: Cek apakah sudah ada Presensi atau Izin di tanggal tersebut
        $sudahAdaPresensi = \App\Models\Presensi::where('siswa_id', $siswa->id)
            ->whereDate('created_at', $request->tanggal)
            ->exists();

        $sudahAdaIzin = Izin::where('siswa_id', $siswa->id)
            ->where('tanggal', $request->tanggal)
            ->exists();

        if ($sudahAdaPresensi) {
            return response()->json([
                'success' => false,
                'message' => "Ananda {$siswa->nama} sudah tercatat Hadir/Terlambat pada tanggal tersebut. Tidak bisa mengajukan izin."
            ], 422);
        }

        if ($sudahAdaIzin) {
            return response()->json([
                'success' => false,
                'message' => "Sudah ada pengajuan izin/sakit untuk tanggal tersebut."
            ], 422);
        }

        $izin = Izin::create([
            'siswa_id' => $request->siswa_id,
            'jenis'    => $request->jenis,
            'tanggal'  => $request->tanggal,
            'keterangan' => $request->keterangan,
            'diajukan_oleh' => 'Wali Murid',
            'status_pengajuan' => 'menunggu'
        ]);

        // Kirim notifikasi ke SEMUA GURU (BARU)
        try {
            $gurus = \App\Models\User::where('role', 'guru')->whereNotNull('fcm_token')->get();
            $firebase = app(\App\Services\FirebaseService::class);
            foreach ($gurus as $guru) {
                $firebase->sendNotification(
                    $guru->fcm_token,
                    "Pengajuan Izin Baru",
                    "Wali murid {$user->name} mengajukan {$request->jenis} untuk {$siswa->nama}."
                );
            }
        } catch (\Exception $e) { \Log::error("FCM Guru Izin Error: " . $e->getMessage()); }

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan berhasil dikirim, menunggu konfirmasi guru.',
            'id' => $izin->id
        ]);
    }

    // Wali upload bukti
    public function uploadBukti(Request $request, $id)
    {
        $request->validate(['bukti' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048']);
        $izin = Izin::where('id', $id)->firstOrFail();

        if ($request->hasFile('bukti')) {
            $file = $request->file('bukti');

            // Pastikan folder tujuan ada
            if (!file_exists(storage_path('app/public/bukti_izin'))) {
                mkdir(storage_path('app/public/bukti_izin'), 0755, true);
            }

            $filename = 'bukti_' . $id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('bukti_izin', $filename, 'public');

            $izin->update(['bukti_path' => $path]);
            return response()->json(['success' => true, 'message' => 'Bukti berhasil diunggah']);
        }

        return response()->json(['success' => false, 'message' => 'File tidak ditemukan'], 400);
    }
}
