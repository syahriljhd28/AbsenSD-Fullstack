<?php
namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;

class SiswaController extends Controller
{
 public function store(Request $request)
 {
 $request->validate([
 'nis' => 'required|unique:siswas',
 'nama' => 'required',
 'kelas' => 'required|integer',
 'parent_id' => 'nullable|exists:users,id',
 ]);

 if (!file_exists(public_path('qrcodes'))) {
 mkdir(public_path('qrcodes'), 0755, true);
 }

 $qr = QrCode::size(300)->format('svg')->generate($request->nis);
 $filename = $request->nis . '.svg';
 file_put_contents(public_path('qrcodes/' . $filename), $qr);

 Siswa::create([
 'nis' => $request->nis,
 'nama' => $request->nama,
 'kelas' => $request->kelas,
 'status' => 'Aktif',
 'qr_path' => 'qrcodes/' . $filename,
 'parent_id' => $request->parent_id,
 ]);

 return redirect()->back()->with('success', 'Siswa berhasil ditambah & QR Code dibuat!');
 }

 public function uploadFoto(Request $request, $id)
 {
    $request->validate([
        'foto' => 'required|image|mimes:jpg,jpeg,png|max:2048',
    ]);

    $siswa = Siswa::findOrFail($id);

    // Hapus foto lama jika ada
    if ($siswa->foto_path && file_exists(public_path('storage/' . $siswa->foto_path))) {
        @unlink(public_path('storage/' . $siswa->foto_path));
    }

    $path = $request->file('foto')->store('siswa-foto', 'public');
    $siswa->update(['foto_path' => $path]);

    return redirect()->back()->with('success', 'Foto ' . $siswa->nama . ' berhasil diperbarui!');
 }

 public function naikKelas()
 {
 Siswa::where('kelas', 6)->where('status', 'Aktif')->update(['status' => 'Lulus']);
 for ($i = 5; $i >= 1; $i--) {
 Siswa::where('kelas', $i)->where('status', 'Aktif')->update(['kelas' => $i + 1]);
 }
 return redirect()->back()->with('success', 'Proses kenaikan kelas dan kelulusan berhasil!');
 }

 public function cetakKartu($id)
 {
 $siswa = Siswa::findOrFail($id);
 // Generate SVG dan encode ke Base64 agar stabil di PDF
 $qrcode = base64_encode(QrCode::format('svg')->size(200)->errorCorrection('H')->generate($siswa->nis));
 $pdf = Pdf::loadView('admin.siswa.kartu', compact('siswa', 'qrcode'));
 return $pdf->stream('Kartu_' . $siswa->nama . '.pdf');
 }

 public function importExcel(Request $request)
 {
 $request->validate([
 'file_excel' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
 ]);

 $file = $request->file('file_excel');
 $berhasil = 0;
 $gagal = 0;
 $errors = [];
 $baris = 0;
 $detectedKelas = null;

 $handle = fopen($file->getRealPath(), 'r');
 $firstLine = fgets($handle);
 rewind($handle);
 $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

 while (($row = fgetcsv($handle, 2000, $delimiter)) !== false) {
 $baris++;
 if (empty(array_filter($row))) continue;

 // 1. Deteksi Kelas dari Header (Cari pola "Kelas 1" s/d "Kelas 6")
 foreach ($row as $cell) {
 if (preg_match('/Kelas\s*([1-6])/i', $cell, $matches)) {
 $detectedKelas = (int)$matches[1];
 }
 }

 $col0 = trim($row[0] ?? '');

 // 2. Tentukan format baris data
 if (is_numeric($col0)) {
 if (strlen($col0) <= 3) {
 // FORMAT TEMPLATE (A=No, B=NISN/NIS, C=Nama)
 $nisRaw = trim($row[1] ?? '');
 $nisParts = explode('/', $nisRaw);
 $nis = trim(end($nisParts)); // Ambil bagian NIS
 $nama = trim($row[2] ?? '');
 $kelas = $detectedKelas;
 } else {
 // FORMAT SIMPLE (A=NIS, B=Nama, C=Kelas)
 $nis = $col0;
 $nama = trim($row[1] ?? '');
 $kelas = (int)trim($row[2] ?? 0);
 }
 } else {
 continue; // Lewati baris teks/header
 }

 if (empty($nis) || empty($nama) || !$kelas) {
 if ($baris > 1) { // Jangan error di baris-baris awal
 $gagal++;
 $errors[] = "Baris {$baris}: Data tidak lengkap/Kelas tidak ditemukan";
 }
 continue;
 }

 if (\App\Models\Siswa::where('nis', $nis)->exists()) {
 $gagal++;
 $errors[] = "Baris {$baris}: NIS {$nis} sudah ada";
 continue;
 }

 try {
 if (!file_exists(public_path('qrcodes'))) {
 mkdir(public_path('qrcodes'), 0755, true);
 }
 $qr = QrCode::size(300)->format('svg')->generate($nis);
 $filename = $nis . '.svg';
 file_put_contents(public_path('qrcodes/' . $filename), $qr);

 \App\Models\Siswa::create([
 'nis' => $nis,
 'nama' => $nama,
 'kelas' => $kelas,
 'status' => 'Aktif',
 'qr_path' => 'qrcodes/' . $filename,
 ]);
 $berhasil++;
 } catch (\Exception $e) {
 $gagal++;
 $errors[] = "Baris {$baris}: {$e->getMessage()}";
 }
 }

 fclose($handle);

 $pesan = "Import selesai: {$berhasil} siswa berhasil ditambahkan.";
 if ($gagal > 0) {
 $pesan .= " {$gagal} baris bermasalah: " . implode(', ', array_slice($errors, 0, 3));
 }

 return redirect()->back()->with($berhasil > 0 ? 'success' : 'error', $pesan);
 }
}
