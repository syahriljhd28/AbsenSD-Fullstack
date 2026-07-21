<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use Illuminate\Http\Request;

class KelasController extends Controller
{
 // Ambil daftar kelas unik dari database
 public function index()
 {
 $kelas = Siswa::where('status', 'Aktif')
 ->distinct()
 ->orderBy('kelas')
 ->pluck('kelas');

 return response()->json([
 'success' => true,
 'kelas' => $kelas,
 ]);
 }

 // Ambil semua siswa aktif berdasarkan kelas (opsional filter)
 public function siswaByKelas(Request $request)
 {
 $query = Siswa::where('status', 'Aktif')->orderBy('nama');

 if ($request->has('kelas')) {
 $query->where('kelas', $request->kelas);
 }

 $siswas = $query->get(['id', 'nis', 'nama', 'kelas', 'qr_path']);

 return response()->json([
 'success' => true,
 'siswas' => $siswas,
 ]);
 }
}
